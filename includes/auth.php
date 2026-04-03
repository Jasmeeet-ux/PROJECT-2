<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function login_user(array $user): void
{
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'blocked' => (int) ($user['blocked'] ?? 0),
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_role(string $role): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === $role;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /icecream/login.php');
        exit;
    }

    $user = current_user();
    if ((int) ($user['blocked'] ?? 0) === 1) {
        logout_user();
        header('Location: /icecream/login.php?blocked=1');
        exit;
    }
}

function require_role(string $role): void
{
    require_login();
    if (!is_role($role)) {
        header('Location: /icecream/index.php');
        exit;
    }
}

function require_admin(): void
{
    require_role('admin');
}
