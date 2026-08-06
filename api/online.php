<?php
include "_secure.php";

header('Content-Type: application/json');

/* 🔥 CONFIG NCAM */
$url = "http://127.0.0.1:8181/ncamapi.html?part=userstats";
$user = "admin";
$pass = "admin123";

/* 🔥 CURL */
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$user:$pass");
curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
curl_close($ch);

if(!$response){
    echo json_encode([]);
    exit;
}

/* 🔥 PARSE XML */
libxml_use_internal_errors(true);
$xml = simplexml_load_string($response);

if(!$xml || !isset($xml->users->user)){
    echo json_encode([]);
    exit;
}

/* 🔥 formato tiempo */
function formatTime($sec){
    $sec = intval($sec);
    if($sec <= 0) return "-";

    $h = floor($sec / 3600);
    $m = floor(($sec % 3600) / 60);
    $s = $sec % 60;

    return sprintf("%02d:%02d:%02d", $h, $m, $s);
}

$out = [];

foreach($xml->users->user as $u){

    $username = (string)$u['name'];
    $status   = (string)$u['status'];
    $ip       = (string)$u['ip'];

    if($status != "online") continue;

    /* tiempo en canal */
    $timeSec = (int)$u->stats->timeonchannel;
    $time = formatTime($timeSec);

    /* canal */
    $channel = (string)$u->stats->lastchannel;
    if(!$channel) $channel = "-";

    $out[] = [
        "user"    => $username,
        "ip"      => $ip ?: '-',
        "time"    => $time,
        "channel" => $channel
    ];
}

echo json_encode($out);