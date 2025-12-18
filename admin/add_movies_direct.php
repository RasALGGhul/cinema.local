<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

// Массив фильмов с реальными URL постеров (нужно обновить URL вручную)
$movies = [
    [
        'title' => 'Интерстеллар',
        'slug' => 'interstellar',
        'genre' => 'Фантастика',
        'duration_minutes' => 169,
        'age_rating' => '12+',
        'description' => 'Когда засуха, пыльные бури и вымирание растений приводят человечество к продовольственному кризису, коллектив исследователей и учёных отправляется сквозь червоточину (которая предположительно соединяет области пространства-времени через большое расстояние) в путешествие, чтобы превзойти прежние ограничения для космических путешествий человека и найти планету с подходящими для человечества условиями.',
        'poster_url' => '', // Будет заполнено автоматически
        'background_url' => '', // Будет заполнено автоматически
        'is_active' => 1
    ],
    [
        'title' => 'Дюна: Часть вторая',
        'slug' => 'dune-part-two',
        'genre' => 'Фантастика',
        'duration_minutes' => 165,
        'age_rating' => '12+',
        'description' => 'Пол Атрейд объединяется с Чанни и фрименами на планете Арракис, чтобы вести войну против дома Харконнен. Пытаясь предотвратить ужасное будущее, которое он видит, Пол должен выбрать между любовью своей жизни и судьбой известной вселенной.',
        'poster_url' => '',
        'background_url' => '',
        'is_active' => 1
    ],
    [
        'title' => 'Джон Уик 4',
        'slug' => 'john-wick-4',
        'genre' => 'Боевик',
        'duration_minutes' => 169,
        'age_rating' => '18+',
        'description' => 'Джон Уик раскрывает путь к победе над Высшим советом. Но прежде чем он сможет завоевать свободу, Уику предстоит сразиться с новым врагом и мощными союзами по всему миру, поскольку дела оборачиваются личным делом.',
        'poster_url' => '',
        'background_url' => '',
        'is_active' => 1
    ],
    [
        'title' => 'Оппенгеймер',
        'slug' => 'oppenheimer',
        'genre' => 'Драма',
        'duration_minutes' => 180,
        'age_rating' => '16+',
        'description' => 'История американского учёного Джулиуса Роберта Оппенгеймера и его роли в разработке атомной бомбы.',
        'poster_url' => '',
        'background_url' => '',
        'is_active' => 1
    ],
    [
        'title' => 'Барби',
        'slug' => 'barbie',
        'genre' => 'Комедия',
        'duration_minutes' => 114,
        'age_rating' => '12+',
        'description' => 'Живущая в «Барбиленде» кукла по имени Барби внезапно изгоняется из-за того, что она не идеальна. Отправившись в реальный мир, Барби узнаёт, что радость и страхи человечества делают её существование осмысленным.',
        'poster_url' => '',
        'background_url' => '',
        'is_active' => 1
    ],
    [
        'title' => 'Мстители: Финал',
        'slug' => 'avengers-endgame',
        'genre' => 'Боевик',
        'duration_minutes' => 181,
        'age_rating' => '12+',
        'description' => 'Оставшиеся в живых члены команды Мстителей и их союзники должны разработать новый план, который поможет противостоять разрушительным действиям могущественного титана Таноса после опустошительных последствий битвы за вселенную.',
        'poster_url' => '',
        'background_url' => '',
        'is_active' => 1
    ],
    [
        'title' => 'Начало',
        'slug' => 'inception',
        'genre' => 'Фантастика',
        'duration_minutes' => 148,
        'age_rating' => '12+',
        'description' => 'Талантливый вор Дом Кобб зарабатывает на жизнь, проникая в сны других людей. Он получает задание, которое может дать ему шанс вернуться к нормальной жизни, но для этого ему нужно совершить невозможное — не украсть идею, а внедрить её.',
        'poster_url' => '',
        'background_url' => '',
        'is_active' => 1
    ],
    [
        'title' => 'Темный рыцарь',
        'slug' => 'the-dark-knight',
        'genre' => 'Боевик',
        'duration_minutes' => 152,
        'age_rating' => '16+',
        'description' => 'Бэтмен поднимает ставки в своей войне с преступностью. С помощью лейтенанта Джима Гордона и прокурора Харви Дента он намеревается очистить улицы от преступников, которые отравляют город. Но троица быстро обнаруживает, что они более уязвимы, чем ожидали.',
        'poster_url' => '',
        'background_url' => '',
        'is_active' => 1
    ],
    [
        'title' => 'Зеленая миля',
        'slug' => 'the-green-mile',
        'genre' => 'Драма',
        'duration_minutes' => 189,
        'age_rating' => '16+',
        'description' => 'Пол Эджкомб — начальник блока смертников в тюрьме «Холодная гора», каждый из узников которого однажды проходит «зеленую милю» по пути к месту казни. Пол повидал много заключённых и надзирателей за время работы. Однако гигант Джон Коффи, обвинённый в страшном преступлении, стал одним из самых необычных обитателей блока.',
        'poster_url' => '',
        'background_url' => '',
        'is_active' => 1
    ],
    [
        'title' => 'Побег из Шоушенка',
        'slug' => 'the-shawshank-redemption',
        'genre' => 'Драма',
        'duration_minutes' => 142,
        'age_rating' => '16+',
        'description' => 'Бухгалтер Энди Дюфрейн обвинён в убийстве собственной жены и её любовника. Оказавшись в тюрьме под названием Шоушенк, он сталкивается с жестокостью и беззаконием, царящими по обе стороны решётки. Каждый, кто попадает в эти стены, становится их рабом до конца жизни. Но Энди, обладающий живым умом и доброй душой, находит подход как к заключённым, так и к охранникам, добиваясь их особого к себе расположения.',
        'poster_url' => '',
        'background_url' => '',
        'is_active' => 1
    ]
];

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
                $movieData['poster_url'] ?: null,
                $movieData['background_url'] ?: null,
                $movieData['is_active']
            ]);
            
            $added++;
            $results[] = "✅ Добавлен: {$movieData['title']}";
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
    <title>Добавить фильмы</title>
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
        <h1>Добавить фильмы</h1>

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
                ➕ Добавить все фильмы
            </button>
        </form>

        <div style="margin-top: 20px; padding: 16px; background: var(--bg-elevated); border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
            <p style="margin: 0; color: var(--text-muted);">
                💡 <strong>Примечание:</strong> Фильмы будут добавлены без постеров. После добавления откройте каждый фильм для редактирования и добавьте постеры вручную через URL или загрузку файлов.
            </p>
        </div>
    </main>
</div>

</body>
</html>

