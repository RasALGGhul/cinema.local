<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

$hall_id = (int)($_GET['hall_id'] ?? 0);
if ($hall_id <= 0) {
    redirect('halls.php');
}

$hallStmt = $pdo->prepare("SELECT * FROM halls WHERE id = ?");
$hallStmt->execute([$hall_id]);
$hall = $hallStmt->fetch();
if (!$hall) {
    redirect('halls.php');
}

// Генерация мест
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    $rows = (int)($_POST['rows'] ?? 10);
    $seats_per_row = (int)($_POST['seats_per_row'] ?? 15);
    
    // Удаляем старые места
    $pdo->prepare("DELETE FROM seats WHERE hall_id = ?")->execute([$hall_id]);
    
    // Создаем новые места
    $stmt = $pdo->prepare("INSERT INTO seats (hall_id, `row_number`, `seat_number`, price_zone) VALUES (?, ?, ?, ?)");
    for ($row = 1; $row <= $rows; $row++) {
        $zone = 1;
        if ($row > 5 && $row <= 8) $zone = 2;
        if ($row > 8) $zone = 3;
        
        for ($seat = 1; $seat <= $seats_per_row; $seat++) {
            $stmt->execute([$hall_id, $row, $seat, $zone]);
        }
    }
    
    redirect("hall_seats.php?hall_id=$hall_id");
}

// Список мест
try {
    $seatsStmt = $pdo->prepare("
        SELECT id, hall_id, `row_number`, `seat_number`, price_zone 
        FROM seats 
        WHERE hall_id = ? 
        ORDER BY `row_number`, `seat_number`
    ");
    $seatsStmt->execute([$hall_id]);
    $seats = $seatsStmt->fetchAll();
} catch (PDOException $e) {
    // Если таблица не существует или ошибка
    $seats = [];
    $error_message = $e->getMessage();
    if (strpos($error_message, "doesn't exist") !== false || strpos($error_message, "Unknown column") !== false) {
        // Таблица или столбцы не существуют
    }
}

$rows = [];
foreach ($seats as $seat) {
    $rows[$seat['row_number']][] = $seat;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — места зала</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="admin-body">

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar__title">CinemaPoint Admin</div>
        <a href="index.php" class="admin-sidebar__link">Главная</a>
        <a href="movies.php" class="admin-sidebar__link">Фильмы</a>
        <a href="sessions.php" class="admin-sidebar__link">Сеансы</a>
        <a href="halls.php" class="admin-sidebar__link">Залы</a>
        <a href="orders.php" class="admin-sidebar__link">Заказы</a>
        <a href="promocodes.php" class="admin-sidebar__link">Промокоды</a>
        <a href="/index.php" class="admin-sidebar__link">На сайт</a>
    </aside>

    <main class="admin-main">
        <h1>Места зала: <?= esc($hall['name']) ?></h1>

        <div style="margin-bottom: 20px; padding: 16px; background: var(--bg-elevated); border-radius: var(--radius-sm);">
            <h3 style="margin-top: 0;">Генерация мест</h3>
            <form method="post" style="display: flex; gap: 10px; align-items: end;">
                <label style="font-size: 13px;">
                    Рядов
                    <input type="number" name="rows" value="10" min="1" max="20" required
                           style="width: 80px; border-radius: 10px; border: 1px solid #374151; background: #020617; color: #e5e7eb; padding: 6px 8px;">
                </label>
                <label style="font-size: 13px;">
                    Мест в ряду
                    <input type="number" name="seats_per_row" value="15" min="1" max="30" required
                           style="width: 80px; border-radius: 10px; border: 1px solid #374151; background: #020617; color: #e5e7eb; padding: 6px 8px;">
                </label>
                <button type="submit" name="generate" class="seat-next-btn">Сгенерировать</button>
            </form>
            <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">
                Внимание: это удалит все существующие места и создаст новые!
            </p>
        </div>

        <?php if (empty($rows)): ?>
            <p>Места не созданы. Используйте форму выше для генерации.</p>
        <?php else: ?>
            <p>Всего мест: <?= count($seats) ?></p>
            <div style="margin-top: 16px;">
                <div style="display: inline-block; padding: 4px 8px; background: #38bdf8; border-radius: 4px; margin-right: 8px; font-size: 12px;">Зона 1</div>
                <div style="display: inline-block; padding: 4px 8px; background: #22c55e; border-radius: 4px; margin-right: 8px; font-size: 12px;">Зона 2</div>
                <div style="display: inline-block; padding: 4px 8px; background: #a855f7; border-radius: 4px; margin-right: 8px; font-size: 12px;">Зона 3</div>
            </div>
            <div style="margin-top: 16px; display: flex; flex-direction: column; gap: 4px; align-items: center;">
                <div style="padding: 8px; background: var(--accent); border-radius: 4px; color: #000; font-weight: 600; font-size: 12px;">ЭКРАН</div>
                <?php foreach ($rows as $rowNum => $rowSeats): ?>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 30px; text-align: center; font-size: 12px;"><?= $rowNum ?></span>
                        <div style="display: flex; gap: 2px;">
                            <?php foreach ($rowSeats as $seat): 
                                $zoneClass = 'seat--zone' . $seat['price_zone'];
                            ?>
                                <div class="seat <?= $zoneClass ?>" style="width: 20px; height: 20px; font-size: 10px; display: flex; align-items: center; justify-content: center;">
                                    <?= $seat['seat_number'] ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <span style="width: 30px; text-align: center; font-size: 12px;"><?= $rowNum ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p style="margin-top: 20px;">
            <a href="halls.php" class="btn-link">← Назад к залам</a>
        </p>
    </main>
</div>

</body>
</html>

