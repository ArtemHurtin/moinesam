<?php
// API для администратора

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/constants.php';

$db = Database::getInstance();
$method = $_SERVER['REQUEST_METHOD'];

try {
    // Проверка авторизации администратора
    $user = verifyAuth();
    checkAdminAccess($user);
    
    switch ($method) {
        case 'GET':
            handleGetAdminData($db);
            break;
            
        case 'PUT':
            handleUpdateOrderStatus($db);
            break;
            
        default:
            sendError('Метод не поддерживается', 405);
    }
} catch (Exception $e) {
    sendError('Ошибка сервера: ' . $e->getMessage(), 500);
}

function handleGetAdminData($db) {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'stats':
            getStats($db);
            break;
            
        case 'orders':
        default:
            getAdminOrders($db);
            break;
    }
}

function getStats($db) {
    $query = "
        SELECT 
            COUNT(CASE WHEN status = 'new' THEN 1 END) as new,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled,
            COUNT(*) as total
        FROM orders
    ";
    
    $stmt = $db->query($query);
    $stats = $stmt->fetch();
    
    sendSuccess(['stats' => $stats]);
}

function getAdminOrders($db) {
    // Получаем параметры фильтрации
    $status = $_GET['status'] ?? '';
    $search = $_GET['search'] ?? '';
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo = $_GET['date_to'] ?? '';
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = ADMIN_ORDERS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    
    // Построение запроса
    $query = "
        SELECT o.*, u.full_name, u.phone as user_phone, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($status) {
        $query .= " AND o.status = ?";
        $params[] = $status;
    }
    
    if ($search) {
        $query .= " AND (u.full_name LIKE ? OR o.address LIKE ? OR u.phone LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if ($dateFrom) {
        $query .= " AND o.service_date >= ?";
        $params[] = $dateFrom;
    }
    
    if ($dateTo) {
        $query .= " AND o.service_date <= ?";
        $params[] = $dateTo;
    }
    
    // Запрос для подсчета общего количества
    $countQuery = "SELECT COUNT(*) as total FROM ($query) as filtered";
    
    // Добавляем сортировку и пагинацию к основному запросу
    $query .= " ORDER BY o.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    // Выполнение запроса
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    
    // Подсчет общего количества
    $stmt = $db->prepare(str_replace('SELECT o.*, u.full_name, u.phone as user_phone, u.email', 'SELECT COUNT(*) as total', $query));
    
    // Убираем LIMIT и OFFSET для подсчета
    $countQuery = preg_replace('/LIMIT\s+\?\s+OFFSET\s+\?$/i', '', $query);
    $countParams = array_slice($params, 0, count($params) - 2);
    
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

function handleUpdateOrderStatus($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Валидация
    $errors = validateOrderStatus($input);
    if (!empty($errors)) {
        sendValidationError($errors);
    }
    
    // Обновление статуса заявки
    $stmt = $db->prepare("
        UPDATE orders 
        SET status = ?, cancellation_reason = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    
    $stmt->execute([
        $input['status'],
        $input['status'] === 'cancelled' ? ($input['cancellation_reason'] ?? '') : null,
        $input['order_id']
    ]);
    
    if ($stmt->rowCount() === 0) {
        sendNotFound('Заявка не найдена');
    }
    
    // Получение обновленной заявки
    $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$input['order_id']]);
    $order = $stmt->fetch();
    
    sendSuccess([
        'message' => 'Статус заявки обновлен',
        'order' => $order
    ]);
}
?>