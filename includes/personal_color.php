<?php

function getPersonalColorProfiles(): array
{
    return [
        'spring' => [
            'name' => 'Spring',
            'name_th' => 'Spring — โทนอุ่น สดใส',
            'desc' => 'Personal Color แบบ Spring มี undertone อุ่น ผิวสว่างใส โทนพีช คอรัล และสีน้ำผึ้งจะทำให้หน้าดูมีชีวิตชีวาที่สุด',
            'palette' => ['#F9CFC0', '#F5A962', '#FFDAB9', '#98D8AA', '#FFF8E7'],
            'tips' => ['Blush โทนพีช/คอรัล', 'ลิปสีส้มอมชมพู', 'Base โทนเหลืองอ่อน'],
            'keywords' => ['pomelo', 'tomato', 'pear', 'sunlight', 'sun', '02', '04', 'coral', 'peach'],
        ],
        'summer' => [
            'name' => 'Summer',
            'name_th' => 'Summer — โทนเย็น หวานละมุน',
            'desc' => 'Personal Color แบบ Summer มี undertone เย็น โทนผิวอมชมพู สีโรส ลาเวนเดอร์ และชมพูหม่นๆ จะช่วยให้ผิวดูสว่างนุ่มนวล',
            'palette' => ['#E8B4CB', '#C9A0DC', '#B8C5D6', '#F5D0E0', '#D4E8F0'],
            'tips' => ['Blush โทนโรส/เบอร์รี่อ่อน', 'ลิปสีชมพูหม่น', 'Base โทนชมพูอ่อน'],
            'keywords' => ['grape', 'moonlight', 'moon', '01', '03', 'rose', 'pink', 'lavender', 'pear'],
        ],
        'autumn' => [
            'name' => 'Autumn',
            'name_th' => 'Autumn — โทนอุ่น ลึก',
            'desc' => 'Personal Color แบบ Autumn มี undertone อุ่น โทนผิวเข้ม สีอิฐ น้ำตาล ทอง และมocha จะเข้ากับผิวที่สุด',
            'palette' => ['#C17840', '#8B4513', '#D2691E', '#A0522D', '#E8C4A0'],
            'tips' => ['Blush โทนอิฐ/มocha', 'ลิปสีน้ำตาลอมส้ม', 'Base โทนแทนอุ่น'],
            'keywords' => ['mocha', 'biscoff', 'sunset', 'pretzel', 'tomato', '03', '04', '05', 'brown', 'warm'],
        ],
        'winter' => [
            'name' => 'Winter',
            'name_th' => 'Winter — โทนเย็น คมชัด',
            'desc' => 'Personal Color แบบ Winter มี undertone เย็น contrast สูง สีเบอร์รี่ แดงอมน้ำเงิน และโทนเย็นจัดจะทำให้หน้าดูโดดเด่น',
            'palette' => ['#8B0000', '#4A0E4E', '#1B3A5F', '#FFFFFF', '#C41E3A'],
            'tips' => ['Blush โทนเบอร์รี่', 'ลิปสีแดงอมน้ำเงิน', 'Base โทนขาวอมชมพู'],
            'keywords' => ['grape', 'fullmoon', 'full', '00', 'pretzel', 'tomato', 'berry', 'cool', '03'],
        ],
    ];
}

function resolvePersonalColorSeason(array $answers): string
{
    $warm = 0;
    $cool = 0;

    foreach (['vein', 'fabric', 'jewelry'] as $key) {
        if (($answers[$key] ?? '') === 'warm') {
            $warm++;
        } else {
            $cool++;
        }
    }

    $undertone = $warm >= 2 ? 'warm' : 'cool';

    $light = 0;
    if (($answers['sun'] ?? '') === 'light') {
        $light++;
    }
    if (($answers['contrast'] ?? '') === 'soft') {
        $light++;
    }
    $depth = $light >= 1 ? 'light' : 'deep';

    if ($undertone === 'warm' && $depth === 'light') {
        return 'spring';
    }
    if ($undertone === 'cool' && $depth === 'light') {
        return 'summer';
    }
    if ($undertone === 'warm' && $depth === 'deep') {
        return 'autumn';
    }

    return 'winter';
}

function scoreProductForSeason(array $product, array $profile): int
{
    $haystack = strtolower(implode(' ', [
        $product['name'] ?? '',
        $product['shade'] ?? '',
        $product['category'] ?? '',
        $product['description'] ?? '',
    ]));

    $score = 0;
    foreach ($profile['keywords'] as $keyword) {
        if (str_contains($haystack, strtolower($keyword))) {
            $score += 10;
        }
    }

    $categoryBonus = [
        'spring' => ['blush' => 5, 'lipstick' => 4, 'base' => 3],
        'summer' => ['blush' => 5, 'lipstick' => 4, 'base' => 3],
        'autumn' => ['blush' => 5, 'lipstick' => 4, 'base' => 3],
        'winter' => ['blush' => 5, 'lipstick' => 4, 'base' => 3],
    ];

    $season = $profile['key'] ?? '';
    $cat = strtolower($product['category'] ?? '');
    if (isset($categoryBonus[$season][$cat])) {
        $score += $categoryBonus[$season][$cat];
    }

    return $score;
}

function getInStockProducts(mysqli $conn): array
{
    $result = $conn->query("SELECT * FROM products WHERE is_active = 1 AND stock > 0 ORDER BY name, shade");
    $products = [];

    while ($row = $result->fetch_assoc()) {
        $imagePath = __DIR__ . '/../assets/images/products/' . ($row['image'] ?? '');
        $row['image_url'] = (isset($row['image']) && file_exists($imagePath))
            ? '/kage_ecommerce/assets/images/products/' . rawurlencode($row['image'])
            : null;
        $products[] = $row;
    }

    return $products;
}

function getRecommendedProducts(mysqli $conn, string $season, int $limit = 6): array
{
    $profiles = getPersonalColorProfiles();
    if (!isset($profiles[$season])) {
        return [];
    }

    $profile = $profiles[$season];
    $profile['key'] = $season;
    $products = getInStockProducts($conn);

    foreach ($products as &$product) {
        $product['match_score'] = scoreProductForSeason($product, $profile);
    }
    unset($product);

    usort($products, function ($a, $b) {
        if ($b['match_score'] === $a['match_score']) {
            return $b['stock'] <=> $a['stock'];
        }
        return $b['match_score'] <=> $a['match_score'];
    });

    $matched = array_values(array_filter($products, fn($p) => $p['match_score'] > 0));

    if (count($matched) >= $limit) {
        return array_slice($matched, 0, $limit);
    }

    $ids = array_column($matched, 'id');
    foreach ($products as $product) {
        if (count($matched) >= $limit) {
            break;
        }
        if (!in_array($product['id'], $ids, true)) {
            $matched[] = $product;
            $ids[] = $product['id'];
        }
    }

    return array_slice($matched, 0, $limit);
}
