<?php
require_once '../../config/cors.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/response.php';

header('Content-Type: application/json');

$db = Database::getInstance();

try {
    // Проверяем авторизацию и права администратора
    $user = verifyAuth();
    if (!$user['is_admin']) {
        sendError('Доступ запрещен. Требуются права администратора.', 403);
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        getStats($db);
    } elseif ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
    } else {
        sendError('Метод не поддерживается', 405);
    }
} catch (Exception $e) {
    sendError($e->getMessage(), 500);
}

function getStats($db) {
    $stats = [];
    
    // Общее количество заявок
    $stmt = $db->query("SELECT COUNT(*) as total FROM orders");
    $stats['total'] = $stmt->fetch()['total'];
    
    // Количество по статусам
    $statuses = ['new', 'in_progress', 'completed', 'cancelled'];
    foreach ($statuses as $status) {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM orders WHERE status = ?");
        $stmt->execute([$status]);
        $stats[$status] = $stmt->fetch()['count'];
    }
    
    // Количество заявок за последние 7 дней
    $stmt = $db->query("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM orders 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date
    ");
    $stats['last_7_days'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Количество пользователей
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $stats['users'] = $stmt->fetch()['count'];
    
    sendSuccess(['stats' => $stats]);
}
?>