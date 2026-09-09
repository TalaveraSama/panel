<?php
/**
 * PANEL-OS 1.0.2 — Guardia para fragmentos SPA (pages/)
 */

require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* 🔒 HEADERS SEGURIDAD */
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");

/* 🔒 LOGIN */
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    exit("No autorizado");
}

/* 🔒 SESSION TIMEOUT */
$__timeout = $PANEL_CONFIG['session_lifetime'] ?? 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $__timeout)) {
    session_unset();
    session_destroy();
    http_response_code(401);
    exit("Sesión expirada");
}
$_SESSION['last_activity'] = time();

/* 🔒 CSRF */
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* 🔒 SOLO AJAX (fragmentos, no páginas directas) */
if (
    !isset($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest'
) {
    http_response_code(403);
    exit("Acceso inválido");
}

$ADMIN_ID = (int)$_SESSION['admin_id'];
$ROLE     = $_SESSION['role'] ?? 'admin';
