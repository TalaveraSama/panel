<?php
include "_secure.php";
include __DIR__ . "/../config.php";
include __DIR__ . "/../auth.php";

header('Content-Type: application/json');

$id = intval($_POST['id'] ?? 0);
$user = trim($_POST['username'] ?? '');
$pass = trim($_POST['password'] ?? '');
$credits = intval($_POST['credits'] ?? 0);

if($id <= 0 || !$user){
    echo json_encode(["error"=>"Datos inválidos"]);
    exit;
}

/* ACTUALIZAR USER + CREDITOS (SEGURO) */
$stmt = $db->prepare("UPDATE admins SET username=?, credits=? WHERE id=?");
$stmt->bind_param("sii",$user,$credits,$id);

if(!$stmt->execute()){
    echo json_encode(["error"=>$db->error]);
    exit;
}

/* SI CAMBIÓ PASSWORD → BCRYPT */
if(!empty($pass)){
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $stmt2 = $db->prepare("UPDATE admins SET password=? WHERE id=?");
    $stmt2->bind_param("si",$hash,$id);
    $stmt2->execute();
}

echo json_encode(["ok"=>true]);