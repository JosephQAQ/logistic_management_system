<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/lang.php';

// Language switch: ?lang=en|zh persists in session.
if (isset($_GET['lang']) && isset(available_langs()[$_GET['lang']])) {
    $_SESSION['lang'] = $_GET['lang'];
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): void {
    if (!current_user()) {
        redirect('login.php');
    }
}

function login_user(string $username, string $password): bool {
    $user = fetch_one('SELECT * FROM users WHERE username = ?', 's', [$username]);
    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }
    $_SESSION['user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'role' => $user['role'],
    ];
    return true;
}
