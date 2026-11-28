<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
requireLogin();

$stmt = db()->prepare('SELECT username, email, created_at, last_login FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8"><title>Личный кабинет</title></head>
<body>
<h1>Привет, <?= e($user['username']) ?>!</h1>
<p>Email: <?= e($user['email']) ?></p>
<p>Дата регистрации: <?= e($user['created_at']) ?></p>
<p>Последний вход: <?= e($user['last_login'] ?? '—') ?></p>
<p><a href="logout.php">Выйти</a></p>
</body></html>