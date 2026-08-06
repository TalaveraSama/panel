<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

$res = $db->query("SELECT id, username, role, credits FROM admins");

$data=[];

while($a=$res->fetch_assoc()){
$data[]=$a;
}

echo json_encode($data);