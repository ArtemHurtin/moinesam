<?php
// API для работы с заявками

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/auth.php';

$db = Database::getInstance();
$method = $_SERVER['REQUEST_METHOD'];

try {
    // Проверка авторизации
    $user = verifyAuth();
    
    switch ($method) {
        case 'GET':
            handleGetOrders($db, $user['id']);
            break;
            
        case 'POST':
            handleCreateOrder($db, $user['id']);
            break;
            
        default:
            sendError('Метод не поддерживается', 405);
    }
} catch (Exception $e) {
    sendError('Ошибка сервера: ' . $e->getMessage(), 500);
}

function handleGetOrders($db, $userId) {
    // Получаем параметры запроса
    $status = $_GET['status'] ?? '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $limit;
    
    // Построение запроса
    $query = "SELECT * FROM orders WHERE user_id = ?";
    $params = [$userId];
    
    if ($status) {
        $query .= " AND status = ?";
        $params[] = $status;
    }
    
    $query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    
    // Получение общего количества
    $countQuery = "SELECT COUNT(*) as total FROM orders WHERE user_id = ?";
    $countParams = [$userId];
    
    if ($status) {
        $countQuery .= " AND status = ?";
        $countParams[] = $status;
    }
    
    $stmt = $db->prepare($countQuery);
    $stmt->execute($countParams);
    $total = $stmt->fetch()['total'];
    
    sendSuccess([
        'orders' => $orders,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ]
    ]);
}

function handleCreateOrder($db, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Очистка данных
    $input = sanitizeOrderData($input);
    
    // Валидация
    $errors = validateOrder($input);
    if (!empty($errors)) {
        sendValidationError($errors);
    }
    
    // Получение контактного телефона пользователя, если не указан
    if (empty($input['contact_phone'])) {
        $stmt = $db->prepare("SELECT phone FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        $input['contact_phone'] = $user['phone'];
    }
    
    // Создание заявки
    $stmt = $db->prepare("
        INSERT INTO orders 
        (user_id, address, contact_phone, service_type, other_service_description, 
         service_date, service_time, payment_type, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'new')
    ");
    
    $stmt->execute([
        $userId,
        $input['address'],
        $input['contact_phone'],
        $input['service_type'],
        $input['service_type'] === 'other' ? ($input['other_service'] ?? '') : null,
        $input['service_date'],
        $input['service_time'],
        $input['payment_type']
    ]);
    
    $orderId = $db->lastInsertId();
    
    // Получение созданной заявки
    $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    sendSuccess([
        'message' => 'Заявка создана',
        'order' => $order
    ], 201);
}
?>