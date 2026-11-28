<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

$errors = [];
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!checkCsrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Неверный CSRF-токен';
    }

    $login    = trim((string)($_POST['login'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $errors[] = 'Заполните все поля';
    } else {
        $stmt = db()->prepare(
            'SELECT id, username, password_hash, salt FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        // Одинаковое сообщение для "нет пользователя" и "неверный пароль"
        if (!$user || !verifyPassword($password, $user['salt'], $user['password_hash'])) {
            $errors[] = 'Неверный логин или пароль';
        } else {
            // Защита от session fixation
            session_regenerate_id(true);

            $_SESSION['user_id']  = (int)$user['id'];
            $_SESSION['username'] = $user['username'];

            db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')
                ->execute([$user['id']]);

            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8"><title>Вход</title></head>
<body>
<h1>Вход</h1>

<?php if (isset($_GET['registered'])): ?>
    <p style="color:green">Регистрация успешна. Войдите.</p>
<?php endif; ?>

<?php foreach ($errors as $err): ?>
    <p style="color:red"><?= e($err) ?></p>
<?php endforeach; ?>

<form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <p><label>Логин или email: <input name="login" value="<?= e($login) ?>" required></label></p>
    <p><label>Пароль: <input type="password" name="password" required></label></p>
    <button type="submit">Войти</button>
</form>
<p><a href="register.php">Зарегистрироваться</a></p>
</body></html>