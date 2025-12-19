<?php
require_once 'header.php';

$query = trim($_GET['q'] ?? '');
$pageTitle = $query ? 'Поиск: ' . esc($query) : 'Поиск фильмов';

$movies = [];
if (!empty($query)) {
    $searchTerm = '%' . $query . '%';
    $stmt = $pdo->prepare("
        SELECT m.*, g.name AS genre_name
        FROM movies m
        JOIN genres g ON g.id = m.genre_id
        WHERE m.is_active = 1
          AND (
              m.title LIKE ? 
              OR m.description LIKE ?
              OR m.director LIKE ?
              OR m.actors LIKE ?
          )
        ORDER BY 
            CASE 
                WHEN m.title LIKE ? THEN 1
                WHEN m.title LIKE ? THEN 2
                ELSE 3
            END,
            m.created_at DESC
        LIMIT 50
    ");
    
    $exactMatch = $query . '%';
    $stmt->execute([
        $searchTerm, $searchTerm, $searchTerm, $searchTerm,
        $exactMatch, $searchTerm
    ]);
    $movies = $stmt->fetchAll();
    
    // Загружаем сеансы для найденных фильмов
    $allSessionsStmt = $pdo->prepare("
        SELECT s.*, h.name AS hall_name
        FROM sessions s
        JOIN halls h ON h.id = s.hall_id
        WHERE s.movie_id = ?
          AND s.start_time >= NOW()
        ORDER BY s.start_time ASC
    ");
}
?>

<script>
// Создаем CINEMA_DATA для работы модального окна бронирования
window.CINEMA_DATA = {
    selectedDate: '<?= date('Y-m-d') ?>',
    movies: [
        <?php if (!empty($movies)): ?>
            <?php foreach ($movies as $movie): ?>
                <?php
                $poster = $movie['poster_url'] ?: 'https://via.placeholder.com/240x340.png?text=Poster';
                $allSessions = [];
                if (!empty($query)) {
                    $allSessionsStmt->execute([$movie['id']]);
                    $allSessions = $allSessionsStmt->fetchAll();
                }
                ?>
                {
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
                        <?php foreach ($allSessions as $s): ?>
                        {
                            id: <?= (int)$s['id'] ?>,
                            hall: <?= json_encode($s['hall_name'], JSON_UNESCAPED_UNICODE) ?>,
                            start_iso: <?= json_encode($s['start_time'], JSON_UNESCAPED_UNICODE) ?>,
                            start_time: <?= json_encode(date('H:i', strtotime($s['start_time'])), JSON_UNESCAPED_UNICODE) ?>,
                            price: <?= (int)$s['base_price'] ?>
                        },
                        <?php endforeach; ?>
                    ]
                },
            <?php endforeach; ?>
        <?php endif; ?>
    ]
};
</script>

<div class="page">
    <div class="page__inner">
        <div style="max-width: 1200px; margin: 0 auto;">
            <h1 class="h-page" style="margin-bottom: 24px;">Поиск фильмов</h1>
            
            <!-- Поисковая форма -->
            <div style="margin-bottom: 32px;">
                <form method="get" action="search.php" class="search-form">
                    <div style="display: flex; gap: 12px; align-items: stretch;">
                        <input 
                            type="text" 
                            name="q" 
                            value="<?= esc($query) ?>" 
                            placeholder="Введите название фильма, режиссера или актера..."
                            class="search-input"
                            autocomplete="off"
                            id="search-input"
                            style="flex: 1; padding: 12px 16px; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-elevated); color: var(--text-main); font-size: 16px;">
                        <button type="submit" class="seat-next-btn" style="padding: 12px 24px;">
                            Найти
                        </button>
                    </div>
                    <div id="search-suggestions" class="search-suggestions" style="display: none;"></div>
                </form>
            </div>

            <!-- Результаты поиска -->
            <?php if (!empty($query)): ?>
                <?php if (empty($movies)): ?>
                    <div class="empty-state">
                        <div class="empty-state__icon">🔍</div>
                        <h3 class="empty-state__title">Ничего не найдено</h3>
                        <p class="empty-state__text">Попробуйте изменить поисковый запрос</p>
                    </div>
                <?php else: ?>
                    <div style="margin-bottom: 16px; color: var(--text-muted);">
                        Найдено фильмов: <strong><?= count($movies) ?></strong>
                    </div>
                    <div class="schedule__movies-grid">
                        <?php foreach ($movies as $movie): ?>
                            <?php 
                            $poster = $movie['poster_url'] ?: 'https://via.placeholder.com/260x360.png?text=Poster';
                            ?>
                            <article class="movie-card" 
                                     data-movie-id="<?= $movie['id'] ?>"
                                     style="cursor: pointer;">
                                <div class="movie-card__poster-wrap">
                                    <img src="<?= esc($poster) ?>" alt="<?= esc($movie['title']) ?>"
                                         class="movie-card__poster">
                                    <div class="movie-card__age"><?= esc($movie['age_rating']) ?></div>
                                    <div class="movie-card__play-overlay">▶</div>
                                </div>
                                <div class="movie-card__body">
                                    <h3 class="movie-card__title"><?= esc($movie['title']) ?></h3>
                                    <div class="movie-card__meta">
                                        <?= esc($movie['genre_name']) ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state__icon">🔍</div>
                    <h3 class="empty-state__title">Начните поиск</h3>
                    <p class="empty-state__text">Введите название фильма, режиссера или актера в поле поиска</p>
                </div>
            <?php endif; ?>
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
// Автодополнение поиска
(function() {
    const searchInput = document.getElementById('search-input');
    const suggestionsDiv = document.getElementById('search-suggestions');
    let searchTimeout = null;
    
    if (!searchInput || !suggestionsDiv) return;
    
    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        
        clearTimeout(searchTimeout);
        
        if (query.length < 2) {
            suggestionsDiv.style.display = 'none';
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(`/api/movie_search.php?q=${encodeURIComponent(query)}&limit=5`)
                .then(response => response.json())
                .then(data => {
                    if (data.movies && data.movies.length > 0) {
                        suggestionsDiv.innerHTML = data.movies.map(movie => `
                            <a href="/movie.php?id=${movie.id}" class="search-suggestion-item">
                                <img src="${movie.poster || 'https://via.placeholder.com/40x60.png'}" alt="" style="width: 40px; height: 60px; object-fit: cover; border-radius: 4px;">
                                <div>
                                    <div style="font-weight: 600;">${movie.title}</div>
                                    <div style="font-size: 12px; color: var(--text-muted);">${movie.genre}</div>
                                </div>
                            </a>
                        `).join('');
                        suggestionsDiv.style.display = 'block';
                    } else {
                        suggestionsDiv.style.display = 'none';
                    }
                })
                .catch(() => {
                    suggestionsDiv.style.display = 'none';
                });
        }, 300);
    });
    
    // Скрываем подсказки при клике вне
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !suggestionsDiv.contains(e.target)) {
            suggestionsDiv.style.display = 'none';
        }
    });
})();

// Обработка кликов по карточкам фильмов на странице поиска
// Используется общий обработчик из main.js через initMovieCards
</script>

<style>
.search-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: var(--bg-elevated);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-md);
    margin-top: 8px;
    max-height: 400px;
    overflow-y: auto;
    box-shadow: var(--shadow-soft);
    z-index: 1000;
}

.search-suggestion-item {
    display: flex;
    gap: 12px;
    padding: 12px;
    text-decoration: none;
    color: var(--text-main);
    border-bottom: 1px solid var(--border-subtle);
    transition: background var(--transition-fast);
}

.search-suggestion-item:last-child {
    border-bottom: none;
}

.search-suggestion-item:hover {
    background: var(--bg-elevated-soft);
}

.search-form {
    position: relative;
}

/* Стили для карточек фильмов на странице поиска */
.schedule__movies-grid .movie-card {
    cursor: pointer;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.schedule__movies-grid .movie-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.6);
}
</style>

<?php require 'footer.php'; ?>

