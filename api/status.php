<?php
include "_secure.php";
include '../config/db.php';

$NCAM_API = "http://127.0.0.1:8080/status.html?user=admin&pwd=admin";

$data = @file_get_contents($NCAM_API);

if (!$data) {
    echo json_encode([
        "status" => "error",
        "msg" => "No conecta con NCam"
    ]);
    exit;
}

$online_users = [];

// Parse simple (puedes mejorar luego)
preg_match_all('/user=(.*?)&/', $data, $users);

foreach ($users[1] as $u) {
    $online_users[] = $u;
}

echo json_encode([
    "status" => "ok",
    "online" => $online_users,
    "count" => count($online_users)
]);