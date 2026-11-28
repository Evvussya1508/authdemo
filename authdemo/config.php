<?php
declare(strict_types=1);

// Настройки
const DB_HOST = '127.0.0.1';
const DB_NAME = 'auth_demo';
const DB_USER = 'root';
const DB_PASS = '';

// Константы для PBKDF2
const PBKDF2_ALGO       = 'sha256';
const PBKDF2_ITERATIONS = 100_000;
const PBKDF2_LENGTH     = 32;
const SALT_LENGTH       = 32; // байт -> 64 hex-символа

// Защита cookie сессии
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
// ini_set('session.cookie_secure', '1'); // включить на HTTPS

session_start();

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/** Генерация криптостойкой соли */
function generateSalt(): string
{
    return bin2hex(random_bytes(SALT_LENGTH));
}

/** Хэш пароля = PBKDF2(salt + password) */
function hashPassword(string $password, string $salt): string
{
    return hash_pbkdf2(
        PBKDF2_ALGO,
        $salt . $password,
        $salt,                 // соль как "второй" аргумент и для самого PBKDF2
        PBKDF2_ITERATIONS,
        PBKDF2_LENGTH,
        true                   // raw output — хранить в hex через bin2hex
    ) ?: '';
}

/** Хэш в hex для удобного хранения в VARCHAR(255) */
function hashPasswordHex(string $password, string $salt): string
{
    return bin2hex(hashPassword($password, $salt));
}

/** Безопасное сравнение (защита от timing attack) */
function verifyPassword(string $password, string $salt, string $storedHex): bool
{
    $computedHex = hashPasswordHex($password, $salt);
    return hash_equals($storedHex, $computedHex);
}

/** Признак авторизации */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/** CSRF-токен */
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function checkCsrf(?string $token): bool
{
    return !empty($_SESSION['csrf']) && is_string($token)
        && hash_equals($_SESSION['csrf'], $token);
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}