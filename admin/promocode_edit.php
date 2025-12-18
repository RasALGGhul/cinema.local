<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

$isEdit = isset($_GET['id']);
$promo = [
    'code' => '',
    'discount_percent' => '0.00',
    'discount_amount' => null,
    'min_amount' => null,
    'max_discount' => null,
    'usage_limit' => null,
    'is_active' => 1,
    'valid_from' => null,
    'valid_until' => null,
];

$errors = [];

if ($isEdit) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM promocodes WHERE id = ?");
    $stmt->execute([$id]);
    $promo = $stmt->fetch();
    if (!$promo) {
        redirect('promocodes.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $promo['code'] = strtoupper(trim($_POST['code'] ?? ''));
    $promo['discount_percent'] = (float)($_POST['discount_percent'] ?? 0);
    $promo['discount_amount'] = !empty($_POST['discount_amount']) ? (float)$_POST['discount_amount'] : null;
    $promo['min_amount'] = !empty($_POST['min_amount']) ? (float)$_POST['min_amount'] : null;
    $promo['max_discount'] = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
    $promo['usage_limit'] = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null;
    $promo['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $promo['valid_from'] = !empty($_POST['valid_from']) ? $_POST['valid_from'] : null;
    $promo['valid_until'] = !empty($_POST['valid_until']) ? $_POST['valid_until'] : null;

    if (empty($promo['code'])) {
        $errors[] = 'Введите код промокода.';
    }
    if ($promo['discount_percent'] < 0 || $promo['discount_percent'] > 100) {
        $errors[] = 'Процент скидки должен быть от 0 до 100.';
    }
    if ($promo['discount_amount'] !== null && $promo['discount_amount'] < 0) {
        $errors[] = 'Сумма скидки не может быть отрицательной.';
    }
    if ($promo['discount_percent'] > 0 && $promo['discount_amount'] !== null) {
        $errors[] = 'Укажите либо процент, либо фиксированную сумму скидки.';
    }
    if ($promo['discount_percent'] == 0 && $promo['discount_amount'] === null) {
        $errors[] = 'Укажите размер скидки (процент или сумму).';
    }

    if (empty($errors)) {
        if ($isEdit) {
            $stmt = $pdo->prepare("
                UPDATE promocodes
                SET code = ?, discount_percent = ?, discount_amount = ?, 
                    min_amount = ?, max_discount = ?, usage_limit = ?,
                    is_active = ?, valid_from = ?, valid_until = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $promo['code'],
                $promo['discount_percent'],
                $promo['discount_amount'],
                $promo['min_amount'],
                $promo['max_discount'],
                $promo['usage_limit'],
                $promo['is_active'],
                $promo['valid_from'],
                $promo['valid_until'],
                $id
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO promocodes 
                (code, discount_percent, discount_amount, min_amount, max_discount, 
                 usage_limit, is_active, valid_from, valid_until)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $promo['code'],
                $promo['discount_percent'],
                $promo['discount_amount'],
                $promo['min_amount'],
                $promo['max_discount'],
                $promo['usage_limit'],
                $promo['is_active'],
                $promo['valid_from'],
                $promo['valid_until']
            ]);
        }
        redirect('promocodes.php');
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $isEdit ? 'Редактировать' : 'Добавить' ?> промокод — Админ</title>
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
        <a href="promocodes.php" class="admin-sidebar__link admin-sidebar__link--active">Промокоды</a>
        <a href="/index.php" class="admin-sidebar__link">На сайт</a>
        <a href="/logout.php" class="admin-sidebar__link">Выход</a>
    </aside>

    <main class="admin-main">
        <h1><?= $isEdit ? 'Редактировать' : 'Добавить' ?> промокод</h1>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div><?= esc($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" style="max-width: 600px;">
            <label style="font-size:13px; display: block; margin-bottom: 12px;">
                Код промокода *
                <input type="text" name="code" value="<?= esc($promo['code']) ?>" 
                       placeholder="SUMMER2025" required
                       style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                <small style="color: #6b7280; font-size: 11px;">Будет автоматически преобразован в верхний регистр</small>
            </label>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <label style="font-size:13px;">
                    Процент скидки (%)
                    <input type="number" name="discount_percent" value="<?= esc($promo['discount_percent']) ?>" 
                           min="0" max="100" step="0.01"
                           style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                </label>
                <label style="font-size:13px;">
                    ИЛИ Фиксированная сумма (₽)
                    <input type="number" name="discount_amount" value="<?= esc($promo['discount_amount'] ?? '') ?>" 
                           min="0" step="0.01"
                           style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                </label>
            </div>
            <small style="color: #6b7280; font-size: 11px; display: block; margin-bottom: 12px;">
                Укажите либо процент (например, 10 для 10% скидки), либо фиксированную сумму (например, 100 для скидки 100₽)
            </small>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <label style="font-size:13px;">
                    Минимальная сумма заказа (₽)
                    <input type="number" name="min_amount" value="<?= esc($promo['min_amount'] ?? '') ?>" 
                           min="0" step="0.01"
                           placeholder="Необязательно"
                           style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                </label>
                <label style="font-size:13px;">
                    Максимальная скидка (₽)
                    <input type="number" name="max_discount" value="<?= esc($promo['max_discount'] ?? '') ?>" 
                           min="0" step="0.01"
                           placeholder="Необязательно"
                           style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                </label>
            </div>

            <label style="font-size:13px; display: block; margin-bottom: 12px;">
                Лимит использований
                <input type="number" name="usage_limit" value="<?= esc($promo['usage_limit'] ?? '') ?>" 
                       min="1"
                       placeholder="Необязательно (безлимит)"
                       style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                <small style="color: #6b7280; font-size: 11px;">Оставьте пустым для безлимитного использования</small>
            </label>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <label style="font-size:13px;">
                    Действует с
                    <input type="datetime-local" name="valid_from" value="<?= $promo['valid_from'] ? date('Y-m-d\TH:i', strtotime($promo['valid_from'])) : '' ?>" 
                           style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                </label>
                <label style="font-size:13px;">
                    Действует до
                    <input type="datetime-local" name="valid_until" value="<?= $promo['valid_until'] ? date('Y-m-d\TH:i', strtotime($promo['valid_until'])) : '' ?>" 
                           style="width:100%;border-radius:10px;border:1px solid #374151;background:#020617;color:#e5e7eb;padding:6px 8px;">
                </label>
            </div>

            <label style="font-size:13px; display: flex; align-items: center; gap: 8px; margin-bottom: 20px;">
                <input type="checkbox" name="is_active" value="1" <?= $promo['is_active'] ? 'checked' : '' ?>>
                Активен
            </label>

            <div style="display: flex; gap: 12px;">
                <button type="submit" class="seat-next-btn">Сохранить</button>
                <a href="promocodes.php" class="btn-link" style="margin-left:10px;">Отмена</a>
            </div>
        </form>
    </main>
</div>

</body>
</html>

