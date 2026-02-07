<?php
// API для работы с пользователями (админ)

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/auth.php';

$db = Database::getInstance();
$method = $_SERVER['REQUEST_METHOD'];

try {
    // Проверка авторизации администратора
    $user = verifyAuth();
    checkAdminAccess($user);
    
    switch ($method) {
        case 'GET':
            handleGetUsers($db);
            break;
            
        default:
            sendError('Метод не поддерживается', 405);
    }
} catch (Exception $e) {
    sendError('Ошибка сервера: ' . $e->getMessage(), 500);
}

function handleGetUsers($db) {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $offset = ($page - 1) * $limit;
    
    // Запрос пользователей
    $query = "
        SELECT id, login, full_name, email, phone, is_admin, created_at 
        FROM users 
        ORDER BY created_at DESC 
        LIMIT ? OFFSET ?
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$limit, $offset]);
    $users = $stmt->fetchAll();
    
    // Подсчет общего количества
    $stmt = $db->query("SELECT COUNT(*) as total FROM users");
    $total = $stmt->fetch()['total'];
    
    sendSuccess([
        'users' => $users,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ]
    ]);
}
?>