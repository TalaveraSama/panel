<?php
/**
 * PANEL-OS 1.0.2 — Desconectar sesión de usuario en OSCam
 * POST user → {ok, msg}
 */

require_once __DIR__ . '/_secure.php';
require_once __DIR__ . '/../includes/oscam_client.php';

$user = trim($_POST['user'] ?? '');

if (!$user || !oscam_valid_username($user)) {
    echo json_encode(["ok" => false, "error" => "Usuario inválido"]);
    exit;
}

/* Reseller: solo puede matar sesiones de SUS usuarios */
if ($ROLE === 'reseller') {
    $stmt = $db->prepare("SELECT id FROM users WHERE user=? AND owner_id=?");
    $stmt->bind_param("si", $user, $ADMIN_ID);
    $stmt->execute();

    if (!$stmt->get_result()->fetch_assoc()) {
        api_deny('No autorizado para este usuario');
    }
}

$res = oscam_kill_user($user);

echo json_encode([
    "ok"   => $res['ok'],
    "user" => $user,
    "msg"  => $res['msg'],
]);
