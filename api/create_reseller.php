<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

header('Content-Type: application/json');

$user = $_POST['username'] ?? '';
$pass = $_POST['password'] ?? '';
$days = intval($_POST['days'] ?? 30);

if(!$user || !$pass){
    echo json_encode(["error"=>"Datos incompletos"]);
    exit;
}

/* INFO ADMIN */
$res = $db->query("SELECT role, credits FROM admins WHERE id=$ADMIN_ID");
$admin = $res->fetch_assoc();

/* SI ES RESELLER */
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
$stmt->execute();

/* REBUILD */
include __DIR__ . "/_helpers.php";
safeRebuild($db);

echo json_encode(["ok"=>true]);