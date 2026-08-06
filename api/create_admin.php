<?php
include "_secure.php";
include "../config.php";

$user = $_POST['username'];
$pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
$credits = intval($_POST['credits']);

$stmt = $db->prepare("
INSERT INTO admins (username,password,role,credits)
VALUES (?,?,'admin',?)
");

$stmt->bind_param("ssi",$user,$pass,$credits);
$stmt->execute();

echo json_encode(["ok"=>true]);