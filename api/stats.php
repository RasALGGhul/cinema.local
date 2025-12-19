<?php
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'not_authorized']);
    exit;
}

$user = currentUser();
$user_id = $user['id'];

try {
    // Статистика посещений
    $visitsStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT o.id) as total_visits,
               SUM(o.total_amount) as total_spent,
               COUNT(DISTINCT o.session_id) as unique_movies
        FROM orders o
        WHERE o.customer_email = ? AND o.status = 'paid'
    ");
    $visitsStmt->execute([$user['email']]);
    $stats = $visitsStmt->fetch();
    
    // Достижения
    $achievementsStmt = $pdo->prepare("
        SELECT achievement_type, progress, completed_at
        FROM user_achievements
        WHERE user_id = ?
        ORDER BY completed_at DESC, created_at DESC
    ");
    $achievementsStmt->execute([$user_id]);
    $achievements = $achievementsStmt->fetchAll();
    
    // Популярные жанры
    $genresStmt = $pdo->prepare("
        SELECT g.name, COUNT(*) as count
        FROM orders o
        JOIN sessions s ON s.id = o.session_id
        JOIN movies m ON m.id = s.movie_id
        JOIN genres g ON g.id = m.genre_id
        WHERE o.customer_email = ? AND o.status = 'paid'
        GROUP BY g.id
        ORDER BY count DESC
        LIMIT 5
    ");
    $genresStmt->execute([$user['email']]);
    $favoriteGenres = $genresStmt->fetchAll();
    
    echo json_encode([
        'stats' => [
            'total_visits' => (int)$stats['total_visits'],
            'total_spent' => (float)$stats['total_spent'],
            'unique_movies' => (int)$stats['unique_movies']
        ],
        'achievements' => $achievements,
        'favorite_genres' => $favoriteGenres
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'db_error', 'message' => $e->getMessage()]);
}

