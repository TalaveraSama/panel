<?php
include "_secure.php";

include "../config.php";

/* leer archivo ncam */
$data = file_get_contents("http://127.0.0.1:8181/ncamapi.json?part=files&file=ncam.user");

preg_match('/<!\[CDATA\[(.*?)\]\]>/s', $data, $match);

if(!isset($match[1])){
echo "error ncam";
exit;
}

$text = $match[1];
$lines = explode("\n", $text);

$current=[];

foreach($lines as $line){

$line = trim($line);

if($line == "[account]"){
$current=[];
continue;
}

if(strpos($line,"user")===0){
$current["user"] = trim(explode("=",$line)[1]);
}

if(strpos($line,"pwd")===0){
$current["pass"] = trim(explode("=",$line)[1]);
}

if(strpos($line,"expdate")===0){
$current["expdate"] = trim(explode("=",$line)[1]);
}

if(strpos($line,"max_connections")===0){
$current["max_conn"] = trim(explode("=",$line)[1]);
}

if(strpos($line,"disabled")===0){
$current["status"] = 0;
}

/* guardar cuando tenemos user */
if(isset($current["user"])){

$stmt = $db->prepare("
INSERT INTO users (user,pass,expdate,max_conn,status)
VALUES (?,?,?,?,1)
ON DUPLICATE KEY UPDATE
pass=VALUES(pass),
expdate=VALUES(expdate),
max_conn=VALUES(max_conn)
");

$exp = $current["expdate"] ?? null;
$conn = $current["max_conn"] ?? 1;

$stmt->bind_param("sssi",
$current["user"],
$current["pass"],
$exp,
$conn
);

$stmt->execute();

}

}

echo "SYNC OK";

include __DIR__ . "/_helpers.php";
safeRebuild($db);