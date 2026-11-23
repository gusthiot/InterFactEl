<?php

require_once("../session.inc");

$curl = curl_init();
$headers = ["X-API-KEY: " . NEXUS_KEY];
curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

curl_setopt($curl, CURLOPT_URL, NEXUS_CUSTOMERS);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
$res = curl_exec($curl);

curl_close($curl);

$error = curl_error($curl);

if(empty($error)) {
    $result = json_decode($res, true);
    if(is_array($result) && array_key_exists("value", $result)) {
        echo count($result["value"])."<br />";
        foreach($result["value"] as $value) {
            echo json_encode($value)."<br />";
        }
    }
    else {
        echo $result;
    }
}
else {
    echo $error;
}
