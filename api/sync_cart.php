<?php
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/security.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$items = $input['items'] ?? [];

if (!is_array($items) || empty($items)) {
    echo json_encode(['success' => true, 'synced' => 0, 'cart_count' => array_sum(array_column($_SESSION['cart'] ?? [], 'quantity'))]);
    exit;
}

$synced = 0;
$skipped = 0;

foreach ($items as $key => $item) {
    $productId = (int) ($item['id'] ?? $key);
    $quantity = max(1, (int) ($item['quantity'] ?? 1));

    if ($productId <= 0) {
        $skipped++;
        continue;
    }

    $stmt = $conn->prepare("SELECT id, name, price, image, stock FROM products WHERE id = ? AND is_active = 1");
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if (!$product || $product['stock'] <= 0) {
        $skipped++;
        continue;
    }

    $quantity = min($quantity, (int) $product['stock']);

    if (isset($_SESSION['cart'][$productId])) {
        $newQty = min(
            $_SESSION['cart'][$productId]['quantity'] + $quantity,
            (int) $product['stock']
        );
        $_SESSION['cart'][$productId]['quantity'] = $newQty;
    } else {
        $_SESSION['cart'][$productId] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'image' => $product['image'],
            'quantity' => $quantity,
        ];
    }

    $synced++;
}

$cartCount = array_sum(array_column($_SESSION['cart'], 'quantity'));

echo json_encode([
    'success' => true,
    'synced' => $synced,
    'skipped' => $skipped,
    'cart_count' => $cartCount,
    'message' => $synced > 0
        ? "ซิงก์ตะกร้า {$synced} รายการสำเร็จ"
        : 'ไม่มีรายการที่ซิงก์ได้',
]);
