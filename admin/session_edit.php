<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;

$errors = [];
$session = [
    'movie_id'   => '',
    'hall_id'    => '',
    'start_time' => '',
    'base_price' => 350,
    'is_3d'      => 0,
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        die('Сеанс не найден');
    }
    $session = $row;
    // преобразуем в формат datetime-local
    $session['start_time'] = str_replace(' ', 'T', substr($session['start_time'], 0, 16));
}

// фильмы и залы для селектов
$movies = $pdo->query("SELECT id, title FROM movies WHERE is_active = 1 ORDER BY title")->fetchAll();
$halls  = $pdo->query("SELECT id, name FROM halls ORDER BY id")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session['movie_id']   = (int)($_POST['movie_id'] ?? 0);
    $session['hall_id']    = (int)($_POST['hall_id'] ?? 0);
    $session['start_time'] = trim($_POST['start_time'] ?? '');
    $session['base_price'] = (float)($_POST['base_price'] ?? 0);
    $session['is_3d']      = isset($_POST['is_3d']) ? 1 : 0;

    if ($session['movie_id'] <= 0) {
        $errors[] = 'Выберите фильм.';
    }
    if ($session['hall_id'] <= 0) {
        $errors[] = 'Выберите зал.';
    }
    if ($session['start_time'] === '') {
        $errors[] = 'Выберите дату и время.';
    }

    // datetime-local -> формат MySQL
    $startDb = null;
    if ($session['start_time'] !== '') {
        $startDb = str_replace('T', ' ', $session['start_time']) . ':00';
    }

    if (empty($errors)) {
        if ($isEdit) {
            $stmt = $pdo->prepare("
                UPDATE sessions
                SET movie_id = ?, hall_id = ?, start_time = ?, base_price = ?, is_3d = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $session['movie_id'],
                $session['hall_id'],
                $startDb,
                $session['base_price'],
                $session['is_3d'],
                $id,
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO sessions (movie_id, hall_id, start_time, base_price, is_3d)
                VALUES (?,?,?,?,?)
            ");
            $stmt->execute([
                $session['movie_id'],
                $session['hall_id'],
                $startDb,
                $session['base_price'],
                $session['is_3d'],
            ]);
        }

        redirect('sessions.php');
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — <?= $isEdit ? 'Редактирование сеанса' : 'Новый сеанс' ?></title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="admin-body">

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar__title">CinemaPoint Admin</div>
        <a href="index.php" class="admin-sidebar__link">Главная</a>
        <a href="movies.php" class="admin-sidebar__link">Фильмы</a>
        <a href="sessions.php" class="admin-sidebar__link admin-sidebar__link--active">Сеансы</a>
        <a href="halls.php" class="admin-sidebar__link">Залы</a>
        <a href="orders.php" class="admin-sidebar__link">Заказы</a>
        <a href="promocodes.php" class="admin-sidebar__link">Промокоды</a>
        <a href="/index.php" class="admin-sidebar__link">На сайт</a>
        <a href="/logout.php" class="admin-sidebar__link">Выход</a>
    </aside>

    <main class="admin-main">
        <h1><?= $isEdit ? 'Редактирование сеанса' : 'Новый сеанс' ?></h1>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div><?= esc($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" style="display:flex;flex-direction:column;gap:10px;max-width:480px;">
            <label style="font-size:13px;">
                Фильм
                <select name="movie_id" required
                        style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                    <option value="">Выберите фильм</option>
                    <?php foreach ($movies as $m): ?>
                        <option value="<?= (int)$m['id'] ?>"
                            <?= $m['id'] == $session['movie_id'] ? 'selected' : '' ?>>
                            <?= esc($m['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="font-size:13px;">
                Зал
                <select name="hall_id" required
                        style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                    <option value="">Выберите зал</option>
                    <?php foreach ($halls as $h): ?>
                        <option value="<?= (int)$h['id'] ?>"
                            <?= $h['id'] == $session['hall_id'] ? 'selected' : '' ?>>
                            <?= esc($h['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="font-size:13px;">
                Дата и время
                <input type="datetime-local" name="start_time"
                       value="<?= esc($session['start_time']) ?>"
                       style="width:220px;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
            </label>

            <label style="font-size:13px;">
                Базовая цена (₽)
                <input type="number" name="base_price" min="0" step="10"
                       value="<?= (float)$session['base_price'] ?>"
                       style="width:160px;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
            </label>

            <label style="font-size:13px;display:flex;align-items:center;gap:6px;">
                <input type="checkbox" name="is_3d" value="1" <?= $session['is_3d'] ? 'checked' : '' ?>>
                Формат 3D
            </label>

            <div style="margin-top:6px;">
                <button type="submit" class="seat-next-btn">Сохранить</button>
                <a href="sessions.php" class="btn-link" style="margin-left:10px;">Отмена</a>
            </div>
        </form>
    </main>
</div>

</body>
</html>
