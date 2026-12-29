<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(400);
        exit('Invalid request token. Please go back and retry.');
    }
}

function reset_csrf(): void
{
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function admin_user(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function require_login(): void
{
    if (!admin_user()) {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php'));
        $base = preg_replace('#/admin(?:/.*)?$#', '', $script);
        header('Location: ' . ($base ?: '') . '/admin/login.php');
        exit;
    }
    $stmt = db()->prepare('SELECT a.name,a.email,a.is_active,a.is_super_admin,GROUP_CONCAT(p.permission) permissions FROM admins a LEFT JOIN admin_permissions p ON p.admin_id=a.id WHERE a.id=? GROUP BY a.id');
    $stmt->execute([(int)$_SESSION['admin']['id']]);
    $fresh = $stmt->fetch();
    if (!$fresh || !(int)$fresh['is_active']) {
        $_SESSION = [];
        session_destroy();
        http_response_code(401);
        exit('This administrator account is inactive. Please contact a Super Admin.');
    }
    $_SESSION['admin']['name'] = $fresh['name'];
    $_SESSION['admin']['email'] = $fresh['email'];
    $_SESSION['admin']['super_admin'] = (bool)$fresh['is_super_admin'];
    $_SESSION['admin']['permissions'] = array_fill_keys(array_filter(explode(',', (string)$fresh['permissions'])), true);
}

function can(string $permission): bool
{
    return !empty($_SESSION['admin']['super_admin']) || !empty($_SESSION['admin']['permissions'][$permission]);
}

function require_permission(string $permission): void
{
    require_login();
    if (!can($permission)) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function slugify(string $value): string
{
    $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $value), '-'));
    return $slug ?: bin2hex(random_bytes(5));
}

function form_token(string $key): string
{
    $_SESSION['form_keys'][$key] ??= bin2hex(random_bytes(24));
    return $_SESSION['form_keys'][$key];
}

function reset_form_token(string $key): void
{
    $_SESSION['form_keys'][$key] = bin2hex(random_bytes(24));
}
