<?php
/**
 * PANEL-OS 2 — Bootstrap
 * Config + sesión endurecida + DB + servicios.
 */

if (defined('PANEL2_BOOT')) return;
define('PANEL2_BOOT', true);

define('PANEL2_NAME', 'PANEL-OS');
define('PANEL2_VERSION', '2.0.0');
define('PANEL2_ROOT', dirname(__DIR__));

/* ------------------------------------------------------------
 * Configuración por defecto + overrides locales/env
 * ---------------------------------------------------------- */
$CFG = [
    /* MySQL local (aaPanel) */
    'db_host' => getenv('PANEL_DB_HOST') ?: 'localhost',
    'db_user' => getenv('PANEL_DB_USER') ?: 'panelos2',
    'db_pass' => getenv('PANEL_DB_PASS') ?: '',
    'db_name' => getenv('PANEL_DB_NAME') ?: 'panelos2',

    /* OSCam remoto (WebIF/XML-API) */
    'oscam_scheme'  => getenv('OSCAM_SCHEME') ?: 'http',
    'oscam_host'    => getenv('OSCAM_HOST')   ?: '127.0.0.1',
    'oscam_port'    => (int)(getenv('OSCAM_PORT') ?: 8888),
    'oscam_user'    => getenv('OSCAM_USER')   ?: '',
    'oscam_pass'    => getenv('OSCAM_PASS')   ?: '',
    'oscam_timeout' => (int)(getenv('OSCAM_TIMEOUT') ?: 8),
    'oscam_userfile'=> getenv('OSCAM_USERFILE') ?: 'oscam.user',

    /* Plantilla de cuentas generadas en oscam.user */
    'account_caid'  => '1802',
    'account_ident' => '1802:000000',
    'account_group' => '1',

    /* Seguridad */
    'session_lifetime'  => 1800,
    'rate_limit'        => 150,
    'login_max_retries' => 5,
];

if (is_file(PANEL2_ROOT . '/config.local.php')) {
    $__l = include PANEL2_ROOT . '/config.local.php';
    if (is_array($__l)) $CFG = array_merge($CFG, $__l);
    unset($__l);
}

/* producción */
error_reporting(0);
ini_set('display_errors', '0');

/* ------------------------------------------------------------
 * Sesión endurecida
 * ---------------------------------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

/* ------------------------------------------------------------
 * MySQL
 * ---------------------------------------------------------- */
mysqli_report(MYSQLI_REPORT_OFF);

function db(): mysqli
{
    static $db = null;
    global $CFG;

    if ($db === null) {
        $db = @new mysqli($CFG['db_host'], $CFG['db_user'], $CFG['db_pass'], $CFG['db_name']);
        if ($db->connect_error) {
            http_response_code(500);
            exit(json_encode(['error' => 'DB no disponible. Revisa config.local.php']));
        }
        $db->set_charset('utf8mb4');
    }
    return $db;
}

/* ------------------------------------------------------------
 * OSCam API
 * ---------------------------------------------------------- */
require_once __DIR__ . '/OscamApi.php';

function oscam(): OscamApi
{
    static $api = null;
    global $CFG;
    if ($api === null) $api = new OscamApi($CFG);
    return $api;
}

/* ------------------------------------------------------------
 * Helpers de auth
 * ---------------------------------------------------------- */
function is_logged(): bool
{
    return isset($_SESSION['uid']);
}

function current_role(): string
{
    return $_SESSION['role'] ?? '';
}

function current_uid(): int
{
    return (int)($_SESSION['uid'] ?? 0);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
