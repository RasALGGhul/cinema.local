<?php
require_once __DIR__ . '/functions.php';

if (isLoggedIn()) {
    redirect('/profile.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($name === '') {
        $errors[] = 'Введите имя.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Введите корректный e-mail.';
    }
    if (strlen($pass) < 6) {
        $errors[] = 'Пароль должен быть не менее 6 символов.';
    }
    if ($pass !== $pass2) {
        $errors[] = 'Пароли не совпадают.';
    }

    if (empty($errors)) {
        // Проверяем, нет ли уже такого email
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            $errors[] = 'Пользователь с таким email уже существует.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password_hash, role)
                VALUES (?, ?, ?, 'user')
            ");
            $stmt->execute([$name, $email, $hash]);
            
            // Автоматический вход
            $userId = $pdo->lastInsertId();
            $_SESSION['user'] = [
                'id'    => $userId,
                'name'  => $name,
                'email' => $email,
                'role'  => 'user',
            ];
            redirect('/profile.php');
        }
    }
}

require_once 'header.php';

$pageTitle = 'Регистрация';
?>
<div style="max-width: 400px; margin: 60px auto; padding: 32px; background: var(--bg-elevated); border-radius: var(--radius-lg); border: 1px solid var(--border-subtle);">
    <h1 style="margin-top: 0; margin-bottom: 24px;">Регистрация</h1>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?>
                <div><?= esc($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" style="display: flex; flex-direction: column; gap: 16px;">
        <label style="font-size: 14px;">
            Имя
            <input type="text" name="name" required
                   style="width: 100%; margin-top: 6px; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); background: var(--bg-main); color: var(--text-main); padding: 10px 12px;">
        </label>
        <label style="font-size: 14px;">
            E-mail
            <input type="email" name="email" required
                   style="width: 100%; margin-top: 6px; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); background: var(--bg-main); color: var(--text-main); padding: 10px 12px;">
        </label>
        <label style="font-size: 14px;">
            Пароль
            <input type="password" name="password" required minlength="6"
                   style="width: 100%; margin-top: 6px; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); background: var(--bg-main); color: var(--text-main); padding: 10px 12px;">
        </label>
        <label style="font-size: 14px;">
            Подтвердите пароль
            <input type="password" name="password2" required minlength="6"
                   style="width: 100%; margin-top: 6px; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); background: var(--bg-main); color: var(--text-main); padding: 10px 12px;">
        </label>
        <button type="submit" class="seat-next-btn" style="width: 100%;">Зарегистрироваться</button>
    </form>

    <p style="margin-top: 20px; text-align: center; font-size: 13px; color: var(--text-muted);">
        Уже есть аккаунт? <a href="/login.php" style="color: var(--accent);">Войти</a>
    </p>
</div>

<?php require 'footer.php'; ?>

