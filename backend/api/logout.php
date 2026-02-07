<?php
// API для выхода из системы

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    sendError('Метод не поддерживается', 405);
}

// Проверяем авторизацию
$user = verifyAuth();

// Получаем токен из заголовка
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
    $token = $matches[1];
} else {
    $token = $authHeader;
}

// Выход из системы
if ($token !== 'admin_token') {
    logoutUser($token);
}

sendSuccess(['message' => 'Выход выполнен']);
?>