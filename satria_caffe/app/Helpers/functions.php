<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function app_url(string $route = 'dashboard'): string
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/satria_caffe/index.php'), '/\\');
    return $base . '/index.php?r=' . rawurlencode($route);
}

function redirect(string $route): never
{
    header('Location: ' . app_url($route));
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function verify_csrf(): void
{
    $token = (string) ($_POST['_token'] ?? '');
    if ($token === '' || !hash_equals((string) ($_SESSION['_csrf'] ?? ''), $token)) {
        http_response_code(419);
        exit('Permintaan tidak valid atau sesi formulir telah berakhir. Muat ulang halaman.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        flash('warning', 'Silakan login terlebih dahulu.');
        redirect('login');
    }
}

function require_roles(array $roles): void
{
    require_login();
    if (!in_array(current_user()['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
}

function role_label(string $role): string
{
    return ['owner' => 'Owner', 'admin' => 'Admin', 'kasir' => 'Kasir'][$role] ?? 'Pengguna';
}


function user_initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return 'U';
    }

    $parts = preg_split('/\\s+/u', $name) ?: [];
    $first = (string) ($parts[0] ?? '');
    $last = count($parts) > 1 ? (string) $parts[count($parts) - 1] : '';

    $firstInitial = function_exists('mb_substr') ? mb_substr($first, 0, 1, 'UTF-8') : substr($first, 0, 1);
    $lastInitial = $last !== ''
        ? (function_exists('mb_substr') ? mb_substr($last, 0, 1, 'UTF-8') : substr($last, 0, 1))
        : '';

    return strtoupper($firstInitial . $lastInitial);
}
