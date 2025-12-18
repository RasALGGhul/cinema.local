<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

// Удаление зала
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $del = $pdo->prepare("DELETE FROM halls WHERE id = ?");
    $del->execute([$id]);
    redirect('halls.php');
}

// Массовое удаление залов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    $selectedIds = $_POST['selected_ids'] ?? '';
    if (!empty($selectedIds)) {
        $ids = json_decode($selectedIds, true);
        if (is_array($ids) && !empty($ids)) {
            $ids = array_map('intval', $ids);
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            
            try {
                $pdo->beginTransaction();
                
                // Удаляем места (каскадно удалятся автоматически, но на всякий случай)
                $stmt = $pdo->prepare("DELETE FROM seats WHERE hall_id IN ($placeholders)");
                $stmt->execute($ids);
                
                // Удаляем сеансы в этих залах
                $stmt = $pdo->prepare("DELETE FROM sessions WHERE hall_id IN ($placeholders)");
                $stmt->execute($ids);
                
                // Удаляем залы
                $stmt = $pdo->prepare("DELETE FROM halls WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
            }
        }
    }
    redirect('halls.php');
}

// список залов
$halls = $pdo->query("SELECT * FROM halls ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ — залы</title>
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="admin-body">

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar__title">CinemaPoint Admin</div>
        <a href="index.php" class="admin-sidebar__link">Главная</a>
        <a href="movies.php" class="admin-sidebar__link">Фильмы</a>
        <a href="sessions.php" class="admin-sidebar__link">Сеансы</a>
        <a href="halls.php" class="admin-sidebar__link admin-sidebar__link--active">Залы</a>
        <a href="orders.php" class="admin-sidebar__link">Заказы</a>
        <a href="promocodes.php" class="admin-sidebar__link">Промокоды</a>
        <a href="/index.php" class="admin-sidebar__link">На сайт</a>
    </aside>

    <main class="admin-main">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="margin: 0;">Залы</h1>
            <div style="display: flex; gap: 10px; align-items: center;">
                <?php if (!empty($halls)): ?>
                    <form method="post" id="bulk-delete-form" style="display: none; margin: 0;">
                        <input type="hidden" name="selected_ids" id="selected-ids">
                        <button type="submit" name="delete_selected" class="seat-next-btn" style="background: #ef4444; color: #fff;" onclick="return confirm('Удалить выбранные залы? Все места и сеансы будут удалены.');">
                            Удалить выбранные
                        </button>
                    </form>
                <?php endif; ?>
                <a href="hall_edit.php" class="seat-next-btn" style="text-decoration:none;">Добавить зал</a>
            </div>
        </div>

        <?php if (empty($halls)): ?>
            <p>Залы не найдены.</p>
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
                    <th>Мест</th>
                    <th></th>
                </tr>
                </thead>
                    <tbody>
                    <?php foreach ($halls as $h): 
                        $seatsCount = $pdo->prepare("SELECT COUNT(*) FROM seats WHERE hall_id = ?");
                        $seatsCount->execute([$h['id']]);
                        $count = $seatsCount->fetchColumn();
                    ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="selected_ids[]" value="<?= (int)$h['id'] ?>" class="row-checkbox">
                            </td>
                            <td><?= (int)$h['id'] ?></td>
                        <td><?= esc($h['name']) ?></td>
                        <td><?= (int)$count ?></td>
                        <td>
                            <a href="hall_edit.php?id=<?= (int)$h['id'] ?>" class="btn-link">Ред.</a> |
                            <a href="hall_seats.php?hall_id=<?= (int)$h['id'] ?>" class="btn-link">Места</a> |
                            <a href="halls.php?delete=<?= (int)$h['id'] ?>"
                               class="btn-link"
                               onclick="return confirm('Удалить зал? Все места и сеансы будут удалены.');">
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

