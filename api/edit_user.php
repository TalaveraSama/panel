<?php
/**
 * PANEL-OS 1.0.2 — Editar cuenta OSCam
 * POST id, user, [password], [days], [max_conn]
 */

require_once __DIR__ . '/_secure.php';
require_once __DIR__ . '/../includes/oscam_client.php';

$id       = intval($_POST['id'] ?? 0);
$user     = trim($_POST['user'] ?? '');
$password = trim($_POST['password'] ?? '');
$days     = intval($_POST['days'] ?? 0);
$max      = max(1, intval($_POST['max_conn'] ?? 1));

if ($id <= 0 || !$user) {
    echo json_encode(["error" => "Datos inválidos"]);
    exit;
}

if (!oscam_valid_username($user)) {
    echo json_encode(["error" => "Usuario inválido"]);
    exit;
}

if ($password !== '' && !oscam_valid_password($password)) {
    echo json_encode(["error" => "Password inválido"]);
    exit;
}

/* BASE QUERY */
$sql = "UPDATE users SET user=?, max_conn=?";
$params = [$user, $max];
$types  = "si";

if ($days > 0) {
    $sql .= ", expdate = DATE_ADD(CURDATE(), INTERVAL ? DAY)";
    $params[] = $days;
    $types   .= "i";
}

if ($password !== '') {
    $sql .= ", pass=?";
    $params[] = $password;
    $types   .= "s";
}

if ($ROLE === 'reseller') {
    $sql .= " WHERE id=? AND owner_id=?";
    $params[] = $id;
    $params[] = $ADMIN_ID;
    $types   .= "ii";
} else {
    $sql .= " WHERE id=?";
    $params[] = $id;
    $types   .= "i";
}

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);

if (!$stmt->execute()) {
    echo json_encode(["error" => "No se pudo actualizar (¿usuario duplicado?)"]);
    exit;
}

require_once __DIR__ . '/_helpers.php';
$rebuild = safeRebuild($db);

echo json_encode(["ok" => true, "rebuild" => $rebuild]);
