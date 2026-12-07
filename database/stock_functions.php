<?php

function saveStockProfiles($request)
{
    global $mydb;

    $profiles= $request['profiles'] ?? [];

    if (!is_array($profiles) || empty($profiles)) {
        return [
            'success' => false,
            'message' => 'No stock profiles given to save'
        ];
    }

    $query = "INSERT INTO stock_industries (symbol, company_name, industry)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE
    company_name = VALUES(company_name),
    industry = VALUES(industry)";

    try{
        $stmt = $mydb->prepare($query);

        foreach ($profiles as $profile) {
            $symbol = $profile['symbol'];
            $companyName = $profile['company_name'];
            $industry = $profile['industry'];
            $stmt->bind_param("sss", $symbol, $companyName, $industry);
            $stmt->execute();
        }
        return [
            'success' => true,
            'message' => 'Stock profiles were saved successfully'
        ];
    } catch (Throwable $e) {
        return [
            'success' => false,
            'message' => 'Error while saving stock profiles'
        ];
    }
    
}
