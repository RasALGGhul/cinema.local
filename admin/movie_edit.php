<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;

$errors = [];
$movie = [
    'title'            => '',
    'slug'             => '',
    'description'      => '',
    'duration_minutes' => 100,
    'age_rating'       => '12+',
    'genre_id'         => '',
    'poster_url'       => '',
    'background_url'   => '',
    'teaser_url'       => '',
    'is_active'        => 1,
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM movies WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        die('Фильм не найден');
    }
    $movie = $row;
}

// жанры для селекта
$genres = $pdo->query("SELECT id, name FROM genres ORDER BY name")->fetchAll();

// Функция загрузки изображения
function uploadImage($file, $folder, $maxSize = 5242880) { // 5MB по умолчанию
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    // Проверка размера
    if ($file['size'] > $maxSize) {
        return ['error' => 'Файл слишком большой. Максимум: ' . ($maxSize / 1024 / 1024) . 'MB'];
    }
    
    // Проверка типа файла
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['error' => 'Недопустимый тип файла. Разрешены: JPG, PNG, WebP'];
    }
    
    // Создаем папку, если её нет
    $uploadDir = __DIR__ . '/../uploads/' . $folder . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Генерируем уникальное имя файла
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('movie_', true) . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Загружаем файл
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return '/uploads/' . $folder . '/' . $filename;
    }
    
    return ['error' => 'Ошибка при загрузке файла'];
}

// обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $movie['title']            = trim($_POST['title'] ?? '');
    $movie['slug']             = trim($_POST['slug'] ?? '');
    $movie['description']      = trim($_POST['description'] ?? '');
    $movie['duration_minutes'] = (int)($_POST['duration_minutes'] ?? 100);
    $movie['age_rating']       = trim($_POST['age_rating'] ?? '12+');
    $movie['genre_id']         = (int)($_POST['genre_id'] ?? 0);
    $movie['poster_url']       = trim($_POST['poster_url'] ?? '');
    $movie['background_url']   = trim($_POST['background_url'] ?? '');
    $movie['teaser_url']       = trim($_POST['teaser_url'] ?? '');
    $movie['is_active']        = isset($_POST['is_active']) ? 1 : 0;
    
    // Обработка загрузки постера
    if (isset($_FILES['poster_file']) && $_FILES['poster_file']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadImage($_FILES['poster_file'], 'posters');
        if (is_array($uploadResult) && isset($uploadResult['error'])) {
            $errors[] = 'Постер: ' . $uploadResult['error'];
        } elseif ($uploadResult) {
            $movie['poster_url'] = $uploadResult;
        }
    }
    
    // Обработка загрузки фона
    if (isset($_FILES['background_file']) && $_FILES['background_file']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadImage($_FILES['background_file'], 'backgrounds', 10485760); // 10MB для фонов
        if (is_array($uploadResult) && isset($uploadResult['error'])) {
            $errors[] = 'Фон: ' . $uploadResult['error'];
        } elseif ($uploadResult) {
            $movie['background_url'] = $uploadResult;
        }
    }

    if ($movie['title'] === '') {
        $errors[] = 'Введите название.';
    }
    if ($movie['genre_id'] <= 0) {
        $errors[] = 'Выберите жанр.';
    }
    if ($movie['duration_minutes'] <= 0) {
        $errors[] = 'Длительность должна быть больше 0.';
    }

    if (empty($errors)) {
        if ($isEdit) {
            $stmt = $pdo->prepare("
                UPDATE movies
                SET title = ?, slug = ?, description = ?, duration_minutes = ?,
                    age_rating = ?, genre_id = ?, poster_url = ?, background_url = ?,
                    teaser_url = ?, is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $movie['title'],
                $movie['slug'] ?: null,
                $movie['description'],
                $movie['duration_minutes'],
                $movie['age_rating'],
                $movie['genre_id'],
                $movie['poster_url'] ?: null,
                $movie['background_url'] ?: null,
                $movie['teaser_url'] ?: null,
                $movie['is_active'],
                $id,
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO movies
                  (title, slug, description, duration_minutes, age_rating,
                   genre_id, poster_url, background_url, teaser_url, is_active)
                VALUES (?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $movie['title'],
                $movie['slug'] ?: null,
                $movie['description'],
                $movie['duration_minutes'],
                $movie['age_rating'],
                $movie['genre_id'],
                $movie['poster_url'] ?: null,
                $movie['background_url'] ?: null,
                $movie['teaser_url'] ?: null,
                $movie['is_active'],
            ]);
        }

        redirect('movies.php');
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — <?= $isEdit ? 'Редактирование' : 'Новый фильм' ?></title>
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
        <h1><?= $isEdit ? 'Редактирование фильма' : 'Новый фильм' ?></h1>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div><?= esc($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>



        <form method="post" id="movie-form" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:10px;max-width:640px;">
            <label style="font-size:13px;">
                Название
                <input type="text" name="title" id="movie-title" value="<?= esc($movie['title']) ?>" required
                       style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
            </label>

            <label style="font-size:13px;">
                Слаг (опционально, для красивого URL)
                <input type="text" name="slug" value="<?= esc($movie['slug'] ?? '') ?>"
                       style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
            </label>

            <label style="font-size:13px;">
                Жанр
                <select name="genre_id" required
                        style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                    <option value="">Выберите жанр</option>
                    <?php foreach ($genres as $g): ?>
                        <option value="<?= (int)$g['id'] ?>"
                            <?= $g['id'] == $movie['genre_id'] ? 'selected' : '' ?>>
                            <?= esc($g['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="font-size:13px;">
                Длительность (мин)
                <input type="number" name="duration_minutes"
                       value="<?= (int)$movie['duration_minutes'] ?>"
                       min="1"
                       style="width:120px;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
            </label>

            <label style="font-size:13px;">
                Возрастной рейтинг
                <input type="text" name="age_rating" value="<?= esc($movie['age_rating']) ?>"
                       style="width:120px;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
            </label>

            <label style="font-size:13px;">
                Постер
                <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 8px;">
                    <input type="file" name="poster_file" id="poster-file" accept="image/jpeg,image/jpg,image/png,image/webp"
                           style="flex: 1; border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                    <div id="poster-preview" style="width: 60px; height: 90px; border-radius: 8px; overflow: hidden; background: var(--bg-main); border: 1px solid var(--border-subtle); flex-shrink: 0;">
                        <?php if (!empty($movie['poster_url'])): ?>
                            <img src="<?= esc($movie['poster_url']) ?>" alt="Poster" id="poster-img" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.style.display='none'">
                        <?php endif; ?>
                    </div>
                </div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input type="text" name="poster_url" id="movie-poster" value="<?= esc($movie['poster_url'] ?? '') ?>"
                           placeholder="Или укажите URL изображения"
                           style="flex: 1; border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                </div>
                <small style="color: #6b7280; font-size: 11px; display: block; margin-top: 4px;">
                    💡 <strong>Совет:</strong> Загрузите файл (JPG, PNG, WebP до 5MB) или укажите URL. Можно скопировать ссылку на изображение с любого сайта.
                </small>
            </label>

            <label style="font-size:13px;">
                Фон для баннера (опционально)
                <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 8px;">
                    <input type="file" name="background_file" id="background-file" accept="image/jpeg,image/jpg,image/png,image/webp"
                           style="flex: 1; border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                    <div id="background-preview" style="width: 100px; height: 56px; border-radius: 8px; overflow: hidden; background: var(--bg-main); border: 1px solid var(--border-subtle); flex-shrink: 0;">
                        <?php if (!empty($movie['background_url'])): ?>
                            <img src="<?= esc($movie['background_url']) ?>" alt="Background" id="background-img" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.style.display='none'">
                        <?php endif; ?>
                    </div>
                </div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input type="text" name="background_url" id="movie-background" value="<?= esc($movie['background_url'] ?? '') ?>"
                           placeholder="Или укажите URL изображения"
                           style="flex: 1; border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                </div>
                <small style="color: #6b7280; font-size: 11px; display: block; margin-top: 4px;">
                    💡 Рекомендуемый размер: 1920x600px или больше. Максимум: 10MB
                </small>
            </label>

            <label style="font-size:13px;">
                Путь к видео трейлера (опционально)
                <input type="text" name="teaser_url" value="<?= esc($movie['teaser_url'] ?? '') ?>"
                       placeholder="/uploads/trailers/movie.mp4"
                       style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                <small style="color: #6b7280; font-size: 11px; display: block; margin-top: 4px;">
                    Укажите путь к видео файлу на сервере (например: /uploads/trailers/movie.mp4) или полный URL к видео
                </small>
            </label>

            <label style="font-size:13px;">
                Описание
                <textarea name="description" id="movie-description" rows="5"
                          style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;"><?= esc($movie['description']) ?></textarea>
            </label>

            <label style="font-size:13px;display:flex;align-items:center;gap:6px;">
                <input type="checkbox" name="is_active" value="1" <?= $movie['is_active'] ? 'checked' : '' ?>>
                Фильм активен (показывать в афише)
            </label>

            <div style="margin-top:6px;">
                <button type="submit" class="seat-next-btn">Сохранить</button>
                <a href="movies.php" class="btn-link" style="margin-left:10px;">Отмена</a>
            </div>
        </form>
    </main>
</div>

<script>
(function() {
    const posterInput = document.getElementById('movie-poster');
    const backgroundInput = document.getElementById('movie-background');
    const posterPreview = document.getElementById('poster-preview');
    const backgroundPreview = document.getElementById('background-preview');
    
    // Обработка загрузки файлов
    const posterFile = document.getElementById('poster-file');
    const backgroundFile = document.getElementById('background-file');
    
    posterFile.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                posterPreview.innerHTML = `<img src="${e.target.result}" alt="Poster" id="poster-img" style="width: 100%; height: 100%; object-fit: cover;">`;
            };
            reader.readAsDataURL(file);
        }
    });
    
    backgroundFile.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                backgroundPreview.innerHTML = `<img src="${e.target.result}" alt="Background" id="background-img" style="width: 100%; height: 100%; object-fit: cover;">`;
            };
            reader.readAsDataURL(file);
        }
    });
    
    // Обновление превью при ручном вводе URL
    posterInput.addEventListener('input', function() {
        const url = this.value.trim();
        if (url) {
            posterPreview.innerHTML = `<img src="${url}" alt="Poster" id="poster-img" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.style.display='none'">`;
        } else if (!posterFile.files[0]) {
            posterPreview.innerHTML = '';
        }
    });
    
    backgroundInput.addEventListener('input', function() {
        const url = this.value.trim();
        if (url) {
            backgroundPreview.innerHTML = `<img src="${url}" alt="Background" id="background-img" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.style.display='none'">`;
        } else if (!backgroundFile.files[0]) {
            backgroundPreview.innerHTML = '';
        }
    });
})();
</script>

</body>
</html>
