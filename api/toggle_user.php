<?php
/**
 * PANEL-OS 1.0.2 — Activar / Desactivar cuenta OSCam
 * POST id
 */

require_once __DIR__ . '/_secure.php';

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(["error" => "ID inválido"]);
    exit;
}

if ($ROLE === 'reseller') {
    $res = $db->prepare("SELECT status FROM users WHERE id=? AND owner_id=?");
    $res->bind_param("ii", $id, $ADMIN_ID);
} else {
    $res = $db->prepare("SELECT status FROM users WHERE id=?");
    $res->bind_param("i", $id);
}

$res->execute();
$row = $res->get_result()->fetch_assoc();

if (!$row) {
    echo json_encode(["error" => "Usuario no encontrado"]);
    exit;
}

$new = ((int)$row['status'] === 1) ? 0 : 1;

if ($ROLE === 'reseller') {
    $stmt = $db->prepare("UPDATE users SET status=? WHERE id=? AND owner_id=?");
    $stmt->bind_param("iii", $new, $id, $ADMIN_ID);
} else {
    $stmt = $db->prepare("UPDATE users SET status=? WHERE id=?");
    $stmt->bind_param("ii", $new, $id);
}

$stmt->execute();

require_once __DIR__ . '/_helpers.php';
$rebuild = safeRebuild($db);

echo json_encode(["ok" => true, "status" => $new, "rebuild" => $rebuild]);
