<?php
/**
 * PANEL-OS 1.0.2 — Eliminar cuenta OSCam
 * POST id
 */

require_once __DIR__ . '/_secure.php';

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(["error" => "ID inválido"]);
    exit;
}

if ($ROLE === 'reseller') {
    $stmt = $db->prepare("DELETE FROM users WHERE id=? AND owner_id=?");
    $stmt->bind_param("ii", $id, $ADMIN_ID);
} else {
    $stmt = $db->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $id);
}

$stmt->execute();

if ($stmt->affected_rows === 0) {
    echo json_encode(["error" => "Usuario no encontrado"]);
    exit;
}

require_once __DIR__ . '/_helpers.php';
$rebuild = safeRebuild($db);

echo json_encode(["ok" => true, "rebuild" => $rebuild]);
