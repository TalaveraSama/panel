<?php
/**
 * PANEL-OS 1.0.2 — Editar reseller (solo admin)
 * POST id, username, credits, [password]
 */

require_once __DIR__ . '/_secure.php';
require_admin();

$id      = intval($_POST['id'] ?? 0);
$user    = trim($_POST['username'] ?? '');
$pass    = trim($_POST['password'] ?? '');
$credits = intval($_POST['credits'] ?? 0);

if ($id <= 0 || !$user) {
    echo json_encode(["error" => "Datos inválidos"]);
    exit;
}

$stmt = $db->prepare("UPDATE admins SET username=?, credits=? WHERE id=? AND role='reseller'");
$stmt->bind_param("sii", $user, $credits, $id);

if (!$stmt->execute()) {
    echo json_encode(["error" => "No se pudo actualizar"]);
    exit;
}

if (!empty($pass)) {
    if (strlen($pass) < 6) {
        echo json_encode(["error" => "Password mínimo 6 caracteres"]);
        exit;
    }

    $hash  = password_hash($pass, PASSWORD_DEFAULT);
    $stmt2 = $db->prepare("UPDATE admins SET password=? WHERE id=? AND role='reseller'");
    $stmt2->bind_param("si", $hash, $id);
    $stmt2->execute();
}

echo json_encode(["ok" => true]);
