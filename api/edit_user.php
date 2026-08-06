<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

$id = intval($_POST['id']);
$user = $_POST['user'] ?? '';
$password = $_POST['password'] ?? '';
$days = intval($_POST['days']);
$max = intval($_POST['max_conn']);

/* 🔥 BASE QUERY */
$sql = "UPDATE users SET user=?, max_conn=?";
$params = [$user, $max];
$types = "si";

/* 🔥 fecha */
if($days > 0){
    $sql .= ", expdate = DATE_ADD(NOW(), INTERVAL ? DAY)";
    $params[] = $days;
    $types .= "i";
}

/* 🔥 password solo si viene */
if(!empty($password)){
    $sql .= ", pass=?";
    $params[] = $password;
    $types .= "s";
}

/* 🔥 where */
if($ROLE == 'reseller'){
    $sql .= " WHERE id=? AND owner_id=?";
    $params[] = $id;
    $params[] = $ADMIN_ID;
    $types .= "ii";
}else{
    $sql .= " WHERE id=?";
    $params[] = $id;
    $types .= "i";
}

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();

/* 🔥 rebuild ncam */
include __DIR__ . "/_helpers.php";
safeRebuild($db);

echo json_encode(["ok"=>true]);