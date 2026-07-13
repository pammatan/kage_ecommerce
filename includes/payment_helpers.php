<?php

function getPaymentMethods(): array
{
    return [
        'promptpay' => [
            'label' => 'PromptPay QR',
            'desc' => 'สแกน QR Code ชำระผ่าน Mobile Banking',
            'icon' => '📱',
        ],
        'bank_transfer' => [
            'label' => 'โอนผ่านธนาคาร',
            'desc' => 'โอนเงินเข้าบัญชีธนาคารและแนบสลิป',
            'icon' => '🏦',
        ],
        'cod' => [
            'label' => 'เก็บเงินปลายทาง (COD)',
            'desc' => 'ชำระเงินเมื่อได้รับสินค้า',
            'icon' => '📦',
        ],
        'card' => [
            'label' => 'บัตรเครดิต / เดบิต',
            'desc' => 'ชำระด้วยบัตรออนไลน์ (Demo)',
            'icon' => '💳',
        ],
    ];
}

function getPaymentStatusLabels(): array
{
    return [
        'pending' => 'รอชำระเงิน',
        'awaiting_confirmation' => 'รอยืนยันการชำระ',
        'paid' => 'ชำระแล้ว',
        'failed' => 'ชำระไม่สำเร็จ',
    ];
}

function getPaymentConfig(): array
{
    return [
        'promptpay_id' => '0812345678',
        'promptpay_name' => 'Kage Beauty Co., Ltd.',
        'bank_name' => 'ธนาคารกสิกรไทย',
        'bank_account' => '123-4-56789-0',
        'bank_account_name' => 'บจก. Kage Beauty',
    ];
}

function generatePaymentRef(int $orderId): string
{
    return 'KAGE-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
}

function canViewOrder(array $order, ?array $customer): bool
{
    if (!empty($_SESSION['last_order_id']) && (int) $_SESSION['last_order_id'] === (int) $order['id']) {
        return true;
    }

    if ($customer) {
        if (!empty($order['customer_id']) && (int) $order['customer_id'] === (int) $customer['id']) {
            return true;
        }
        if (!empty($order['customer_email']) && strtolower($order['customer_email']) === strtolower($customer['email'])) {
            return true;
        }
    }

    return false;
}

function getOrderById(mysqli $conn, int $orderId): ?array
{
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc() ?: null;
}
