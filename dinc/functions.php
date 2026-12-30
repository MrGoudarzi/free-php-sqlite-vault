<?php
declare(strict_types=1);

if (!extension_loaded('sodium')) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(503);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    exit('This app requires the PHP Sodium extension. Enable it in php.ini and restart Apache.');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'path' => '/',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

require_once __DIR__ . '/db.php';

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_is_valid(mixed $submitted): bool
{
    return is_string($submitted)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submitted);
}

function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function post_text(string $name, bool $trim = false): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) {
        throw new InvalidArgumentException('One of the submitted values is invalid.');
    }
    return $trim ? trim($value) : $value;
}

function validate_title(string $value): string
{
    if (mb_strlen($value, 'UTF-8') > 200) {
        throw new InvalidArgumentException('Titles must be 200 characters or fewer.');
    }
    return $value;
}

function require_category(PDO $pdo, mixed $categoryId): int
{
    if (!is_string($categoryId) && !is_int($categoryId)) {
        throw new InvalidArgumentException('The selected category is invalid.');
    }
    $id = filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new InvalidArgumentException('The selected category is invalid.');
    }
    $stmt = $pdo->prepare('SELECT id FROM cats WHERE id = :id');
    $stmt->execute([':id' => $id]);
    if (!$stmt->fetchColumn()) {
        throw new InvalidArgumentException('The selected category was not found.');
    }
    return (int) $id;
}
