<?php
/**
 * PANEL-OS 1.0.2 — Verificador de requisitos para aaPanel
 *
 * Sube este archivo junto al panel y ábrelo en el navegador:
 *     http://tu-dominio/check.php
 *
 * Comprueba PHP, extensiones, configuración, MySQL y la
 * conexión con la API de OSCam.
 *
 * ⚠️ BORRA ESTE ARCHIVO cuando todo esté en verde:
 *     rm check.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

header('Content-Type: text/html; charset=utf-8');

$results = [];

function check(string $name, bool $ok, string $okMsg, string $failMsg): void
{
    global $results;
    $results[] = ['name' => $name, 'ok' => $ok, 'msg' => $ok ? $okMsg : $failMsg];
}

/* ------------------------------------------------------------
 * 1) PHP
 * ---------------------------------------------------------- */
check(
    'Versión de PHP',
    PHP_VERSION_ID >= 70400,
    'PHP ' . PHP_VERSION . ' ✓ (se requiere 7.4+)',
    'PHP ' . PHP_VERSION . ' es muy viejo. En aaPanel: App Store → instala PHP 8.1 o 8.2 y asígnalo al sitio'
);

/* ------------------------------------------------------------
 * 2) Extensiones requeridas
 * ---------------------------------------------------------- */
$extensiones = [
    'mysqli'    => 'Conexión a MySQL',
    'curl'      => 'Comunicación con la API de OSCam',
    'simplexml' => 'Parseo de la XML-API de OSCam',
    'json'      => 'Respuestas de la API del panel',
    'session'   => 'Sesiones de login',
];

foreach ($extensiones as $ext => $uso) {
    check(
        "Extensión: $ext",
        extension_loaded($ext),
        "Instalada ✓ ($uso)",
        "FALTA. En aaPanel: App Store → PHP-x.x → Setting → Install extensions → instala '$ext'"
    );
}

/* ------------------------------------------------------------
 * 3) Archivos del panel
 * ---------------------------------------------------------- */
check(
    'config.local.php',
    is_file(__DIR__ . '/config.local.php'),
    'Existe ✓',
    'NO existe. Copia config.sample.php como config.local.php y edita tus datos (MySQL + OSCam)'
);

check(
    'install.sql eliminado',
    !is_file(__DIR__ . '/install.sql'),
    'Eliminado ✓ (buena práctica tras importar)',
    'Aún está en el sitio. Tras importarlo en phpMyAdmin, bórralo: rm install.sql'
);

/* ------------------------------------------------------------
 * 4) Conexión MySQL + tablas
 * ---------------------------------------------------------- */
$dbOk = false;
$oscamCfg = null;

if (is_file(__DIR__ . '/config.local.php')) {

    $cfg = include __DIR__ . '/config.local.php';

    if (is_array($cfg)) {
        $oscamCfg = $cfg;

        mysqli_report(MYSQLI_REPORT_OFF);
        $db = @new mysqli(
            $cfg['db_host'] ?? 'localhost',
            $cfg['db_user'] ?? '',
            $cfg['db_pass'] ?? '',
            $cfg['db_name'] ?? ''
        );

        if ($db->connect_error) {
            check('Conexión MySQL', false, '', 'Error: ' . $db->connect_error .
                ' — revisa db_user/db_pass/db_name en config.local.php (deben coincidir con la BD creada en aaPanel → Database)');
        } else {
            $dbOk = true;
            check('Conexión MySQL', true, 'Conectado ✓ (' . ($cfg['db_name'] ?? '') . ')', '');

            /* tablas */
            foreach (['admins', 'users'] as $tabla) {
                $r = $db->query("SHOW TABLES LIKE '$tabla'");
                check(
                    "Tabla: $tabla",
                    $r && $r->num_rows > 0,
                    'Existe ✓',
                    "NO existe. Importa install.sql en phpMyAdmin (aaPanel → Database → phpMyAdmin)"
                );
            }

            /* admin inicial */
            if ($db->query("SHOW TABLES LIKE 'admins'")->num_rows > 0) {
                $n = $db->query("SELECT COUNT(*) c FROM admins")->fetch_assoc()['c'] ?? 0;
                check(
                    'Cuenta de administrador',
                    $n > 0,
                    "$n cuenta(s) ✓",
                    'La tabla admins está vacía. Importa install.sql (crea admin / admin123)'
                );
            }
        }
    } else {
        check('config.local.php válido', false, '', 'El archivo no devuelve un array. Usa config.sample.php como plantilla');
    }
}

/* ------------------------------------------------------------
 * 5) Conexión con la API de OSCam
 * ---------------------------------------------------------- */
if ($oscamCfg && extension_loaded('curl')) {

    $url = sprintf(
        '%s://%s:%d/oscamapi.html?part=status',
        $oscamCfg['oscam_scheme'] ?? 'http',
        $oscamCfg['oscam_host'] ?? '127.0.0.1',
        $oscamCfg['oscam_port'] ?? 8888
    );

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);

    if (!empty($oscamCfg['oscam_user'])) {
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
        curl_setopt($ch, CURLOPT_USERPWD, $oscamCfg['oscam_user'] . ':' . ($oscamCfg['oscam_pass'] ?? ''));
    }

    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($body !== false && $code === 200 && strpos($body, '<oscam') !== false) {
        $ver = '';
        if (preg_match('/version="([^"]+)"/', $body, $m)) $ver = ' — ' . $m[1];
        check('API OSCam', true, "Conectado ✓ HTTP 200$ver", '');
    } elseif ($code === 401) {
        check('API OSCam', false, '', 'HTTP 401: credenciales incorrectas. Revisa oscam_user/oscam_pass (= httpuser/httppwd de oscam.conf)');
    } elseif ($code === 403) {
        check('API OSCam', false, '', 'HTTP 403 Forbidden: la IP de ESTE servidor no está en httpallowed de oscam.conf. Añádela: httpallowed = 127.0.0.1,IP.DE.ESTE.SERVER');
    } elseif ($body === false || $code === 0) {
        check('API OSCam', false, '', "No conecta ($err). Verifica: 1) oscam_host/oscam_port en config.local.php, 2) que el firewall del server OSCam permita la IP de este server en el puerto WebIF, 3) que OSCam tenga [webif] activo");
    } else {
        check('API OSCam', false, '', "Respuesta inesperada HTTP $code. ¿El puerto es el httpport del WebIF?");
    }
} else {
    check('API OSCam', false, '', 'No se pudo probar (falta config.local.php o extensión curl)');
}

/* ------------------------------------------------------------
 * 6) Permisos de escritura de sesiones
 * ---------------------------------------------------------- */
$sessPath = session_save_path() ?: sys_get_temp_dir();
check(
    'Sesiones PHP escribibles',
    is_writable($sessPath),
    "OK ✓ ($sessPath)",
    "El directorio de sesiones ($sessPath) no es escribible. En aaPanel revisa el session.save_path del PHP del sitio"
);

/* ------------------------------------------------------------
 * Salida HTML
 * ---------------------------------------------------------- */
$fallos = count(array_filter($results, fn($r) => !$r['ok']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PANEL-OS 1.0.2 — Verificador de requisitos</title>
<style>
body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#0f172a;color:#e2e8f0;margin:0;padding:2rem}
.box{max-width:760px;margin:0 auto;background:#1e293b;border-radius:12px;padding:1.5rem 2rem;box-shadow:0 4px 24px rgba(0,0,0,.4)}
h1{font-size:1.3rem;margin-top:0}
table{width:100%;border-collapse:collapse;margin-top:1rem}
td{padding:.55rem .6rem;border-bottom:1px solid #334155;vertical-align:top}
.ok{color:#4ade80;font-weight:700;white-space:nowrap}
.fail{color:#f87171;font-weight:700;white-space:nowrap}
.msg{color:#cbd5e1;font-size:.9rem}
.summary{margin-top:1.2rem;padding:.8rem 1rem;border-radius:8px;font-weight:600}
.summary.good{background:#14532d;color:#bbf7d0}
.summary.bad{background:#7f1d1d;color:#fecaca}
.warn{margin-top:1rem;font-size:.85rem;color:#fbbf24}
code{background:#0f172a;padding:.1rem .35rem;border-radius:4px}
</style>
</head>
<body>
<div class="box">
<h1>🛡 PANEL-OS 1.0.2 — Verificador de requisitos</h1>

<table>
<?php foreach ($results as $r): ?>
<tr>
<td class="<?= $r['ok'] ? 'ok' : 'fail' ?>"><?= $r['ok'] ? '✅' : '❌' ?> <?= htmlspecialchars($r['name']) ?></td>
<td class="msg"><?= htmlspecialchars($r['msg']) ?></td>
</tr>
<?php endforeach; ?>
</table>

<?php if ($fallos === 0): ?>
<div class="summary good">🎉 Todo listo. Entra al panel: <a href="login.php" style="color:#86efac">login.php</a> (admin / admin123 — cámbiala ya)</div>
<?php else: ?>
<div class="summary bad">⚠️ <?= $fallos ?> problema(s) por resolver. Corrige lo marcado en rojo y recarga esta página.</div>
<?php endif; ?>

<p class="warn">🔒 Cuando todo esté en verde, <b>ELIMINA este archivo</b>: <code>rm check.php</code></p>
</div>
</body>
</html>
