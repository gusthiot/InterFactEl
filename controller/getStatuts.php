<?php

require_once("../assets/Sap.php");
require_once("../assets/MessageSap.php");
require_once("../assets/ParamText.php");
require_once("../includes/State.php");
require_once("../session.inc");

/**
 * Called to display orders status send to SAP
 */
$txt = '<div class="center-tile">
            <div id="statut-back" class="tile tight-tile">Retour</div>
        </div>';
if(isset($_POST['plate']) && isset($_POST['mode']) && isset($_POST['from']) && isset($_POST['to'])) {
    checkPlateforme("facturation", $_POST["plate"]);
    $dir = DATA.$_POST['plate'];
    $mode = $_POST['mode'];
    $paramtext = new ParamText();
    $messageSap = new MessageSap();
    $bills = [];
    $orders = [];
    $doublons = [];
    $date = $_POST['from'];
    if(file_exists($dir)) {

        while($date >= $_POST['to']) {

            $month = substr($date, 4, 2);
            $year = substr($date, 0, 4);

            $dirMonth = $dir."/".$year."/".$month;

            foreach(globReverse($dirMonth) as $dirVersion) {
                $version = basename($dirVersion);
                foreach(globReverse($dirVersion) as $dirRun) {
                    $run = basename($dirRun);
                    foreach(array_reverse(glob($dirRun."/*")) as $file) {
                        if(str_contains($file, "sap_")) {
                            $file = basename($file);
                            $baseTab = explode(".", $file);
                            $fileTab = explode("_", $baseTab[0]);
                            $login = $fileTab[1];
                            $date = $fileTab[2]." ".$fileTab[3];
                            $sap = new Sap($dirRun, basename($file));
                            foreach($sap->getBills() as $fact=>$tab) {
                                if((($tab[4] != "-") && ($mode != "en-erreur")) || (($tab[4] == "-") && in_array($mode, ["toutes", "en-erreur", "refusees"]))) {
                                    $bills[$file][$fact] = ["tab" => $tab, "date" => $date, "login" => $login, "month" => $month, "year" => $year, "version" => $version];
                                    if($tab[4] != "-") {
                                        $orders[intval($tab[4])] = ["bill" => $file, "fact" => $fact, "order" => $tab[4]];
                                    }
                                }
                                if($mode == "refusees") {
                                    if(!array_key_exists($year, $doublons)) {
                                        $doublons[$year] = [];
                                    }
                                    if(!array_key_exists($month, $doublons[$year])) {
                                        $doublons[$year][$month] = [];
                                    }
                                    if(!array_key_exists($fact, $doublons[$year][$month])) {
                                        $doublons[$year][$month][$fact] = false;
                                    }
                                    else {
                                        $doublons[$year][$month][$fact] = true;
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $date = State::decreaseDate($date);
        }
    }
    if(count($orders) > 0) {
        $first = true;
        $filter = "";
        foreach($orders as $orderInt=>$data) {
            if($first) {
                $first = false;
            }
            else {
                $filter .= " or ";
            }
            $filter .= "SalesOrder eq '" . $data["order"] . "'";
        }
        if(in_array($mode,["en-cours", "non-payees"])) {
            $fin = " and Fistatu ne '1'";
            $app = "SalesDocApprovalStatus ne 'C'";
            if($mode == "non-payees") {
                $app = "SalesDocApprovalStatus eq 'B'";
            }
            $filter = "(" . $filter . ") and " . $app . $fin;
        }

        $curl = curl_init();
        $headers = ["X-API-KEY: " . NEXUS_KEY];
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, NEXUS_URL . "/sap/opu/odata4/sap/zapi_salesorderlist_o4/srvd_a2x/sap/zapi_salesorderlist/0001/ZA_SalesOrderList?\$filter=" . rawurlencode($filter));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        $res = curl_exec($curl);

        $error = curl_error($curl);

        curl_close($curl);

        if(empty($error)) {
            $result = json_decode($res, true);
            if(is_array($result) && array_key_exists("value", $result)) {
                foreach($result["value"] as $value) {
                    $o = intval($value["SalesOrder"]);
                    $fact = $orders[$o]["fact"];
                    $bill = $orders[$o]["bill"];
                    $bills[$bill][$fact]["rep"] = ["value" => $value];
                    if($mode == "refusees") {
                        if($value["SalesDocApprovalStatus"] == "C") {
                            $bills[$bill][$fact]["rep"]["refusee"] = true;
                        }
                        else {
                            $bills[$bill][$fact]["rep"]["refusee"] = false;
                        }
                    }
                }
            }
        }
        foreach($bills as $file=> $facts) {
            foreach($facts as $fact=>$bill) {
                if(($bill["tab"][4] != "-") && empty($bill["rep"])) {
                    unset($bills[$file][$fact]);
                }
            }
            if(count($bills[$file]) == 0) {
                unset($bills[$file]);
            }
        }
        if($mode == "refusees") {
            foreach($bills as $file=> $facts) {
                foreach($facts as $fact=>$bill) {
                    $doublon = $doublons[$bills[$file][$fact]["year"]][$bills[$file][$fact]["month"]][$fact];
                    if(!((($bill["tab"][4] != "-") && ($bills[$file][$fact]["rep"]["refusee"] == true)) || ($doublon))) {
                        unset($bills[$file][$fact]);
                    }
                }
                if(count($bills[$file]) == 0) {
                    unset($bills[$file]);
                }
            }
        }
    }
    if(count($bills) > 0) {
        $txt .= "<div class='over'><table class='table statuts' id='statuts-table'><thead><tr>";
        $numbers = ['track-total-fact'];
        foreach(['track-invoice-month2', 'track-sent-date', 'track-sent-login', 'track-client-name', 'track-invoice-id', 'track-total-fact', 'track-err-msg', 'track-doc-nr', 'track-api-date', 'track-api-TTC2', 'track-api-msg'] as $title) {
            if(in_array($title, $numbers)) {
                $txt .= '<th class="sort-number">';
            }
            else {
                $txt .= '<th class="sort-text">';
            }
            $txt .= $paramtext->getParam($title).'</th>';
        }
        $headers = [];
        foreach(['track-invoice-year', 'track-invoice-month', 'track-invoice-version', 'track-sent-date', 'track-sent-login', 'track-client-name', 'track-invoice-id', 'track-total-fact', 'track-status', 'track-err-msg', 'track-doc-nr',
                    'track-api-date', 'track-api-TTC', 'track-api-devise', 'track-api-msg', 'track-api-app', 'track-api-ord', 'track-api-fin'] as $title) {
            $headers[] = $paramtext->getParam($title);
        }
        $totalCsv = Csv::formatLine(implode(";", $headers));
        $txt .= "</tr></thead><tbody>";
        foreach($bills as $file=> $facts) {
            foreach($facts as $fact=>$bill) {
                $title = $bill["month"] . " " . $bill["year"] . " - " . $bill["version"];
                $lineTab = [$title, $bill["date"], $bill["login"], $bill["tab"][0], $bill["tab"][1], $bill["tab"][2], $bill["tab"][5], $bill["tab"][4]];
                $lineCsv = [$bill["year"], $bill["month"], $bill["version"], $bill["date"], $bill["login"], $bill["tab"][0], $bill["tab"][1], $bill["tab"][2], $bill["tab"][3], $bill["tab"][5], $bill["tab"][4]];

                if($bill["tab"][4] != "-") {
                    $value = $bill["rep"]["value"];
                    $send = 1;
                    if(str_contains($bill["tab"][5], "facturation")) {
                        $send = 0;
                    }
                    $msg = $messageSap->getMessage($value["SalesDocApprovalStatus"], $value["OverallOrdReltdBillgStatus"], $value["Fistatu"], $send);
                    if(empty($msg)) {
                        $msg = 'Statut problématique : "' . $value["SalesDocApprovalStatus"] . ' : ' . $value["SalesDocApprovalStatusTxt"] . '" :  + "' . $value["OverallOrdReltdBillgStatus"] . ' : '  . $value["OverallOrdReltdBillgStatusTxt"] . '" + "' . $value["Fistatu"] . ' : '  . $value["FistatuTxt"] . '"';
                    }
                    array_push($lineTab, $value["CreationDate"], $value["TransactionCurrency"] . " " . $value["TotalNetAmount"], $msg);
                    array_push($lineCsv, $value["CreationDate"], $value["TotalNetAmount"], $value["TransactionCurrency"], $msg, $value["SalesDocApprovalStatus"], $value["OverallOrdReltdBillgStatus"], $value["Fistatu"]);
                }
                else {
                    array_push($lineTab, "-", "-", "-");
                    array_push($lineCsv, "", "", "", "", "", "", "");
                }
                $txt .= '<tr>';
                foreach($lineTab as $cell) {
                    $txt .= '<td>' . $cell . '</td>';
                }
                $txt .= '</tr>';
                $totalCsv .= "\n".Csv::formatLine(implode(";", $lineCsv));
            }
        }

        $txt .= "</tbody></table></div>";
        $txt .= '<div class="center-tile"><a href="data:text/plain;base64,'.base64_encode($totalCsv).'" download="statuts.csv"><div id="export-statuts" class="tile tight-tile">Exporter</div></a></div>';
    }
    else {
        $txt .= "<div>Aucun résultat disponible</div>";
    }
}
echo $txt;
