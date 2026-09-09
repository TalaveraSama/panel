<?php
/**
 * PANEL-OS 1.0.2 — Eliminar reseller y sus usuarios (solo admin)
 * POST id
 */

require_once __DIR__ . '/_secure.php';
require_admin();

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(["error" => "ID inválido"]);
    exit;
}

/* verificar que es reseller antes de borrar en cascada */
$stmt = $db->prepare("SELECT id FROM admins WHERE id=? AND role='reseller'");
$stmt->bind_param("i", $id);
$stmt->execute();

if (!$stmt->get_result()->fetch_assoc()) {
    echo json_encode(["error" => "Reseller no encontrado"]);
    exit;
}

$stmt = $db->prepare("DELETE FROM users WHERE owner_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$deletedUsers = $stmt->affected_rows;

$stmt2 = $db->prepare("DELETE FROM admins WHERE id=? AND role='reseller'");
$stmt2->bind_param("i", $id);
$stmt2->execute();

/* si tenía usuarios, actualizar oscam.user */
if ($deletedUsers > 0) {
    require_once __DIR__ . '/_helpers.php';
    safeRebuild($db);
}

echo json_encode(["ok" => true, "deleted_users" => $deletedUsers]);
