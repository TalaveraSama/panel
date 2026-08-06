<?php
include "_secure.php";

header('Content-Type: application/json');

$url = "http://127.0.0.1:8181/ncamapi.json?part=status";

$user = getenv("NCAM_USER") ?: "admin";
$pass = getenv("NCAM_PASS") ?: "admin123";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$user:$pass");

$response = curl_exec($ch);
curl_close($ch);

if(!$response){
    echo json_encode([]);
    exit;
}

$j = json_decode($response, true);

if(!$j || !isset($j["ncam"]["status"]["client"])){
    echo json_encode([]);
    exit;
}

$out = [];

foreach($j["ncam"]["status"]["client"] as $c){

    if(($c["type"] ?? '') != "c") continue;

    $user = $c["name_enc"] ?? '';

    if(!$user) continue;

    $out[$user] = [
        "status"=>"online",
        "ip"=>$c["connection"]["ip"] ?? '-',
        "time"=>$c["times"]["online"] ?? '-',
        "channel"=>$c["user"]["lastchannel"] ?? '-'
    ];
}

echo json_encode($out);