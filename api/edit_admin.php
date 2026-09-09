<?php
/**
 * PANEL-OS 1.0.2 — Editar administrador (solo admin)
 * POST id, username, credits, [password]
 */

require_once __DIR__ . '/_secure.php';
require_admin();

$id      = intval($_POST['id'] ?? 0);
$user    = trim($_POST['username'] ?? '');
$credits = intval($_POST['credits'] ?? 0);
$pass    = $_POST['password'] ?? '';

if ($id <= 0 || !$user) {
    echo json_encode(["error" => "Datos inválidos"]);
    exit;
}

$stmt = $db->prepare("UPDATE admins SET username=?, credits=? WHERE id=?");
$stmt->bind_param("sii", $user, $credits, $id);

if (!$stmt->execute()) {
    echo json_encode(["error" => "No se pudo actualizar"]);
    exit;
}

/* PASSWORD → bcrypt, siempre con prepared statement */
if (!empty($pass)) {
    if (strlen($pass) < 6) {
        echo json_encode(["error" => "Password mínimo 6 caracteres"]);
        exit;
    }

    $hash  = password_hash($pass, PASSWORD_DEFAULT);
    $stmt2 = $db->prepare("UPDATE admins SET password=? WHERE id=?");
    $stmt2->bind_param("si", $hash, $id);
    $stmt2->execute();
}

echo json_encode(["ok" => true]);
