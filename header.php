<?php
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'CinemaPoint';
$current   = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= esc($pageTitle) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/assets/css/main.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<!-- Визуальные эффекты для кинотеатра -->
<div class="cinema-particles">
    <span class="particle particle--1"></span>
    <span class="particle particle--2"></span>
    <span class="particle particle--3"></span>
    <span class="particle particle--4"></span>
    <span class="particle particle--5"></span>
    <span class="particle particle--6"></span>
    <span class="particle particle--7"></span>
    <span class="particle particle--8"></span>
    <span class="particle particle--9"></span>
    <span class="particle particle--10"></span>
    <span class="particle particle--11"></span>
    <span class="particle particle--12"></span>
    <span class="particle particle--13"></span>
    <span class="particle particle--14"></span>
    <span class="particle particle--15"></span>
</div>
<div class="cinema-film-strip cinema-film-strip--top"></div>
<div class="cinema-film-strip cinema-film-strip--bottom"></div>

<header class="topbar">
    <div class="topbar__inner">
        <div class="topbar__left">
            <a href="/index.php" class="logo">
                <svg class="logo__projector" viewBox="0 0 120 80" preserveAspectRatio="xMidYMid meet">
                    <!-- Основание/поверхность -->
                    <rect x="0" y="72" width="100" height="2" fill="#1a1a1a" stroke="var(--accent)" stroke-width="0.5" opacity="0.5"/>
                    
                    <!-- Основной корпус проектора -->
                    <rect x="12" y="38" width="52" height="28" rx="3" fill="#e0e0e0" stroke="var(--accent)" stroke-width="2" opacity="0.98"/>
                    <rect x="14" y="40" width="48" height="24" fill="#d0d0d0" opacity="0.95"/>
                    
                    <!-- Ребристая верхняя часть (вентиляционные отверстия) -->
                    <g opacity="0.9">
                        <line x1="18" y1="44" x2="58" y2="44" stroke="var(--accent)" stroke-width="1.2" opacity="0.7"/>
                        <line x1="18" y1="47" x2="58" y2="47" stroke="var(--accent)" stroke-width="1.2" opacity="0.7"/>
                        <line x1="18" y1="50" x2="58" y2="50" stroke="var(--accent)" stroke-width="1.2" opacity="0.7"/>
                        <line x1="18" y1="53" x2="58" y2="53" stroke="var(--accent)" stroke-width="1.2" opacity="0.7"/>
                        <line x1="18" y1="56" x2="58" y2="56" stroke="var(--accent)" stroke-width="1.2" opacity="0.7"/>
                    </g>
                    
                    <!-- Панель управления слева -->
                    <rect x="15" y="42" width="14" height="22" rx="1.5" fill="#1a1a1a" stroke="var(--accent)" stroke-width="1.5" opacity="0.95"/>
                    <text x="17" y="50" font-size="5" fill="var(--accent)" opacity="0.9" font-weight="bold" font-family="Arial, sans-serif">DUKANE</text>
                    <!-- Индикаторы -->
                    <circle cx="19" cy="54" r="1.5" fill="#ff3333" opacity="0.9"/>
                    <circle cx="19" cy="57" r="1.5" fill="#ffcc00" opacity="0.9"/>
                    <circle cx="19" cy="60" r="1.5" fill="#33ff33" opacity="0.9"/>
                    
                    <!-- Катушка верхняя (подающая) -->
                    <g class="logo__reel-top">
                        <circle cx="38" cy="28" r="11" fill="none" stroke="var(--accent)" stroke-width="2.5" opacity="0.95"/>
                        <circle cx="38" cy="28" r="9" fill="#1a1a1a" opacity="0.95"/>
                        <circle cx="38" cy="28" r="3.5" fill="#2a2a2a" stroke="var(--accent)" stroke-width="1.5" opacity="0.95"/>
                        <!-- Пленка на катушке -->
                        <g class="logo__reel-film-top">
                            <circle cx="38" cy="28" r="6.5" fill="none" stroke="rgba(250, 204, 21, 0.5)" stroke-width="1.8" opacity="0.9"/>
                            <circle cx="38" cy="28" r="7.5" fill="none" stroke="rgba(250, 204, 21, 0.4)" stroke-width="1.2" opacity="0.7"/>
                            <circle cx="38" cy="28" r="5.5" fill="none" stroke="rgba(250, 204, 21, 0.6)" stroke-width="1.5" opacity="0.8"/>
                        </g>
                    </g>
                    
                    <!-- Катушка нижняя (приемная) -->
                    <g class="logo__reel-bottom">
                        <circle cx="38" cy="54" r="11" fill="none" stroke="var(--accent)" stroke-width="2.5" opacity="0.95"/>
                        <circle cx="38" cy="54" r="9" fill="#1a1a1a" opacity="0.95"/>
                        <circle cx="38" cy="54" r="3.5" fill="#2a2a2a" stroke="var(--accent)" stroke-width="1.5" opacity="0.95"/>
                        <!-- Пленка на катушке -->
                        <g class="logo__reel-film-bottom">
                            <circle cx="38" cy="54" r="6.5" fill="none" stroke="rgba(250, 204, 21, 0.5)" stroke-width="1.8" opacity="0.9"/>
                            <circle cx="38" cy="54" r="7.5" fill="none" stroke="rgba(250, 204, 21, 0.4)" stroke-width="1.2" opacity="0.7"/>
                            <circle cx="38" cy="54" r="5.5" fill="none" stroke="rgba(250, 204, 21, 0.6)" stroke-width="1.5" opacity="0.8"/>
                        </g>
                    </g>
                    
                    <!-- Пленка от верхней катушки к проектору -->
                    <path d="M 38 28 Q 42 35 48 50" fill="none" stroke="rgba(250, 204, 21, 0.5)" stroke-width="1.5" opacity="0.7" stroke-linecap="round"/>
                    
                    <!-- Пленка от проектора к нижней катушке -->
                    <path d="M 48 58 Q 42 56 38 54" fill="none" stroke="rgba(250, 204, 21, 0.5)" stroke-width="1.5" opacity="0.7" stroke-linecap="round"/>
                    
                    <!-- Объектив проектора (справа) - более выразительный -->
                    <circle cx="64" cy="54" r="10" fill="#000000" stroke="var(--accent)" stroke-width="3" opacity="1"/>
                    <circle cx="64" cy="54" r="8" fill="#1a1a1a" opacity="1"/>
                    <circle cx="64" cy="54" r="5" fill="var(--accent)" opacity="0.95"/>
                    <circle cx="64" cy="54" r="2.5" fill="#ffffff" opacity="1"/>
                    <!-- Свечение объектива -->
                    <circle cx="64" cy="54" r="12" fill="none" stroke="var(--accent)" stroke-width="1" opacity="0.6" class="logo__lens-glow"/>
                    <!-- Точка начала луча (центр объектива) -->
                    <circle class="logo__lens-center" cx="64" cy="54" r="0.5" fill="transparent"/>
                    
                    <!-- Детали на корпусе -->
                    <rect x="52" y="52" width="8" height="4" rx="1" fill="var(--accent)" opacity="0.5"/>
                    <rect x="52" y="57" width="6" height="2" rx="0.5" fill="var(--accent)" opacity="0.4"/>
                </svg>
                <span class="logo__beam"></span>
                <span class="logo__beam-particles"></span>
                <span class="logo__text-wrapper">
                    <span class="logo__cinema">CINEMA</span>
                    <span class="logo__point">POINT</span>
                </span>
                <span class="logo__light-effect"></span>
            </a>
            <div class="city-switcher">
                <div class="city-switcher__button" style="cursor: default;">
                    Калининград
                </div>
            </div>
        </div>

        <nav class="topbar__nav">
            <a href="/index.php?date=<?= date('Y-m-d') ?>"
               class="topbar__link <?= $current === 'index.php' ? 'topbar__link--active' : '' ?>">Сегодня</a>
            <a href="/index.php?date=<?= date('Y-m-d', strtotime('+1 day')) ?>"
               class="topbar__link">Завтра</a>
            <div class="genres-dropdown">
                <button class="topbar__link genres-dropdown__btn" id="genres-btn">
                    Жанры
                    <span class="genres-dropdown__caret">▼</span>
                </button>
                <div class="genres-dropdown__menu" id="genres-menu">
                    <?php
                    $genres = $pdo->query("SELECT id, name FROM genres ORDER BY name")->fetchAll();
                    foreach ($genres as $genre):
                    ?>
                        <a href="/index.php?genre=<?= (int)$genre['id'] ?><?= isset($_GET['date']) ? '&date=' . esc($_GET['date']) : '' ?>" 
                           class="genres-dropdown__item <?= (isset($_GET['genre']) && $_GET['genre'] == $genre['id']) ? 'genres-dropdown__item--active' : '' ?>">
                            <?= esc($genre['name']) ?>
                        </a>
                    <?php endforeach; ?>
                    <a href="/index.php<?= isset($_GET['date']) ? '?date=' . esc($_GET['date']) : '' ?>" 
                       class="genres-dropdown__item genres-dropdown__item--all">
                        Все жанры
                    </a>
                </div>
            </div>
            <button class="topbar__icon-btn" id="calendar-btn" title="Календарь">📅</button>
            <button class="topbar__icon-btn" id="menu-btn" title="Меню">☰</button>
        </nav>

        <div class="topbar__right">
            <?php if (isLoggedIn()): ?>
                <a href="/profile.php" class="topbar__profile-btn">Личный кабинет</a>
            <?php else: ?>
                <a href="/login.php" class="topbar__profile-btn">Личный кабинет</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="page">
    <div class="page__inner">
