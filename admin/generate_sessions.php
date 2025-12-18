<?php
require_once '../functions.php';

if (!isLoggedIn() || (currentUser()['role'] ?? '') !== 'admin') {
    redirect('/login.php');
}

$errors = [];
$results = [];
$created = 0;

// Получаем все фильмы и залы для формы
$allMovies = $pdo->query("SELECT id, title, duration_minutes FROM movies WHERE is_active = 1 ORDER BY title")->fetchAll();
$allHalls = $pdo->query("SELECT id, name FROM halls ORDER BY name")->fetchAll();

// Сортируем залы по числу в названии (для правильного порядка: Зал 1, Зал 2, Зал 3...)
usort($allHalls, function($a, $b) {
    preg_match('/(\d+)/', $a['name'], $matchA);
    preg_match('/(\d+)/', $b['name'], $matchB);
    $numA = isset($matchA[1]) ? (int)$matchA[1] : 999;
    $numB = isset($matchB[1]) ? (int)$matchB[1] : 999;
    if ($numA === $numB) {
        return strcasecmp($a['name'], $b['name']);
    }
    return $numA <=> $numB;
});

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_sessions'])) {
    try {
        // Получаем выбранные фильмы
        $selectedMovieIds = $_POST['movie_ids'] ?? [];
        if (empty($selectedMovieIds)) {
            $errors[] = "Выберите хотя бы один фильм.";
        } else {
            $selectedMovieIds = array_map('intval', $selectedMovieIds);
            $placeholders = str_repeat('?,', count($selectedMovieIds) - 1) . '?';
            $movies = $pdo->prepare("SELECT id, title, duration_minutes FROM movies WHERE id IN ($placeholders) ORDER BY id");
            $movies->execute($selectedMovieIds);
            $movies = $movies->fetchAll();
        }
        
        // Получаем выбранные залы
        $selectedHallIds = $_POST['hall_ids'] ?? [];
        if (empty($selectedHallIds)) {
            $errors[] = "Выберите хотя бы один зал.";
        } else {
            $selectedHallIds = array_map('intval', $selectedHallIds);
            $placeholders = str_repeat('?,', count($selectedHallIds) - 1) . '?';
            $halls = $pdo->prepare("SELECT id, name FROM halls WHERE id IN ($placeholders) ORDER BY id");
            $halls->execute($selectedHallIds);
            $halls = $halls->fetchAll();
        }
        
        // Получаем параметры
        $startDateStr = $_POST['start_date'] ?? date('Y-m-d', strtotime('tomorrow'));
        $daysAhead = (int)($_POST['days_ahead'] ?? 7);
        $dayTimes = $_POST['day_times'] ?? ['14:00', '20:00']; // Массив времен
        $cleaningTime = (int)($_POST['cleaning_time'] ?? 30);
        $priceMode = $_POST['price_mode'] ?? 'same'; // 'same' или 'individual'
        $basePrice = (float)($_POST['base_price'] ?? 500.00);
        $moviePrices = $_POST['movie_prices'] ?? []; // Массив цен для каждого фильма
        
        // Валидация
        if ($daysAhead < 1 || $daysAhead > 30) {
            $errors[] = "Количество дней должно быть от 1 до 30.";
        }
        
        if ($cleaningTime < 0 || $cleaningTime > 120) {
            $errors[] = "Время на уборку должно быть от 0 до 120 минут.";
        }
        
        if ($basePrice < 0) {
            $errors[] = "Цена не может быть отрицательной.";
        }
        
        // Валидация индивидуальных цен
        $validMoviePrices = [];
        if ($priceMode === 'individual') {
            foreach ($movies as $movie) {
                $movieId = (int)$movie['id'];
                $price = isset($moviePrices[$movieId]) ? (float)$moviePrices[$movieId] : $basePrice;
                if ($price < 0) {
                    $errors[] = "Цена для фильма '{$movie['title']}' не может быть отрицательной.";
                } else {
                    $validMoviePrices[$movieId] = $price;
                }
            }
        }
        
        // Проверяем формат даты
        $startDate = DateTime::createFromFormat('Y-m-d', $startDateStr);
        if (!$startDate) {
            $errors[] = "Неверный формат даты.";
        }
        
        // Проверяем времена
        $validTimes = [];
        foreach ($dayTimes as $time) {
            if (preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $time)) {
                $validTimes[] = $time;
            }
        }
        if (empty($validTimes)) {
            $errors[] = "Укажите хотя бы одно корректное время (формат: ЧЧ:ММ).";
        }
        
        if (empty($errors)) {
            $pdo->beginTransaction();
            
            // Для каждого дня
            for ($day = 0; $day < $daysAhead; $day++) {
                $currentDate = clone $startDate;
                $currentDate->modify("+{$day} days");
                $dateStr = $currentDate->format('Y-m-d');
                
                // Для каждого зала храним занятые временные слоты
                $hallSchedule = [];
                foreach ($halls as $hall) {
                    $hallSchedule[$hall['id']] = [];
                }
                
                // Счетчик использования залов для равномерного распределения
                $hallUsage = [];
                foreach ($halls as $hall) {
                    $hallUsage[$hall['id']] = 0;
                }
                
                // Функция проверки, свободен ли зал в указанное время
                $isHallFree = function($hallId, $startTime, $duration, $cleaningTime) use (&$hallSchedule) {
                    if (!isset($hallSchedule[$hallId])) {
                        return true;
                    }
                    
                    $endTime = clone $startTime;
                    $endTime->modify("+{$duration} minutes");
                    $endTime->modify("+{$cleaningTime} minutes");
                    
                    foreach ($hallSchedule[$hallId] as $slot) {
                        if (($startTime < $slot['end'] && $endTime > $slot['start'])) {
                            return false;
                        }
                    }
                    return true;
                };
                
                // Функция добавления сеанса в расписание зала
                $addToSchedule = function($hallId, $startTime, $duration, $cleaningTime) use (&$hallSchedule) {
                    if (!isset($hallSchedule[$hallId])) {
                        $hallSchedule[$hallId] = [];
                    }
                    
                    $endTime = clone $startTime;
                    $endTime->modify("+{$duration} minutes");
                    $endTime->modify("+{$cleaningTime} minutes");
                    
                    $hallSchedule[$hallId][] = [
                        'start' => clone $startTime,
                        'end' => $endTime
                    ];
                };
                
                // Функция поиска лучшего зала
                $findBestHall = function($startTime, $duration, $cleaningTime) use (&$halls, &$isHallFree, &$hallUsage) {
                    $availableHalls = [];
                    
                    foreach ($halls as $hall) {
                        if ($isHallFree($hall['id'], $startTime, $duration, $cleaningTime)) {
                            $availableHalls[] = $hall;
                        }
                    }
                    
                    if (empty($availableHalls)) {
                        return null;
                    }
                    
                    $bestHall = $availableHalls[0];
                    $minUsage = $hallUsage[$bestHall['id']];
                    
                    foreach ($availableHalls as $hall) {
                        if ($hallUsage[$hall['id']] < $minUsage) {
                            $bestHall = $hall;
                            $minUsage = $hallUsage[$hall['id']];
                        }
                    }
                    
                    return $bestHall;
                };
                
                // Для каждого фильма создаем сеансы в указанное время
                foreach ($movies as $movie) {
                    $duration = (int)$movie['duration_minutes'];
                    $movieId = (int)$movie['id'];
                    
                    // Определяем цену для этого фильма
                    $sessionPrice = ($priceMode === 'individual' && isset($validMoviePrices[$movieId])) 
                        ? $validMoviePrices[$movieId] 
                        : $basePrice;
                    
                    foreach ($validTimes as $time) {
                        $sessionStart = new DateTime($dateStr . ' ' . $time);
                        $hall = $findBestHall($sessionStart, $duration, $cleaningTime);
                        
                        if ($hall) {
                            $stmt = $pdo->prepare("
                                INSERT INTO sessions (movie_id, hall_id, start_time, base_price)
                                VALUES (?, ?, ?, ?)
                            ");
                            $stmt->execute([
                                $movie['id'],
                                $hall['id'],
                                $sessionStart->format('Y-m-d H:i:s'),
                                $sessionPrice
                            ]);
                            
                            $addToSchedule($hall['id'], $sessionStart, $duration, $cleaningTime);
                            $hallUsage[$hall['id']]++;
                            $created++;
                            $results[] = "✅ {$dateStr} {$time} - {$movie['title']} (зал: {$hall['name']}, цена: {$sessionPrice} ₽)";
                        } else {
                            $results[] = "⚠️ {$dateStr} {$time} - {$movie['title']} (нет свободных залов)";
                        }
                    }
                }
            }
            
            $pdo->commit();
            $successMessage = "Успешно создано сеансов: {$created}";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = "Ошибка: " . $e->getMessage();
    }
}

// Значения по умолчанию для формы
$defaultStartDate = date('Y-m-d', strtotime('tomorrow'));
$defaultDaysAhead = 7;
$defaultDayTimes = ['14:00', '20:00'];
$defaultCleaningTime = 30;
$defaultBasePrice = 500.00;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Генерация сеансов</title>
    <link rel="stylesheet" href="/assets/css/main.css">
    <style>
        .form-group {
            margin-bottom: 24px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #cbd5e1;
        }
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
            padding: 16px;
            background: rgba(15, 23, 42, 0.5);
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.1);
            max-height: 300px;
            overflow-y: auto;
        }
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .checkbox-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--accent);
        }
        .checkbox-item label {
            margin: 0;
            font-weight: 400;
            cursor: pointer;
        }
        .time-inputs {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }
        .time-input-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .time-input-group input[type="time"] {
            padding: 10px 12px;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 8px;
            color: #e5e7eb;
            font-size: 14px;
        }
        .remove-time-btn {
            background: #ef4444;
            color: #fff;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.2s;
        }
        .remove-time-btn:hover {
            background: #dc2626;
            transform: scale(1.05);
        }
        .add-time-btn {
            background: #10b981;
            color: #fff;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .add-time-btn:hover {
            background: #059669;
            transform: translateY(-2px);
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }
    </style>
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
        <h1>🎬 Генерация сеансов</h1>

        <?php if (isset($successMessage)): ?>
            <div class="alert alert-success">
                ✅ <?= esc($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div>❌ <?= esc($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($results): ?>
            <div style="padding: 20px; background: rgba(15, 23, 42, 0.6); border-radius: 12px; margin-bottom: 24px; max-height: 500px; overflow-y: auto; border: 1px solid rgba(148, 163, 184, 0.1);">
                <h3 style="margin-top: 0; margin-bottom: 16px;">Созданные сеансы:</h3>
                <ul style="list-style: none; padding: 0; margin: 0; font-size: 13px; line-height: 1.8;">
                    <?php foreach ($results as $result): ?>
                        <li style="padding: 6px 0; border-bottom: 1px solid rgba(148, 163, 184, 0.1);">
                            <?= esc($result) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" id="generate-form">
            <!-- Выбор фильмов -->
            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <label style="margin: 0;">Выберите фильмы:</label>
                    <a href="movie_edit.php" class="seat-next-btn" style="text-decoration: none; padding: 8px 16px; font-size: 13px; background: #10b981; width: auto; display: inline-block;">
                        ➕ Добавить новый фильм
                    </a>
                </div>
                <div class="checkbox-group">
                    <div class="checkbox-item">
                        <input type="checkbox" id="select-all-movies" onchange="toggleAll('movie')">
                        <label for="select-all-movies"><strong>Выбрать все</strong></label>
                    </div>
                    <?php if (empty($allMovies)): ?>
                        <div style="padding: 20px; text-align: center; color: var(--text-muted);">
                            <p style="margin: 0;">Нет активных фильмов.</p>
                            <a href="movie_edit.php" style="color: #facc15; text-decoration: none; margin-top: 8px; display: inline-block;">
                                ➕ Добавить первый фильм
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($allMovies as $movie): ?>
                            <div class="checkbox-item">
                                <input type="checkbox" name="movie_ids[]" value="<?= (int)$movie['id'] ?>" id="movie_<?= (int)$movie['id'] ?>" class="movie-checkbox">
                                <label for="movie_<?= (int)$movie['id'] ?>">
                                    <?= esc($movie['title']) ?> (<?= (int)$movie['duration_minutes'] ?> мин)
                                </label>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Выбор залов -->
            <div class="form-group">
                <label>Выберите залы:</label>
                <div class="checkbox-group">
                    <div class="checkbox-item">
                        <input type="checkbox" id="select-all-halls" onchange="toggleAll('hall')">
                        <label for="select-all-halls"><strong>Выбрать все</strong></label>
                    </div>
                    <?php foreach ($allHalls as $hall): ?>
                        <div class="checkbox-item">
                            <input type="checkbox" name="hall_ids[]" value="<?= (int)$hall['id'] ?>" id="hall_<?= (int)$hall['id'] ?>" class="hall-checkbox">
                            <label for="hall_<?= (int)$hall['id'] ?>"><?= esc($hall['name']) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Параметры расписания -->
            <div class="form-row">
                <div class="form-group">
                    <label for="start_date">Начальная дата:</label>
                    <input type="date" name="start_date" id="start_date" value="<?= esc($defaultStartDate) ?>" required>
                </div>

                <div class="form-group">
                    <label for="days_ahead">Количество дней:</label>
                    <input type="number" name="days_ahead" id="days_ahead" value="<?= esc($defaultDaysAhead) ?>" min="1" max="30" required>
                </div>

                <div class="form-group">
                    <label for="cleaning_time">Время на уборку (минуты):</label>
                    <input type="number" name="cleaning_time" id="cleaning_time" value="<?= esc($defaultCleaningTime) ?>" min="0" max="120" required>
                </div>
            </div>

            <!-- Настройка цен -->
            <div class="form-group">
                <label>Режим цены:</label>
                <div style="display: flex; gap: 20px; margin-bottom: 16px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="radio" name="price_mode" value="same" id="price_mode_same" checked onchange="togglePriceMode()">
                        <span>Одинаковая цена для всех</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="radio" name="price_mode" value="individual" id="price_mode_individual" onchange="togglePriceMode()">
                        <span>Индивидуальная цена для каждого фильма</span>
                    </label>
                </div>

                <div id="same-price-group">
                    <label for="base_price">Цена для всех фильмов (₽):</label>
                    <input type="number" name="base_price" id="base_price" value="<?= esc($defaultBasePrice) ?>" min="0" step="0.01" required>
                </div>

                <div id="individual-price-group" style="display: none;">
                    <label>Цена для каждого фильма (₽):</label>
                    <div style="padding: 16px; background: rgba(15, 23, 42, 0.5); border-radius: 12px; border: 1px solid rgba(148, 163, 184, 0.1); max-height: 300px; overflow-y: auto;">
                        <?php foreach ($allMovies as $movie): ?>
                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid rgba(148, 163, 184, 0.1);">
                                <label for="price_<?= (int)$movie['id'] ?>" style="flex: 1; margin: 0; font-weight: 400;">
                                    <?= esc($movie['title']) ?>:
                                </label>
                                <input type="number" 
                                       name="movie_prices[<?= (int)$movie['id'] ?>]" 
                                       id="price_<?= (int)$movie['id'] ?>" 
                                       value="<?= esc($defaultBasePrice) ?>" 
                                       min="0" 
                                       step="0.01" 
                                       style="width: 120px; padding: 8px 12px; background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(148, 163, 184, 0.2); border-radius: 8px; color: #e5e7eb; font-size: 14px;"
                                       disabled>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Времена сеансов -->
            <div class="form-group">
                <label>Времена сеансов:</label>
                <div id="time-inputs-container" class="time-inputs">
                    <?php foreach ($defaultDayTimes as $index => $time): ?>
                        <div class="time-input-group">
                            <input type="time" name="day_times[]" value="<?= esc($time) ?>" required>
                            <?php if ($index > 0): ?>
                                <button type="button" class="remove-time-btn" onclick="removeTimeInput(this)">✕</button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="add-time-btn" onclick="addTimeInput()" style="margin-top: 12px;">+ Добавить время</button>
            </div>

            <button type="submit" name="generate_sessions" class="seat-next-btn" style="font-size: 16px; padding: 14px 28px; width: 100%; margin-top: 24px;">
                🎬 Сгенерировать сеансы
            </button>
        </form>

        <div style="margin-top: 24px; padding: 16px; background: rgba(15, 23, 42, 0.5); border-radius: 12px; border: 1px solid rgba(148, 163, 184, 0.1);">
            <p style="margin: 0; color: var(--text-muted); font-size: 13px;">
                💡 <strong>Примечание:</strong> Скрипт автоматически распределит фильмы по залам так, чтобы они не пересекались по времени. 
                Если залов недостаточно, некоторые сеансы могут не быть созданы (будет предупреждение).
            </p>
        </div>
    </main>
</div>

<script>
function toggleAll(type) {
    const checkboxes = document.querySelectorAll(`.${type}-checkbox`);
    const selectAll = document.getElementById(`select-all-${type}s`);
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
}

function addTimeInput() {
    const container = document.getElementById('time-inputs-container');
    const div = document.createElement('div');
    div.className = 'time-input-group';
    div.innerHTML = `
        <input type="time" name="day_times[]" value="14:00" required>
        <button type="button" class="remove-time-btn" onclick="removeTimeInput(this)">✕</button>
    `;
    container.appendChild(div);
}

function removeTimeInput(btn) {
    const container = document.getElementById('time-inputs-container');
    if (container.children.length > 1) {
        btn.parentElement.remove();
    } else {
        alert('Должно быть хотя бы одно время сеанса!');
    }
}

function togglePriceMode() {
    const sameMode = document.getElementById('price_mode_same').checked;
    const sameGroup = document.getElementById('same-price-group');
    const individualGroup = document.getElementById('individual-price-group');
    const basePriceInput = document.getElementById('base_price');
    const individualPriceInputs = document.querySelectorAll('#individual-price-group input[type="number"]');
    
    if (sameMode) {
        sameGroup.style.display = 'block';
        individualGroup.style.display = 'none';
        basePriceInput.required = true;
        individualPriceInputs.forEach(input => {
            input.disabled = true;
            input.required = false;
        });
    } else {
        sameGroup.style.display = 'none';
        individualGroup.style.display = 'block';
        basePriceInput.required = false;
        individualPriceInputs.forEach(input => {
            input.disabled = false;
            input.required = true;
        });
    }
}

// Инициализация при загрузке
document.addEventListener('DOMContentLoaded', function() {
    togglePriceMode();
    
    // Синхронизация цен при изменении базовой цены
    document.getElementById('base_price').addEventListener('input', function() {
        if (document.getElementById('price_mode_same').checked) {
            return;
        }
        const basePrice = parseFloat(this.value) || 0;
        document.querySelectorAll('#individual-price-group input[type="number"]').forEach(input => {
            if (!input.value || parseFloat(input.value) === parseFloat(input.defaultValue)) {
                input.value = basePrice;
            }
        });
    });
});

function togglePriceMode() {
    const sameMode = document.getElementById('price_mode_same').checked;
    const sameGroup = document.getElementById('same-price-group');
    const individualGroup = document.getElementById('individual-price-group');
    const basePriceInput = document.getElementById('base_price');
    const individualPriceInputs = document.querySelectorAll('#individual-price-group input[type="number"]');
    
    if (sameMode) {
        sameGroup.style.display = 'block';
        individualGroup.style.display = 'none';
        basePriceInput.required = true;
        individualPriceInputs.forEach(input => {
            input.disabled = true;
            input.required = false;
        });
    } else {
        sameGroup.style.display = 'none';
        individualGroup.style.display = 'block';
        basePriceInput.required = false;
        individualPriceInputs.forEach(input => {
            input.disabled = false;
            input.required = true;
        });
    }
}

// Инициализация при загрузке
document.addEventListener('DOMContentLoaded', function() {
    togglePriceMode();
    
    // Синхронизация цен при изменении базовой цены
    document.getElementById('base_price').addEventListener('input', function() {
        if (document.getElementById('price_mode_same').checked) {
            return;
        }
        const basePrice = parseFloat(this.value) || 0;
        document.querySelectorAll('#individual-price-group input[type="number"]').forEach(input => {
            if (!input.value || parseFloat(input.value) === parseFloat(input.defaultValue)) {
                input.value = basePrice;
            }
        });
    });
});

// Предварительный расчет количества сеансов
document.getElementById('generate-form').addEventListener('input', function() {
    const movieCount = document.querySelectorAll('.movie-checkbox:checked').length;
    const hallCount = document.querySelectorAll('.hall-checkbox:checked').length;
    const days = parseInt(document.getElementById('days_ahead').value) || 0;
    const timeCount = document.querySelectorAll('input[name="day_times[]"]').length;
    
    if (movieCount > 0 && days > 0 && timeCount > 0) {
        const total = movieCount * days * timeCount;
        // Можно показать предварительный расчет где-то на странице
    }
});
</script>

</body>
</html>
