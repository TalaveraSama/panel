<?php
include "config.php";
include "auth.php";

/* REDIRECCIÓN SEGÚN ROL */
if($_SESSION['role']=="admin"){
    header("Location: admin.php");
    exit;
}

if($_SESSION['role']=="reseller"){
    header("Location: reseller.php");
    exit;
}

/* fallback */
header("Location: login.php");
exit;

