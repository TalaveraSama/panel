
<?php
include "_secure.php";

function safeRebuild($db){

    if(!function_exists('runRebuild')){
        include __DIR__ . "/rebuild_core.php";
    }

    return runRebuild($db);
}