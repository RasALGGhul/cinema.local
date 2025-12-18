<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

// Путь к папке с постерами
$postersFolder = 'C:/Users/extro/Downloads/постеры';
$uploadDir = __DIR__ . '/../uploads/backgrounds/';

// Создаем папку для загрузки, если её нет
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$results = [];
$errors = [];

// Получаем все фильмы из БД
$movies = $pdo->query("SELECT id, title FROM movies WHERE is_active = 1")->fetchAll();

// Получаем все файлы из папки постеры
$backgroundFiles = [];
if (is_dir($postersFolder)) {
    $files = scandir($postersFolder);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        
        // Ищем файлы с "_фон" или "фон" в названии
        if (stripos($file, '_фон') !== false || stripos($file, ' фон') !== false || stripos($file, 'фон ') !== false) {
            $backgroundFiles[] = $file;
        }
    }
}

// Функция для нормализации названия фильма
function normalizeTitle($title) {
    // Убираем лишние символы, приводим к нижнему регистру
    $title = mb_strtolower(trim($title));
    // Убираем знаки препинания
    $title = preg_replace('/[^\p{L}\p{N}\s]/u', '', $title);
    // Убираем лишние пробелы
    $title = preg_replace('/\s+/', ' ', $title);
    return trim($title);
}

// Функция для извлечения названия фильма из имени файла
function extractMovieTitleFromFilename($filename) {
    // Убираем расширение
    $name = pathinfo($filename, PATHINFO_FILENAME);
    
    // Убираем "_фон", " фон", "фон " и другие варианты
    $name = preg_replace('/[_\-]?фон[_\-]?/iu', '', $name);
    $name = preg_replace('/\s*фон\s*/iu', '', $name);
    $name = preg_replace('/фон\s*/iu', '', $name);
    $name = preg_replace('/\s*фон/iu', '', $name);
    
    // Убираем год в скобках (2008), (2024) и т.д.
    $name = preg_replace('/\s*\(\d{4}\)\s*/', '', $name);
    
    return normalizeTitle($name);
}

// Сопоставляем файлы с фильмами
$matched = [];
$unmatched = [];

foreach ($backgroundFiles as $file) {
    $fileTitle = extractMovieTitleFromFilename($file);
    $matchedFile = false;
    
    foreach ($movies as $movie) {
        $movieTitle = normalizeTitle($movie['title']);
        
        // Точное совпадение
        if ($fileTitle === $movieTitle) {
            $matched[] = [
                'file' => $file,
                'movie_id' => $movie['id'],
                'movie_title' => $movie['title'],
                'match_type' => 'exact'
            ];
            $matchedFile = true;
            break;
        }
        
        // Частичное совпадение (если название файла содержит название фильма или наоборот)
        if (stripos($fileTitle, $movieTitle) !== false || stripos($movieTitle, $fileTitle) !== false) {
            // Проверяем, что совпадение достаточно длинное (минимум 3 символа)
            $minLength = min(strlen($fileTitle), strlen($movieTitle));
            if ($minLength >= 3) {
                $matched[] = [
                    'file' => $file,
                    'movie_id' => $movie['id'],
                    'movie_title' => $movie['title'],
                    'match_type' => 'partial'
                ];
                $matchedFile = true;
                break;
            }
        }
    }
    
    if (!$matchedFile) {
        $unmatched[] = $file;
    }
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_banners'])) {
    $updated = 0;
    $skipped = 0;
    
    foreach ($matched as $match) {
        $sourceFile = $postersFolder . '/' . $match['file'];
        $extension = pathinfo($match['file'], PATHINFO_EXTENSION);
        $newFilename = 'banner_' . $match['movie_id'] . '_' . time() . '.' . $extension;
        $destination = $uploadDir . $newFilename;
        
        // Копируем файл
        if (copy($sourceFile, $destination)) {
            // Обновляем background_url в БД
            $url = '/uploads/backgrounds/' . $newFilename;
            $stmt = $pdo->prepare("UPDATE movies SET background_url = ? WHERE id = ?");
            $stmt->execute([$url, $match['movie_id']]);
            
            $updated++;
            $results[] = "✓ Обновлен баннер для '{$match['movie_title']}' (файл: {$match['file']})";
        } else {
            $errors[] = "✗ Не удалось скопировать файл '{$match['file']}'";
        }
    }
    
    if ($updated > 0) {
        $results[] = "✅ Всего обновлено баннеров: {$updated}";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Обновление баннеров из папки</title>
    <link rel="stylesheet" href="/assets/css/main.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #020617; color: #e5e7eb; padding: 20px; }
        .container { max-width: 1000px; margin: 20px auto; background: #0f172a; border-radius: 12px; padding: 30px; box-shadow: 0 10px 25px rgba(0,0,0,0.4); }
        h1 { color: #facc15; text-align: center; margin-bottom: 30px; font-size: 28px; }
        .match-item { display: flex; align-items: center; gap: 20px; margin-bottom: 15px; padding: 15px; background: #1e293b; border-radius: 8px; border: 1px solid #334155; }
        .match-item.exact { border-color: #22c55e; }
        .match-item.partial { border-color: #facc15; }
        .match-info { flex-grow: 1; }
        .match-info strong { color: #facc15; }
        .match-type { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .match-type.exact { background: #22c55e; color: #000; }
        .match-type.partial { background: #facc15; color: #000; }
        .unmatched-item { padding: 10px; background: #1e293b; border-radius: 8px; margin-bottom: 10px; color: #9ca3af; font-size: 14px; }
        .btn { background: #facc15; color: #1f2937; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 16px; transition: background 0.2s; }
        .btn:hover { background: #fde047; }
        .btn-large { width: 100%; margin-top: 20px; padding: 16px; }
        .results { margin-top: 20px; }
        .results p { padding: 10px; border-radius: 6px; margin-bottom: 8px; }
        .results .success { background: rgba(34, 197, 94, 0.2); color: #22c55e; border: 1px solid #22c55e; }
        .results .error { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid #ef4444; }
        .section { margin-bottom: 30px; }
        .section h2 { color: #e5e7eb; margin-bottom: 15px; font-size: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🖼️ Обновление баннеров из папки</h1>
        
        <div class="section">
            <h2>Найдено файлов с "_фон": <?= count($backgroundFiles) ?></h2>
            <h2>Сопоставлено с фильмами: <?= count($matched) ?></h2>
            <?php if (!empty($unmatched)): ?>
                <h2>Не найдено совпадений: <?= count($unmatched) ?></h2>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($matched)): ?>
            <div class="section">
                <h2>✅ Найденные совпадения:</h2>
                <?php foreach ($matched as $match): ?>
                    <div class="match-item <?= $match['match_type'] ?>">
                        <div class="match-info">
                            <strong>Фильм:</strong> <?= esc($match['movie_title']) ?><br>
                            <strong>Файл:</strong> <?= esc($match['file']) ?><br>
                            <span class="match-type <?= $match['match_type'] ?>">
                                <?= $match['match_type'] === 'exact' ? 'Точное совпадение' : 'Частичное совпадение' ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($unmatched)): ?>
            <div class="section">
                <h2>⚠️ Файлы без совпадений:</h2>
                <?php foreach ($unmatched as $file): ?>
                    <div class="unmatched-item"><?= esc($file) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($results) || !empty($errors)): ?>
            <div class="results">
                <?php foreach ($results as $result): ?>
                    <p class="success"><?= esc($result) ?></p>
                <?php endforeach; ?>
                <?php foreach ($errors as $error): ?>
                    <p class="error"><?= esc($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($matched)): ?>
            <form method="POST">
                <button type="submit" name="update_banners" class="btn btn-large">
                    📤 Обновить все баннеры (<?= count($matched) ?> шт.)
                </button>
            </form>
        <?php else: ?>
            <p style="text-align: center; color: #9ca3af; margin-top: 30px;">
                Не найдено совпадений между файлами и фильмами.
            </p>
        <?php endif; ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="movies.php" class="btn" style="text-decoration: none; display: inline-block;">← Назад к фильмам</a>
        </div>
    </div>
</body>
</html>

