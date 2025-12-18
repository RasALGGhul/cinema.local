<?php
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim($_GET['query'] ?? '');
$source = trim($_GET['source'] ?? 'tmdb'); // tmdb, local

if (empty($query)) {
    echo json_encode([
        'error' => 'no_query',
        'message' => 'Введите название фильма'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Если источник - локальный поиск (по названию в БД)
if ($source === 'local') {
    $stmt = $pdo->prepare("
        SELECT id, title, poster_url, background_url, description
        FROM movies
        WHERE title LIKE ? AND is_active = 1
        LIMIT 10
    ");
    $stmt->execute(['%' . $query . '%']);
    $movies = $stmt->fetchAll();
    
    $results = [];
    foreach ($movies as $movie) {
        $results[] = [
            'id' => (int)$movie['id'],
            'title' => $movie['title'],
            'poster_url' => $movie['poster_url'] ?: '',
            'background_url' => $movie['background_url'] ?: '',
            'overview' => $movie['description'] ?: '',
            'source' => 'local'
        ];
    }
    
    echo json_encode([
        'success' => true,
        'results' => $results,
        'total' => count($results),
        'source' => 'local'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Используем TMDB API (The Movie Database) - работает через прокси если настроен
if ($source === 'tmdb' || $source === 'auto') {
    $TMDB_API_KEY = defined('TMDB_API_KEY') ? TMDB_API_KEY : '';
    
    if (empty($TMDB_API_KEY)) {
        echo json_encode([
            'error' => 'no_api_key',
            'message' => 'TMDB API ключ не настроен. Добавьте TMDB_API_KEY в config.php'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Поиск фильмов в TMDB с русским языком
    $language = 'ru-RU';
    $url = "https://api.themoviedb.org/3/search/movie?api_key={$TMDB_API_KEY}&query=" . urlencode($query) . "&language={$language}&page=1";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_USERAGENT, 'CinemaPoint/1.0');
    
    // Прокси (если настроен в config.php) - это позволяет работать в РФ
    if (defined('PROXY_URL') && !empty(PROXY_URL)) {
        curl_setopt($ch, CURLOPT_PROXY, PROXY_URL);
        if (defined('PROXY_AUTH') && !empty(PROXY_AUTH)) {
            curl_setopt($ch, CURLOPT_PROXYUSERPWD, PROXY_AUTH);
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    // Если есть ошибка или неправильный код, сохраняем для вывода
    $apiError = null;
    if ($curlError) {
        $apiError = "Ошибка подключения: " . $curlError;
    } elseif ($httpCode !== 200) {
        $apiError = "HTTP код: " . $httpCode;
        if ($response) {
            $errorData = json_decode($response, true);
            if (isset($errorData['status_message'])) {
                $apiError .= " - " . $errorData['status_message'];
            }
        }
    }
    
    if (!$curlError && $httpCode === 200) {
        $data = json_decode($response, true);
        
        if ($data && isset($data['results']) && is_array($data['results'])) {
            $results = [];
            $imageBaseUrl = 'https://image.tmdb.org/t/p/';
            
            foreach ($data['results'] as $movie) {
                $posterUrl = '';
                $backdropUrl = '';
                
                if (!empty($movie['poster_path'])) {
                    $posterUrl = $imageBaseUrl . 'w500' . $movie['poster_path'];
                }
                if (!empty($movie['backdrop_path'])) {
                    $backdropUrl = $imageBaseUrl . 'w1280' . $movie['backdrop_path'];
                }
                
                $results[] = [
                    'id' => $movie['id'],
                    'title' => $movie['title'] ?? '',
                    'original_title' => $movie['original_title'] ?? '',
                    'release_date' => $movie['release_date'] ?? '',
                    'overview' => $movie['overview'] ?? '',
                    'poster_url' => $posterUrl,
                    'background_url' => $backdropUrl,
                    'vote_average' => $movie['vote_average'] ?? 0,
                    'source' => 'tmdb'
                ];
            }
            
            if (!empty($results)) {
                echo json_encode([
                    'success' => true,
                    'results' => $results,
                    'total' => count($results),
                    'source' => 'tmdb'
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }
        }
    }
}

// Если API не сработал, возвращаем детальную ошибку
$errorMessage = 'TMDB API недоступен. ';
if (isset($apiError)) {
    $errorMessage .= $apiError . ' ';
}
$errorMessage .= 'Проверьте настройки прокси в config.php или используйте загрузку файлов.';

echo json_encode([
    'error' => 'api_unavailable',
    'message' => $errorMessage,
    'suggestion' => 'Для работы в РФ: 1) Проверьте прокси в config.php (PROXY_URL), 2) Попробуйте другой прокси, 3) Используйте загрузку файлов напрямую на сервер (работает без прокси).',
    'details' => isset($apiError) ? $apiError : 'Неизвестная ошибка'
], JSON_UNESCAPED_UNICODE);
