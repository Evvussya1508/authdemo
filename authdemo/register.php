<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

$errors = [];
$username = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!checkCsrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Неверный CSRF-токен';
    }

    $username = trim((string)($_POST['username'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Логин: 3–50 символов, только латиница, цифры и _';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный email';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Пароль должен быть не короче 8 символов';
    }
    if ($password !== $password2) {
        $errors[] = 'Пароли не совпадают';
    }

    if (!$errors) {
        // Проверка на дубликат
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Пользователь с таким логином или email уже существует';
        } else {
            $salt = generateSalt();
            $hash = hashPasswordHex($password, $salt);

            $stmt = db()->prepare(
                'INSERT INTO users (username, email, password_hash, salt) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$username, $email, $hash, $salt]);

            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8"><title>Регистрация</title></head>
<body>
<h1>Регистрация</h1>

<?php foreach ($errors as $err): ?>
    <p style="color:red"><?= e($err) ?></p>
<?php endforeach; ?>

<form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <p><label>Логин: <input name="username" value="<?= e($username) ?>" required></label></p>
    <p><label>Email: <input type="email" name="email" value="<?= e($email) ?>" required></label></p>
    <p><label>Пароль: <input type="password" name="password" required minlength="8"></label></p>
    <p><label>Повтор пароля: <input type="password" name="password2" required minlength="8"></label></p>
    <button type="submit">Зарегистрироваться</button>
</form>
<p><a href="login.php">Уже есть аккаунт? Войти</a></p>
</body></html>