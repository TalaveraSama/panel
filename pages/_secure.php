<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* 🔒 HEADERS SEGURIDAD */
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

/* 🔒 LOGIN */
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(["error"=>"No autorizado"]);
    exit;
}

/* 🔒 SESSION TIMEOUT (30 min) */
if(isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)){
    session_destroy();
    echo json_encode(["error"=>"Sesión expirada"]);
    exit;
}
$_SESSION['last_activity'] = time();

/* 🔒 CSRF */
if(empty($_SESSION['csrf'])){
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* 🔒 SOLO AJAX */
if (
    !isset($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest'
) {
    http_response_code(403);
    echo json_encode(["error"=>"Acceso inválido"]);
    exit;
}

/* 🔒 VALIDAR CSRF */
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $csrf = $_POST['csrf'] ?? '';
    if(!$csrf || $csrf !== $_SESSION['csrf']){
        http_response_code(403);
        echo json_encode(["error"=>"CSRF detectado"]);
        exit;
    }
}