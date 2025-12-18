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
                <h1 style="margin-top: 0; margin-bottom: 12px;"><?= esc($movie['title']) ?></h1>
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

<?php require 'footer.php'; ?>

<script>
// Инициализация после загрузки main.js
(function() {
    function initMoviePage() {
        // Кнопки сеансов на странице фильма
        document.querySelectorAll('.session-time-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const sessionId = parseInt(this.dataset.sessionId);
                const movieId = parseInt(this.dataset.movieId);
                
                if (movieId && sessionId) {
                    // Используем глобальные функции из main.js
                    if (window.openBookingModal) {
                        window.openBookingModal();
                    }
                    if (window.loadBookingMovieSessions) {
                        window.loadBookingMovieSessions(movieId);
                        setTimeout(() => {
                            if (window.loadBookingSession) {
                                window.loadBookingSession(sessionId);
                                setTimeout(() => {
                                    if (window.switchBookingTab) {
                                        window.switchBookingTab('seats');
                                    }
                                }, 300);
                            }
                        }, 100);
                    }
                }
            });
        });
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(initMoviePage, 100);
        });
    } else {
        setTimeout(initMoviePage, 100);
    }
})();
</script>
