<?php
/**
 * PANEL-OS 1.0.2 — Guardia de sesión para páginas web
 */

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

/* timeout de sesión */
$__timeout = $PANEL_CONFIG['session_lifetime'] ?? 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $__timeout)) {
    session_unset();
    session_destroy();
    header("Location: login.php?expired=1");
    exit;
}
$_SESSION['last_activity'] = time();

/* CSRF disponible para el frontend */
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$ADMIN_ID = (int)$_SESSION['admin_id'];
$ROLE     = $_SESSION['role'] ?? 'admin';
