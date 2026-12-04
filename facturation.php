<?php

require_once("assets/Label.php");
require_once("assets/Unused.php");
require_once("assets/Sap.php");
require_once("assets/Lock.php");
require_once("assets/Message.php");
require_once("assets/Plateforme.php");
require_once("assets/ParamZip.php");
require_once("includes/State.php");
require_once("includes/Tarifs.php");
require_once("session.inc");

/**
 * Page to manage a plateform facturation
 */

if(!isset($_GET["plateforme"])) {
    $_SESSION['alert-danger'] = "Manque un numéro de plateforme !";
    header('Location: index.php');
    exit;
}
$plateforme = $_GET['plateforme'];
checkPlateforme("facturation", $plateforme);

// Check if first facturation, if one is running, which one is the last one
$dir = DATA.$plateforme;
$first = true;
$current = State::currentState($dir);
$state = new State($dir);
if(file_exists($dir)) {
    $first = false;
    if(empty($current)) {
        if(empty($state->getLast())) {
            $first = true;
        }
    }
}
if($first) {
    $tbTarifs = firstNewTarifs($dir);
    if(count($tbTarifs) > 0) {
        $dateTarifs = $tbTarifs[0]."/".$tbTarifs[1];
    }
}
$plateformes = new Plateforme();
$name = $plateformes->getName($plateforme);
$messages = new Message();
$m0 = "";

/**
 * Gets tarifs for a first new facturation, for a given plateforme
 *
 * @param string $plateforme main directory
 * @return array
 */
function firstNewTarifs(string $dir): array
{
    $res = [];
    foreach(globReverse($dir) as $dirYear) {
        foreach(globReverse($dirYear) as $dirMonth) {
            if(file_exists($dirMonth."/".ParamZip::NAME)){
                $year = basename($dirYear);
                $month = basename($dirMonth);
                $res = [$month, $year];
            }
        }
    }
    return $res;
}

/**
 * Customized tile to upload prepa
 *
 * @param string $title tile title
 * @param string $id upload input id
 * @param string $desactived if tile is desactived, when a process is running
 * @return string
 */
function uploader(string $title, string $id, string $desactived): string
{
    $html = '<input id="'.$id.'" type="file" name="'.$id.'" class="zip-file lockable" accept=".zip">
            <label class="tile tight-tile '.$desactived.'" for="'.$id.'">
                '.$title.'
            </label>';
    return $html;
}

include("includes/lock.inc");

?>


<!DOCTYPE html>
<html lang="fr">
    <head>
        <?php include("includes/header.inc");?>
    </head>

    <body>
        <div class="container-fluid">
            <div id="head">
                <div id="div-logo">
                    <a href="index.php"><img src="icons/epfl-logo.png" alt="Logo EPFL" id="logo-epfl"/></a>
                </div>
                <div id="div-path">
                    <p><a href="index.php">Accueil</a> > Facturation <?= $name ?></p>
                    <p><a href="logout.php">Logout</a></p>
                </div>
            </div>
            <div class="title <?php if(ENV_MODE != "PROD") echo strtolower(ENV_MODE); ?>">
                <h1 class="text-center p-1"><?= $name ?></h1>
            </div>

            <form action="controller/uploadPrepa.php" method="post" id="form-fact" enctype="multipart/form-data" >
                <div class="text-center">
                    <p>Facturation en cours : <?php echo (!empty($current)) ? $current : "aucune";  ?></p>
                    <p>Dernière facturation : <?php echo (!empty($state->getLast())) ? $state->getLast() : "aucune";  ?></p>
                    <input type="hidden" name="plate" id="plate" value="<?= $plateforme ?>" />
                    <input type="hidden" name="type" id="type" value="SAP">
                    <?php
                    if($first && count($tbTarifs) > 0) {
                        echo '<input type="hidden" name="month" id="month" value="'.$tbTarifs[0].'" />';
                        echo '<input type="hidden" name="year" id="year" value="'.$tbTarifs[1].'">';
                    }
                    ?>
                    <div id="buttons">
                        <div class="but-col">
                            <?php
                                if(!$first) { ?>
                                    <div id="open-historique" class="tile tight-tile">Ouvrir l'historique</div>
                                    <?php
                                    $des = "desactived-tile";
                                    if(empty($current) && empty($disabled) && !Unused::exists($dir."/".$state->getLastYear()."/".$state->getLastMonth())) {
                                        $des = "";
                                    }
                                    if(!empty($state->getLast())) {
                                        echo uploader("Facturation Pro Forma : ".$state->getNextMonth()."/".$state->getNextYear(), "PROFORMA", $des);
                                    }
                                    if(IS_SUPER && ENV_MODE != "PROD") {
                                        ?>
                                        <div><button type="button" id="destroy" <?= $disabled ?> class="btn but-red lockable">Réinitialisation des tests : tout supprimer</button>
                                        </div>
                                    <?php }
                                }
                                else {
                                    if(count($tbTarifs) > 0) {
                                        $des = "desactived-tile";
                                        if(empty($current) && empty($disabled) && !Unused::exists($dir."/".$state->getLastYear()."/".$state->getLastMonth())) {
                                            $des = "";
                                        }
                                        echo uploader("Facturation Pro Forma : ".$dateTarifs, "FIRST-PF", $des);
                                    }
                                }
                                if(IS_SUPER && ENV_MODE != "PROD") {
                                    $choices = [];
                                    if($first) {
                                        $title = "Charger une période";
                                    }
                                    else {
                                        $title = "Réinitialiser et charger une période";
                                    }
                                    $prod = str_replace("data", "../prod/data", DATA.$plateforme);
                                    foreach(globReverse($prod)  as $dirYear) {
                                        $year = basename($dirYear);
                                        foreach(globReverse($dirYear) as $dirMonth) {
                                            $month = basename($dirMonth);
                                            $choices[$year.$month] = [$year, $month];
                                        }
                                    }?>
                                    <div><button type="button" id="init-period" <?= $disabled ?> data-choices="<?php echo htmlentities(json_encode($choices),ENT_QUOTES); ?>" class="btn but-red lockable"><?= $title ?></button>
                                    </div>
                                    <div id="first"></div>
                                    <div id="last">
                                    </div>
                                    <div id="reinit">
                                    </div>
                                <?php }
                            ?>
                        </div>
                        <div class="but-col">
                            <?php
                                if($first) {
                                    if(count($tbTarifs) > 0) {
                                        echo uploader("Préparer 1ère facturation : ".$dateTarifs, "FIRST", "");
                                    }
                                }
                                else {
                                    $desRef = $desFact = "desactived-tile";
                                    if(empty($current) && empty($disabled)) {
                                        $desRef = "";
                                        if(!Unused::exists($dir."/".$state->getLastYear()."/".$state->getLastMonth())) {
                                            $desFact = "";
                                        }
                                    }
                                    if(!empty($state->getLast())) {
                                    echo uploader("Refaire factures : ".$state->getLastMonth()."/".$state->getLastYear(), "REDO", $desRef);
                                    echo uploader("Facturation nouveau mois : ".$state->getNextMonth()."/".$state->getNextYear(), "MONTH", $desFact);
                                    }
                                }
                            ?>
                        </div>
                        <div class="but-col">
                            <div id="statut-open" class="tile tight-tile">Statuts factures</div>
                        </div>
                    </div>
                    <div id="historique-div" class="center-tile">
                        <div id="close-historique" class="tile tight-tile">Fermer l'historique</div>
                    </div>
                    <div id="statuts-div" class="center-tile">
                        <div id="statut-close" class="tile tight-tile">Fermer les statuts</div>
                    </div>
                </div>

                <?php include("includes/message.inc");

                if(!empty($lockProcess)) {
                    $other = "";
                    if($lockedPlate != $plateforme) {
                        $other = " pour une autre plateforme";
                    }
                    echo'<div class="text-center" >'.$lockedProcessus.' est en cours'.$other.'. Veuillez patientez et rafraîchir la page...</div>';
                }
                if(!empty($lockUser)) {
                    echo'<div class="text-center">'.$dlTxt.'</div>';
                }
                ?>
                <div id="statuts-period"></div>
                <div id="display"></div>
            </form>

            <div id="plate-content">
            <?php
            if(file_exists($dir)) {
            ?>
                <div class="over-fact">
                    <table class="table table-boxed">
                        <?php

                        // Listing of all year/month/version/run for th plateform
                        foreach(globReverse($dir) as $dirYear) {
                            $year = basename($dirYear);
                            foreach(globReverse($dirYear) as $dirMonth) {
                                $month = basename($dirMonth);
                                $dirVersions = globReverse($dirMonth);
                                if(count($dirVersions) > 0) {
                                    echo '<tr>';
                                    echo '<td rowspan="'.count($dirVersions).'">';
                                    if(file_exists($dirMonth."/archive.csv")) { ?>
                                        <svg class="icon" aria-hidden="true">
                                            <use xlink:href="#star"></use>
                                        </svg>
                                    <?php }
                                    echo $month.' '.$year;
                                    if(Lock::exists($dirMonth, 'month')) { ?>
                                        <svg class="icon" aria-hidden="true">
                                            <use xlink:href="#lock"></use>
                                        </svg>
                                    <?php
                                    }
                                    else {
                                        if(Tarifs::v0_exists($dirMonth)) {
                                            if(empty($m0)) {
                                                $m0 = $month."/".$year;
                                                $status = Tarifs::status($dirMonth);
                                                if(in_array($status, [3, 5, 7])) {
                                                    echo Tarifs::warningButton($messages->getMessage('msg7'));
                                                };
                                            }
                                        }
                                    }
                                    echo '</td>';
                                    $line = 0;
                                    foreach($dirVersions as $dirVersion) {
                                        $version = basename($dirVersion);
                                        if($line > 0){
                                            echo '<tr>';
                                        }
                                        echo '<td>'.$version;
                                        if(Lock::exists($dirVersion, 'version')) { ?>
                                            <svg class="icon" aria-hidden="true">
                                                <use xlink:href="#lock"></use>
                                            </svg>
                                        <?php }
                                        echo '</td><td>';
                                        foreach(globReverse($dirVersion) as $dirRun) {
                                            $run = basename($dirRun);
                                            if($run != $lockedRun || $lockedProcessus != "Une préfacturation") {
                                                $value = 'year='.$year.'&month='.$month.'&version='.$version.'&run='.$run;
                                                $label = Label::load($dirRun);
                                                if(empty($label)) {
                                                    $label = $run;
                                                }
                                                $sap = new Sap($dirRun);
                                                $lockRun = Lock::load($dirRun, "run");
                                                echo ' <button type="button" value="'.$value.'" class="open-run btn '.Sap::color($sap->status(), is_null($lockRun) ? "" : $lockRun).'"> '.$label;
                                                if(!is_null($lockRun)) { ?>
                                                    <svg class="icon" aria-hidden="true">
                                                        <use xlink:href="#lock"></use>
                                                    </svg>
                                                <?php }
                                                echo '</button>';
                                            }
                                        }
                                        echo '</td>';

                                        if($line > 0){
                                            echo '</tr>';
                                        }
                                        $line++;
                                    }
                                    echo '</tr>';
                                }
                            }
                        }
                    ?></table></div><?php
            }
            ?>
            </div>
        </div>
        <?php include("includes/footer.inc");?>
        <script src="js/facturation.js" type="module"></script>

	</body>
</html>
