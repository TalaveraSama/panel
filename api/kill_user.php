<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

header('Content-Type: application/json');

$user = $_POST['user'] ?? '';

if (!$user) {
    echo json_encode(["error" => "no user"]);
    exit;
}

/* CONFIG NCAM */
$NCAM_USER = "admin";
$NCAM_PASS = "admin";
$NCAM_PORT = "8181";
$NCAM_HOST = "127.0.0.1";

/* URL REAL DE KILL */
$url = "http://$NCAM_HOST:$NCAM_PORT/killuser?user=$user&user=$NCAM_USER&pwd=$NCAM_PASS";

/* REQUEST */
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

/* RESPUESTA */
if ($http == 200) {
    echo json_encode([
        "ok" => true,
        "user" => $user
    ]);
} else {
    echo json_encode([
        "ok" => false,
        "error" => "No se pudo matar sesión",
        "http" => $http
    ]);
}