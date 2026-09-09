<?php
/**
 * PANEL-OS 1.0.2 — Eliminar administrador (solo admin)
 * POST id — no permite auto-eliminarse ni borrar el último admin
 */

require_once __DIR__ . '/_secure.php';
require_admin();

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(["error" => "ID inválido"]);
    exit;
}

if ($id === $ADMIN_ID) {
    echo json_encode(["error" => "No puedes eliminar tu propia cuenta"]);
    exit;
}

/* proteger el último admin */
$count = $db->query("SELECT COUNT(*) t FROM admins WHERE role='admin'")->fetch_assoc()['t'];

$stmt = $db->prepare("SELECT role FROM admins WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$target = $stmt->get_result()->fetch_assoc();

if (!$target) {
    echo json_encode(["error" => "No existe"]);
    exit;
}

if ($target['role'] === 'admin' && (int)$count <= 1) {
    echo json_encode(["error" => "No puedes eliminar el último admin"]);
    exit;
}

$stmt = $db->prepare("DELETE FROM admins WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();

echo json_encode(["ok" => true]);
