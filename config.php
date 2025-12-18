<?php
// настройки БД
$DB_HOST = 'MySQL-8.4';
$DB_NAME = 'cinema';
$DB_USER = 'root';
$DB_PASS = '';
$DB_DSN  = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";

// TMDB API ключ (получите бесплатно на https://www.themoviedb.org/settings/api)
// После регистрации на сайте перейдите в Settings -> API -> Request API Key
// ВАЖНО: Для работы в РФ настройте прокси ниже
define('TMDB_API_KEY', '7c72a43d14072487d8464a6482cb1066');

// Настройка прокси для доступа к TMDB API в РФ (ОБЯЗАТЕЛЬНО для работы в России)
// Раскомментируйте и настройте прокси-сервер:
//define('PROXY_URL', '');
// define('PROXY_AUTH', 'username:password'); // если нужна авторизация на прокси

// Примеры бесплатных прокси-сервисов:
// - https://www.proxy-list.download/
// - https://free-proxy-list.net/
// Или используйте свой прокси-сервер