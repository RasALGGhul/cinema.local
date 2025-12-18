<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;

$errors = [];
$hall = [
    'name' => '',
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM halls WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        die('Зал не найден');
    }
    $hall = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hall['name'] = trim($_POST['name'] ?? '');

    if ($hall['name'] === '') {
        $errors[] = 'Введите название зала.';
    }

    if (empty($errors)) {
        if ($isEdit) {
            $stmt = $pdo->prepare("UPDATE halls SET name = ? WHERE id = ?");
            $stmt->execute([$hall['name'], $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO halls (name) VALUES (?)");
            $stmt->execute([$hall['name']]);
            $newId = $pdo->lastInsertId();
            redirect("hall_seats.php?hall_id=$newId");
        }

        redirect('halls.php');
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — <?= $isEdit ? 'Редактирование зала' : 'Новый зал' ?></title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="admin-body">

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar__title">CinemaPoint Admin</div>
        <a href="index.php" class="admin-sidebar__link">Главная</a>
        <a href="movies.php" class="admin-sidebar__link">Фильмы</a>
        <a href="sessions.php" class="admin-sidebar__link">Сеансы</a>
        <a href="halls.php" class="admin-sidebar__link">Залы</a>
        <a href="orders.php" class="admin-sidebar__link">Заказы</a>
        <a href="promocodes.php" class="admin-sidebar__link">Промокоды</a>
        <a href="/index.php" class="admin-sidebar__link">На сайт</a>
    </aside>

    <main class="admin-main">
        <h1><?= $isEdit ? 'Редактирование зала' : 'Новый зал' ?></h1>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div><?= esc($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" style="display:flex;flex-direction:column;gap:10px;max-width:480px;">
            <label style="font-size:13px;">
                Название зала
                <input type="text" name="name" value="<?= esc($hall['name']) ?>" required
                       style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
            </label>

            <div style="margin-top:6px;">
                <button type="submit" class="seat-next-btn">Сохранить</button>
                <a href="halls.php" class="btn-link" style="margin-left:10px;">Отмена</a>
            </div>
        </form>
    </main>
</div>

</body>
</html>

