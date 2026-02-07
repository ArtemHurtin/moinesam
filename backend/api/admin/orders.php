<?php
require_once '../../config/cors.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/response.php';

header('Content-Type: application/json');

$db = Database::getInstance();
$method = $_SERVER['REQUEST_METHOD'];

try {
    // Проверяем авторизацию и права администратора
    $user = verifyAuth();
    if (!$user['is_admin']) {
        sendError('Доступ запрещен. Требуются права администратора.', 403);
    }
    
    switch ($method) {
        case 'GET':
            getOrders($db);
            break;
            
        case 'PUT':
            updateOrder($db);
            break;
            
        case 'OPTIONS':
            http_response_code(200);
            break;
            
        default:
            sendError('Метод не поддерживается', 405);
    }
} catch (Exception $e) {
    sendError($e->getMessage(), 500);
}

function getOrders($db) {
    // Получаем параметры фильтрации
    $status = $_GET['status'] ?? null;
    $search = $_GET['search'] ?? null;
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    $page = max(1, intval($_GET['page'] ?? 1));
    $per_page = 10;
    $offset = ($page - 1) * $per_page;
    
    // Построение запроса с фильтрами
    $query = "
        SELECT o.*, u.full_name, u.login, u.email, u.phone as user_phone 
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
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    if ($date_from) {
        $query .= " AND o.service_date >= ?";
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $query .= " AND o.service_date <= ?";
        $params[] = $date_to;
    }
    
    // Получение общего количества для пагинации
    $count_query = "SELECT COUNT(*) as total FROM ($query) as filtered";
    $stmt = $db->prepare(preg_replace('/SELECT .* FROM/', 'SELECT COUNT(*) as total FROM', $query, 1));
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];
    $total_pages = ceil($total / $per_page);
    
    // Добавляем сортировку и пагинацию
    $query .= " ORDER BY o.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $per_page;
    $params[] = $offset;
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    sendSuccess([
        'orders' => $orders,
        'pagination' => [
            'page' => $page,
            'per_page' => $per_page,
            'total' => $total,
            'total_pages' => $total_pages
        ]
    ]);
}

function updateOrder($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $orderId = $input['order_id'] ?? 0;
    $status = $input['status'] ?? '';
    $cancellationReason = $input['cancellation_reason'] ?? '';
    
    if (!$orderId || !$status) {
        sendError('Не указан ID заявки или статус', 400);
    }
    
    // Проверяем, что статус допустимый
    $allowedStatuses = ['new', 'in_progress', 'completed', 'cancelled'];
    if (!in_array($status, $allowedStatuses)) {
        sendError('Недопустимый статус', 400);
    }
    
    // Если статус "отменена", нужна причина
    if ($status === 'cancelled' && empty($cancellationReason)) {
        sendError('Укажите причину отмены', 400);
    }
    
    // Обновляем заявку
    $stmt = $db->prepare("
        UPDATE orders 
        SET status = ?, cancellation_reason = ? 
        WHERE id = ?
    ");
    
    $stmt->execute([
        $status,
        $status === 'cancelled' ? $cancellationReason : null,
        $orderId
    ]);
    
    if ($stmt->rowCount() === 0) {
        sendError('Заявка не найдена', 404);
    }
    
    // Получаем обновленную заявку
    $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    sendSuccess([
        'message' => 'Статус заявки обновлен',
        'order' => $order
    ]);
}
?>