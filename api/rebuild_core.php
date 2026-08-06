<?php
include "_secure.php";

if(!isset($db)){
    include "../config.php";
}

function runRebuild($db){

    $res = $db->query("SELECT * FROM users ORDER BY id ASC");

    if(!$res){
        return "DB ERROR: " . $db->error;
    }

    $count = $res->num_rows;

    if($count == 0){
        return "❌ DB VACIA - CANCELADO";
    }

    $content = "# generado por panel\n\n";

    while($u = $res->fetch_assoc()){

        if(empty($u['user']) || empty($u['pass'])){
            continue;
        }

        $disabled = ($u['status']==0) ? "disabled                      = 1\n" : "";

        $content .= "[account]\n";
        $content .= $disabled;
        $content .= "user                          = {$u['user']}\n";
        $content .= "pwd                           = {$u['pass']}\n";
        $content .= "caid                          = 1802\n";
        $content .= "expdate                       = {$u['expdate']}\n";
        $content .= "group                         = 1\n";
        $content .= "ident                         = 1802:000000\n";
        $content .= "max_connections               = {$u['max_conn']}\n";
        $content .= "cacheex                       = 0\n";
        $content .= "cacheex_allow_request         = 1\n\n";
    }

    if(strlen($content) < 50){
        return "❌ ERROR: CONTENIDO VACÍO";
    }

    $file = "/mnt/datadocker/master70reseller/ncam/ncam.user";

    copy($file, $file . ".bak");

    if(!file_put_contents($file, $content)){
        return "ERROR ESCRIBIENDO ARCHIVO";
    }

    /* 🔥 REINIT NCAM */
    $ch = curl_init("http://127.0.0.1:8181/userconfig.html?action=reinit");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);

    return "REBUILD OK ($count usuarios)";
}

/* ejecución directa */
if(!debug_backtrace()){
    echo runRebuild($db);
}