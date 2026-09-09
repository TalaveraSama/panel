<?php
/**
 * PANEL-OS 1.0.2 — Listar administradores (solo admin)
 */

require_once __DIR__ . '/_secure.php';
require_admin();

$res = $db->query("SELECT id, username, role, credits FROM admins ORDER BY id ASC");

$data = [];
while ($a = $res->fetch_assoc()) {
    $data[] = $a;
}

echo json_encode($data);
