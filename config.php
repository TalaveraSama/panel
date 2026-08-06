<?php

$db = new mysqli("localhost", "ncamdb", "x43y5KCd7kidwnFa", "ncamdb");

if ($db->connect_error) {
    die("Error DB: " . $db->connect_error);
}

$db->set_charset("utf8");

/* 🔒 PRODUCCIÓN */
error_reporting(0);
ini_set('display_errors', 0);