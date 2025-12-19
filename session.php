<?php
$pageTitle = 'Выбор мест';
require_once 'header.php';

$session_id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT s.*, m.title AS movie_title, m.duration_minutes, m.age_rating,
           h.name AS hall_name
    FROM sessions s
    JOIN movies m ON s.movie_id = m.id
    JOIN halls h ON s.hall_id = h.id
    WHERE s.id = ?
");
$stmt->execute([$session_id]);
$session = $stmt->fetch();

if (!$session) {
    echo '<p>Сеанс не найден.</p>';
    require 'footer.php';
    exit;
}

// Получаем места для этого зала
$seats = $pdo->prepare("
    SELECT s.*, 
           EXISTS(
               SELECT 1 FROM order_tickets ot 
               WHERE ot.seat_id = s.id AND ot.session_id = ?
           ) AS is_busy
    FROM seats s
    WHERE s.hall_id = ?
    ORDER BY s.row_num, s.seat_num
");
$seats->execute([$session_id, $session['hall_id']]);
$seatsList = $seats->fetchAll();

// Группируем места по рядам
$seatsByRow = [];
foreach ($seatsList as $seat) {
    $row = $seat['row_num'];
    if (!isset($seatsByRow[$row])) {
        $seatsByRow[$row] = [];
    }
    $seatsByRow[$row][] = $seat;
}
?>
<main class="page">
    <div class="page__inner">
        <h1 class="h-page">Выбор мест</h1>
        
        <div class="session-info">
            <h2><?= esc($session['movie_title']) ?></h2>
            <p>Зал: <?= esc($session['hall_name']) ?></p>
            <p>Время: <?= date('d.m.Y H:i', strtotime($session['start_time'])) ?></p>
        </div>
        
        <div class="seats-selection">
            <div class="seats-screen">ЭКРАН</div>
            
            <div class="seats-grid">
                <?php foreach ($seatsByRow as $rowNum => $rowSeats): ?>
                    <div class="seats-row">
                        <span class="seats-row-label">Ряд <?= $rowNum ?></span>
                        <div class="seats-row-seats">
                            <?php foreach ($rowSeats as $seat): ?>
                                <button 
                                    class="seat-btn <?= $seat['is_busy'] ? 'seat-btn--busy' : '' ?>"
                                    data-seat-id="<?= $seat['id'] ?>"
                                    data-price="<?= $seat['price'] ?>"
                                    <?= $seat['is_busy'] ? 'disabled' : '' ?>
                                >
                                    <?= $seat['seat_num'] ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="seats-legend">
                <span><span class="legend-box"></span> Свободно</span>
                <span><span class="legend-box legend-box--busy"></span> Занято</span>
                <span><span class="legend-box legend-box--selected"></span> Выбрано</span>
            </div>
        </div>
        
        <form method="post" action="checkout.php" id="seats-form">
            <input type="hidden" name="session_id" value="<?= $session_id ?>">
            <input type="hidden" name="seat_ids" id="selected-seats">
            <button type="submit" class="btn btn--primary" id="submit-btn" disabled>Продолжить</button>
        </form>
    </div>
</main>

<script>
const selectedSeats = new Set();
const form = document.getElementById('seats-form');
const submitBtn = document.getElementById('submit-btn');
const seatIdsInput = document.getElementById('selected-seats');

document.querySelectorAll('.seat-btn:not(.seat-btn--busy)').forEach(btn => {
    btn.addEventListener('click', function() {
        const seatId = this.dataset.seatId;
        if (selectedSeats.has(seatId)) {
            selectedSeats.delete(seatId);
            this.classList.remove('seat-btn--selected');
        } else {
            selectedSeats.add(seatId);
            this.classList.add('seat-btn--selected');
        }
        
        seatIdsInput.value = Array.from(selectedSeats).join(',');
        submitBtn.disabled = selectedSeats.size === 0;
    });
});
</script>

<?php require 'footer.php'; ?>

