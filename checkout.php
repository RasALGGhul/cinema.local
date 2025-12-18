<?php
require_once 'header.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session_id = (int)($_POST['session_id'] ?? 0);
    $seat_ids   = trim($_POST['seat_ids'] ?? '');
    $total      = (float)($_POST['total_amount'] ?? 0);
    $name       = trim($_POST['customer_name'] ?? '');
    $phone      = trim($_POST['customer_phone'] ?? '');
    $email      = trim($_POST['customer_email'] ?? '');
    $promocode_id = !empty($_POST['promocode_id']) ? (int)$_POST['promocode_id'] : null;
    $discount_amount = !empty($_POST['discount_amount']) ? (float)$_POST['discount_amount'] : 0;

    // Валидация
    if ($session_id <= 0) {
        $errors[] = 'Не указан сеанс.';
    }
    if (empty($seat_ids)) {
        $errors[] = 'Не выбраны места.';
    }
    if (empty($name)) {
        $errors[] = 'Введите имя.';
    }
    if (empty($phone)) {
        $errors[] = 'Введите телефон.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Введите корректный email.';
    }

    if (empty($errors)) {
        $seat_ids_array = array_map('intval', explode(',', $seat_ids));
        
        // Проверяем, что места не заняты
        $placeholders = str_repeat('?,', count($seat_ids_array) - 1) . '?';
        $checkStmt = $pdo->prepare("
            SELECT seat_id 
            FROM order_tickets 
            WHERE session_id = ? AND seat_id IN ($placeholders)
        ");
        $checkStmt->execute(array_merge([$session_id], $seat_ids_array));
        $takenSeats = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($takenSeats)) {
            $errors[] = 'Некоторые места уже заняты. Пожалуйста, выберите другие.';
        } else {
            // Создаем заказ
            try {
                $pdo->beginTransaction();
                
                // Рассчитываем итоговую сумму с учетом скидки
                $finalTotal = $total - $discount_amount;
                if ($finalTotal < 0) $finalTotal = 0;
                
                // Получаем цены мест
                $priceStmt = $pdo->prepare("
                    SELECT s.id, s.price_zone, ses.base_price
                    FROM seats s
                    JOIN sessions ses ON ses.hall_id = s.hall_id
                    WHERE s.id IN ($placeholders) AND ses.id = ?
                ");
                $priceStmt->execute(array_merge($seat_ids_array, [$session_id]));
                $seatPrices = $priceStmt->fetchAll();
                
                // Создаем заказ
                $orderStmt = $pdo->prepare("
                    INSERT INTO orders (session_id, customer_name, customer_phone, customer_email, total_amount, promocode_id, discount_amount, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'paid')
                ");
                $orderStmt->execute([$session_id, $name, $phone, $email, $finalTotal, $promocode_id, $discount_amount]);
                $order_id = $pdo->lastInsertId();
                
                // Увеличиваем счетчик использований промокода
                if ($promocode_id) {
                    $updatePromoStmt = $pdo->prepare("
                        UPDATE promocodes 
                        SET used_count = used_count + 1 
                        WHERE id = ?
                    ");
                    $updatePromoStmt->execute([$promocode_id]);
                }
                
                // Создаем билеты
                $ticketStmt = $pdo->prepare("
                    INSERT INTO order_tickets (order_id, session_id, seat_id, price)
                    VALUES (?, ?, ?, ?)
                ");
                
                foreach ($seatPrices as $seat) {
                    $zoneFactor = 1.0;
                    if ($seat['price_zone'] == 2) $zoneFactor = 1.1;
                    if ($seat['price_zone'] == 3) $zoneFactor = 1.2;
                    
                    $price = $seat['base_price'] * $zoneFactor;
                    $ticketStmt->execute([$order_id, $session_id, $seat['id'], $price]);
                }
                
                $pdo->commit();
                $success = true;
                $order_number = $order_id;
                $order_final_total = $finalTotal;
                
                // Получаем информацию о сеансе для QR-кода
                $sessionInfoStmt = $pdo->prepare("
                    SELECT s.*, m.title AS movie_title, m.duration_minutes, m.age_rating,
                           h.name AS hall_name
                    FROM sessions s
                    JOIN movies m ON m.id = s.movie_id
                    JOIN halls h ON h.id = s.hall_id
                    WHERE s.id = ?
                ");
                $sessionInfoStmt->execute([$session_id]);
                $sessionInfo = $sessionInfoStmt->fetch();
                
                // Получаем информацию о местах
                $seatsInfoStmt = $pdo->prepare("
                    SELECT s.row_number, s.seat_number
                    FROM seats s
                    WHERE s.id IN ($placeholders)
                    ORDER BY s.row_number ASC, s.seat_number ASC
                ");
                $seatsInfoStmt->execute($seat_ids_array);
                $seatsInfo = $seatsInfoStmt->fetchAll();
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Ошибка при создании заказа: ' . $e->getMessage();
            }
        }
    }
}

if ($success):
    // Формируем ссылку для QR-кода
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $orderUrl = $protocol . '://' . $host . '/order_info.php?id=' . $order_number;
    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($orderUrl);
?>
<div class="page">
    <div class="page__inner">
        <div style="max-width: 1000px; margin: 40px auto; padding: 32px; background: var(--bg-elevated); border-radius: var(--radius-lg); border: 1px solid var(--border-subtle);">
            <div style="display: flex; gap: 32px; align-items: flex-start; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 300px;">
                    <h1 style="color: var(--accent); margin-bottom: 16px;">✅ Заказ успешно оформлен!</h1>
                    <p style="font-size: 16px; margin-bottom: 24px;">
                        <strong><?= esc($name) ?></strong>, ваш заказ №<?= $order_number ?> успешно создан.
                    </p>
                    <div style="background: var(--bg-main); padding: 20px; border-radius: var(--radius-sm); margin-bottom: 20px;" id="order-info-block">
                        <p><strong>Фильм:</strong> <?= esc($sessionInfo['movie_title']) ?></p>
                        <p><strong>Дата и время:</strong> <?= date('d.m.Y H:i', strtotime($sessionInfo['start_time'])) ?></p>
                        <p><strong>Зал:</strong> <?= esc($sessionInfo['hall_name']) ?></p>
                        <p><strong>Места:</strong> 
                            <?php 
                            $seatLabels = [];
                            foreach ($seatsInfo as $seat) {
                                $seatLabels[] = $seat['row_number'] . '-' . $seat['seat_number'];
                            }
                            echo esc(implode(', ', $seatLabels));
                            ?>
                        </p>
                        <p><strong>Количество мест:</strong> <?= count(explode(',', $seat_ids)) ?></p>
                        <?php if ($discount_amount > 0): ?>
                            <p><strong>Сумма без скидки:</strong> <?= number_format($total, 2, '.', ' ') ?> ₽</p>
                            <p><strong>Скидка:</strong> -<?= number_format($discount_amount, 2, '.', ' ') ?> ₽</p>
                        <?php endif; ?>
                        <p><strong>Итого к оплате:</strong> <?= number_format($order_final_total, 2, '.', ' ') ?> ₽</p>
                        <p><strong>Email:</strong> <?= esc($email) ?></p>
                        <p><strong>Телефон:</strong> <?= esc($phone) ?></p>
                    </div>
                    <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">
                        Билеты отправлены на ваш email. Пожалуйста, приходите в кинотеатр за 15 минут до начала сеанса.
                    </p>
                    <a href="/index.php" class="seat-next-btn" style="text-decoration: none; display: inline-block;">Вернуться на главную</a>
                </div>
                
                <div style="flex-shrink: 0; text-align: center; align-self: flex-start; margin-top: 140px;">
                    <div style="background: white; padding: 20px; border-radius: var(--radius-sm); display: inline-block; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);">
                        <img src="<?= esc($qrUrl) ?>" alt="QR код заказа" style="display: block; width: 250px; height: 250px;">
                        <p style="margin-top: 12px; font-size: 12px; color: #666; max-width: 250px;">
                            QR-код содержит информацию о заказе
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="page">
    <div class="page__inner">
        <h1 class="h-page">Оформление заказа</h1>
        
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div><?= esc($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <p>Произошла ошибка при оформлении заказа. <a href="/index.php">Вернуться на главную</a></p>
    </div>
</div>
<?php endif; ?>

<?php require 'footer.php'; ?>
