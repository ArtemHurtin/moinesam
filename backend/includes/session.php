<?php
// Упрощенное управление сессиями (в реальном проекте используйте JWT)

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_lifetime' => 86400, // 24 часа
            'cookie_secure' => isset($_SERVER['HTTPS']),
            'cookie_httponly' => true,
            'cookie_samesite' => 'Strict'
        ]);
    }
}

function setSessionData($key, $value) {
    startSession();
    $_SESSION[$key] = $value;
}

function getSessionData($key) {
    startSession();
    return $_SESSION[$key] ?? null;
}

function clearSession() {
    startSession();
    session_unset();
    session_destroy();
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        sendError('Требуется авторизация', 401);
    }
}

function getCurrentUserId() {
    return getSessionData('user_id');
}
?>