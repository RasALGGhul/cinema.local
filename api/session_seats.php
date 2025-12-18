<?php
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json; charset=utf-8');

$session_id = (int)($_GET['session_id'] ?? 0);
if ($session_id <= 0) {
    echo json_encode(['error' => 'no_session_id']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT s.*, m.title AS movie_title, m.duration_minutes, m.age_rating,
           h.name AS hall_name
    FROM sessions s
    JOIN movies m ON m.id = s.movie_id
    JOIN halls  h ON h.id = s.hall_id
    WHERE s.id = ?
");
$stmt->execute([$session_id]);
$session = $stmt->fetch();

if (!$session) {
    echo json_encode(['error' => 'not_found']);
    exit;
}

// места зала
$seatsStmt = $pdo->prepare("
    SELECT id, `row_number`, `seat_number`, price_zone
    FROM seats
    WHERE hall_id = ?
    ORDER BY `row_number` ASC, `seat_number` ASC
");
$seatsStmt->execute([$session['hall_id']]);
$seats = $seatsStmt->fetchAll();

// Проверяем, есть ли места в зале
if (empty($seats)) {
    echo json_encode([
        'error' => 'no_seats',
        'message' => 'В этом зале нет мест. Обратитесь к администратору.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Проверяем занятые места
$takenSeatsStmt = $pdo->prepare("
    SELECT DISTINCT seat_id 
    FROM order_tickets 
    WHERE session_id = ?
");
$takenSeatsStmt->execute([$session_id]);
$takenSeatIds = array_flip($takenSeatsStmt->fetchAll(PDO::FETCH_COLUMN));

// Группируем места по рядам и помечаем занятые
$rows = [];
foreach ($seats as $seat) {
    $isTaken = isset($takenSeatIds[$seat['id']]);
    $rows[$seat['row_number']][] = [
        'id'          => (int)$seat['id'],
        'seat_number' => (int)$seat['seat_number'],
        'price_zone'  => (int)$seat['price_zone'],
        'is_taken'    => $isTaken,
    ];
}

$dataRows = [];
foreach ($rows as $rowNum => $rowSeats) {
    $dataRows[] = [
        'row_number' => (int)$rowNum,
        'seats'      => $rowSeats,
    ];
}

echo json_encode([
    'session' => [
        'id'        => (int)$session['id'],
        'movie_id'  => (int)$session['movie_id'],
        'hall_name' => $session['hall_name'],
        'start_iso' => $session['start_time'],
        'time'      => date('H:i', strtotime($session['start_time'])),
        'date'      => date('d.m.Y', strtotime($session['start_time'])),
        'base_price'=> (float)$session['base_price'],
        'duration'  => (int)$session['duration_minutes'],
        'age'       => $session['age_rating'],
        'title'     => $session['movie_title'],
    ],
    'rows' => $dataRows,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
