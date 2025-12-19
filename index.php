<?php
$pageTitle = 'CinemaPoint — Афиша кино';
require_once 'header.php';

// 1. выбранная дата (из календаря)
$today = new DateTime('today');
$selectedDate = $_GET['date'] ?? $today->format('Y-m-d');

try {
    $selected = new DateTime($selectedDate);
} catch (Exception $e) {
    $selected = $today;
}
$selectedDate = $selected->format('Y-m-d');

// 2. список ВСЕХ фильмов для карусели (без фильтрации)
$allMoviesStmt = $pdo->query("
    SELECT m.*, g.name AS genre_name
    FROM movies m
    JOIN genres g ON g.id = m.genre_id
    WHERE m.is_active = 1
    ORDER BY m.created_at DESC
");
$allMovies = $allMoviesStmt->fetchAll();

// 2a. список фильмов для афиши (с фильтрацией по жанру)
$genreFilter = isset($_GET['genre']) ? (int)$_GET['genre'] : 0;
$whereClause = "WHERE m.is_active = 1";
$params = [];

if ($genreFilter > 0) {
    $whereClause .= " AND m.genre_id = ?";
    $params[] = $genreFilter;
}

$sql = "
    SELECT m.*, g.name AS genre_name
    FROM movies m
    JOIN genres g ON g.id = m.genre_id
    $whereClause
    ORDER BY m.created_at DESC
";

if (!empty($params)) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
} else {
    $stmt = $pdo->query($sql);
}
$movies = $stmt->fetchAll();

// 3. сеансы по выбранной дате (для отображения на главной)
$sessionStmt = $pdo->prepare("
    SELECT s.*, h.name AS hall_name
    FROM sessions s
    JOIN halls h ON h.id = s.hall_id
    WHERE s.movie_id = ?
      AND DATE(s.start_time) = ?
    ORDER BY s.start_time ASC
");

// 3a. все сеансы для фильма (для модального окна)
$allSessionsStmt = $pdo->prepare("
    SELECT s.*, h.name AS hall_name
    FROM sessions s
    JOIN halls h ON h.id = s.hall_id
    WHERE s.movie_id = ?
      AND s.start_time >= NOW()
    ORDER BY s.start_time ASC
");

// 4. для календаря: дни, в которые вообще есть сеансы
$datesWithSessions = [];
$datesQuery = $pdo->query("
    SELECT DATE(start_time) AS d
    FROM sessions
    GROUP BY DATE(start_time)
");
foreach ($datesQuery as $row) {
    $datesWithSessions[$row['d']] = true;
}

// 5. данные для карусели (все фильмы с сеансами)
$bannerFrontMovies = [];
foreach ($allMovies as $movie) {
    // Все сеансы для модального окна
    $allSessionsStmt->execute([$movie['id']]);
    $allSessions = $allSessionsStmt->fetchAll();
    
    $bannerFrontMovies[] = [
        'id'            => (int)$movie['id'],
        'title'         => $movie['title'],
        'age'           => $movie['age_rating'],
        'genre'         => $movie['genre_name'],
        'duration'      => (int)$movie['duration_minutes'],
        'poster'        => $movie['poster_url'] ?: '',
        'background'    => $movie['background_url'] ?: '',
        'description'   => $movie['description'] ?: '',
        'teaser_url'    => $movie['teaser_url'] ?: '',
        'allSessions' => array_map(function ($s) {
            return [
                'id'         => (int)$s['id'],
                'hall'       => $s['hall_name'],
                'start_iso'  => $s['start_time'],
                'start_time' => date('H:i', strtotime($s['start_time'])),
                'price'      => (int)$s['base_price'],
            ];
        }, $allSessions),
    ];
}

// 6. данные, которые отдаём на фронт (JS) для модального окна:
$frontMovies = [];

foreach ($movies as $movie) {
    $sessionStmt->execute([$movie['id'], $selectedDate]);
    $sessions = $sessionStmt->fetchAll();
    
    // Все сеансы для модального окна
    $allSessionsStmt->execute([$movie['id']]);
    $allSessions = $allSessionsStmt->fetchAll();

    $frontMovies[] = [
        'id'          => (int)$movie['id'],
        'title'       => $movie['title'],
        'age'         => $movie['age_rating'],
        'genre'       => $movie['genre_name'],
        'duration'    => (int)$movie['duration_minutes'],
        'poster'      => $movie['poster_url'] ?: '',
        'description' => $movie['description'] ?: '',
        'teaser_url'  => $movie['teaser_url'] ?: '',
        'sessions'    => array_map(function ($s) {
            return [
                'id'         => (int)$s['id'],
                'hall'       => $s['hall_name'],
                'start_iso'  => $s['start_time'],
                'start_time' => date('H:i', strtotime($s['start_time'])),
                'price'      => (int)$s['base_price'],
            ];
        }, $sessions),
        'allSessions' => array_map(function ($s) {
            return [
                'id'         => (int)$s['id'],
                'hall'       => $s['hall_name'],
                'start_iso'  => $s['start_time'],
                'start_time' => date('H:i', strtotime($s['start_time'])),
                'price'      => (int)$s['base_price'],
            ];
        }, $allSessions),
    ];
}

// месяц календаря (берём месяц выбранной даты)
$year  = (int)$selected->format('Y');
$month = (int)$selected->format('m');
$firstOfMonth = new DateTime("$year-$month-01");
$firstWeekday = (int)$firstOfMonth->format('N'); // 1 (пн) - 7 (вс)
$daysInMonth  = (int)$firstOfMonth->format('t');

// сегодняшняя дата строкой
$todayStr = $today->format('Y-m-d');
?>
<script>
    window.CINEMA_DATA = <?= json_encode([
        'selectedDate'      => $selectedDate,
        'movies'            => $frontMovies,
        'allMovies'         => $bannerFrontMovies, // Все фильмы для карусели
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>

<!-- БАННЕР-КАРУСЕЛЬ -->
<section class="hero-banner">
    <div class="hero-banner__container">
        <?php 
        // Выбираем случайные фильмы для карусели (до 5 штук) из ВСЕХ фильмов
        $bannerMovies = [];
        if (!empty($allMovies)) {
            // Используем array_rand для более надежного случайного выбора
            $count = min(5, count($allMovies));
            $randomKeys = array_rand($allMovies, $count);
            // Если выбран только один ключ, array_rand вернет число, а не массив
            if (!is_array($randomKeys)) {
                $randomKeys = [$randomKeys];
            }
            // Собираем случайные фильмы
            foreach ($randomKeys as $key) {
                $bannerMovies[] = $allMovies[$key];
            }
        }
        
        if (!empty($bannerMovies)): 
            foreach ($bannerMovies as $index => $bannerMovie): 
                // Используем background_url для баннеров (большое изображение), если нет - используем poster_url
                $bannerImage = $bannerMovie['background_url'] ?: $bannerMovie['poster_url'] ?: 'https://via.placeholder.com/1920x600.png?text=Banner';
                $movieId = (int)$bannerMovie['id'];
                $movieTitle = esc($bannerMovie['title']);
        ?>
            <div class="hero-banner__slide <?= $index === 0 ? 'hero-banner__slide--active' : '' ?>" 
                 data-slide-index="<?= $index ?>" 
                 data-movie-id="<?= $movieId ?>"
                 data-movie-title="<?= $movieTitle ?>"
                 style="cursor: pointer;">
                <div class="hero-banner__image" style="background-image: url('<?= esc($bannerImage) ?>'); background-size: 100% 100%; background-position: center; background-repeat: no-repeat;"></div>
                <div class="hero-banner__overlay"></div>
                <div class="hero-banner__content">
                    <div class="hero-banner__age"><?= esc($bannerMovie['age_rating']) ?></div>
                    <h1 class="hero-banner__title"><?= $movieTitle ?></h1>
                </div>
            </div>
        <?php 
            endforeach; 
        endif; 
        ?>
        <div class="hero-banner__dots">
            <?php for ($i = 0; $i < min(5, count($bannerMovies)); $i++): ?>
                <span class="hero-banner__dot <?= $i === 0 ? 'hero-banner__dot--active' : '' ?>" data-dot-index="<?= $i ?>"></span>
            <?php endfor; ?>
        </div>
        <button class="hero-banner__arrow hero-banner__arrow--prev" aria-label="Предыдущий слайд" type="button">←</button>
        <button class="hero-banner__arrow hero-banner__arrow--next" aria-label="Следующий слайд" type="button">→</button>
    </div>
</section>

<div class="layout-main">
    <section class="schedule" style="grid-column: 1 / -1;">
        <header class="schedule__header">
            <h2 class="schedule__title">
                Афиша кино в городе Калининграде
                <span class="schedule__date-label">
                    <?= $selected->format('j.m.Y') ?>
                </span>
            </h2>
        </header>

        <?php 
        // Фильтруем фильмы - показываем только те, у которых есть сеансы на выбранную дату
        $moviesWithSessions = array_filter($frontMovies, function($movie) {
            return !empty($movie['sessions']);
        });
        ?>
        
        <?php if (empty($moviesWithSessions)): ?>
            <div class="empty-state">
                <div class="empty-state__icon">📅</div>
                <h3 class="empty-state__title">Сеансов нет</h3>
                <p class="empty-state__text">На выбранную дату нет доступных сеансов</p>
            </div>
        <?php else: ?>
            <div class="schedule__movies-grid">
                <?php foreach ($moviesWithSessions as $movie): ?>
                    <?php $poster = $movie['poster'] ?: 'https://via.placeholder.com/260x360.png?text=Poster'; ?>
                    <article class="movie-card"
                             data-movie-id="<?= $movie['id'] ?>">
                        <div class="movie-card__poster-wrap">
                            <img src="<?= esc($poster) ?>" alt="<?= esc($movie['title']) ?>"
                                 class="movie-card__poster">
                            <div class="movie-card__age"><?= esc($movie['age']) ?></div>
                            <?php if (isLoggedIn()): ?>
                                <button class="watchlist-btn" 
                                        data-movie-id="<?= $movie['id'] ?>"
                                        title="Добавить в избранное">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                    </svg>
                                </button>
                            <?php endif; ?>
                            <div class="movie-card__play-overlay">▶</div>
                        </div>
                        <div class="movie-card__body">
                            <h3 class="movie-card__title"><?= esc($movie['title']) ?></h3>
                            <div class="movie-card__meta">
                                <?= esc($movie['genre']) ?>
                            </div>
                            <?php 
                            $firstSession = $movie['sessions'][0];
                            ?>
                            <div class="movie-card__session-info">
                                <span class="movie-card__time"><?= esc($firstSession['start_time']) ?></span>
                                <span class="movie-card__price">от <?= $firstSession['price'] ?> ₽</span>
                                <span class="movie-card__hall">зал <?= esc($firstSession['hall']) ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- МОДАЛЬНОЕ ОКНО КАЛЕНДАРЯ -->
<div id="calendar-modal" class="calendar-modal calendar-modal--hidden">
    <div class="calendar-modal__backdrop"></div>
    <div class="calendar-modal__dialog">
        <button class="calendar-modal__close" type="button" id="calendar-close">×</button>
        <div class="calendar-card">
            <div class="calendar-card__header">
                <div>
                    <div class="calendar-card__title">Календарь сеансов</div>
                    <div class="calendar-card__subtitle">
                        выберите дату
                    </div>
                </div>
            </div>

            <div class="calendar-grid">
                <div class="calendar-grid__weekdays">
                    <span>Пн</span><span>Вт</span><span>Ср</span><span>Чт</span><span>Пт</span><span>Сб</span><span>Вс</span>
                </div>
                <div class="calendar-grid__days">
                    <?php
                    // пустые ячейки до первого дня
                    for ($i = 1; $i < $firstWeekday; $i++): ?>
                        <span class="calendar-day calendar-day--empty"></span>
                    <?php endfor; ?>

                    <?php for ($d = 1; $d <= $daysInMonth; $d++):
                        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                        $hasSessions = isset($datesWithSessions[$dateStr]);
                        $isPast = $dateStr < $todayStr;
                        $classes = 'calendar-day';
                        if ($dateStr === $selectedDate) $classes .= ' calendar-day--active';
                        if ($hasSessions) $classes .= ' calendar-day--has';
                        if ($dateStr === $todayStr) $classes .= ' calendar-day--today';
                        if ($isPast) $classes .= ' calendar-day--past';
                        ?>
                        <?php if ($isPast): ?>
                            <span class="<?= $classes ?>" title="Прошедшая дата">
                                <?= $d ?>
                            </span>
                        <?php else: ?>
                            <button
                                class="<?= $classes ?>"
                                onclick="window.location='index.php?date=<?= $dateStr ?>';"
                            >
                                <?= $d ?>
                            </button>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
                <div class="calendar-legend">
                    <span><span class="calendar-dot calendar-dot--has"></span>есть сеансы</span>
                    <span><span class="calendar-dot calendar-dot--selected"></span>выбранная дата</span>
                </div>
            </div>
        </div>
    </div>
</div>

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

<script>
// Работа с избранным на главной странице
(function() {
    if (!<?= isLoggedIn() ? 'true' : 'false' ?>) return;
    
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
                    } else {
                        this.classList.add('watchlist-btn--active');
                    }
                }
            });
        });
        
        // Проверяем, в избранном ли фильм
        fetch(`/api/watchlist.php?action=check&movie_id=${btn.dataset.movieId}`)
            .then(response => response.json())
            .then(data => {
                if (data.in_watchlist) {
                    btn.classList.add('watchlist-btn--active');
                }
            });
    });
})();
</script>

<?php require 'footer.php'; ?>
