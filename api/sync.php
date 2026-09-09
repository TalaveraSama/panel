<?php
/**
 * PANEL-OS 1.0.2 — Importar oscam.user desde OSCam a la BD
 * (solo admin). Lee el archivo por la API y sincroniza cuentas.
 */

require_once __DIR__ . '/_secure.php';
require_once __DIR__ . '/../includes/oscam_client.php';

require_admin();

$text = oscam_read_userfile();

if ($text === null) {
    echo json_encode(["ok" => false, "error" => "No se pudo leer oscam.user desde la API de OSCam"]);
    exit;
}

$lines    = explode("\n", $text);
$accounts = [];
$current  = null;

foreach ($lines as $line) {
    $line = trim($line);

    if ($line === '[account]') {
        if ($current && !empty($current['user'])) {
            $accounts[] = $current;
        }
        $current = ['status' => 1];
        continue;
    }

    if ($current === null || $line === '' || $line[0] === '#') {
        continue;
    }

    $parts = explode('=', $line, 2);
    if (count($parts) !== 2) continue;

    $key = trim($parts[0]);
    $val = trim($parts[1]);

    switch ($key) {
        case 'user':            $current['user'] = $val; break;
        case 'pwd':             $current['pass'] = $val; break;
        case 'expdate':         $current['expdate'] = $val; break;
        case 'max_connections': $current['max_conn'] = (int)$val; break;
        case 'disabled':        if ($val === '1') $current['status'] = 0; break;
    }
}

if ($current && !empty($current['user'])) {
    $accounts[] = $current;
}

$stmt = $db->prepare("
    INSERT INTO users (user, pass, expdate, max_conn, status, owner_id)
    VALUES (?,?,?,?,?,?)
    ON DUPLICATE KEY UPDATE
        pass     = VALUES(pass),
        expdate  = VALUES(expdate),
        max_conn = VALUES(max_conn),
        status   = VALUES(status)
");

$imported = 0;

foreach ($accounts as $a) {
    if (empty($a['user']) || empty($a['pass'])) continue;

    $exp    = $a['expdate'] ?? null;
    $maxc   = $a['max_conn'] ?? 1;
    $status = $a['status'] ?? 1;

    $stmt->bind_param(
        "sssiii",
        $a['user'],
        $a['pass'],
        $exp,
        $maxc,
        $status,
        $ADMIN_ID
    );

    if ($stmt->execute()) {
        $imported++;
    }
}

echo json_encode([
    "ok"       => true,
    "imported" => $imported,
    "total"    => count($accounts),
]);
