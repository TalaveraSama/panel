<?php
/**
 * PANEL-OS 1.0.2 — Listar resellers (solo admin)
 */

require_once __DIR__ . '/_secure.php';
require_admin();

$res = $db->query("SELECT id, username, credits FROM admins WHERE role='reseller' ORDER BY id ASC");

$data = [];
while ($r = $res->fetch_assoc()) {
    $data[] = $r;
}

echo json_encode($data);
