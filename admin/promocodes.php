<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

// Удаление промокода
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM promocodes WHERE id = ?");
    $stmt->execute([$id]);
    redirect('promocodes.php');
}

// Массовое удаление промокодов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    $selectedIds = $_POST['selected_ids'] ?? '';
    if (!empty($selectedIds)) {
        $ids = json_decode($selectedIds, true);
        if (is_array($ids) && !empty($ids)) {
            $ids = array_map('intval', $ids);
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            
            try {
                $pdo->beginTransaction();
                
                // Обнуляем промокоды в заказах (или можно оставить как есть, если есть внешний ключ)
                $stmt = $pdo->prepare("UPDATE orders SET promocode_id = NULL WHERE promocode_id IN ($placeholders)");
                $stmt->execute($ids);
                
                // Удаляем промокоды
                $stmt = $pdo->prepare("DELETE FROM promocodes WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
            }
        }
    }
    redirect('promocodes.php');
}

$promocodes = $pdo->query("
    SELECT * FROM promocodes 
    ORDER BY created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Промокоды — Админ</title>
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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
            <h1 style="margin: 0;">Промокоды</h1>
            <div style="display: flex; gap: 10px; align-items: center;">
                <?php if (!empty($promocodes)): ?>
                    <form method="post" id="bulk-delete-form" style="display: none; margin: 0;">
                        <input type="hidden" name="selected_ids" id="selected-ids">
                        <button type="submit" name="delete_selected" class="seat-next-btn" style="background: #ef4444; color: #fff;" onclick="return confirm('Удалить выбранные промокоды?');">
                            Удалить выбранные
                        </button>
                    </form>
                <?php endif; ?>
                <a href="promocode_edit.php" class="seat-next-btn" style="text-decoration: none;">Добавить промокод</a>
            </div>
        </div>

        <?php if (empty($promocodes)): ?>
            <p>Промокодов пока нет.</p>
        <?php else: ?>
            <form method="post" id="main-form">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 40px;">
                                <input type="checkbox" id="select-all" title="Выбрать все">
                            </th>
                            <th>Код</th>
                        <th>Тип скидки</th>
                        <th>Размер</th>
                        <th>Использовано</th>
                        <th>Статус</th>
                        <th>Действует до</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                    <tbody>
                        <?php foreach ($promocodes as $promo): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="selected_ids[]" value="<?= (int)$promo['id'] ?>" class="row-checkbox">
                                </td>
                                <td><strong><?= esc($promo['code']) ?></strong></td>
                            <td>
                                <?php if ($promo['discount_amount']): ?>
                                    Фиксированная сумма
                                <?php else: ?>
                                    Процент
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($promo['discount_amount']): ?>
                                    <?= number_format($promo['discount_amount'], 2, '.', ' ') ?> ₽
                                <?php else: ?>
                                    <?= number_format($promo['discount_percent'], 2, '.', ' ') ?>%
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= (int)$promo['used_count'] ?>
                                <?php if ($promo['usage_limit']): ?>
                                    / <?= (int)$promo['usage_limit'] ?>
                                <?php else: ?>
                                    / ∞
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $isActive = (bool)$promo['is_active'];
                                $now = new DateTime();
                                $validFrom = $promo['valid_from'] ? new DateTime($promo['valid_from']) : null;
                                $validUntil = $promo['valid_until'] ? new DateTime($promo['valid_until']) : null;
                                
                                if (!$isActive) {
                                    echo '<span style="color: #ef4444;">Неактивен</span>';
                                } elseif ($validFrom && $now < $validFrom) {
                                    echo '<span style="color: #f59e0b;">Еще не начал действовать</span>';
                                } elseif ($validUntil && $now > $validUntil) {
                                    echo '<span style="color: #ef4444;">Истек</span>';
                                } elseif ($promo['usage_limit'] && $promo['used_count'] >= $promo['usage_limit']) {
                                    echo '<span style="color: #ef4444;">Исчерпан</span>';
                                } else {
                                    echo '<span style="color: #10b981;">Активен</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php if ($promo['valid_until']): ?>
                                    <?= date('d.m.Y H:i', strtotime($promo['valid_until'])) ?>
                                <?php else: ?>
                                    Без ограничений
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="promocode_edit.php?id=<?= (int)$promo['id'] ?>" class="btn-link">Ред.</a> |
                                <a href="promocodes.php?delete=<?= (int)$promo['id'] ?>" 
                                   onclick="return confirm('Удалить промокод?')" 
                                   class="btn-link" style="color: #ef4444;">Уд.</a>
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

