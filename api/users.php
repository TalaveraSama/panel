<?php
/**
 * PANEL-OS 1.0.2 — Listar cuentas OSCam (paginado + buscador)
 * GET page, limit, search → {data, total}
 */

require_once __DIR__ . '/_secure.php';

$page   = max(1, intval($_GET['page'] ?? 1));
$limit  = intval($_GET['limit'] ?? 10);
$search = trim($_GET['search'] ?? '');

if (!in_array($limit, [10, 20, 50, 100], true)) {
    $limit = 10;
}

$offset = ($page - 1) * $limit;

$where  = "";
$params = [];
$types  = "";

/* RESELLER */
if ($ROLE === 'reseller') {
    $where = "WHERE owner_id=?";
    $params[] = $ADMIN_ID;
    $types   .= "i";
}

/* BUSCADOR */
if ($search !== '') {
    $where .= ($where ? " AND " : "WHERE ") . "user LIKE ?";
    $params[] = "%$search%";
    $types   .= "s";
}

/* TOTAL */
$stmt = $db->prepare("SELECT COUNT(*) total FROM users $where");
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];

/* DATA (sin exponer pass en el listado) */
$query = "SELECT id, user, expdate, max_conn, status, owner_id
          FROM users $where ORDER BY id DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types   .= "ii";

$stmt = $db->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();

$res  = $stmt->get_result();
$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "data"  => $data,
    "total" => (int)$total,
]);
