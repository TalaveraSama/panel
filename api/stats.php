<?php
include "_secure.php";
include "../config.php";
include "../auth.php";

header('Content-Type: application/json');

/* CREDITOS */
$res = $db->query("SELECT credits FROM admins WHERE id=$ADMIN_ID");
$credits = $res->fetch_assoc()['credits'] ?? 0;

if($ROLE == 'reseller'){

$stmt = $db->prepare("SELECT COUNT(*) as t FROM users WHERE owner_id=?");
$stmt->bind_param("i", $ADMIN_ID);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['t'];

$stmt = $db->prepare("SELECT COUNT(*) as t FROM users WHERE owner_id=? AND status=1");
$stmt->bind_param("i", $ADMIN_ID);
$stmt->execute();
$active = $stmt->get_result()->fetch_assoc()['t'];

}else{

$total = $db->query("SELECT COUNT(*) as t FROM users")->fetch_assoc()['t'];
$active = $db->query("SELECT COUNT(*) as t FROM users WHERE status=1")->fetch_assoc()['t'];

}

echo json_encode([
"total"=>$total,
"active"=>$active,
"credits"=>$credits
]);