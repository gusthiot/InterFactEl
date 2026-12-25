<?php

require_once("../assets/ParamText.php");
require_once("../session.inc");

/**
 * Called to display available SAP clients
 */

$paramtext = new ParamText();

$filter = rawurlencode("Division eq '10' and DistributionChannel eq '20'");
$curl = curl_init();
$headers = ["X-API-KEY: " . NEXUS_KEY];
curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

curl_setopt($curl, CURLOPT_URL, NEXUS_URL . "/sap/opu/odata4/sap/zapi_customer_o4/srvd_a2x/sap/zapi_customer/0001/ZA_Customer?\$filter=" . $filter);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
$res = curl_exec($curl);
$error = curl_error($curl);

curl_close($curl);

$return = ["clients" => [], "table" => ""];


if(empty($error)) {
    $result = json_decode($res, true);
    if(is_array($result) && array_key_exists("value", $result)) {
        if(count($result["value"]) > 0) {
            $txt = "<label for='clients-filter'>Rechercher : </label> <input type='text'id='clients-filter' size='10'>";
            $txt .= "<div class='over'><table class='table clients-sap'><tr>";
            foreach(['client-api-no', 'client-api-fullname', 'client-api-st1', 'client-api-unit', 'client-api-st2'] as $title) {
                $txt .= '<th>'.$paramtext->getParam($title).'</th>';
            }
            $txt .= "</tr>";
            foreach($result["value"] as $value) {
                $keys = ["Customer", "FullName", "SearchTerm1", "Unit", "SearchTerm2"];
                $txt .= '<tr class="values clickable" data-key="' . $value["Customer"] . '">';
                foreach($keys as $key) {
                    $txt .= '<td class="cell">' . $value[$key] . '</td>';
                    $return["clients"][$value["Customer"]] = json_encode($value);
                }
                $txt .= '</tr>';
            }
            $txt .= "</table></div>";
        }
        else {
            $txt = "Aucun résultat disponible";
        }
        $return["table"] = $txt;
    }
    else {
        $return["table"] = $result;
    }
}
else {
    $return["table"] = $error;
}
echo json_encode($return);
