<?php
include "_secure.php";
include "../config.php";

$id = intval($_POST['id']);

$stmt = $db->prepare("DELETE FROM admins WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();

echo json_encode(["ok"=>true]);