<?php
require_once __DIR__ . '/config.php';

session_start();

try {
    $pdo = new PDO(
        $DB_DSN,
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Ошибка подключения к БД: ' . $e->getMessage());
}

function esc(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function isLoggedIn(): bool {
    return !empty($_SESSION['user']);
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

/**
 * Создаём админа один раз (можно вызвать вручную, потом удалить вызов)
 */
function createDefaultAdmin(PDO $pdo): void {
    $email = 'admin@cinema.local';
    $name  = 'Админ';
    $pass  = 'admin123'; // СМЕНИ после первого захода!

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return;
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password_hash, role)
        VALUES (?, ?, ?, 'admin')
    ");
    $stmt->execute([$name, $email, $hash]);
}

// РАЗОВО: раскомментируй строку ниже, обнови любую страницу, потом снова закомментируй
// createDefaultAdmin($pdo);
