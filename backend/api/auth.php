<?php
// API для аутентификации

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/auth.php';

$db = Database::getInstance();

// Получаем данные запроса
$input = json_decode(file_get_contents('php://input'), true);
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'POST':
            $action = $input['action'] ?? '';
            
            switch ($action) {
                case 'register':
                    handleRegistration($db, $input);
                    break;
                    
                case 'login':
                    handleLogin($db, $input);
                    break;
                    
                default:
                    sendError('Неизвестное действие', 400);
            }
            break;
            
        default:
            sendError('Метод не поддерживается', 405);
    }
} catch (Exception $e) {
    sendError('Ошибка сервера: ' . $e->getMessage(), 500);
}

function handleRegistration($db, $data) {
    // Очистка данных
    $data = sanitizeArray($data);
    
    // Валидация
    $errors = validateRegistration($data);
    if (!empty($errors)) {
        sendValidationError($errors);
    }
    
    // Проверка уникальности логина
    $stmt = $db->prepare("SELECT id FROM users WHERE login = ?");
    $stmt->execute([$data['login']]);
    
    if ($stmt->fetch()) {
        sendError('Логин уже занят', 400);
    }
    
    // Проверка уникальности email
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    
    if ($stmt->fetch()) {
        sendError('Email уже зарегистрирован', 400);
    }
    
    // Хеширование пароля
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Сохранение пользователя
    $stmt = $db->prepare("
        INSERT INTO users (login, password, full_name, phone, email, is_admin) 
        VALUES (?, ?, ?, ?, ?, FALSE)
    ");
    
    $stmt->execute([
        $data['login'],
        $hashedPassword,
        $data['full_name'],
        $data['phone'],
        $data['email']
    ]);
    
    $userId = $db->lastInsertId();
    
    // Генерация токена
    $token = generateToken($userId);
    
    // Получение данных пользователя
    $stmt = $db->prepare("
        SELECT id, login, full_name, email, phone, is_admin 
        FROM users 
        WHERE id = ?
    ");
    
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $user['is_admin'] = (bool)$user['is_admin'];
    
    sendSuccess([
        'message' => 'Регистрация успешна',
        'user' => $user,
        'token' => $token
    ], 201);
}

function handleLogin($db, $data) {
    // Очистка данных
    $data = sanitizeArray($data);
    
    // Валидация
    $errors = validateLogin($data);
    if (!empty($errors)) {
        sendValidationError($errors);
    }
    
    $config = require_once __DIR__ . '/../config/config.php';
    
    // Проверка администратора
    if ($data['login'] === $config['admin_login'] && $data['password'] === $config['admin_password']) {
        $user = [
            'id' => 0,
            'login' => 'adminka',
            'full_name' => 'Администратор',
            'is_admin' => true
        ];
        
        sendSuccess([
            'message' => 'Вход выполнен',
            'user' => $user,
            'token' => 'admin_token'
        ]);
    }
    
    // Проверка обычного пользователя
    $stmt = $db->prepare("
        SELECT id, login, password, full_name, email, phone, is_admin 
        FROM users 
        WHERE login = ?
    ");
    
    $stmt->execute([$data['login']]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($data['password'], $user['password'])) {
        sendError('Неверный логин или пароль', 401);
    }
    
    // Генерация нового токена
    $token = generateToken($user['id']);
    
    // Удаляем пароль из ответа
    unset($user['password']);
    $user['is_admin'] = (bool)$user['is_admin'];
    
    sendSuccess([
        'message' => 'Вход выполнен',
        'user' => $user,
        'token' => $token
    ]);
}
?>