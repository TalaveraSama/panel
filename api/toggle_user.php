<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

$id = intval($_POST['id']);

if($ROLE == 'reseller'){
    $res = $db->prepare("SELECT status FROM users WHERE id=? AND owner_id=?");
    $res->bind_param("ii",$id,$ADMIN_ID);
}else{
    $res = $db->prepare("SELECT status FROM users WHERE id=?");
    $res->bind_param("i",$id);
}

$res->execute();
$row = $res->get_result()->fetch_assoc();

$new = $row['status'] == 1 ? 0 : 1;

if($ROLE == 'reseller'){
    $stmt = $db->prepare("UPDATE users SET status=? WHERE id=? AND owner_id=?");
    $stmt->bind_param("iii",$new,$id,$ADMIN_ID);
}else{
    $stmt = $db->prepare("UPDATE users SET status=? WHERE id=?");
    $stmt->bind_param("ii",$new,$id);
}

$stmt->execute();

/* REBUILD */
include __DIR__ . "/_helpers.php";
safeRebuild($db);

echo json_encode(["ok"=>true]);