<?php
$pageTitle = 'Выбор мест';
require_once 'header.php';

$session_id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT s.*, m.title AS movie_title, m.duration_minutes, m.age_rating,
           h.name AS hall_name
    FROM sessions s
    JOIN movies m ON m.id = s.movie_id
    JOIN halls  h ON h.id = s.hall_id
    WHERE s.id = ?
");
$stmt->execute([$session_id]);
$session = $stmt->fetch();

if (!$session) {
    echo '<p>Сеанс не найден</p>';
    require 'footer.php';
    exit;
}

// места зала
$seatsStmt = $pdo->prepare("
    SELECT id, `row_number`, `seat_number`, price_zone
    FROM seats
    WHERE hall_id = ?
    ORDER BY `row_number` ASC, `seat_number` ASC
");
$seatsStmt->execute([$session['hall_id']]);
$seats = $seatsStmt->fetchAll();

// занятые (купленные) места — пока пусто, на будущее
$soldIds = [];

$rows = [];
foreach ($seats as $seat) {
    $rows[$seat['row_number']][] = $seat;
}
?>

<div class="seat-layout">
    <div class="seat-layout__panel">
        <div class="seat-steps">
            <div class="seat-step seat-step--done">Сеанс</div>
            <div class="seat-step seat-step--active">Места</div>
            <div class="seat-step">Оплата</div>
        </div>

        <div class="seat-header">
            <div>
                <div class="seat-header__time">
                    <?= date('H:i', strtotime($session['start_time'])) ?>,
                    <?= date('d.m.Y', strtotime($session['start_time'])) ?>
                </div>
                <div class="seat-header__movie"><?= esc($session['movie_title']) ?></div>
                <div class="seat-header__meta">
                    <?= esc($session['age_rating']) ?> · <?= (int)$session['duration_minutes'] ?> мин · <?= esc($session['hall_name']) ?>
                </div>
            </div>
            <div class="seat-header__price">
                от <strong><?= (int)$session['base_price'] ?> ₽</strong>
            </div>
        </div>

        <div class="seat-screen">ЭКРАН</div>

        <div class="seat-grid">
            <?php foreach ($rows as $rowNum => $rowSeats): ?>
                <div class="seat-row">
                    <div class="seat-row__label"><?= (int)$rowNum ?></div>
                    <div class="seat-row__seats">
                        <?php foreach ($rowSeats as $seat): ?>
                            <?php
                            $busy = in_array($seat['id'], $soldIds, true);
                            $zoneClass = 'seat--zone'.$seat['price_zone'];
                            ?>
                            <button
                                type="button"
                                class="seat <?= $zoneClass ?> <?= $busy ? 'seat--busy' : '' ?>"
                                data-seat-id="<?= $seat['id'] ?>"
                                data-seat-row="<?= $seat['row_number'] ?>"
                                data-seat-num="<?= $seat['seat_number'] ?>"
                                <?= $busy ? 'disabled' : '' ?>
                            >
                                <?= $seat['seat_number'] ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="seat-row__label"><?= (int)$rowNum ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="seat-legend">
            <span><span class="legend-box legend-box--zone1"></span> 340 ₽</span>
            <span><span class="legend-box legend-box--zone2"></span> 380 ₽</span>
            <span><span class="legend-box legend-box--zone3"></span> 420 ₽</span>
            <span><span class="legend-box legend-box--busy"></span> занято</span>
        </div>
    </div>

    <aside class="seat-layout__side">
        <h2 class="seat-side__title">Выбранные места</h2>
        <div id="selected-list" class="seat-side__list">
            <div class="seat-side__empty">Пока ничего не выбрано.</div>
        </div>
        <div class="seat-side__summary">
            <div>
                Мест: <span id="selected-count">0</span><br>
                Сумма: <span id="selected-total">0</span> ₽
            </div>
            <button id="seat-next" class="seat-next-btn" disabled>Далее</button>
        </div>
    </aside>
</div>

<script>
(function () {
    const basePrice = <?= (float)$session['base_price'] ?>;
    const seats = document.querySelectorAll('.seat');
    const list = document.getElementById('selected-list');
    const countEl = document.getElementById('selected-count');
    const totalEl = document.getElementById('selected-total');
    const nextBtn = document.getElementById('seat-next');

    const selected = new Map(); // key = seatId -> {row, num, price}

    function zoneFactor(zone) {
        if (zone === '2') return 1.1;
        if (zone === '3') return 1.2;
        return 1.0;
    }

    function renderList() {
        list.innerHTML = '';
        if (selected.size === 0) {
            list.innerHTML = '<div class="seat-side__empty">Пока ничего не выбрано.</div>';
        } else {
            selected.forEach((info, id) => {
                const div = document.createElement('div');
                div.className = 'seat-side__item';
                div.innerHTML = `<div>Ряд ${info.row}, место ${info.num}</div>
                                 <div>${info.price.toFixed(0)} ₽</div>`;
                list.appendChild(div);
            });
        }
        const count = selected.size;
        let total = 0;
        selected.forEach(info => total += info.price);
        countEl.textContent = count;
        totalEl.textContent = total.toFixed(0);
        nextBtn.disabled = count === 0;
    }

    seats.forEach(btn => {
        if (btn.classList.contains('seat--busy')) return;
        btn.addEventListener('click', () => {
            const id = btn.dataset.seatId;
            const row = btn.dataset.seatRow;
            const num = btn.dataset.seatNum;
            const zone = btn.className.match(/seat--zone(\d)/)?.[1] || '1';
            const price = basePrice * zoneFactor(zone);

            if (selected.has(id)) {
                selected.delete(id);
                btn.classList.remove('seat--active');
            } else {
                selected.set(id, {row, num, price});
                btn.classList.add('seat--active');
            }
            renderList();
        });
    });

    nextBtn.addEventListener('click', () => {
        // здесь потом будем переходить на оплату; пока просто alert
        alert('Следующий шаг (оплата) пока не реализован. Для курсовой достаточно показать выбор мест и итоговую сумму.');
    });
})();
</script>

<?php require 'footer.php'; ?>
