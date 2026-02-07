<?php
// Функции аутентификации и авторизации

function verifyAuth() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    
    if (empty($authHeader)) {
        sendError('Требуется авторизация', 401);
    }
    
    // Извлекаем токен из заголовка
    if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
        $token = $matches[1];
    } else {
        $token = $authHeader;
    }
    
    // Проверяем токен
    $user = validateToken($token);
    if (!$user) {
        sendError('Недействительный токен', 401);
    }
    
    return $user;
}

function validateToken($token) {
    try {
        $db = Database::getInstance();
        
        // Проверка администратора (специальный токен)
        if ($token === 'admin_token') {
            return [
                'id' => 0,
                'login' => 'adminka',
                'full_name' => 'Администратор',
                'is_admin' => true
            ];
        }
        
        // Проверка пользователя
        $stmt = $db->prepare("
            SELECT u.id, u.login, u.full_name, u.email, u.phone, u.is_admin
            FROM users u
            WHERE u.api_token = ? AND u.api_token_expires > NOW()
        ");
        
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $user['is_admin'] = (bool)$user['is_admin'];
            return $user;
        }
        
        return null;
    } catch (Exception $e) {
        return null;
    }
}

function generateToken($userId) {
    $config = require_once __DIR__ . '/../config/config.php';
    $db = Database::getInstance();
    
    // Генерируем случайный токен
    $token = bin2hex(random_bytes(32));
    
    // Устанавливаем срок действия токена (24 часа)
    $expires = date('Y-m-d H:i:s', time() + $config['jwt_expire']);
    
    // Сохраняем токен в БД
    $stmt = $db->prepare("
        UPDATE users 
        SET api_token = ?, api_token_expires = ? 
        WHERE id = ?
    ");
    
    $stmt->execute([$token, $expires, $userId]);
    
    return $token;
}

function logoutUser($token) {
    $db = Database::getInstance();
    
    $stmt = $db->prepare("
        UPDATE users 
        SET api_token = NULL, api_token_expires = NULL 
        WHERE api_token = ?
    ");
    
    $stmt->execute([$token]);
    
    return true;
}

function isAdmin($user) {
    return isset($user['is_admin']) && $user['is_admin'] === true;
}

function checkAdminAccess($user) {
    if (!isAdmin($user)) {
        sendError('Доступ запрещен. Требуются права администратора', 403);
    }
}
?>