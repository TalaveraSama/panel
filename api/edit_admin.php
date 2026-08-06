<?php
include "_secure.php";
include "../config.php";

$id = intval($_POST['id']);
$user = $_POST['username'];
$credits = intval($_POST['credits']);
$pass = $_POST['password'] ?? "";

/* UPDATE BASICO */
$stmt = $db->prepare("UPDATE admins SET username=?, credits=? WHERE id=?");
$stmt->bind_param("sii",$user,$credits,$id);
$stmt->execute();

/* PASSWORD */
if(!empty($pass)){
$hash = password_hash($pass, PASSWORD_DEFAULT);
$db->query("UPDATE admins SET password='$hash' WHERE id=$id");
}

echo json_encode(["ok"=>true]);