<?php
/**
 * PANEL-OS 1.0.2 — Middleware de seguridad para la API
 * Sesión + CSRF + Rate limit + solo AJAX.
 */

require_once __DIR__ . '/../config.php';   // inicia sesión endurecida + $db + $PANEL_CONFIG

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* 🔒 HEADERS SEGURIDAD */
header('Content-Type: application/json; charset=utf-8');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

function api_deny(string $msg, int $code = 403): void
{
    http_response_code($code);
    echo json_encode(['error' => $msg]);
    exit;
}

/* 🔒 LOGIN */
if (!isset($_SESSION['admin_id'])) {
    api_deny('No autorizado', 401);
}

/* 🔒 SESSION TIMEOUT */
$timeout = $PANEL_CONFIG['session_lifetime'] ?? 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    api_deny('Sesión expirada', 401);
}
$_SESSION['last_activity'] = time();

/* 🔒 SESSION HIJACK PROTECTION (solo User-Agent; la IP puede
 * variar legítimamente detrás de CDN/proxy móvil) */
if (!isset($_SESSION['ua'])) {
    $_SESSION['ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
} elseif ($_SESSION['ua'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
    session_unset();
    session_destroy();
    api_deny('Sesión inválida', 401);
}

/* 🔒 SOLO AJAX */
if (
    !isset($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest'
) {
    api_deny('Acceso inválido');
}

/* 🔒 MÉTODOS PERMITIDOS */
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    api_deny('Método no permitido', 405);
}

/* 🔒 CSRF TOKEN */
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$csrf || !hash_equals($_SESSION['csrf'], $csrf)) {
        api_deny('CSRF inválido');
    }
}

/* 🔒 RATE LIMIT (por sesión, ventana de 60s) */
if (!isset($_SESSION['rate']) || time() - $_SESSION['rate']['time'] > 60) {
    $_SESSION['rate'] = ['count' => 0, 'time' => time()];
}
$_SESSION['rate']['count']++;

if ($_SESSION['rate']['count'] > ($PANEL_CONFIG['rate_limit'] ?? 120)) {
    api_deny('Rate limit', 429);
}

/* Identidad para los endpoints */
$ADMIN_ID = (int)$_SESSION['admin_id'];
$ROLE     = $_SESSION['role'] ?? 'admin';

/** Corta con error si el rol actual no es admin. */
function require_admin(): void
{
    global $ROLE;
    if ($ROLE !== 'admin') {
        api_deny('Solo administradores');
    }
}
