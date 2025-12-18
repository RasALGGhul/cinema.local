<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

// Известные ID фильмов на TMDB (можно расширить список)
$tmdbMovies = [
    'Интерстеллар' => 157336,
    'Дюна: Часть вторая' => 693134,
    'Джон Уик 4' => 603692,
    'Оппенгеймер' => 872585,
    'Барби' => 346698,
    'Мстители: Финал' => 299534,
    'Начало' => 27205,
    'Темный рыцарь' => 155,
    'Зеленая миля' => 497,
    'Побег из Шоушенка' => 278,
];

// Получаем фильмы из БД
$dbMovies = $pdo->query("SELECT id, title FROM movies WHERE is_active = 1 ORDER BY title")->fetchAll();

$results = [];

// Для каждого фильма формируем ссылку на TMDB
foreach ($dbMovies as $dbMovie) {
    $title = $dbMovie['title'];
    
    // Если есть известный ID - используем прямую ссылку
    if (isset($tmdbMovies[$title])) {
        $tmdbId = $tmdbMovies[$title];
        $tmdbUrl = "https://www.themoviedb.org/movie/{$tmdbId}";
    } else {
        // Иначе - ссылка на поиск по названию
        $tmdbUrl = "https://www.themoviedb.org/search?query=" . urlencode($title);
    }
    
    $results[] = [
        'title' => $title,
        'tmdb_url' => $tmdbUrl,
        'tmdb_id' => isset($tmdbMovies[$title]) ? $tmdbMovies[$title] : null,
        'db_id' => $dbMovie['id']
    ];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Ссылки на фильмы TMDB</title>
    <link rel="stylesheet" href="/assets/css/main.css">
    <style>
        .movie-item {
            margin-bottom: 20px;
            padding: 16px;
            background: rgba(15, 23, 42, 0.6);
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.1);
        }
        .movie-item h3 {
            margin-top: 0;
            margin-bottom: 12px;
            color: #facc15;
        }
        .tmdb-link {
            word-break: break-all;
            font-family: monospace;
            font-size: 13px;
            background: rgba(15, 23, 42, 0.8);
            padding: 12px;
            border-radius: 8px;
            margin: 8px 0;
            color: #e5e7eb;
            border: 1px solid rgba(148, 163, 184, 0.2);
            display: block;
        }
        .copy-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            margin-top: 8px;
            transition: all 0.3s ease;
        }
        .copy-btn:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
        .open-btn {
            background: linear-gradient(135deg, #01d277 0%, #01b86a 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            margin-top: 8px;
            margin-left: 8px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .open-btn:hover {
            background: linear-gradient(135deg, #01b86a 0%, #01995a 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(1, 210, 119, 0.4);
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
        }
        .badge-direct {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
        }
        .badge-search {
            background: rgba(250, 204, 21, 0.2);
            color: #facc15;
        }
    </style>
</head>
<body class="admin-body">

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar__title">CinemaPoint Admin</div>
        <a href="index.php" class="admin-sidebar__link">Главная</a>
        <a href="movies.php" class="admin-sidebar__link admin-sidebar__link--active">Фильмы</a>
        <a href="sessions.php" class="admin-sidebar__link">Сеансы</a>
        <a href="halls.php" class="admin-sidebar__link">Залы</a>
        <a href="orders.php" class="admin-sidebar__link">Заказы</a>
        <a href="promocodes.php" class="admin-sidebar__link">Промокоды</a>
        <a href="/index.php" class="admin-sidebar__link">На сайт</a>
        <a href="/logout.php" class="admin-sidebar__link">Выход</a>
    </aside>

    <main class="admin-main">
        <h1>🔗 Ссылки на фильмы TMDB</h1>

        <div style="margin-bottom: 24px; padding: 16px; background: rgba(15, 23, 42, 0.5); border-radius: 12px; border: 1px solid rgba(148, 163, 184, 0.1);">
            <p style="margin: 0; color: var(--text-muted); font-size: 14px;">
                💡 <strong>Инструкция:</strong> Для каждого фильма показана ссылка на TMDB. 
                Для известных фильмов - прямая ссылка на страницу фильма, для остальных - ссылка на поиск.
            </p>
        </div>

        <?php if ($results): ?>
            <?php foreach ($results as $movie): ?>
                <div class="movie-item">
                    <h3>
                        <?= esc($movie['title']) ?>
                        <?php if ($movie['tmdb_id']): ?>
                            <span class="badge badge-direct">Прямая ссылка</span>
                        <?php else: ?>
                            <span class="badge badge-search">Ссылка на поиск</span>
                        <?php endif; ?>
                    </h3>
                    
                    <div class="tmdb-link" id="link-<?= $movie['db_id'] ?>">
                        <?= esc($movie['tmdb_url']) ?>
                    </div>
                    
                    <div>
                        <button class="copy-btn" onclick="copyToClipboard('link-<?= $movie['db_id'] ?>', this)">
                            📋 Копировать ссылку
                        </button>
                        <a href="<?= esc($movie['tmdb_url']) ?>" target="_blank" class="open-btn">
                            🔗 Открыть на TMDB
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="padding: 40px; text-align: center; color: var(--text-muted);">
                <p>Нет активных фильмов в базе данных.</p>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
function copyToClipboard(elementId, button) {
    const element = document.getElementById(elementId);
    const text = element.textContent.trim();
    
    navigator.clipboard.writeText(text).then(function() {
        const originalText = button.textContent;
        button.textContent = '✅ Скопировано!';
        button.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
        
        setTimeout(function() {
            button.textContent = originalText;
            button.style.background = 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)';
        }, 2000);
    }).catch(function(err) {
        alert('Ошибка копирования: ' + err);
    });
}
</script>

</body>
</html>
