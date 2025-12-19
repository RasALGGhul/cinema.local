<?php
require_once 'header.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    echo '<p>Фильм не найден.</p>';
    require 'footer.php';
    exit;
}

$stmt = $pdo->prepare("
    SELECT m.*, g.name AS genre_name
    FROM movies m
    JOIN genres g ON g.id = m.genre_id
    WHERE m.id = ?
");
$stmt->execute([$id]);
$movie = $stmt->fetch();

if (!$movie) {
    echo '<p>Фильм не найден.</p>';
    require 'footer.php';
    exit;
}

// ближайшие сеансы
$sessionStmt = $pdo->prepare("
    SELECT s.*, h.name AS hall_name
    FROM sessions s
    JOIN halls h ON h.id = s.hall_id
    WHERE s.movie_id = ?
      AND s.start_time >= NOW()
    ORDER BY s.start_time ASC
");
$sessionStmt->execute([$id]);
$sessions = $sessionStmt->fetchAll();

$poster = $movie['poster_url'] ?: 'https://via.placeholder.com/240x340.png?text=Poster';
?>
<div class="movie-detail">
    <div class="movie-detail__body">
        <div style="display: flex; gap: 24px; margin-bottom: 32px;">
            <div style="flex-shrink: 0;">
                <img src="<?= esc($poster) ?>" alt="<?= esc($movie['title']) ?>" style="width: 200px; border-radius: 16px;">
            </div>
            <div>
                <div style="display: flex; align-items: start; justify-content: space-between; margin-bottom: 12px;">
                    <h1 style="margin-top: 0; margin-bottom: 0;"><?= esc($movie['title']) ?></h1>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <?php if (!empty($movie['teaser_url'])): ?>
                            <button id="trailer-btn" 
                                    class="trailer-btn"
                                    data-teaser-url="<?= esc($movie['teaser_url']) ?>"
                                    data-movie-title="<?= esc($movie['title']) ?>"
                                    title="Смотреть трейлер"
                                    style="background: var(--accent); border: none; border-radius: var(--radius-sm); padding: 8px 16px; cursor: pointer; color: #000; display: flex; align-items: center; gap: 6px; font-weight: 600; transition: all 0.2s;">
                                <span>▶</span> <span>Трейлер</span>
                            </button>
                        <?php endif; ?>
                        <?php if (isLoggedIn()): ?>
                            <button class="watchlist-btn watchlist-btn--inline" 
                                    data-movie-id="<?= $movie['id'] ?>"
                                    title="Добавить в избранное">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                                <span>В избранное</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="color: var(--text-muted); margin-bottom: 16px;">
                    <?= esc($movie['genre_name']) ?> · <?= (int)$movie['duration_minutes'] ?> мин · <?= esc($movie['age_rating']) ?>
                </div>
                <div>
                    <h3 style="margin-top: 0;">О фильме</h3>
                    <p><?= nl2br(esc($movie['description'])) ?></p>
                </div>
            </div>
        </div>
        <div class="movie-detail__sessions">
            <h2>Расписание сеансов</h2>
            <?php if (empty($sessions)): ?>
                <p>Сеансов пока нет.</p>
            <?php else: 
                // Группируем сеансы по датам
                $sessionsByDate = [];
                $months = [1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля', 5 => 'мая', 6 => 'июня',
                          7 => 'июля', 8 => 'августа', 9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря'];
                
                foreach ($sessions as $s) {
                    $dateKey = date('Y-m-d', strtotime($s['start_time']));
                    $day = (int)date('j', strtotime($s['start_time']));
                    $month = (int)date('n', strtotime($s['start_time']));
                    $monthName = $months[$month] ?? '';
                    $dateLabel = "$day $monthName";
                    
                    $dayName = '';
                    if ($dateKey === date('Y-m-d')) {
                        $dayName = 'Сегодня';
                    } elseif ($dateKey === date('Y-m-d', strtotime('+1 day'))) {
                        $dayName = 'Завтра';
                    }
                    
                    if (!isset($sessionsByDate[$dateKey])) {
                        $sessionsByDate[$dateKey] = [
                            'label' => $dayName ? "$dayName, $dateLabel" : $dateLabel,
                            'sessions' => []
                        ];
                    }
                    $sessionsByDate[$dateKey]['sessions'][] = $s;
                }
            ?>
                <div class="sessions-schedule">
                    <?php foreach ($sessionsByDate as $dateKey => $dateData): ?>
                        <div class="sessions-date-group">
                            <div class="sessions-date-group__header">
                                <div class="sessions-date-group__date"><?= esc($dateData['label']) ?></div>
                            </div>
                            <div class="sessions-date-group__times">
                                <?php foreach ($dateData['sessions'] as $s): ?>
                                    <button type="button" class="session-time-btn" 
                                            data-session-id="<?= (int)$s['id'] ?>" 
                                            data-movie-id="<?= (int)$movie['id'] ?>">
                                        <div class="session-time-btn__time"><?= date('H:i', strtotime($s['start_time'])) ?></div>
                                        <div class="session-time-btn__info">
                                            <span class="session-time-btn__price">от <?= (int)$s['base_price'] ?> ₽</span>
                                            <span class="session-time-btn__hall">зал <?= esc($s['hall_name']) ?></span>
                                        </div>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
            </div>
</div>

<script>
// Создаем CINEMA_DATA для работы модального окна бронирования (ДО загрузки main.js)
window.CINEMA_DATA = {
    selectedDate: '<?= date('Y-m-d') ?>',
    movies: [{
        id: <?= (int)$movie['id'] ?>,
        title: <?= json_encode($movie['title'], JSON_UNESCAPED_UNICODE) ?>,
        age: <?= json_encode($movie['age_rating'], JSON_UNESCAPED_UNICODE) ?>,
        genre: <?= json_encode($movie['genre_name'], JSON_UNESCAPED_UNICODE) ?>,
        duration: <?= (int)$movie['duration_minutes'] ?>,
        poster: <?= json_encode($poster, JSON_UNESCAPED_UNICODE) ?>,
        description: <?= json_encode($movie['description'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
        teaser_url: <?= json_encode($movie['teaser_url'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
        sessions: [],
        allSessions: [
            <?php foreach ($sessions as $s): ?>
            {
                id: <?= (int)$s['id'] ?>,
                hall: <?= json_encode($s['hall_name'], JSON_UNESCAPED_UNICODE) ?>,
                start_iso: <?= json_encode($s['start_time'], JSON_UNESCAPED_UNICODE) ?>,
                start_time: <?= json_encode(date('H:i', strtotime($s['start_time'])), JSON_UNESCAPED_UNICODE) ?>,
                price: <?= (int)$s['base_price'] ?>
            },
            <?php endforeach; ?>
        ]
    }]
};
</script>

<!-- МОДАЛЬНОЕ ОКНО БРОНИРОВАНИЯ -->
<div id="booking-modal" class="booking-modal booking-modal--hidden">
    <div class="booking-modal__backdrop"></div>
    <div class="booking-modal__dialog">
        <button class="booking-modal__close" type="button" id="booking-close">×</button>

        <div class="booking-modal__tabs">
            <button class="booking-tab booking-tab--active" data-tab="session">Сеанс</button>
            <button class="booking-tab" data-tab="seats">Места</button>
            <button class="booking-tab" data-tab="payment">Оплата</button>
        </div>

        <div class="booking-modal__content">
            <!-- ВКЛАДКА СЕАНС -->
            <div id="booking-tab-session" class="booking-tab-content booking-tab-content--active">
                <div class="booking-session-tab">
                    <div class="booking-session-tab__left">
                        <div id="booking-movie-poster" class="booking-session-tab__poster"></div>
                    </div>
                    <div class="booking-session-tab__right">
                        <div id="booking-movie-info" class="booking-movie-info"></div>
                        <div id="booking-sessions-list" class="booking-sessions-list"></div>
                    </div>
                </div>
            </div>

            <!-- ВКЛАДКА МЕСТА -->
            <div id="booking-tab-seats" class="booking-tab-content">
                <div class="booking-main">
                    <div id="booking-session-info" class="booking-session-info"></div>
                    <div id="booking-time-nav" class="booking-time-nav"></div>
                    <div id="booking-screen" class="booking-screen">ЭКРАН</div>
                    <div id="booking-seats" class="booking-seats"></div>
                    <div class="booking-legend">
                        <span><span class="legend-box legend-box--zone1"></span> <span class="legend-price">540₽</span></span>
                        <span><span class="legend-box legend-box--zone2"></span> <span class="legend-price">540₽</span></span>
                        <span><span class="legend-box legend-box--zone3"></span> <span class="legend-price">540₽</span></span>
                        <span><span class="legend-box legend-box--busy"></span> занято</span>
                    </div>
                </div>
                <aside class="booking-side">
                    <div class="booking-side__selected">
                        <h3>Выбранные места</h3>
                        <div id="booking-selected-list" class="booking-selected-list">
                            <div class="booking-selected-empty">Пока ничего не выбрано.</div>
                        </div>
                    </div>

                    <div class="booking-side__summary">
                        <div class="booking-summary-info">
                            Мест: <span id="booking-count">0</span><br>
                            Сумма: <span id="booking-total">0</span> ₽
                        </div>
                        <button id="booking-next" class="seat-next-btn" disabled>Далее</button>
                    </div>
                </aside>
            </div>

            <!-- ВКЛАДКА ОПЛАТА -->
            <div id="booking-tab-payment" class="booking-tab-content">
                <div class="booking-payment-tab">
                    <div class="booking-payment-tab__left">
                        <div id="booking-payment-session-info" class="booking-session-info"></div>
                        <div id="booking-payment-screen" class="booking-screen">ЭКРАН</div>
                        <div id="booking-payment-seats" class="booking-seats"></div>
                    </div>
                    <div class="booking-payment-tab__right">
                        <form id="booking-payment" class="booking-payment-form" method="post" action="checkout.php">
                            <input type="hidden" name="session_id" id="pay-session-id">
                            <input type="hidden" name="seat_ids" id="pay-seat-ids">
                            <input type="hidden" name="total_amount" id="pay-total">
                            <input type="hidden" id="pay-original-total">
                            <input type="hidden" name="promocode_id" id="pay-promocode-id">
                            <input type="hidden" name="discount_amount" id="pay-discount-amount">

                            <div class="payment-methods">
                                <label class="payment-method payment-method--active">
                                    <input type="radio" name="payment_method" value="card" checked>
                                    <span class="payment-method__icon">💳</span>
                                    <span class="payment-method__label">Банковская карта</span>
                                    <span class="payment-method__check">✓</span>
                                </label>
                            </div>

                            <div class="payment-form-section">
                                <h4>Введите данные</h4>
                                <label>
                                    Имя
                                    <input type="text" name="customer_name" placeholder="Ваше имя" required>
                                </label>
                                <label>
                                    Номер телефона
                                    <input type="tel" name="customer_phone" placeholder="+7 (___) ___-__-__" required>
                                </label>
                                <label>
                                    Электронная почта
                                    <input type="email" name="customer_email" placeholder="Введите почту, на которую мы пришлём билет. В следующий раз почту вводить не нужно." required>
                                </label>
                                <label class="promo-code-label">
                                    Промокод
                                    <div class="promo-code-input">
                                        <input type="text" name="promo_code" id="promo-code" placeholder="Введите промокод">
                                        <button type="button" id="apply-promo" class="promo-apply-btn">Применить</button>
                                    </div>
                                    <div id="promo-status" class="promo-status" style="display: none;"></div>
                                </label>
                            </div>

                            <div class="payment-order-details">
                                <h4>ДЕТАЛИ ЗАКАЗА <span class="info-icon">ℹ</span></h4>
                                <div id="payment-order-items"></div>
                                <div class="payment-total">
                                    <strong>К оплате</strong>
                                    <strong id="payment-total-amount">0 ₽</strong>
                                </div>
                            </div>

                            <div style="display: flex; gap: 10px; margin-bottom: 10px;">
                                <button type="button" id="booking-back-btn" class="payment-back-btn">
                                    <span>← Назад</span>
                                </button>
                                <button type="submit" class="payment-submit-btn" disabled style="flex: 1;"><span>Оплатить</span></button>
                            </div>
                            
                            <p class="payment-agreement">
                                Нажимая «оплатить», я принимаю условия <a href="/public-offer.php" target="_blank">Публичной оферты</a>, <a href="/user-agreement.php" target="_blank">Пользовательского соглашения</a>, а также ознакомлен и согласен с <a href="/loyalty-rules.php" target="_blank">Правилами системы лояльности</a>, <a href="/visit-rules.php" target="_blank">Правилами посещения кинотеатра</a> подробнее в <a href="/privacy-policy.php" target="_blank">Политике конфиденциальности</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.trailer-btn {
    background: var(--accent) !important;
    border: none !important;
    border-radius: var(--radius-sm) !important;
    padding: 8px 16px !important;
    cursor: pointer !important;
    color: #000 !important;
    display: flex !important;
    align-items: center !important;
    gap: 6px !important;
    font-weight: 600 !important;
    transition: all 0.2s !important;
}

.trailer-btn:hover {
    background: rgba(250, 204, 21, 0.9) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 4px 12px rgba(250, 204, 21, 0.4) !important;
}
</style>

<?php require 'footer.php'; ?>

<script>
// Инициализация после загрузки main.js
(function() {
    function initTrailerButton() {
        // Ждем, пока main.js загрузится и функции станут доступны
        function waitForMainJS() {
            if (window.openTrailerModal) {
                // Кнопка трейлера
                const trailerBtn = document.getElementById('trailer-btn');
                if (trailerBtn) {
                    // Удаляем старые обработчики, если есть
                    const newBtn = trailerBtn.cloneNode(true);
                    trailerBtn.parentNode.replaceChild(newBtn, trailerBtn);
                    
                    newBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const teaserUrl = this.dataset.teaserUrl;
                        const movieTitle = this.dataset.movieTitle;
                        if (teaserUrl && window.openTrailerModal) {
                            window.openTrailerModal(teaserUrl, movieTitle);
                        }
                    });
                }
            } else {
                // Если функции еще не загружены, ждем еще
                setTimeout(waitForMainJS, 100);
            }
        }
        
        // Начинаем проверку через небольшую задержку после загрузки DOM
        setTimeout(waitForMainJS, 500);
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(initTrailerButton, 100);
        });
    } else {
        setTimeout(initTrailerButton, 100);
    }
})();
</script>

<script>
// Работа с избранным
(function() {
    document.querySelectorAll('.watchlist-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const movieId = this.dataset.movieId;
            const isActive = this.classList.contains('watchlist-btn--active');
            
            fetch('/api/watchlist.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=${isActive ? 'remove' : 'add'}&movie_id=${movieId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (isActive) {
                        this.classList.remove('watchlist-btn--active');
                        this.title = 'Добавить в избранное';
                        const span = this.querySelector('span');
                        if (span) {
                            span.textContent = 'В избранное';
                        }
                    } else {
                        this.classList.add('watchlist-btn--active');
                        this.title = 'Удалить из избранного';
                        const span = this.querySelector('span');
                        if (span) {
                            span.textContent = 'В избранном';
                        }
                    }
                }
            });
        });
        
        // Проверяем, в избранном ли фильм
        if (<?= isLoggedIn() ? 'true' : 'false' ?>) {
            fetch(`/api/watchlist.php?action=check&movie_id=${btn.dataset.movieId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.in_watchlist) {
                        btn.classList.add('watchlist-btn--active');
                        btn.title = 'Удалить из избранного';
                        const span = btn.querySelector('span');
                        if (span) {
                            span.textContent = 'В избранном';
                        }
                    }
                });
        }
    });
})();
</script>
