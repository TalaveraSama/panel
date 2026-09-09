<?php
/**
 * PANEL-OS 1.0.2 — Estado del servidor OSCam
 * GET → {status, online, count, version}
 */

require_once __DIR__ . '/_secure.php';
require_once __DIR__ . '/../includes/oscam_client.php';

$r = oscam_request('/oscamapi.html?part=status');

if (!$r['ok']) {
    echo json_encode([
        'status' => 'error',
        'msg'    => 'No conecta con OSCam (HTTP ' . $r['code'] . ')',
    ]);
    exit;
}

$version = '';
libxml_use_internal_errors(true);
$xml = simplexml_load_string($r['body']);
if ($xml) {
    $version = (string)($xml['version'] ?? '');
}

$clients = oscam_online_clients();

echo json_encode([
    'status'  => 'ok',
    'online'  => array_keys($clients),
    'count'   => count($clients),
    'version' => $version,
]);
