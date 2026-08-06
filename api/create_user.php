<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

header('Content-Type: application/json');

$user = trim($_POST['username'] ?? '');
$pass = trim($_POST['password'] ?? '');
$days = intval($_POST['days'] ?? 30);

if(!$user || !$pass){
    echo json_encode(["error"=>"Datos incompletos"]);
    exit;
}

/* INFO ADMIN */
$stmt = $db->prepare("SELECT role, credits FROM admins WHERE id=?");
$stmt->bind_param("i", $ADMIN_ID);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

if($ROLE == 'reseller'){
    if($admin['credits'] <= 0){
        echo json_encode(["error"=>"Sin créditos"]);
        exit;
    }
    $db->query("UPDATE admins SET credits = credits - 1 WHERE id=$ADMIN_ID");
}

$exp = date("Y-m-d", strtotime("+$days days"));

$stmt = $db->prepare("
INSERT INTO users (user, pass, expdate, max_conn, status, owner_id)
VALUES (?,?,?,?,1,?)
");

$max = 1;
$stmt->bind_param("sssii", $user, $pass, $exp, $max, $ADMIN_ID);

if(!$stmt->execute()){
    echo json_encode(["error"=>$stmt->error]);
    exit;
}

/* REBUILD */
include __DIR__ . "/_helpers.php";
safeRebuild($db);

echo json_encode(["ok"=>true]);