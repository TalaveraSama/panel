<?php
/**
 * PANEL-OS 1.0.2 — Estado online por usuario (API OSCam)
 * GET → { "usuario": {status, ip, time, channel}, ... }
 *
 * (Se mantiene el nombre de archivo por compatibilidad con el frontend.)
 */

require_once __DIR__ . '/_secure.php';
require_once __DIR__ . '/../includes/oscam_client.php';

$clients = oscam_online_clients();

/* Reseller: solo ve SUS usuarios */
if ($ROLE === 'reseller' && $clients) {
    $stmt = $db->prepare("SELECT user FROM users WHERE owner_id=?");
    $stmt->bind_param("i", $ADMIN_ID);
    $stmt->execute();

    $mine = [];
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) {
        $mine[$row['user']] = true;
    }

    $clients = array_intersect_key($clients, $mine);
}

$out = [];
foreach ($clients as $user => $c) {
    $out[$user] = [
        'status'  => 'online',
        'ip'      => $c['ip'],
        'time'    => $c['time'],
        'channel' => $c['channel'],
    ];
}

echo json_encode($out ?: new stdClass());
