<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — главная</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="admin-body">

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar__title">CinemaPoint Admin</div>
        <a href="index.php" class="admin-sidebar__link admin-sidebar__link--active">Главная</a>
        <a href="movies.php" class="admin-sidebar__link">Фильмы</a>
        <a href="sessions.php" class="admin-sidebar__link">Сеансы</a>
        <a href="halls.php" class="admin-sidebar__link">Залы</a>
        <a href="orders.php" class="admin-sidebar__link">Заказы</a>
        <a href="promocodes.php" class="admin-sidebar__link">Промокоды</a>
        <a href="/index.php" class="admin-sidebar__link">На сайт</a>
        <a href="/logout.php" class="admin-sidebar__link">Выход</a>
    </aside>

    <main class="admin-main">
        <h1>Панель управления</h1>
        <p>Перейдите в «Фильмы», чтобы добавить новые фильмы, и в «Сеансы», чтобы создать расписание.</p>
        
        <div style="margin-top: 24px; padding: 16px; background: var(--bg-elevated); border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
            <h3 style="margin-top: 0;">⚠️ Важно!</h3>
            <p>Перед созданием сеансов убедитесь, что в залах настроены места:</p>
            <ol style="margin: 8px 0; padding-left: 20px;">
                <li>Перейдите в раздел <strong>«Залы»</strong></li>
                <li>Для каждого зала нажмите <strong>«Места»</strong></li>
                <li>Используйте форму генерации мест (укажите количество рядов и мест в ряду)</li>
                <li>Нажмите <strong>«Сгенерировать»</strong></li>
            </ol>
            <p style="margin-top: 12px; color: var(--text-muted); font-size: 13px;">
                Без настроенных мест пользователи не смогут бронировать билеты!
            </p>
        </div>
    </main>
</div>

</body>
</html>
