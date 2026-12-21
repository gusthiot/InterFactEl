<?php

require_once("assets/Lock.php");
require_once("assets/Scroll.php");
require_once("assets/Plateforme.php");
require_once("assets/ParamZip.php");
require_once("includes/State.php");
require_once("session.inc");

include("includes/lock.inc");

/**
 * Customized tile
 *
 * @param string $class tile specific class
 * @param string $title tile title
 * @param string $icon tile icon
 * @param string $input hidden input value if any
 * @param bool $desactive if tile is active or not
 * @return string
 */
function tile(string $class, string $title, string $icon, string $input="", bool $desactive=false, int $num=0): string
{
    $desactived = "";
    if($desactive) {
        $desactived = 'desactived-tile';
    }
    $draggable = "";
    $dropClass = "";
    if($num>0) {
        $draggable = 'draggable="true"';
    }
    return '<div class="tile '.$desactived.' big-tile '.$class.'" '.$draggable.'>
                '.$input.'
                '.$title.'
                <svg class="icon feather icon-tile" aria-hidden="true">
                    <use xlink:href="#'.$icon.'"></use>
                </svg>
            </div>';
}

/**
 * Customized uploading tile
 *
 * @param string $action uploading form
 * @param string $title tile title
 * @param string $icon tile icon
 * @return string
 */
function uploaderTile(string $action, string $title, string $icon): string
{
    return '<label class="tile big-tile">'.
                $action.'
                <p>'.$title.'</p>
                <svg class="icon feather icon-tile" aria-hidden="true">
                    <use xlink:href="#'.$icon.'"></use>
                </svg>
            </label>';
}

/**
 * Checks if tarifs exists for a given plateforme
 *
 * @param string $plateforme
 * @return boolean
 */
function tarifsExists(string $plateforme): bool
{
    $dir = DATA.$plateforme;
    foreach(globReverse($dir) as $dirYear) {
        foreach(globReverse($dirYear) as $dirMonth) {
            if(file_exists($dirMonth."/".ParamZip::NAME)){
                return true;
            }
            foreach(globReverse($dirMonth) as $dirVersion) {
                foreach(globReverse($dirVersion) as $dirRun) {
                    if(file_exists($dirRun."/OUT")){
                        return true;
                    }
                }
            }
        }
    }
    return false;
}

$plateformes = new Plateforme();
$orders = $gestionnaire->getPlateformes(USER);
asort($orders);

/**
 * Main page
 */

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
                    <p>Accueil</p>
                    <p><a href="logout.php">Logout</a></p>
                </div>
            </div>
            <div class="title <?php if(ENV_MODE != "PROD") echo strtolower(ENV_MODE); ?>">
                <h1 class="text-center p-1">Interface de facturation</h1>
                <h6 class="text-center">Welcome <i><?= USER ?></i></h6>
            </div>
            <div class="scroll-message">
                <?php
                $inter = " &nbsp; - &nbsp; ";
                $msg = "";
                foreach(Csv::extract(DATA.Scroll::NAME) as $line) {
                    if($line[0] > 0) {
                        $msg .= $line[1];
                        $msg .= $inter;
                    }
                }
                if(!empty($msg)) {
                ?>
                <div data-text="<?= $msg ?>"><span><?= $msg ?></span></div>
                <?php
                }
                ?>
            </div>
            <?php include("includes/message.inc");
            if(!empty($lockUser)) { ?>
                <div class="text-center"><?= $dlTxt ?></div>
            <?php }
            ?>
            <div id="supervision-manage">
                <div class="center-tile">
                    <div id="back" class="tile tight-tile">
                        Retour à l'accueil
                    </div>
                </div>
                <?php include('includes/tableurMenus.inc'); ?>
            </div>
            <div id="index-canevas">
            <?php
                if(IS_SUPER) {
                    // Only supervisor can upload/download config files
                ?>

                <div class="index-primary">
                    <h3 id="supervision-title" class="icon-selectable">
                        <svg class="icon feather" aria-hidden="true">
                            <use id="supervision-icon" xlink:href="#minus"></use>
                        </svg>
                        Supervision
                    </h3>
                    <div id="supervision-bloc">
                        <div class="index-secondary">
                            <h5>Configuration</h5>
                            <div class="tiles">
                                <?php
                                    echo tile("download-config", "<p>Sauvegarder les <br /> fichiers CONFIG </p>", "download-cloud");
                                    $action = '<form action="controller/uploadConfig.php" method="post" id="form-config" enctype="multipart/form-data" >
                                                <input type="file" name="zip_file" id="zip-config" accept=".zip">
                                            </form>';
                                    echo uploaderTile($action, "Charger les <br /> fichiers CONFIG ", "upload-cloud");
                                ?>
                            </div>
                        </div>
                        <div class="index-secondary">
                            <h5>Administration</h5>
                            <div class="tiles">
                                <?php
                                    echo tile("manage-files", "<p>Gestion des <br /> droits </p>", "edit");
                                    echo tile('manage-message" data-toggle="modal" data-target="#scroll-modal', "<p>Gestion du <br />bandeau défilant</p>", "message-square");
                                    echo tile('manage-lock" data-toggle="modal" data-target="#lock-modal', "<p>Verrouiller <br />mois de facturation</p>", "lock");
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="scroll-modal" tabindex="-1" role="dialog" aria-labelledby="scroll-modal-title" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered" id="scroll-modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="scroll-modal-title">Gestion des messages défilants</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                            </div>
                            <div class="modal-body">
                            <?php
                                $i = 0;
                                $lines = Csv::extract(DATA.Scroll::NAME);
                                if(count($lines) > 0) {
                                    echo "<table>";
                                    echo '<tr><th class="th-modal">Afficher</th><th class="th-modal"></th class="th-modal"><th>Supprimer</th>';
                                    foreach($lines as $line) {
                                        echo "<tr>";
                                        echo '<td class="td-modal"><input type="checkbox" id="dis-'.$i.'" ';
                                        if($line[0] > 0) {
                                            echo 'checked';
                                        }
                                        echo ' ></td><td class="td-modal input-modal"><input type="text" maxlength="200" id="msg-'.$i.'" value="'.$line[1].'" /></td>';
                                        echo '<td class="td-modal"><input type="checkbox" id="del-'.$i.'"></td>';
                                        echo "</tr>";
                                        $i++;
                                    }
                                    echo "</table>";
                                }
                            ?>
                                <table>
                                    <tr>
                                        <td class="td-modal td-new">Ajouter un nouveau message : </td>
                                        <td class="td-modal input-modal">
                                            <input type="text" maxlength="200" id="msg-new"  placeholder="maximum 200 caractères" />
                                        </td>
                                    </tr>
                                </table>
                                <input type="hidden" id="msg-num" value="<?= $i ?>"/>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                                <button type="button" class="btn btn-primary" id="modal-save">Enregistrer</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="lock-modal" tabindex="-1" role="dialog" aria-labelledby="lock-modal-title" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered" id="lock-modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="lock-modal-title">Verrouiller mois de facturation</h5>
                                    <button type="button" class="lock-close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                            </div>
                            <div class="modal-body">
                                <table id="lock-table" class="table">
                                    <tr><th>Plateforme</th><th>Mois de facturation</th><th>Version</th><th>Sélection</th></tr>
                                    <?php
                                        foreach($plateformes->getContent() as $line) {
                                            $state = new State(DATA.$line[0]);
                                            echo "<tr><td>".$line[1]."</td>";
                                            if(!empty($state->getLast())) {
                                                $month = $state->getLastMonth();
                                                $year = $state->getLastYear();
                                                $version = $state->getLastVersion();
                                                echo '</td><td>'.$month.' '.$year;
                                                $dirMonth = DATA.$line[0]."/".$year."/".$month;
                                                $lockable = "";
                                                if(Lock::exists($dirMonth, 'month')) { ?>
                                                    <svg class="icon" aria-hidden="true">
                                                        <use xlink:href="#lock"></use>
                                                    </svg>
                                                <?php
                                                    $lockable = 'disabled="disabled"';
                                                }
                                                echo "</td><td>".$version;
                                                if(Lock::exists($dirMonth."/".$version, 'version')) { ?>
                                                    <svg class="icon" aria-hidden="true">
                                                        <use xlink:href="#lock"></use>
                                                    </svg>
                                                <?php }
                                                else {
                                                    $lockable = 'disabled="disabled"';
                                                }
                                                echo '</td><td><input data-month="'.$month.'" data-year="'.$year.'" data-version="'.$version.'" type="checkbox" '.$lockable.' id="cb-'.$line[0].'"></td></tr>';
                                            }
                                            else {
                                                echo "<td>aucune</td><td></td><td></td></tr>";
                                            }
                                        }
                                    ?>
                                </table>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary lock-close" data-dismiss="modal">Fermer</button>
                                <button type="button" class="btn btn-primary" id="lock-apply">Verrouiller</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                }
                if(DATA_GEST) {
                    ?>
                    <div class="index-primary">
                        <h3 id="gestion-title" class="icon-selectable">
                            <svg class="icon feather" aria-hidden="true">
                                <use id="gestion-icon" xlink:href="#minus"></use>
                            </svg>
                            Gestion
                        </h3>
                        <div id="gestion-bloc">
                        <?php
                        if(!empty(DATA_GEST['facturation'])) {
                            ?>
                            <div class="index-secondary">
                                <h5>Facturation</h5>
                                <div class="tiles">
                                <?php
                                foreach($orders as $plateforme => $order) {
                                    $desactive = true;
                                    $state = new State(DATA.$plateforme);
                                    if(in_array($plateforme, DATA_GEST['facturation']) && (!empty($state->getLast()) || tarifsExists($plateforme))) {
                                        $desactive = false;
                                    }
                                    $name = $plateformes->getName($plateforme);
                                    $title = '<p class="num-tile">'.$plateforme.'</p><p class="nom-tile">'.$name.'</p>';
                                    $input = '<input type="hidden" id="plate-fact" value="'.$plateforme.'" />';
                                    echo tile("facturation", $title, "dollar-sign", $input, $desactive, $order);
                                }
                                ?>
                                </div>
                            </div>
                        <?php
                        }
                        if(!empty(DATA_GEST['tarifs'])) {
                            ?>
                            <div class="index-secondary">
                                <h5>Tarifs</h5>
                                <div class="tiles">
                                <?php
                                foreach($orders as $plateforme => $order) {
                                    $desactive = true;
                                    if(in_array($plateforme, DATA_GEST['tarifs'])) {
                                        $desactive = false;
                                    }
                                    $name = $plateformes->getName($plateforme);
                                    $input = '<input type="hidden" id="plate-tarifs" value="'.$plateforme.'" />';
                                    $title = '<p class="num-tile">'.$plateforme.'</p><p class="nom-tile">'.$name.'</p>';
                                    echo tile("tarifs", $title, "settings", $input, $desactive, $order);
                                }
                                ?>
                                </div>
                            </div>
                        <?php
                        }
                        if(!empty(DATA_GEST['reporting'])) {
                            ?>
                            <div class="index-secondary">
                                <h5>Statistiques</h5>
                                <div class="tiles">
                                <?php
                                foreach($orders as $plateforme => $order) {
                                    $desactive = true;
                                    if(in_array($plateforme, DATA_GEST['reporting'])) {
                                        $desactive = false;
                                    }
                                    $name = $plateformes->getName($plateforme);
                                    $input = '<input type="hidden" id="plate-report" value="'.$plateforme.'" />';
                                    $title = '<p class="num-tile">'.$plateforme.'</p><p class="nom-tile">'.$name.'</p>';
                                    echo tile("reporting", $title, "book", $input, $desactive, $order);
                                }
                                ?>
                                </div>
                            </div>
                        <?php
                        }
                        ?>
                        </div>
                    </div>
                    <?php
                }
                ?>
                <div class="index-primary">
                    <h3 id="tools-title" class="icon-selectable">
                        <svg class="icon feather" aria-hidden="true">
                            <use id="tools-icon" xlink:href="#minus"></use>
                        </svg>
                        Outils
                    </h3>
                    <div id="tools-bloc">
                        <div class="tiles">
                            <?php
                                echo tile("clients-list", "<p>Liste SAP <br /> des clients </p>", "users");
                                $action = '<form action="controller/viewTicket.php" method="post" id="form-view" enctype="multipart/form-data" >
                                            <input type="file" name="zip_file" id="zip-view" accept=".zip">
                                        </form>';
                                echo uploaderTile($action, "Visionner Tickets", "eye");
                                $action = '<form action="controller/uploadPrepa.php" method="post" id="form-simu" enctype="multipart/form-data" >
                                            <input type="hidden" name="type" id="type" value="SIMU">
                                            <input id="SIMU" type="file" name="SIMU" '. $disabled.' class="zip-simu lockable" accept=".zip">
                                        </form>';
                                echo uploaderTile($action, "Simulation", "activity");
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-center">
                <div id="clients-div" class="center-tile">
                    <div id="clients-close" class="tile tight-tile">Fermer la liste SAP des clients</div>
                </div>
                <div id="clients-content"></div>
                <div class="modal fade" id="client-modal" tabindex="-1" role="dialog" aria-labelledby="client-modal-title" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered" id="client-modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="client-modal-title">Données SAP client</h5>
                                    <button type="button" class="client-modal-close" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                            </div>
                            <div class="modal-body" id="client-modal-body">
                                Client
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn" id="client-modal-close">Fermer</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include('includes/tableurModals.inc'); ?>
        </div>
        <?php include("includes/footer.inc");?>
        <script src="js/index.js" type="module"></script>
        <?php include('includes/tableurScripts.inc'); ?>
	</body>
</html>
