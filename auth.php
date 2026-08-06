<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$ADMIN_ID = $_SESSION['admin_id'];
$ROLE     = $_SESSION['role'] ?? 'admin';