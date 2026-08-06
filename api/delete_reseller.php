<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

$id = intval($_POST['id']);

$stmt = $db->prepare("DELETE FROM users WHERE owner_id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

$stmt2 = $db->prepare("DELETE FROM admins WHERE id=? AND role='reseller'");
$stmt2->bind_param("i",$id);
$stmt2->execute();

echo json_encode(["ok"=>true]);