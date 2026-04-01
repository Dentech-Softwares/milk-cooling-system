<?php
session_start();
require_once 'config.php';

if (isset($_GET['logout'])) {
    session_destroy();
    redirect('login.php');
}

$business_name = getSetting('business_name');
$default_price = getSetting('default_price_per_liter');
