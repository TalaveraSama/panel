<?php
/**
 * ============================================================
 *  PANEL-OS 1.0.2 — Configuración principal
 * ============================================================
 *  Administrador web de OSCam pensado para NO exponer OSCam:
 *  el panel (alojado en aaPanel) habla con la API de OSCam
 *  (WebIF / XML-API) que puede estar en OTRO servidor.
 *
 *  ⚠️ NO edites credenciales aquí: crea un archivo
 *  `config.local.php` (ignorado por git) copiando
 *  `config.sample.php` y define ahí tus datos reales.
 * ============================================================
 */

if (defined('PANEL_BOOTSTRAPPED')) {
    return;
}
define('PANEL_BOOTSTRAPPED', true);

define('PANEL_NAME',    'PANEL-OS');
define('PANEL_VERSION', '1.0.2');

/* ------------------------------------------------------------
 * Configuración por defecto (sobre-escribible por entorno
 * o por config.local.php)
 * ---------------------------------------------------------- */
$PANEL_CONFIG = [

    /* --- MySQL (local, en el mismo aaPanel) --- */
    'db_host' => getenv('PANEL_DB_HOST') ?: 'localhost',
    'db_user' => getenv('PANEL_DB_USER') ?: 'panelos',
    'db_pass' => getenv('PANEL_DB_PASS') ?: '',
    'db_name' => getenv('PANEL_DB_NAME') ?: 'panelos',

    /* --- OSCam remoto (WebIF / XML-API) --- */
    'oscam_scheme'  => getenv('OSCAM_SCHEME') ?: 'http',
    'oscam_host'    => getenv('OSCAM_HOST')   ?: '127.0.0.1',
    'oscam_port'    => (int)(getenv('OSCAM_PORT') ?: 8888),
    'oscam_user'    => getenv('OSCAM_USER')   ?: '',
    'oscam_pass'    => getenv('OSCAM_PASS')   ?: '',
    'oscam_timeout' => (int)(getenv('OSCAM_TIMEOUT') ?: 8),

    /* Archivo de cuentas que el panel administra vía API */
    'oscam_userfile' => getenv('OSCAM_USERFILE') ?: 'oscam.user',

    /*
     * Modo de escritura del archivo de usuarios:
     *  - remote : sube oscam.user por la API WebIF de OSCam
     *             (recomendado — OSCam en otro servidor)
     *  - local  : escribe el archivo en una ruta local
     *             (solo si OSCam corre en ESTE servidor)
     */
    'oscam_mode'           => getenv('OSCAM_MODE') ?: 'remote',
    'oscam_local_userfile' => getenv('OSCAM_LOCAL_USERFILE') ?: '/etc/oscam/oscam.user',

    /* --- Plantilla de cuentas generadas --- */
    'account_caid'  => '1802',
    'account_ident' => '1802:000000',
    'account_group' => '1',

    /* --- Seguridad del panel --- */
    'session_lifetime'  => 1800,   // 30 min
    'rate_limit'        => 120,    // peticiones API / 60s / sesión
    'login_max_retries' => 5,
];

/* Overrides locales (no versionados) */
if (is_file(__DIR__ . '/config.local.php')) {
    $__local = include __DIR__ . '/config.local.php';
    if (is_array($__local)) {
        $PANEL_CONFIG = array_merge($PANEL_CONFIG, $__local);
    }
    unset($__local);
}

/* ------------------------------------------------------------
 * Producción: ocultar errores al cliente
 * ---------------------------------------------------------- */
error_reporting(0);
ini_set('display_errors', '0');

/* ------------------------------------------------------------
 * Sesión endurecida (cookies HttpOnly + SameSite)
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
}

/* ------------------------------------------------------------
 * Conexión MySQL
 * ---------------------------------------------------------- */
mysqli_report(MYSQLI_REPORT_OFF);

$db = @new mysqli(
    $PANEL_CONFIG['db_host'],
    $PANEL_CONFIG['db_user'],
    $PANEL_CONFIG['db_pass'],
    $PANEL_CONFIG['db_name']
);

if ($db->connect_error) {
    http_response_code(500);
    die("Error de base de datos. Revisa config.local.php");
}

$db->set_charset("utf8mb4");
