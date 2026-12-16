#!/usr/bin/php
<?php
require_once(__DIR__ . '/../path.inc');
require_once(__DIR__ . '/../get_host_info.inc');
require_once(__DIR__ . '/../rabbitMQLib.inc');
require_once(__DIR__ . '/db_config.php');
require_once(__DIR__ . '/trade_functions.php');
require_once(__DIR__ . '/portfolio_functions.php');
require_once(__DIR__ . '/stock_functions.php');
require_once(__DIR__ . '/../rabbitmq/mailer.php');
$mydb = new mysqli($db_host, $db_user, $db_password, $db_name);

if ($mydb->errno != 0) {
  echo "Failed to connect to database: " . $mydb->error . PHP_EOL;
  exit(0);
}

echo "Successfully connected to vellum_trading" . PHP_EOL;

function doRegister($name,$email,$password)
{
    // lookup username in database
    // check password
    global $mydb;

    $query = "SELECT user_id FROM users WHERE email = ?";
    $stmt = $mydb->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
      return false;
    }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $mydb->begin_transaction();

    try{
      $query = "INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)";
      $stmt = $mydb->prepare($query);
      $stmt->bind_param("sss", $name, $email, $password_hash);
      if (!$stmt->execute()) {
        $mydb->rollback();
        return false;
      }

      $user_id = $mydb->insert_id;
      $query = "INSERT INTO virtual_accounts (user_id) VALUES (?)";
      $stmt = $mydb->prepare($query);
      $stmt->bind_param("i", $user_id);
      if (!$stmt->execute()) {
        $mydb->rollback();
        return false;
      }
    
      $mydb->commit();

      return true;
    } catch (mysqli_sql_exception  $e) {
      $mydb->rollback();
      error_log("Registration database error: " . $e->getMessage());
      return false;
    }
}
function generateOTPMySQLi($userId, $email)
{
	global $mydb;

	try
	{
		$otp = (string) random_int(100000, 999999);

		$otpHash = password_hash($otp, PASSWORD_DEFAULT);
		$stmt = $mydb->prepare("DELETE FROM mfaChallenges WHERE user_id = ? AND verified = 0");
		$stmt->bind_param("i", $userId);
		$stmt->execute();

		$stmt = $mydb->prepare("INSERT INTO mfaChallenges(user_id, otp_hash, expires_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 MINUTE))");

		$stmt->bind_param("is", $userId, $otpHash);
		$stmt->execute();

		$challengeId = $mydb->insert_id;

		if(!sendOTPEmail($email, $otp))
		{
			$stmt = $mydb->prepare("DELETE FROM mfaChallenges WHERE challenge_id = ?");
			$stmt->bind_param("i", $challengeId);
			$stmt->execute();

			return ["success" => false, "message" => "unable to send verification email."];
		}

		return["success" => true, "mfa_required" => true, "challenge_id" => $challengeId, "message" => "OTP sent successfully"];
	}
	catch(Throwable $e)
	{
		error_log("OTP generation error: " . $e->getMessage());
		return ["success" => false, "message" => "unable to generate otp"];
	}
}
function verifyOTPMySQLi($challengeId, $submittedOTP)
{
	global $mydb;

	try
	{
		if (!preg_match('/^\d{6}$/', $submittedOTP))
		{
			return ["success" => false, "message" => "Invalid verification code"];
		}
		$mydb->begin_transaction();

		$stmt = $mydb->prepare("SELECT user_id, otp_hash FROM mfaChallenges WHERE challenge_id = ? AND verified = 0 AND expires_at > UTC_TIMESTAMP() AND attempts < 5 FOR UPDATE");
		$stmt->bind_param("s", $challengeId);
		$stmt->execute();

		$result = $stmt->get_result();
		$challenge = $result->fetch_assoc();

		if(!$challenge)
		{
			$mydb->rollback();
			return ["success" => false, "message" => "code expired or invalid, request new code"];
		}
		if (!password_verify($submittedOTP, $challenge['otp_hash']))
		{
			$stmt = $mydb->prepare("UPDATE mfaChallenges SET attempts = attempts + 1 WHERE challenge_id = ?");

			$stmt->bind_param("s", $challengeId);
			$stmt->execute();

			$mydb->commit();
			return ["success" => false, "message" => "incorrect verification code"];
		}
		$stmt = $mydb->prepare("UPDATE mfaChallenges SET verified = 1 WHERE challenge_id = ? AND verified = 0");

		$stmt->bind_param("s", $challengeId);
		$stmt->execute();

		if($stmt->affected_rows !== 1)
		{
			$mydb->rollback();
			return["success" => false, "message" => "verification failed"];
		}

	$sessionKey = hash('sha256', random_bytes(32));
	$userId = $challenge['user_id'];
	$stmt = $mydb->prepare("INSERT INTO sessions (user_id, session_key) VALUES (?, ?)");
	$stmt->bind_param("is", $userId, $sessionKey);
	if(!$stmt->execute())
	{
		throw new Exception("failed to create session");
	}

	$mydb->commit();
	return ["success" => true, "sessionKey" => $sessionKey, "message" => "OTP verified successfully"];
}
	catch(Throwable $e)
	{
		if($mydb->errno === 0 || $mydb->connect_errno === 0)
		{
			$mydb->rollback();
		}
		error_log("OTP verification error: " . $e->getMessage());
		return ["success" => false, "message" => "unable to verify code"];
	}
}
function doLogin($email,$password)
{
    // lookup username in databas
    // check password
    global $mydb;

    $query = "SELECT user_id, email, password_hash FROM users WHERE email = ?";
    $stmt = $mydb->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();
    if ($result->num_rows == 0) {
      return false;
    }


    $row = $result->fetch_assoc();
    //return false if not valid
    if (!password_verify($password, $row['password_hash'])) {
      return false;
    }
    return generateOTPMySQLi ($row['user_id'], $row['email']);
}

function doValidate($sessionId) {
  global $mydb;
  
  try {
  $query = "SELECT created_at FROM sessions WHERE session_key = ? AND created_at > NOW() - INTERVAL 1 HOUR";
  $stmt = $mydb->prepare($query);
  $stmt->bind_param("s", $sessionId);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($result->num_rows == 0) {
    return false;
  } else {
    return true;
  }
  } catch (mysqli_sql_exception $e) {
    error_log("Session Validation Error:" . $e->getMessage());
    return false;
  }
}
function doGetUserEmail($sessionKey)
{
  	global $mydb;
	try
	{
		$query = "SELECT users.email FROM users JOIN sessions ON users.user_id = sessions.user_id WHERE sessions.session_key = ? AND sessions.created_at > NOW() - INTERVAL 1 HOUR";
		$stmt = $mydb->prepare($query);
		$stmt->bind_param("s", $sessionKey);
		$stmt->execute();

		$result = $stmt->get_result();

		if ($result-> num_rows === 0)
		{
			return ["success" => false, "message" => "invalid or expired session."];
		}
		$row = $result->fetch_assoc();

		return ["success" => true, "email" => $row['email']];
	}
	catch (mysqli_sql_exception $e)
	{
		error_log("Get user email error: " . $e->getMessage());
		return ["success" => false, "message" => "database error"];
	}
}
function requestProcessor($request)
{
  echo "received request type:" . ($request['type'] ?? 'unknown') . PHP_EOL;
  if(!isset($request['type']))
  {
    return "ERROR: unsupported message type";
  }
  switch ($request['type'])
  {
    case "register":
      return doRegister($request['name'],$request['email'],$request['password']);
    case "login":
      return doLogin($request['email'],$request['password']);
    case "validate_session":
      return doValidate($request['sessionId']);
    case "get_user_email":
      return doGetUserEmail($request['sessionKey']);
    case "trade":
      return processTrade($request);
    case "portfolio":
      return getPortfolio($request);
    case "portfolio_history":
      return savePortfolioHistory($request);
    case "get_portfolio_history":
      return getPortfolioHistory($request);
    case "save_stock_profiles":
      return saveStockProfiles($request);
    case "get_candidate_stocks":
      return getCandidateStocks($request);
    case "verify_otp":
      return verifyOTPMySQLi($request['challenge_id'] ?? '', $request['otp'] ?? '');
  }
  return array("returnCode" => '0', 'message'=>"Server received request and processed");
}

$server = new rabbitMQServer("testRabbitMQ.ini","database");

echo "testRabbitMQServer BEGIN".PHP_EOL;
$server->process_requests('requestProcessor');
echo "testRabbitMQServer END".PHP_EOL;
exit();
?>
