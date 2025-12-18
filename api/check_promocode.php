<?php
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json; charset=utf-8');

$code = strtoupper(trim($_GET['code'] ?? ''));
$total = (float)($_GET['total'] ?? 0);

// Отладочная информация (можно убрать после проверки)
error_log("Проверка промокода: code=$code, total=$total");

if (empty($code)) {
    echo json_encode(['error' => 'no_code'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($total <= 0) {
    echo json_encode(['error' => 'invalid_total'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Проверяем существование таблицы
try {
    $checkTable = $pdo->query("SHOW TABLES LIKE 'promocodes'");
    if ($checkTable->rowCount() === 0) {
        echo json_encode([
            'error' => 'table_not_exists',
            'message' => 'Таблица промокодов не создана. Выполните SQL-скрипт promocodes_update.sql'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (PDOException $e) {
    echo json_encode([
        'error' => 'db_error',
        'message' => 'Ошибка базы данных: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $pdo->prepare("
    SELECT * FROM promocodes 
    WHERE code = ? AND is_active = 1
");
$stmt->execute([$code]);
$promo = $stmt->fetch();

if (!$promo) {
    // Проверяем, может промокод существует, но неактивен
    $stmt2 = $pdo->prepare("SELECT * FROM promocodes WHERE code = ?");
    $stmt2->execute([$code]);
    $promoCheck = $stmt2->fetch();
    
    if ($promoCheck) {
        echo json_encode([
            'error' => 'not_active',
            'message' => 'Промокод найден, но неактивен'
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'error' => 'not_found',
            'message' => 'Промокод не найден. Проверьте правильность написания.'
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// Проверка дат действия
$now = new DateTime();
if ($promo['valid_from']) {
    $validFrom = new DateTime($promo['valid_from']);
    if ($now < $validFrom) {
        echo json_encode([
            'error' => 'not_valid_yet',
            'message' => 'Промокод еще не начал действовать'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if ($promo['valid_until']) {
    $validUntil = new DateTime($promo['valid_until']);
    if ($now > $validUntil) {
        echo json_encode([
            'error' => 'expired',
            'message' => 'Промокод истек'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Проверка лимита использований
if ($promo['usage_limit'] && $promo['used_count'] >= $promo['usage_limit']) {
    echo json_encode([
        'error' => 'limit_reached',
        'message' => 'Промокод исчерпан'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Проверка минимальной суммы
if ($promo['min_amount'] && $total < $promo['min_amount']) {
    echo json_encode([
        'error' => 'min_amount',
        'message' => 'Минимальная сумма заказа: ' . number_format($promo['min_amount'], 2, '.', ' ') . ' ₽'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Расчет скидки
$discount = 0;
if ($promo['discount_amount']) {
    // Фиксированная сумма
    $discount = $promo['discount_amount'];
} else {
    // Процент
    $discount = $total * ($promo['discount_percent'] / 100);
}

// Применяем максимальную скидку, если указана
if ($promo['max_discount'] && $discount > $promo['max_discount']) {
    $discount = $promo['max_discount'];
}

// Скидка не может быть больше суммы заказа
if ($discount > $total) {
    $discount = $total;
}

$finalTotal = $total - $discount;

echo json_encode([
    'success' => true,
    'promocode_id' => (int)$promo['id'],
    'code' => $promo['code'],
    'discount' => round($discount, 2),
    'total' => round($total, 2),
    'final_total' => round($finalTotal, 2),
    'message' => 'Промокод применен! Скидка: ' . number_format($discount, 2, '.', ' ') . ' ₽'
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

