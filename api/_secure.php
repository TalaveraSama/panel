<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* 🔒 HEADERS SEGURIDAD */
header('Content-Type: application/json; charset=utf-8');
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

/* 🔒 LOGIN */
if (!isset($_SESSION['admin_id'])) {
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

/* 🔒 SESSION HIJACK PROTECTION */
if(!isset($_SESSION['ip'])){
    $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
    $_SESSION['ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
}else{
    if($_SESSION['ip'] !== ($_SERVER['REMOTE_ADDR'] ?? '') ||
       $_SESSION['ua'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')){
        session_destroy();
        echo json_encode(["error"=>"Sesión inválida"]);
        exit;
    }
}

/* 🔒 SOLO AJAX */
if (
    !isset($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest'
) {
    echo json_encode(["error"=>"Acceso inválido"]);
    exit;
}

/* 🔒 MÉTODOS PERMITIDOS */
if($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET'){
    echo json_encode(["error"=>"Método no permitido"]);
    exit;
}

/* 🔒 CSRF TOKEN */
if(empty($_SESSION['csrf'])){
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* validar CSRF solo en POST */
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $csrf = $_POST['csrf'] ?? '';
    if(!$csrf || $csrf !== $_SESSION['csrf']){
        echo json_encode(["error"=>"CSRF inválido"]);
        exit;
    }
}

/* 🔒 RATE LIMIT (por IP + ventana simple) */
$ip = $_SERVER['REMOTE_ADDR'] ?? '0';
$key = "rate_" . $ip;

if(!isset($_SESSION[$key])){
    $_SESSION[$key] = [
        "count" => 0,
        "time"  => time()
    ];
}

/* reset cada 60 segundos */
if(time() - $_SESSION[$key]['time'] > 60){
    $_SESSION[$key] = [
        "count" => 0,
        "time"  => time()
    ];
}

$_SESSION[$key]['count']++;

/* límite */
if($_SESSION[$key]['count'] > 120){
    echo json_encode(["error"=>"Rate limit"]);
    exit;
}