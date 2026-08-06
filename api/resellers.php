<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

$res = $db->query("SELECT id, username, credits FROM admins WHERE role='reseller'");

$data=[];

while($r=$res->fetch_assoc()){
$data[]=$r;
}

echo json_encode($data);