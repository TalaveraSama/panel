<?php
/**
 * PANEL-OS 2 — Verificador de requisitos
 * Ábrelo en el navegador: http://tu-dominio/check.php
 * ⚠️ BÓRRALO cuando todo esté en verde: rm check.php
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

/* PHP */
check('Versión de PHP', PHP_VERSION_ID >= 70400,
    'PHP ' . PHP_VERSION . ' ✓ (se requiere 7.4+)',
    'PHP ' . PHP_VERSION . ' es muy viejo. aaPanel → App Store → PHP 8.1/8.2');

/* Extensiones */
foreach (['mysqli' => 'MySQL', 'curl' => 'API OSCam', 'simplexml' => 'XML-API', 'json' => 'API JSON', 'session' => 'Login'] as $ext => $uso) {
    check("Extensión: $ext", extension_loaded($ext),
        "Instalada ✓ ($uso)",
        "FALTA. aaPanel → App Store → PHP → Setting → Install extensions → '$ext'");
}

/* Config */
check('config.local.php', is_file(__DIR__ . '/config.local.php'),
    'Existe ✓',
    'NO existe. Copia config.sample.php como config.local.php y edítalo');

check('install.sql eliminado', !is_file(__DIR__ . '/install.sql'),
    'Eliminado ✓',
    'Tras importarlo en phpMyAdmin, bórralo: rm install.sql');

/* MySQL + tablas */
$cfg = null;
if (is_file(__DIR__ . '/config.local.php')) {
    $cfg = include __DIR__ . '/config.local.php';

    if (is_array($cfg)) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $db = @new mysqli($cfg['db_host'] ?? 'localhost', $cfg['db_user'] ?? '', $cfg['db_pass'] ?? '', $cfg['db_name'] ?? '');

        if ($db->connect_error) {
            check('Conexión MySQL', false, '', 'Error: ' . $db->connect_error . ' — revisa db_* en config.local.php');
        } else {
            check('Conexión MySQL', true, 'Conectado ✓ (' . ($cfg['db_name'] ?? '') . ')', '');
            foreach (['operators', 'accounts'] as $t) {
                $r = $db->query("SHOW TABLES LIKE '$t'");
                check("Tabla: $t", $r && $r->num_rows > 0, 'Existe ✓', 'NO existe. Importa install.sql en phpMyAdmin');
            }
        }
    } else {
        check('config.local.php válido', false, '', 'No devuelve un array. Usa config.sample.php como plantilla');
    }
}

/* API OSCam */
if (is_array($cfg) && extension_loaded('curl')) {
    $url = sprintf('%s://%s:%d/oscamapi.html?part=status',
        $cfg['oscam_scheme'] ?? 'http', $cfg['oscam_host'] ?? '127.0.0.1', $cfg['oscam_port'] ?? 8888);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
    ]);
    if (!empty($cfg['oscam_user'])) {
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
        curl_setopt($ch, CURLOPT_USERPWD, $cfg['oscam_user'] . ':' . ($cfg['oscam_pass'] ?? ''));
    }
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($body !== false && $code === 200 && strpos($body, '<oscam') !== false) {
        $ver = preg_match('/version="([^"]+)"/', $body, $m) ? ' — ' . $m[1] : '';
        check('API OSCam', true, "Conectado ✓ HTTP 200$ver", '');
    } elseif ($code === 401) {
        check('API OSCam', false, '', 'HTTP 401: oscam_user/oscam_pass no coinciden con httpuser/httppwd');
    } elseif ($code === 403) {
        check('API OSCam', false, '', 'HTTP 403: añade la IP de ESTE server al httpallowed de oscam.conf');
    } elseif ($body === false || $code === 0) {
        check('API OSCam', false, '', "No conecta ($err). Revisa host/puerto, firewall del server OSCam y que [webif] esté activo");
    } else {
        check('API OSCam', false, '', "HTTP $code inesperado. ¿El puerto es el httpport del WebIF?");
    }
} else {
    check('API OSCam', false, '', 'No se pudo probar (falta config.local.php o curl)');
}

/* Sesiones */
$sp = session_save_path() ?: sys_get_temp_dir();
check('Sesiones PHP escribibles', is_writable($sp), "OK ✓ ($sp)", "No escribible: $sp");

$fallos = count(array_filter($results, fn($r) => !$r['ok']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PANEL-OS 2 — Verificador</title>
<style>
body{font-family:system-ui,Arial,sans-serif;background:#0b1120;color:#dbe4f5;margin:0;padding:2rem}
.box{max-width:760px;margin:0 auto;background:#16213b;border-radius:12px;padding:1.5rem 2rem}
h1{font-size:1.3rem;margin-top:0}
table{width:100%;border-collapse:collapse;margin-top:1rem}
td{padding:.55rem .6rem;border-bottom:1px solid #263657;vertical-align:top}
.ok{color:#34d399;font-weight:700;white-space:nowrap}
.fail{color:#f87171;font-weight:700;white-space:nowrap}
.msg{color:#8298bd;font-size:.9rem}
.summary{margin-top:1.2rem;padding:.8rem 1rem;border-radius:8px;font-weight:600}
.good{background:#0c4a2f;color:#a7f3d0}.bad{background:#4c1010;color:#fecaca}
.warn{margin-top:1rem;font-size:.85rem;color:#fbbf24}
code{background:#0b1120;padding:.1rem .35rem;border-radius:4px}
a{color:#4f8cff}
</style>
</head>
<body>
<div class="box">
<h1>🛡 PANEL-OS 2 — Verificador de requisitos</h1>
<table>
<?php foreach ($results as $r): ?>
<tr>
<td class="<?= $r['ok'] ? 'ok' : 'fail' ?>"><?= $r['ok'] ? '✅' : '❌' ?> <?= htmlspecialchars($r['name']) ?></td>
<td class="msg"><?= htmlspecialchars($r['msg']) ?></td>
</tr>
<?php endforeach; ?>
</table>

<?php if ($fallos === 0): ?>
<div class="summary good">🎉 Todo listo. Entra al panel: <a href="index.php">index.php</a> (admin / admin123 — cámbiala ya)</div>
<?php else: ?>
<div class="summary bad">⚠️ <?= $fallos ?> problema(s) por resolver. Corrige lo rojo y recarga.</div>
<?php endif; ?>

<p class="warn">🔒 Cuando todo esté en verde, <b>ELIMINA este archivo</b>: <code>rm check.php</code></p>
</div>
</body>
</html>
