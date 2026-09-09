<?php
/**
 * PANEL-OS 1.0.2 — Crear cuenta OSCam
 * POST username, password, days, [max_conn]
 */

require_once __DIR__ . '/_secure.php';
require_once __DIR__ . '/../includes/oscam_client.php';

$user = trim($_POST['username'] ?? '');
$pass = trim($_POST['password'] ?? '');
$days = max(1, intval($_POST['days'] ?? 30));
$maxc = max(1, intval($_POST['max_conn'] ?? 1));

if (!$user || !$pass) {
    echo json_encode(["error" => "Datos incompletos"]);
    exit;
}

if (!oscam_valid_username($user)) {
    echo json_encode(["error" => "Usuario inválido (solo letras, números, . _ -)"]);
    exit;
}

if (!oscam_valid_password($pass)) {
    echo json_encode(["error" => "Password inválido (sin espacios, = ni corchetes)"]);
    exit;
}

/* duplicado */
$stmt = $db->prepare("SELECT id FROM users WHERE user=?");
$stmt->bind_param("s", $user);
$stmt->execute();
if ($stmt->get_result()->fetch_assoc()) {
    echo json_encode(["error" => "El usuario ya existe"]);
    exit;
}

/* créditos del reseller (descuento atómico, sin carrera) */
if ($ROLE === 'reseller') {
    $stmt = $db->prepare("UPDATE admins SET credits = credits - 1 WHERE id=? AND credits > 0");
    $stmt->bind_param("i", $ADMIN_ID);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        echo json_encode(["error" => "Sin créditos"]);
        exit;
    }
}

$exp = date("Y-m-d", strtotime("+$days days"));

$stmt = $db->prepare("
    INSERT INTO users (user, pass, expdate, max_conn, status, owner_id)
    VALUES (?,?,?,?,1,?)
");
$stmt->bind_param("sssii", $user, $pass, $exp, $maxc, $ADMIN_ID);

if (!$stmt->execute()) {
    /* devolver crédito si falló el insert */
    if ($ROLE === 'reseller') {
        $db->query("UPDATE admins SET credits = credits + 1 WHERE id=" . (int)$ADMIN_ID);
    }
    echo json_encode(["error" => "No se pudo crear el usuario"]);
    exit;
}

require_once __DIR__ . '/_helpers.php';
$rebuild = safeRebuild($db);

echo json_encode(["ok" => true, "rebuild" => $rebuild]);
