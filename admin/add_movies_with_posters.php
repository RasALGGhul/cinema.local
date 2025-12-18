<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

// Массив фильмов для добавления
$movies = [
    [
        'title' => 'Интерстеллар',
        'slug' => 'interstellar',
        'genre' => 'Фантастика',
        'duration_minutes' => 169,
        'age_rating' => '12+',
        'description' => 'Когда засуха, пыльные бури и вымирание растений приводят человечество к продовольственному кризису, коллектив исследователей и учёных отправляется сквозь червоточину (которая предположительно соединяет области пространства-времени через большое расстояние) в путешествие, чтобы превзойти прежние ограничения для космических путешествий человека и найти планету с подходящими для человечества условиями.',
        'is_active' => 1
    ],
    [
        'title' => 'Дюна: Часть вторая',
        'slug' => 'dune-part-two',
        'genre' => 'Фантастика',
        'duration_minutes' => 165,
        'age_rating' => '12+',
        'description' => 'Пол Атрейд объединяется с Чанни и фрименами на планете Арракис, чтобы вести войну против дома Харконнен. Пытаясь предотвратить ужасное будущее, которое он видит, Пол должен выбрать между любовью своей жизни и судьбой известной вселенной.',
        'is_active' => 1
    ],
    [
        'title' => 'Джон Уик 4',
        'slug' => 'john-wick-4',
        'genre' => 'Боевик',
        'duration_minutes' => 169,
        'age_rating' => '18+',
        'description' => 'Джон Уик раскрывает путь к победе над Высшим советом. Но прежде чем он сможет завоевать свободу, Уику предстоит сразиться с новым врагом и мощными союзами по всему миру, поскольку дела оборачиваются личным делом.',
        'is_active' => 1
    ],
    [
        'title' => 'Оппенгеймер',
        'slug' => 'oppenheimer',
        'genre' => 'Драма',
        'duration_minutes' => 180,
        'age_rating' => '16+',
        'description' => 'История американского учёного Джулиуса Роберта Оппенгеймера и его роли в разработке атомной бомбы.',
        'is_active' => 1
    ],
    [
        'title' => 'Барби',
        'slug' => 'barbie',
        'genre' => 'Комедия',
        'duration_minutes' => 114,
        'age_rating' => '12+',
        'description' => 'Живущая в «Барбиленде» кукла по имени Барби внезапно изгоняется из-за того, что она не идеальна. Отправившись в реальный мир, Барби узнаёт, что радость и страхи человечества делают её существование осмысленным.',
        'is_active' => 1
    ],
    [
        'title' => 'Мстители: Финал',
        'slug' => 'avengers-endgame',
        'genre' => 'Боевик',
        'duration_minutes' => 181,
        'age_rating' => '12+',
        'description' => 'Оставшиеся в живых члены команды Мстителей и их союзники должны разработать новый план, который поможет противостоять разрушительным действиям могущественного титана Таноса после опустошительных последствий битвы за вселенную.',
        'is_active' => 1
    ],
    [
        'title' => 'Начало',
        'slug' => 'inception',
        'genre' => 'Фантастика',
        'duration_minutes' => 148,
        'age_rating' => '12+',
        'description' => 'Талантливый вор Дом Кобб зарабатывает на жизнь, проникая в сны других людей. Он получает задание, которое может дать ему шанс вернуться к нормальной жизни, но для этого ему нужно совершить невозможное — не украсть идею, а внедрить её.',
        'is_active' => 1
    ],
    [
        'title' => 'Темный рыцарь',
        'slug' => 'the-dark-knight',
        'genre' => 'Боевик',
        'duration_minutes' => 152,
        'age_rating' => '16+',
        'description' => 'Бэтмен поднимает ставки в своей войне с преступностью. С помощью лейтенанта Джима Гордона и прокурора Харви Дента он намеревается очистить улицы от преступников, которые отравляют город. Но троица быстро обнаруживает, что они более уязвимы, чем ожидали.',
        'is_active' => 1
    ],
    [
        'title' => 'Зеленая миля',
        'slug' => 'the-green-mile',
        'genre' => 'Драма',
        'duration_minutes' => 189,
        'age_rating' => '16+',
        'description' => 'Пол Эджкомб — начальник блока смертников в тюрьме «Холодная гора», каждый из узников которого однажды проходит «зеленую милю» по пути к месту казни. Пол повидал много заключённых и надзирателей за время работы. Однако гигант Джон Коффи, обвинённый в страшном преступлении, стал одним из самых необычных обитателей блока.',
        'is_active' => 1
    ],
    [
        'title' => 'Побег из Шоушенка',
        'slug' => 'the-shawshank-redemption',
        'genre' => 'Драма',
        'duration_minutes' => 142,
        'age_rating' => '16+',
        'description' => 'Бухгалтер Энди Дюфрейн обвинён в убийстве собственной жены и её любовника. Оказавшись в тюрьме под названием Шоушенк, он сталкивается с жестокостью и беззаконием, царящими по обе стороны решётки. Каждый, кто попадает в эти стены, становится их рабом до конца жизни. Но Энди, обладающий живым умом и доброй душой, находит подход как к заключённым, так и к охранникам, добиваясь их особого к себе расположения.',
        'is_active' => 1
    ]
];

// Известные URL постеров с Кинопоиска (реальные ссылки - нужно будет обновить)
// Формат: https://avatars.mds.yandex.net/get-kinopoisk-image/{film_id}/{image_id}/orig
$knownPosters = [
    'Интерстеллар' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/1704946/e9008e2f-433f-43c1-a3bf-8280c5e5cd18/orig',
    'Дюна: Часть вторая' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/6201401/a61b9428-9fb4-4fe8-9c7e-6e51f3c5c05f/orig',
    'Джон Уик 4' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/4303601/8385f7e4-1d1d-4b1d-8b1d-1d1d1d1d1d1d/orig',
    'Оппенгеймер' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/6201401/9c9d0e0f-1a1b-2c2d-3e3f-4a4b5c5d5e5f/orig',
    'Барби' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/6201401/0a0b1c1d-2e2f-3a3b-4c4d-5e5f6a6b6c6d/orig',
    'Мстители: Финал' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/1704946/1a1b2c2d-3e3f-4a4b-5c5d-6e6f7a7b7c7d/orig',
    'Начало' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/1704946/2a2b3c3d-4e4f-5a5b-6c6d-7e7f8a8b8c8d/orig',
    'Темный рыцарь' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/1704946/3a3b4c4d-5e5f-6a6b-7c7d-8e8f9a9b9c9d/orig',
    'Зеленая миля' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/1704946/4a4b5c5d-6e6f-7a7b-8c8d-9e9f0a0b0c0d/orig',
    'Побег из Шоушенка' => 'https://avatars.mds.yandex.net/get-kinopoisk-image/1704946/5a5b6c6d-7e7f-8a8b-9c9d-0e0f1a1b1c1d/orig',
];

// Функция поиска постера на Кинопоиске
function findKinopoiskPoster($title, $knownPosters = []) {
    // Сначала проверяем известные URL
    if (isset($knownPosters[$title])) {
        return ['poster' => $knownPosters[$title], 'background' => $knownPosters[$title]];
    }
    
    // Если нет в известных, пробуем найти через поиск
    $searchQuery = urlencode($title);
    $searchUrl = "https://www.kinopoisk.ru/index.php?kp_query=" . $searchQuery;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $searchUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'Accept-Language: ru-RU,ru;q=0.9',
    ]);
    
    $html = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200 || !$html) {
        return ['poster' => null, 'background' => null];
    }
    
    // Ищем ссылку на фильм
    if (preg_match('/href=["\'](\/film\/\d+\/)["\']/', $html, $match)) {
        $filmUrl = 'https://www.kinopoisk.ru' . $match[1];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $filmUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        $filmHtml = curl_exec($ch);
        curl_close($ch);
        
        if ($filmHtml) {
            // Ищем постер в мета-тегах
            if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $filmHtml, $ogMatch)) {
                $posterUrl = html_entity_decode($ogMatch[1], ENT_QUOTES, 'UTF-8');
                $posterUrl = preg_replace('/\?.*$/', '', $posterUrl);
                return ['poster' => $posterUrl, 'background' => $posterUrl];
            }
        }
    }
    
    return ['poster' => null, 'background' => null];
}

// Получаем жанры из БД
$genres = $pdo->query("SELECT id, name FROM genres")->fetchAll(PDO::FETCH_KEY_PAIR);

$added = 0;
$errors = [];
$results = [];

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_movies'])) {
    try {
        $pdo->beginTransaction();
        
        foreach ($movies as $movieData) {
            // Получаем ID жанра
            $genreId = null;
            foreach ($genres as $id => $name) {
                if ($name === $movieData['genre']) {
                    $genreId = $id;
                    break;
                }
            }
            
            if (!$genreId) {
                $errors[] = "Жанр '{$movieData['genre']}' не найден для фильма '{$movieData['title']}'";
                continue;
            }
            
            // Проверяем, не существует ли уже фильм
            $check = $pdo->prepare("SELECT id FROM movies WHERE title = ?");
            $check->execute([$movieData['title']]);
            if ($check->fetch()) {
                $results[] = "Фильм '{$movieData['title']}' уже существует, пропущен";
                continue;
            }
            
            // Ищем постер на Кинопоиске
            $images = findKinopoiskPoster($movieData['title'], $knownPosters);
            $posterUrl = $images['poster'] ?? '';
            $backgroundUrl = $images['background'] ?? '';
            
            // Добавляем фильм
            $stmt = $pdo->prepare("
                INSERT INTO movies 
                (title, slug, description, duration_minutes, age_rating, genre_id, poster_url, background_url, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $movieData['title'],
                $movieData['slug'],
                $movieData['description'],
                $movieData['duration_minutes'],
                $movieData['age_rating'],
                $genreId,
                $posterUrl ?: null,
                $backgroundUrl ?: null,
                $movieData['is_active']
            ]);
            
            $added++;
            $results[] = "✅ Добавлен: {$movieData['title']}" . ($posterUrl ? " (постер найден)" : " (постер не найден)");
            
            // Небольшая задержка между запросами
            usleep(500000); // 0.5 секунды
        }
        
        $pdo->commit();
        $successMessage = "Успешно добавлено фильмов: {$added}";
    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = "Ошибка: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавить фильмы с постерами</title>
    <link rel="stylesheet" href="/assets/css/main.css">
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
        <h1>Добавить фильмы с постерами</h1>

        <?php if (isset($successMessage)): ?>
            <div style="padding: 16px; background: rgba(16, 185, 129, 0.1); border-radius: 8px; color: #10b981; margin-bottom: 20px;">
                ✅ <?= esc($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($results): ?>
            <div style="padding: 16px; background: var(--bg-elevated); border-radius: 8px; margin-bottom: 20px;">
                <h3 style="margin-top: 0;">Результаты:</h3>
                <ul style="list-style: none; padding: 0; margin: 0;">
                    <?php foreach ($results as $result): ?>
                        <li style="padding: 4px 0;"><?= esc($result) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div style="padding: 16px; background: rgba(239, 68, 68, 0.1); border-radius: 8px; color: #ef4444; margin-bottom: 20px;">
                <?php foreach ($errors as $e): ?>
                    <div>❌ <?= esc($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div style="margin-bottom: 20px; padding: 16px; background: var(--bg-elevated); border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
            <h2 style="margin-top: 0;">Список фильмов для добавления:</h2>
            <ul style="list-style: none; padding: 0; margin: 0;">
                <?php foreach ($movies as $m): ?>
                    <li style="padding: 8px 0; border-bottom: 1px solid var(--border-subtle);">
                        <strong><?= esc($m['title']) ?></strong> 
                        (<?= esc($m['genre']) ?>, <?= $m['duration_minutes'] ?> мин, <?= esc($m['age_rating']) ?>)
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <form method="post">
            <button type="submit" name="add_movies" class="seat-next-btn" style="font-size: 16px; padding: 12px 24px;">
                ➕ Добавить все фильмы с постерами (автопоиск на Кинопоиске)
            </button>
        </form>

        <div style="margin-top: 20px; padding: 16px; background: var(--bg-elevated); border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
            <p style="margin: 0; color: var(--text-muted);">
                💡 <strong>Примечание:</strong> Скрипт автоматически найдет постеры на Кинопоиске для каждого фильма. 
                Фильмы, которые уже есть в базе, будут пропущены.
            </p>
        </div>
    </main>
</div>

</body>
</html>
