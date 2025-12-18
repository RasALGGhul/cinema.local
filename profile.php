<?php
require_once __DIR__ . '/functions.php';

if (!isLoggedIn()) {
    redirect('/login.php');
}

require_once 'header.php';

$user = currentUser();

// Получаем заказы пользователя
$orders = $pdo->prepare("
    SELECT o.*, s.start_time, m.title AS movie_title, h.name AS hall_name,
           COUNT(ot.id) AS tickets_count
    FROM orders o
    JOIN sessions s ON s.id = o.session_id
    JOIN movies m ON m.id = s.movie_id
    JOIN halls h ON h.id = s.hall_id
    LEFT JOIN order_tickets ot ON ot.order_id = o.id
    WHERE o.customer_email = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$orders->execute([$user['email']]);
$userOrders = $orders->fetchAll();

// Получаем места для каждого заказа
$ordersWithSeats = [];
foreach ($userOrders as $order) {
    $seatsStmt = $pdo->prepare("
        SELECT s.row_number, s.seat_number
        FROM order_tickets ot
        JOIN seats s ON s.id = ot.seat_id
        WHERE ot.order_id = ?
        ORDER BY s.row_number ASC, s.seat_number ASC
    ");
    $seatsStmt->execute([$order['id']]);
    $seats = $seatsStmt->fetchAll();
    
    $order['seats'] = $seats;
    $ordersWithSeats[] = $order;
}
$userOrders = $ordersWithSeats;

$pageTitle = 'Личный кабинет';
?>
<h1 class="h-page">Личный кабинет</h1>

<div style="display: grid; grid-template-columns: 300px 1fr; gap: 24px; margin-top: 24px;">
    <div style="background: var(--bg-elevated); padding: 20px; border-radius: var(--radius-lg); border: 1px solid var(--border-subtle);">
        <h3 style="margin-top: 0;">Профиль</h3>
        <p><strong>Имя:</strong> <?= esc($user['name']) ?></p>
        <p><strong>Email:</strong> <?= esc($user['email']) ?></p>
        <p style="margin-top: 20px;">
            <a href="/logout.php" class="btn-link">Выйти</a>
        </p>
        <?php if ($user['role'] === 'admin'): ?>
            <p style="margin-top: 12px;">
                <a href="/admin/index.php" class="seat-next-btn" style="text-decoration: none; display: block; text-align: center;">Админ-панель</a>
            </p>
        <?php endif; ?>
    </div>

    <div>
        <h2>Мои заказы</h2>
        <?php if (empty($userOrders)): ?>
            <p style="color: var(--text-muted);">У вас пока нет заказов.</p>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php foreach ($userOrders as $order): 
                    // Формируем ссылку для QR-кода
                    $seatLabels = [];
                    foreach ($order['seats'] as $seat) {
                        $seatLabels[] = $seat['row_number'] . '-' . $seat['seat_number'];
                    }
                    
                    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
                    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                    $orderUrl = $protocol . '://' . $host . '/order_info.php?id=' . $order['id'];
                    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($orderUrl);
                ?>
                    <div style="background: var(--bg-elevated); padding: 20px; border-radius: var(--radius-lg); border: 1px solid var(--border-subtle);">
                        <div style="display: flex; gap: 20px; align-items: flex-start;">
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                    <div>
                                        <h3 style="margin: 0 0 8px;"><?= esc($order['movie_title']) ?></h3>
                                        <p style="margin: 0; color: var(--text-muted); font-size: 14px;">
                                            <?= date('d.m.Y H:i', strtotime($order['start_time'])) ?> · <?= esc($order['hall_name']) ?>
                                        </p>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 20px; font-weight: 700; color: var(--accent);">
                                            <?= number_format($order['total_amount'], 2, '.', ' ') ?> ₽
                                        </div>
                                        <div style="font-size: 12px; color: var(--text-muted);">
                                            Заказ №<?= $order['id'] ?>
                                        </div>
                                    </div>
                                </div>
                                <div style="padding-top: 12px; border-top: 1px solid var(--border-subtle);">
                                    <p style="margin: 0 0 8px; font-size: 14px;">
                                        <strong>Билетов:</strong> <?= (int)$order['tickets_count'] ?> · 
                                        <strong>Статус:</strong> 
                                        <?php
                                        $statusLabels = [
                                            'pending' => 'Ожидает оплаты',
                                            'paid' => 'Оплачен',
                                            'cancelled' => 'Отменен'
                                        ];
                                        echo $statusLabels[$order['status']] ?? $order['status'];
                                        ?>
                                    </p>
                                    <?php if (!empty($seatLabels)): ?>
                                        <p style="margin: 0; font-size: 14px;">
                                            <strong>Места:</strong> <?= esc(implode(', ', $seatLabels)) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="flex-shrink: 0; text-align: center;">
                                <div style="background: white; padding: 12px; border-radius: var(--radius-sm); display: inline-block; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);">
                                    <img src="<?= esc($qrUrl) ?>" alt="QR код заказа №<?= $order['id'] ?>" style="display: block; width: 150px; height: 150px;">
                                    <p style="margin-top: 8px; font-size: 11px; color: #666; max-width: 150px;">
                                        QR-код заказа
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require 'footer.php'; ?>

