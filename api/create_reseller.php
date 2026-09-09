<?php
/**
 * PANEL-OS 1.0.2 — Crear reseller (solo admin)
 * POST username, password, credits
 */

require_once __DIR__ . '/_secure.php';
require_admin();

$user    = trim($_POST['username'] ?? ($_POST['user'] ?? ''));
$pass    = $_POST['password'] ?? ($_POST['pass'] ?? '');
$credits = intval($_POST['credits'] ?? 0);

if (!$user || !$pass) {
    echo json_encode(["error" => "Datos incompletos"]);
    exit;
}

if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $user)) {
    echo json_encode(["error" => "Usuario inválido"]);
    exit;
}

if (strlen($pass) < 6) {
    echo json_encode(["error" => "Password mínimo 6 caracteres"]);
    exit;
}

$hash = password_hash($pass, PASSWORD_DEFAULT);

$stmt = $db->prepare("INSERT INTO admins (username, password, role, credits) VALUES (?,?,'reseller',?)");
$stmt->bind_param("ssi", $user, $hash, $credits);

if (!$stmt->execute()) {
    echo json_encode(["error" => "No se pudo crear (¿usuario duplicado?)"]);
    exit;
}

echo json_encode(["ok" => true]);
