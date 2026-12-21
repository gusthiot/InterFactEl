<?php

require_once("../assets/Lock.php");
require_once("../session.inc");

if(IS_SUPER) {
    if(isset($_POST["postTab"])) {
        foreach($_POST["postTab"] as $post) {
            $dirMonth = DATA.$post["plate"]."/".$post["year"]."/".$post["month"];
            Lock::save($dirMonth, 'month', $post["version"]);
        }
        $_SESSION['alert-success'] = "Verrouillage effectué";
    }
}
