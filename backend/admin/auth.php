<?php
session_start();
require_once __DIR__ . '/../config.php';
$config = require __DIR__ . '/../config.php';

function is_logged_in() {
    return !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function attempt_login($username, $password) {
    $config = require __DIR__ . '/../config.php';
    $adminUser = $config['admin_user'] ?? 'admin';
    $adminHash = $config['admin_pass_hash'] ?? '';
    if (empty($adminHash)) return ['success' => false, 'message' => 'Admin password not set on server. Generate a hash and set it in config.php'];
    if ($username === $adminUser && password_verify($password, $adminHash)) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $adminUser;
        return ['success' => true];
    }
    return ['success' => false, 'message' => 'Invalid credentials'];
}

function logout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}
