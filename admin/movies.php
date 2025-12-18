<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

// Удаление фильма
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // сначала удалим сеансы этого фильма (простая логика, без заказов)
    $delSess = $pdo->prepare("DELETE FROM sessions WHERE movie_id = ?");
    $delSess->execute([$id]);

    $del = $pdo->prepare("DELETE FROM movies WHERE id = ?");
    $del->execute([$id]);

    redirect('movies.php');
}

// Массовое удаление фильмов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    $selectedIds = $_POST['selected_ids'] ?? '';
    if (!empty($selectedIds)) {
        $ids = json_decode($selectedIds, true);
        if (is_array($ids) && !empty($ids)) {
            $ids = array_map('intval', $ids);
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            
            try {
                $pdo->beginTransaction();
                
                // Удаляем сеансы
                $stmt = $pdo->prepare("DELETE FROM sessions WHERE movie_id IN ($placeholders)");
                $stmt->execute($ids);
                
                // Удаляем фильмы
                $stmt = $pdo->prepare("DELETE FROM movies WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
            }
        }
    }
    redirect('movies.php');
}

// список фильмов
$stmt = $pdo->query("
    SELECT m.*, g.name AS genre_name
    FROM movies m
    JOIN genres g ON g.id = m.genre_id
    ORDER BY m.created_at DESC
");
$movies = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — фильмы</title>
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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="margin: 0;">Фильмы</h1>
            <div style="display: flex; gap: 10px; align-items: center;">
                <?php if (!empty($movies)): ?>
                    <form method="post" id="bulk-delete-form" style="display: none; margin: 0;">
                        <input type="hidden" name="selected_ids" id="selected-ids">
                        <button type="submit" name="delete_selected" class="seat-next-btn" style="background: #ef4444; color: #fff;" onclick="return confirm('Удалить выбранные фильмы и все их сеансы?');">
                            Удалить выбранные
                        </button>
                    </form>
                <?php endif; ?>
                <a href="get_tmdb_posters.php" class="seat-next-btn" style="text-decoration:none; background: #3b82f6;">📋 Ссылки на постеры TMDB</a>
                <a href="movie_edit.php" class="seat-next-btn" style="text-decoration:none;">Добавить фильм</a>
            </div>
        </div>

        <?php if (empty($movies)): ?>
            <p>Фильмы не найдены.</p>
        <?php else: ?>
            <form method="post" id="main-form">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="select-all" title="Выбрать все">
                        </th>
                        <th>ID</th>
                    <th>Название</th>
                    <th>Жанр</th>
                    <th>Длительность</th>
                    <th>Возраст</th>
                    <th>Активен</th>
                    <th></th>
                </tr>
                </thead>
                    <tbody>
                    <?php foreach ($movies as $m): ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="selected_ids[]" value="<?= (int)$m['id'] ?>" class="row-checkbox">
                            </td>
                            <td><?= (int)$m['id'] ?></td>
                        <td><?= esc($m['title']) ?></td>
                        <td><?= esc($m['genre_name']) ?></td>
                        <td><?= (int)$m['duration_minutes'] ?> мин</td>
                        <td><?= esc($m['age_rating']) ?></td>
                        <td><?= $m['is_active'] ? 'Да' : 'Нет' ?></td>
                        <td>
                            <a href="movie_edit.php?id=<?= (int)$m['id'] ?>" class="btn-link">Ред.</a> |
                            <a href="movies.php?delete=<?= (int)$m['id'] ?>"
                               class="btn-link"
                               onclick="return confirm('Удалить фильм и все его сеансы?');">
                                Удалить
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </form>
        <?php endif; ?>
    </main>
</div>

<script>
(function() {
    const selectAll = document.getElementById('select-all');
    const checkboxes = document.querySelectorAll('.row-checkbox');
    const bulkForm = document.getElementById('bulk-delete-form');
    const selectedIdsInput = document.getElementById('selected-ids');
    
    if (selectAll && checkboxes.length > 0) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateBulkDeleteButton();
        });
        
        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                updateSelectAll();
                updateBulkDeleteButton();
            });
        });
        
        function updateSelectAll() {
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            const someChecked = Array.from(checkboxes).some(cb => cb.checked);
            selectAll.checked = allChecked;
            selectAll.indeterminate = someChecked && !allChecked;
        }
        
        function updateBulkDeleteButton() {
            const selected = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
            if (selected.length > 0) {
                bulkForm.style.display = 'block';
                selectedIdsInput.value = JSON.stringify(selected);
            } else {
                bulkForm.style.display = 'none';
            }
        }
    }
})();
</script>

</body>
</html>
