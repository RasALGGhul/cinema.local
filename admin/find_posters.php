<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

$errors = [];
$results = [];
$updated = 0;

// Известные ID фильмов на Кинопоиске (для надежности)
$knownFilmIds = [
    'Интерстеллар' => 258687,
    'Дюна: Часть вторая' => 1318972,
    'Джон Уик 4' => 462682,
    'Оппенгеймер' => 1399419,
    'Барби' => 1398441,
    'Мстители: Финал' => 843650,
    'Начало' => 447301,
    'Темный рыцарь' => 111543,
    'Зеленая миля' => 435,
    'Побег из Шоушенка' => 328,
];

// Функция поиска постера на Кинопоиске
function findKinopoiskPoster($title, $knownFilmIds = []) {
    // Сначала пробуем использовать известный ID
    if (isset($knownFilmIds[$title])) {
        $filmId = $knownFilmIds[$title];
        $filmUrl = 'https://www.kinopoisk.ru/film/' . $filmId . '/';
        
        // Пробуем получить постер напрямую
        $posterUrl = getPosterFromFilmPage($filmUrl);
        if ($posterUrl) {
            return $posterUrl;
        }
    }
    // Пробуем несколько вариантов названий
    $searchVariants = [
        $title,
        str_replace([':', 'Часть вторая', 'Часть 2'], '', $title), // Убираем "Часть вторая"
        preg_replace('/\s+/', ' ', trim($title)), // Убираем лишние пробелы
    ];
    
    foreach ($searchVariants as $searchTitle) {
        $searchQuery = urlencode(trim($searchTitle));
        $searchUrl = "https://www.kinopoisk.ru/index.php?kp_query=" . $searchQuery;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $searchUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Отключаем проверку SSL для обхода проблем
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
            'Accept-Language: ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7',
            'Accept-Encoding: gzip, deflate, br',
            'Connection: keep-alive',
            'Upgrade-Insecure-Requests: 1',
            'Sec-Fetch-Dest: document',
            'Sec-Fetch-Mode: navigate',
            'Sec-Fetch-Site: none',
            'Cache-Control: max-age=0',
        ]);
        curl_setopt($ch, CURLOPT_ENCODING, ''); // Автоматическая декомпрессия
        
        $html = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError || $httpCode !== 200 || !$html || strlen($html) < 1000) {
            continue; // Пробуем следующий вариант
        }
    
        // Ищем ссылку на фильм в результатах поиска
        // Паттерны для поиска ссылок на фильмы (более широкие)
        $patterns = [
            '/href=["\'](\/film\/\d+\/)["\']/',
            '/href=["\'](\/film\/\d+)["\']/',
            '/href=["\']https?:\/\/www\.kinopoisk\.ru\/film\/(\d+)\/["\']/',
            '/data-id=["\'](\d+)["\']/',
            '/\/film\/(\d+)/',
            '/film\/(\d+)/',
            '/kp_film_id["\']:\s*(\d+)/',
        ];
        
        $filmId = null;
        $filmUrl = null;
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $match)) {
                if (isset($match[1]) && is_numeric($match[1])) {
                    $filmId = $match[1];
                    $filmUrl = 'https://www.kinopoisk.ru/film/' . $filmId . '/';
                    break;
                }
            }
        }
        
        // Если не нашли через паттерны, пробуем найти через DOM
        if (!$filmUrl) {
            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
            $xpath = new DOMXPath($dom);
            
            // Ищем ссылки на фильмы
            $links = $xpath->query('//a[contains(@href, "/film/")]');
            if ($links && $links->length > 0) {
                $firstLink = $links->item(0);
                $href = $firstLink->getAttribute('href');
                if (preg_match('/\/film\/(\d+)/', $href, $match)) {
                    $filmId = $match[1];
                    $filmUrl = 'https://www.kinopoisk.ru/film/' . $filmId . '/';
                }
            }
            libxml_clear_errors();
        }
        
        if (!$filmUrl) {
            continue; // Пробуем следующий вариант названия
        }
    
        // Открываем страницу фильма
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $filmUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
            'Accept-Language: ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7',
            'Accept-Encoding: gzip, deflate, br',
            'Referer: https://www.kinopoisk.ru/',
            'Connection: keep-alive',
            'Upgrade-Insecure-Requests: 1',
        ]);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        
        $filmHtml = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError || $httpCode !== 200 || !$filmHtml || strlen($filmHtml) < 1000) {
            continue; // Пробуем следующий вариант
        }
    
        // Ищем постер в различных местах
        $posterUrl = null;
        
        // 1. Ищем в Open Graph мета-тегах (самый надежный способ)
        if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $filmHtml, $ogMatch)) {
            $posterUrl = html_entity_decode($ogMatch[1], ENT_QUOTES, 'UTF-8');
            // Убираем параметры из URL
            $posterUrl = preg_replace('/\?.*$/', '', $posterUrl);
        }
        
        // 2. Ищем в структурированных данных JSON-LD
        if (!$posterUrl && preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $filmHtml, $jsonMatches)) {
            foreach ($jsonMatches[1] as $jsonStr) {
                $jsonData = json_decode($jsonStr, true);
                if ($jsonData && isset($jsonData['image'])) {
                    $img = is_array($jsonData['image']) ? $jsonData['image'][0] : $jsonData['image'];
                    if ($img && strpos($img, 'avatars.mds.yandex.net') !== false) {
                        $posterUrl = $img;
                        break;
                    }
                }
            }
        }
        
        // 3. Ищем через DOM
        if (!$posterUrl) {
            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            @$dom->loadHTML(mb_convert_encoding($filmHtml, 'HTML-ENTITIES', 'UTF-8'));
            $xpath = new DOMXPath($dom);
            
            // Ищем meta og:image
            $ogImages = $xpath->query('//meta[@property="og:image"]');
            if ($ogImages && $ogImages->length > 0) {
                $posterUrl = $ogImages->item(0)->getAttribute('content');
            }
            
            // Ищем img с классом poster
            if (!$posterUrl) {
                $posterImgs = $xpath->query('//img[contains(@class, "poster") or contains(@class, "film-poster")]');
                if ($posterImgs && $posterImgs->length > 0) {
                    $posterUrl = $posterImgs->item(0)->getAttribute('src');
                    if (!$posterUrl) {
                        $posterUrl = $posterImgs->item(0)->getAttribute('data-src');
                    }
                }
            }
            
            libxml_clear_errors();
        }
        
        // 4. Ищем любые изображения с avatars.mds.yandex.net (CDN Кинопоиска) - более точный поиск
        if (!$posterUrl) {
            // Ищем URL с get-kinopoisk-image (специфичный для Кинопоиска)
            if (preg_match('/https?:\/\/avatars\.mds\.yandex\.net\/get-kinopoisk-image\/[^"\'\s<>\)]+/i', $filmHtml, $yandexMatch)) {
                $posterUrl = $yandexMatch[0];
            } elseif (preg_match('/https?:\/\/avatars\.mds\.yandex\.net\/[^"\'\s<>\)]+/i', $filmHtml, $yandexMatch)) {
                $posterUrl = $yandexMatch[0];
            }
        }
        
        // 5. Если нашли filmId, пробуем прямой URL (формат может быть разным)
        if (!$posterUrl && $filmId) {
            // Пробуем стандартный формат URL постеров Кинопоиска
            // Но это не всегда работает, так как нужен image_id
        }
        
        // Проверяем, что это действительно URL изображения
        if ($posterUrl) {
            $posterUrl = trim($posterUrl);
            // Убираем параметры
            $posterUrl = preg_replace('/\?.*$/', '', $posterUrl);
            
            if (strpos($posterUrl, 'http') === 0 || strpos($posterUrl, '//') === 0) {
                if (strpos($posterUrl, '//') === 0) {
                    $posterUrl = 'https:' . $posterUrl;
                }
                // Проверяем, что это действительно изображение с Кинопоиска
                if (strpos($posterUrl, 'avatars.mds.yandex.net') !== false || 
                    strpos($posterUrl, 'kinopoisk') !== false) {
                    return $posterUrl;
                }
            }
        }
    }
    
    return null; // Не нашли ни в одном варианте
}

// Вспомогательная функция для получения постера со страницы фильма
function getPosterFromFilmPage($filmUrl) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $filmUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
        'Accept-Language: ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7',
        'Accept-Encoding: gzip, deflate, br',
        'Referer: https://www.kinopoisk.ru/',
        'Connection: keep-alive',
        'Upgrade-Insecure-Requests: 1',
    ]);
    curl_setopt($ch, CURLOPT_ENCODING, '');
    
    $filmHtml = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200 || !$filmHtml || strlen($filmHtml) < 1000) {
        return null;
    }
    
    $posterUrl = null;
    
    // Ищем в Open Graph
    if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $filmHtml, $ogMatch)) {
        $posterUrl = html_entity_decode($ogMatch[1], ENT_QUOTES, 'UTF-8');
        $posterUrl = preg_replace('/\?.*$/', '', $posterUrl);
    }
    
    // Ищем через DOM
    if (!$posterUrl) {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML(mb_convert_encoding($filmHtml, 'HTML-ENTITIES', 'UTF-8'));
        $xpath = new DOMXPath($dom);
        
        $ogImages = $xpath->query('//meta[@property="og:image"]');
        if ($ogImages && $ogImages->length > 0) {
            $posterUrl = $ogImages->item(0)->getAttribute('content');
        }
        
        libxml_clear_errors();
    }
    
    // Ищем avatars.mds.yandex.net
    if (!$posterUrl && preg_match('/https?:\/\/avatars\.mds\.yandex\.net\/get-kinopoisk-image\/[^"\'\s<>\)]+/i', $filmHtml, $yandexMatch)) {
        $posterUrl = $yandexMatch[0];
        $posterUrl = preg_replace('/\?.*$/', '', $posterUrl);
    }
    
    if ($posterUrl && (strpos($posterUrl, 'http') === 0 || strpos($posterUrl, '//') === 0)) {
        if (strpos($posterUrl, '//') === 0) {
            $posterUrl = 'https:' . $posterUrl;
        }
        return $posterUrl;
    }
    
    return null;
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['find_posters'])) {
    try {
        // Получаем все фильмы без постеров или с пустыми постерами
        $movies = $pdo->query("
            SELECT id, title, poster_url, background_url 
            FROM movies 
            WHERE is_active = 1 
            ORDER BY id
        ")->fetchAll();
        
        if (empty($movies)) {
            $errors[] = "Нет активных фильмов.";
        } else {
            foreach ($movies as $movie) {
                // Пропускаем, если уже есть постер
                if (!empty($movie['poster_url']) && 
                    strpos($movie['poster_url'], 'avatars.mds.yandex.net') !== false) {
                    $results[] = "⏭️ {$movie['title']} - уже есть постер, пропущен";
                    continue;
                }
                
                // Ищем постер
                $posterUrl = findKinopoiskPoster($movie['title'], $knownFilmIds);
                
                if ($posterUrl) {
                    // Обновляем постер и фон (используем тот же URL для фона)
                    $stmt = $pdo->prepare("
                        UPDATE movies 
                        SET poster_url = ?, background_url = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $posterUrl,
                        $posterUrl, // Используем тот же URL для фона
                        $movie['id']
                    ]);
                    
                    $updated++;
                    $results[] = "✅ {$movie['title']} - найден постер: " . substr($posterUrl, 0, 60) . "...";
                } else {
                    $results[] = "❌ {$movie['title']} - постер не найден";
                }
                
                // Небольшая задержка между запросами
                usleep(1000000); // 1 секунда
            }
            
            $successMessage = "Обработано фильмов: " . count($movies) . ", обновлено постеров: {$updated}";
        }
    } catch (Exception $e) {
        $errors[] = "Ошибка: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Поиск постеров</title>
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
        <h1>Поиск постеров на Кинопоиске</h1>

        <?php if (isset($successMessage)): ?>
            <div style="padding: 16px; background: rgba(16, 185, 129, 0.1); border-radius: 8px; color: #10b981; margin-bottom: 20px;">
                ✅ <?= esc($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div style="padding: 16px; background: rgba(239, 68, 68, 0.1); border-radius: 8px; color: #ef4444; margin-bottom: 20px;">
                <?php foreach ($errors as $e): ?>
                    <div>❌ <?= esc($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($results): ?>
            <div style="padding: 16px; background: var(--bg-elevated); border-radius: 8px; margin-bottom: 20px; max-height: 500px; overflow-y: auto;">
                <h3 style="margin-top: 0;">Результаты поиска:</h3>
                <ul style="list-style: none; padding: 0; margin: 0; font-size: 13px;">
                    <?php foreach ($results as $result): ?>
                        <li style="padding: 4px 0; border-bottom: 1px solid var(--border-subtle);">
                            <?= esc($result) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php
        // Показываем статистику
        $moviesWithoutPosters = $pdo->query("
            SELECT COUNT(*) 
            FROM movies 
            WHERE is_active = 1 
            AND (poster_url IS NULL OR poster_url = '' OR poster_url NOT LIKE '%avatars.mds.yandex.net%')
        ")->fetchColumn();
        
        $moviesWithPosters = $pdo->query("
            SELECT COUNT(*) 
            FROM movies 
            WHERE is_active = 1 
            AND poster_url IS NOT NULL 
            AND poster_url != '' 
            AND poster_url LIKE '%avatars.mds.yandex.net%'
        ")->fetchColumn();
        ?>
        
        <div style="margin-bottom: 20px; padding: 16px; background: var(--bg-elevated); border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
            <h3 style="margin-top: 0;">Статистика:</h3>
            <ul style="list-style: none; padding: 0; margin: 0;">
                <li style="padding: 4px 0;">Фильмов с постерами: <strong style="color: #10b981;"><?= $moviesWithPosters ?></strong></li>
                <li style="padding: 4px 0;">Фильмов без постеров: <strong style="color: #ef4444;"><?= $moviesWithoutPosters ?></strong></li>
            </ul>
        </div>

        <form method="post">
            <button type="submit" name="find_posters" class="seat-next-btn" style="font-size: 16px; padding: 12px 24px;">
                🔍 Найти постеры для всех фильмов
            </button>
        </form>

        <div style="margin-top: 20px; padding: 16px; background: var(--bg-elevated); border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
            <p style="margin: 0; color: var(--text-muted);">
                💡 <strong>Примечание:</strong> Скрипт автоматически найдет постеры на Кинопоиске для всех фильмов без постеров. 
                Поиск может занять некоторое время (примерно 1 секунда на фильм). 
                Фильмы, у которых уже есть постеры с Кинопоиска, будут пропущены.
            </p>
        </div>
    </main>
</div>

</body>
</html>

