<?php
require_once __DIR__ . '/functions.php';

if (isLoggedIn()) {
    redirect('/profile.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $errors[] = 'Введите e-mail и пароль.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($pass, $user['password_hash'])) {
            $errors[] = 'Неверный логин или пароль.';
        } else {
            $_SESSION['user'] = [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];
            // Админы перенаправляются в админ-панель, обычные пользователи - в профиль
            if ($user['role'] === 'admin') {
                redirect('/admin/index.php');
            } else {
                redirect('/profile.php');
            }
        }
    }
}

require_once 'header.php';

$pageTitle = 'Вход';
?>
<div style="max-width: 400px; margin: 60px auto; padding: 32px; background: var(--bg-elevated); border-radius: var(--radius-lg); border: 1px solid var(--border-subtle);">
    <h1 style="margin-top: 0; margin-bottom: 24px;">Вход</h1>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?>
                <div><?= esc($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" style="display: flex; flex-direction: column; gap: 16px;">
        <label style="font-size: 14px;">
            E-mail
            <input type="email" name="email" required
                   style="width: 100%; margin-top: 6px; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); background: var(--bg-main); color: var(--text-main); padding: 10px 12px;">
        </label>
        <label style="font-size: 14px;">
            Пароль
            <input type="password" name="password" required
                   style="width: 100%; margin-top: 6px; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); background: var(--bg-main); color: var(--text-main); padding: 10px 12px;">
        </label>
        <button type="submit" class="seat-next-btn" style="width: 100%;">Войти</button>
    </form>

    <p style="margin-top: 20px; text-align: center; font-size: 13px; color: var(--text-muted);">
        Нет аккаунта? <a href="/register.php" style="color: var(--accent);">Зарегистрироваться</a>
    </p>
</div>

<?php require 'footer.php'; ?>

