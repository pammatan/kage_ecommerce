<?php
require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: application/json; charset=utf-8');

$cartCount = array_sum(array_column($_SESSION['cart'] ?? [], 'quantity'));

echo json_encode([
    'success' => true,
    'cart_count' => $cartCount,
]);
