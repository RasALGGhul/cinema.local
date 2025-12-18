<?php
require_once __DIR__ . '/functions.php';

$order_id = (int)($_GET['id'] ?? 0);

if ($order_id <= 0) {
    http_response_code(404);
    die('Заказ не найден');
}

// Получаем информацию о заказе
$orderStmt = $pdo->prepare("
    SELECT o.*, s.start_time, s.id AS session_id,
           m.title AS movie_title, m.duration_minutes, m.age_rating,
           h.name AS hall_name
    FROM orders o
    JOIN sessions s ON s.id = o.session_id
    JOIN movies m ON m.id = s.movie_id
    JOIN halls h ON h.id = s.hall_id
    WHERE o.id = ?
");
$orderStmt->execute([$order_id]);
$order = $orderStmt->fetch();

if (!$order) {
    http_response_code(404);
    die('Заказ не найден');
}

// Получаем места
$seatsStmt = $pdo->prepare("
    SELECT s.row_number, s.seat_number
    FROM order_tickets ot
    JOIN seats s ON s.id = ot.seat_id
    WHERE ot.order_id = ?
    ORDER BY s.row_number ASC, s.seat_number ASC
");
$seatsStmt->execute([$order_id]);
$seats = $seatsStmt->fetchAll();

$seatLabels = [];
foreach ($seats as $seat) {
    $seatLabels[] = $seat['row_number'] . '-' . $seat['seat_number'];
}

$statusLabels = [
    'pending' => 'Ожидает оплаты',
    'paid' => 'Оплачен',
    'cancelled' => 'Отменен'
];
$statusLabel = $statusLabels[$order['status']] ?? $order['status'];

$pageTitle = 'Информация о заказе';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/main.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        }
        .ticket-container {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
        }
        .ticket-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
            border-radius: 24px;
            padding: 32px 24px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        .ticket-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, transparent, #facc15, transparent);
        }
        .ticket-header {
            text-align: center;
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .ticket-header h1 {
            margin: 0 0 8px;
            font-size: 28px;
            font-weight: 700;
            background: linear-gradient(135deg, #facc15 0%, #fbbf24 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .ticket-header .order-number {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
            font-weight: 500;
        }
        .ticket-section {
            margin-bottom: 24px;
        }
        .ticket-section:last-child {
            margin-bottom: 0;
        }
        .ticket-section-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255, 255, 255, 0.5);
            margin-bottom: 12px;
            font-weight: 600;
        }
        .ticket-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .ticket-info-row:last-child {
            border-bottom: none;
        }
        .ticket-info-label {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
        }
        .ticket-info-value {
            font-size: 16px;
            color: #ffffff;
            font-weight: 600;
            text-align: right;
        }
        .ticket-info-value.highlight {
            color: #facc15;
            font-size: 20px;
        }
        .ticket-movie-title {
            font-size: 22px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 8px;
        }
        .ticket-movie-meta {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 16px;
        }
        .ticket-seats {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }
        .ticket-seat-badge {
            background: rgba(250, 204, 21, 0.2);
            color: #facc15;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid rgba(250, 204, 21, 0.3);
        }
        .ticket-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .ticket-status.paid {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .ticket-status.pending {
            background: rgba(250, 204, 21, 0.2);
            color: #facc15;
            border: 1px solid rgba(250, 204, 21, 0.3);
        }
        .ticket-status.cancelled {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        .ticket-footer {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        .ticket-footer-text {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.5);
            line-height: 1.6;
        }
        .ticket-logo {
            font-size: 24px;
            font-weight: 700;
            color: #facc15;
            margin-bottom: 8px;
        }
        @media (max-width: 480px) {
            .ticket-container {
                padding: 12px;
            }
            .ticket-card {
                padding: 24px 20px;
                border-radius: 20px;
            }
            .ticket-header h1 {
                font-size: 24px;
            }
            .ticket-movie-title {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="ticket-container">
        <div class="ticket-card">
            <div class="ticket-header">
                <div class="ticket-logo">CinemaPoint</div>
                <h1>Билет</h1>
                <div class="order-number">Заказ №<?= $order['id'] ?></div>
            </div>

            <div class="ticket-section">
                <div class="ticket-movie-title"><?= esc($order['movie_title']) ?></div>
                <div class="ticket-movie-meta">
                    <?= esc($order['age_rating']) ?> · <?= (int)$order['duration_minutes'] ?> мин
                </div>
            </div>

            <div class="ticket-section">
                <div class="ticket-section-title">Информация о сеансе</div>
                <div class="ticket-info-row">
                    <span class="ticket-info-label">Дата и время</span>
                    <span class="ticket-info-value"><?= date('d.m.Y H:i', strtotime($order['start_time'])) ?></span>
                </div>
                <div class="ticket-info-row">
                    <span class="ticket-info-label">Зал</span>
                    <span class="ticket-info-value"><?= esc($order['hall_name']) ?></span>
                </div>
                <?php if (!empty($seatLabels)): ?>
                <div class="ticket-info-row">
                    <span class="ticket-info-label">Места</span>
                    <span class="ticket-info-value" style="flex: 1; text-align: right; margin-left: 16px;">
                        <div class="ticket-seats">
                            <?php foreach ($seatLabels as $seat): ?>
                                <span class="ticket-seat-badge"><?= esc($seat) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </span>
                </div>
                <?php endif; ?>
            </div>

            <div class="ticket-section">
                <div class="ticket-section-title">Информация о заказе</div>
                <div class="ticket-info-row">
                    <span class="ticket-info-label">Количество билетов</span>
                    <span class="ticket-info-value"><?= count($seats) ?></span>
                </div>
                <div class="ticket-info-row">
                    <span class="ticket-info-label">Статус</span>
                    <span class="ticket-info-value">
                        <span class="ticket-status <?= esc($order['status']) ?>"><?= esc($statusLabel) ?></span>
                    </span>
                </div>
                <div class="ticket-info-row">
                    <span class="ticket-info-label">Итого к оплате</span>
                    <span class="ticket-info-value highlight"><?= number_format($order['total_amount'], 2, '.', ' ') ?> ₽</span>
                </div>
            </div>

            <div class="ticket-section">
                <div class="ticket-section-title">Контактная информация</div>
                <div class="ticket-info-row">
                    <span class="ticket-info-label">Имя</span>
                    <span class="ticket-info-value"><?= esc($order['customer_name']) ?></span>
                </div>
                <div class="ticket-info-row">
                    <span class="ticket-info-label">Телефон</span>
                    <span class="ticket-info-value"><?= esc($order['customer_phone']) ?></span>
                </div>
                <div class="ticket-info-row">
                    <span class="ticket-info-label">Email</span>
                    <span class="ticket-info-value"><?= esc($order['customer_email']) ?></span>
                </div>
            </div>

            <div class="ticket-footer">
                <div class="ticket-footer-text">
                    Пожалуйста, приходите в кинотеатр<br>
                    за 15 минут до начала сеанса
                </div>
            </div>
        </div>
    </div>
</body>
</html>

