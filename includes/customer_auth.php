<?php

function isCustomerLoggedIn(): bool
{
    return !empty($_SESSION['customer_logged_in']) && !empty($_SESSION['customer_id']);
}

function getCurrentCustomer(mysqli $conn): ?array
{
    if (!isCustomerLoggedIn()) {
        return null;
    }

    $id = (int) $_SESSION['customer_id'];
    $stmt = $conn->prepare("SELECT id, name, email, phone, address FROM customers WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc() ?: null;
}

function requireCustomerLogin(): void
{
    if (!isCustomerLoggedIn()) {
        header('Location: /kage_ecommerce/login.php');
        exit;
    }
}
