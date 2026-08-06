<?php
include "_secure.php";
include "../config.php";
include "../auth.php";

header('Content-Type: application/json');

$page  = intval($_GET['page'] ?? 1);
$limit = intval($_GET['limit'] ?? 10);
$search = trim($_GET['search'] ?? '');

$offset = ($page - 1) * $limit;

$where = "";
$params = [];
$types = "";

/* RESELLER */
if($ROLE == 'reseller'){
    $where = "WHERE owner_id=?";
    $params[] = $ADMIN_ID;
    $types .= "i";
}

/* BUSCADOR */
if($search){
    $where .= ($where ? " AND " : "WHERE ") . "user LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

/* TOTAL */
$stmt = $db->prepare("SELECT COUNT(*) as total FROM users $where");
if($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];

/* DATA */
$query = "SELECT * FROM users $where ORDER BY id DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $db->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();

$res = $stmt->get_result();

$data = [];
while($row = $res->fetch_assoc()){
    $data[] = $row;
}

echo json_encode([
    "data"=>$data,
    "total"=>$total
]);