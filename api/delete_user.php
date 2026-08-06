<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

$id = intval($_POST['id']);

if($ROLE == 'reseller'){
    $stmt = $db->prepare("DELETE FROM users WHERE id=? AND owner_id=?");
    $stmt->bind_param("ii",$id,$ADMIN_ID);
}else{
    $stmt = $db->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i",$id);
}

$stmt->execute();

/* REBUILD */
include __DIR__ . "/_helpers.php";
safeRebuild($db);

echo json_encode(["ok"=>true]);