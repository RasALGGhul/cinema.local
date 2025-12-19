<?php
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim($_GET['q'] ?? '');
$limit = min(20, (int)($_GET['limit'] ?? 10));

if (empty($query)) {
    echo json_encode(['movies' => []]);
    exit;
}

// Поиск по названию, описанию, режиссеру, актерам
$searchTerm = '%' . $query . '%';
$stmt = $pdo->prepare("
    SELECT m.*, g.name AS genre_name
    FROM movies m
    JOIN genres g ON g.id = m.genre_id
    WHERE m.is_active = 1
      AND (
          m.title LIKE ? 
          OR m.description LIKE ?
          OR m.director LIKE ?
          OR m.actors LIKE ?
      )
    ORDER BY 
        CASE 
            WHEN m.title LIKE ? THEN 1
            WHEN m.title LIKE ? THEN 2
            ELSE 3
        END,
        m.created_at DESC
    LIMIT ?
");

$exactMatch = $query . '%';
$stmt->execute([
    $searchTerm, $searchTerm, $searchTerm, $searchTerm,
    $exactMatch, $searchTerm,
    $limit
]);

$movies = $stmt->fetchAll();

// Форматируем результат
$result = array_map(function($movie) {
    return [
        'id' => (int)$movie['id'],
        'title' => $movie['title'],
        'genre' => $movie['genre_name'],
        'poster' => $movie['poster_url'] ?: '',
        'duration' => (int)$movie['duration_minutes'],
        'age_rating' => $movie['age_rating'],
    ];
}, $movies);

echo json_encode(['movies' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
