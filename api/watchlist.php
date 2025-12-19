<?php
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'not_authorized']);
    exit;
}

$user = currentUser();
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$movie_id = (int)($_POST['movie_id'] ?? $_GET['movie_id'] ?? 0);

if ($movie_id <= 0) {
    echo json_encode(['error' => 'invalid_movie_id']);
    exit;
}

try {
    // Проверяем существование таблицы
    $pdo->query("SELECT 1 FROM watchlist LIMIT 1");
} catch (PDOException $e) {
    echo json_encode(['error' => 'table_not_exists', 'message' => 'Таблица watchlist не создана. Выполните database_new_features.sql']);
    exit;
}

switch ($action) {
    case 'add':
        $stmt = $pdo->prepare("INSERT IGNORE INTO watchlist (user_id, movie_id) VALUES (?, ?)");
        $stmt->execute([$user['id'], $movie_id]);
        echo json_encode(['success' => true, 'message' => 'Добавлено в избранное']);
        break;
        
    case 'remove':
        $stmt = $pdo->prepare("DELETE FROM watchlist WHERE user_id = ? AND movie_id = ?");
        $stmt->execute([$user['id'], $movie_id]);
        echo json_encode(['success' => true, 'message' => 'Удалено из избранного']);
        break;
        
    case 'check':
        $stmt = $pdo->prepare("SELECT id FROM watchlist WHERE user_id = ? AND movie_id = ?");
        $stmt->execute([$user['id'], $movie_id]);
        $exists = $stmt->fetch() !== false;
        echo json_encode(['in_watchlist' => $exists]);
        break;
        
    case 'list':
        $stmt = $pdo->prepare("
            SELECT m.*, g.name AS genre_name
            FROM watchlist w
            JOIN movies m ON m.id = w.movie_id
            JOIN genres g ON g.id = m.genre_id
            WHERE w.user_id = ?
            ORDER BY w.created_at DESC
        ");
        $stmt->execute([$user['id']]);
        $movies = $stmt->fetchAll();
        echo json_encode(['movies' => $movies], JSON_UNESCAPED_UNICODE);
        break;
        
    default:
        echo json_encode(['error' => 'invalid_action']);
}

