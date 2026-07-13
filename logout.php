<?php
require_once __DIR__ . '/includes/db_connect.php';

unset($_SESSION['customer_logged_in'], $_SESSION['customer_id'], $_SESSION['customer_name']);
header('Location: /kage_ecommerce/login.php');
exit;
