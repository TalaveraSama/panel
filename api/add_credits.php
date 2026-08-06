<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

$id = intval($_POST['id']);
$c  = intval($_POST['credits']);

$stmt = $db->prepare("UPDATE admins SET credits = credits + ? WHERE id=?");
$stmt->bind_param("ii", $c, $id);
$stmt->execute();

echo json_encode(["ok"=>true]);