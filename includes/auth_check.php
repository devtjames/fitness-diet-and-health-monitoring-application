<?php

if (session_status() === PHP_SESSION_NONE) {
    configure_session_cookie();
    session_start();
}

function configure_session_cookie()
{
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';

    $cookieParams = [
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ];

    session_set_cookie_params($cookieParams);
}

function is_logged_in()
{
    return isset($_SESSION['user_id'], $_SESSION['user_role']);
}

function redirect_to_login()
{
    header('Location: ../auth/login.php');
    exit;
}

function redirect_by_role($role)
{
    if ($role === 'admin') {
        header('Location: ../admin/dashboard.php');
        exit;
    }

    header('Location: ../user/dashboard.php');
    exit;
}

function require_login()
{
    if (!is_logged_in()) {
        redirect_to_login();
    }
}

function require_role($role)
{
    require_login();

    if ($_SESSION['user_role'] !== $role) {
        redirect_by_role($_SESSION['user_role']);
    }
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }

    $token = $_POST['csrf_token'] ?? '';

    if (!isset($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], (string) $token)) {
        return false;
    }

    return true;
}
