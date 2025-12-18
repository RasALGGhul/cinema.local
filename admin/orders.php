<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

// Массовое удаление заказов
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
                $stmt = $pdo->prepare("DELETE FROM order_tickets WHERE order_id IN ($placeholders)");
                $stmt->execute($ids);
                
                // Удаляем заказы
                $stmt = $pdo->prepare("DELETE FROM orders WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
            }
        }
    }
    redirect('orders.php');
}

$orders = $pdo->query("
    SELECT o.*, s.start_time, m.title AS movie_title, h.name AS hall_name
    FROM orders o
    JOIN sessions s ON s.id = o.session_id
    JOIN movies m ON m.id = s.movie_id
    JOIN halls h ON h.id = s.hall_id
    ORDER BY o.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — заказы</title>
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
        <a href="orders.php" class="admin-sidebar__link admin-sidebar__link--active">Заказы</a>
        <a href="promocodes.php" class="admin-sidebar__link">Промокоды</a>
        <a href="/index.php" class="admin-sidebar__link">На сайт</a>
    </aside>

    <main class="admin-main">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="margin: 0;">Заказы</h1>
            <?php if (!empty($orders)): ?>
                <form method="post" id="bulk-delete-form" style="display: none; margin: 0;">
                    <input type="hidden" name="selected_ids" id="selected-ids">
                    <button type="submit" name="delete_selected" class="seat-next-btn" style="background: #ef4444; color: #fff;" onclick="return confirm('Удалить выбранные заказы?');">
                        Удалить выбранные
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (empty($orders)): ?>
            <p>Заказы не найдены.</p>
        <?php else: ?>
            <form method="post" id="main-form">
            <table class="admin-table">
                <thead>
                <tr>
                    <th style="width: 40px;">
                        <input type="checkbox" id="select-all" title="Выбрать все">
                    </th>
                    <th>ID</th>
                    <th>Дата заказа</th>
                    <th>Фильм</th>
                    <th>Сеанс</th>
                    <th>Зал</th>
                    <th>Клиент</th>
                    <th>Телефон</th>
                    <th>Email</th>
                    <th>Сумма</th>
                    <th>Статус</th>
                </tr>
                </thead>
                    <tbody>
                    <?php foreach ($orders as $o): 
                        $ticketsCount = $pdo->prepare("SELECT COUNT(*) FROM order_tickets WHERE order_id = ?");
                        $ticketsCount->execute([$o['id']]);
                        $count = $ticketsCount->fetchColumn();
                    ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="selected_ids[]" value="<?= (int)$o['id'] ?>" class="row-checkbox">
                            </td>
                            <td><?= (int)$o['id'] ?></td>
                        <td><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
                        <td><?= esc($o['movie_title']) ?></td>
                        <td><?= date('d.m.Y H:i', strtotime($o['start_time'])) ?></td>
                        <td><?= esc($o['hall_name']) ?></td>
                        <td><?= esc($o['customer_name']) ?></td>
                        <td><?= esc($o['customer_phone']) ?></td>
                        <td><?= esc($o['customer_email']) ?></td>
                        <td><?= number_format($o['total_amount'], 2, '.', ' ') ?> ₽</td>
                        <td>
                            <?php
                            $statusLabels = [
                                'pending' => 'Ожидает оплаты',
                                'paid' => 'Оплачен',
                                'cancelled' => 'Отменен'
                            ];
                            echo $statusLabels[$o['status']] ?? $o['status'];
                            ?>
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

