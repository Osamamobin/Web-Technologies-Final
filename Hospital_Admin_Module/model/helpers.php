<?php
function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    $isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type' => $type === 'success' ? 'success' : 'error',
        'message' => $message
    ];
}

function consumeFlash(): ?array
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return $message;
}

function redirectTo(string $url): void
{
    header('Location: ' . $url);
    exit();
}

function isAdminLoggedIn(): bool
{
    return isset($_SESSION['auth_user'])
        && is_array($_SESSION['auth_user'])
        && ($_SESSION['auth_user']['role'] ?? '') === 'Admin'
        && (int)($_SESSION['auth_user']['id'] ?? 0) > 0;
}

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        redirectTo('index.php?page=login');
    }
}

function safeReturnPage($page): string
{
    return in_array($page, ['staff', 'users', 'departments', 'dashboard'], true)
        ? $page
        : 'users';
}

function isSecureRequest(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}
