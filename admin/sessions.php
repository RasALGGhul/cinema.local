<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

// Удаление сеанса
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // билеты этого сеанса (если будут) — сначала
    $delTickets = $pdo->prepare("DELETE FROM order_tickets WHERE session_id = ?");
    $delTickets->execute([$id]);

    $del = $pdo->prepare("DELETE FROM sessions WHERE id = ?");
    $del->execute([$id]);

    redirect('sessions.php');
}

// Массовое удаление сеансов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    $selectedIds = $_POST['selected_ids'] ?? '';
    if (!empty($selectedIds)) {
        $ids = json_decode($selectedIds, true);
        if (is_array($ids) && !empty($ids)) {
            $ids = array_map('intval', $ids);
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            
            try {
                $pdo->beginTransaction();
                
                // Удаляем билеты
                $stmt = $pdo->prepare("DELETE FROM order_tickets WHERE session_id IN ($placeholders)");
                $stmt->execute($ids);
                
                // Удаляем заказы, связанные с этими сеансами
                $stmt = $pdo->prepare("DELETE FROM orders WHERE session_id IN ($placeholders)");
                $stmt->execute($ids);
                
                // Удаляем сеансы
                $stmt = $pdo->prepare("DELETE FROM sessions WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
            }
        }
    }
    redirect('sessions.php');
}

$stmt = $pdo->query("
    SELECT s.*, m.title AS movie_title, h.name AS hall_name
    FROM sessions s
    JOIN movies m ON m.id = s.movie_id
    JOIN halls  h ON h.id = s.hall_id
    ORDER BY s.start_time DESC
");
$sessions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — сеансы</title>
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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="margin: 0;">Сеансы</h1>
            <div style="display: flex; gap: 10px; align-items: center;">
                <?php if (!empty($sessions)): ?>
                    <form method="post" id="bulk-delete-form" style="display: none; margin: 0;">
                        <input type="hidden" name="selected_ids" id="selected-ids">
                        <button type="submit" name="delete_selected" class="seat-next-btn" style="background: #ef4444; color: #fff;" onclick="return confirm('Удалить выбранные сеансы?');">
                            Удалить выбранные
                        </button>
                    </form>
                <?php endif; ?>
                <a href="generate_sessions.php" class="seat-next-btn" style="text-decoration:none; background: #10b981;">🎬 Сгенерировать сеансы</a>
                <a href="session_edit.php" class="seat-next-btn" style="text-decoration:none;">Добавить сеанс</a>
            </div>
        </div>

        <?php if (empty($sessions)): ?>
            <p>Сеансы не найдены.</p>
        <?php else: ?>
            <form method="post" id="main-form">
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="select-all" title="Выбрать все">
                        </th>
                        <th>ID</th>
                    <th>Фильм</th>
                    <th>Зал</th>
                    <th>Дата и время</th>
                    <th>Цена</th>
                    <th>Формат</th>
                    <th></th>
                </tr>
                </thead>
                    <tbody>
                    <?php foreach ($sessions as $s): ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="selected_ids[]" value="<?= (int)$s['id'] ?>" class="row-checkbox">
                            </td>
                            <td><?= (int)$s['id'] ?></td>
                        <td><?= esc($s['movie_title']) ?></td>
                        <td><?= esc($s['hall_name']) ?></td>
                        <td><?= esc($s['start_time']) ?></td>
                        <td><?= (int)$s['base_price'] ?> ₽</td>
                        <td><?= $s['is_3d'] ? '3D' : '2D' ?></td>
                        <td>
                            <a href="session_edit.php?id=<?= (int)$s['id'] ?>" class="btn-link">Ред.</a> |
                            <a href="sessions.php?delete=<?= (int)$s['id'] ?>"
                               class="btn-link"
                               onclick="return confirm('Удалить сеанс?');">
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
