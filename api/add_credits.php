<?php
/**
 * PANEL-OS 1.0.2 — Añadir créditos a un reseller (solo admin)
 * POST id, credits
 */

require_once __DIR__ . '/_secure.php';
require_admin();

$id = intval($_POST['id'] ?? 0);
$c  = intval($_POST['credits'] ?? 0);

if ($id <= 0 || $c === 0) {
    echo json_encode(["error" => "Datos inválidos"]);
    exit;
}

$stmt = $db->prepare("UPDATE admins SET credits = GREATEST(0, credits + ?) WHERE id=?");
$stmt->bind_param("ii", $c, $id);
$stmt->execute();

echo json_encode(["ok" => true]);
