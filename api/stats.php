<?php
/**
 * PANEL-OS 1.0.2 — Estadísticas del dashboard
 * GET → {total, active, credits, online, oscam}
 */

require_once __DIR__ . '/_secure.php';
require_once __DIR__ . '/../includes/oscam_client.php';

/* CRÉDITOS */
$stmt = $db->prepare("SELECT credits FROM admins WHERE id=?");
$stmt->bind_param("i", $ADMIN_ID);
$stmt->execute();
$credits = $stmt->get_result()->fetch_assoc()['credits'] ?? 0;

if ($ROLE === 'reseller') {

    $stmt = $db->prepare("SELECT COUNT(*) t FROM users WHERE owner_id=?");
    $stmt->bind_param("i", $ADMIN_ID);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['t'];

    $stmt = $db->prepare("SELECT COUNT(*) t FROM users WHERE owner_id=? AND status=1");
    $stmt->bind_param("i", $ADMIN_ID);
    $stmt->execute();
    $active = $stmt->get_result()->fetch_assoc()['t'];

} else {
    $total  = $db->query("SELECT COUNT(*) t FROM users")->fetch_assoc()['t'];
    $active = $db->query("SELECT COUNT(*) t FROM users WHERE status=1")->fetch_assoc()['t'];
}

/* ONLINE (desde OSCam) */
$clients = oscam_online_clients();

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

echo json_encode([
    "total"   => (int)$total,
    "active"  => (int)$active,
    "credits" => (int)$credits,
    "online"  => count($clients),
    "oscam"   => $clients !== [] || oscam_is_alive() ? "ok" : "down",
]);
