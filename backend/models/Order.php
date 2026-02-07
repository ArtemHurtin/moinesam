<?php
class Order {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function create($userId, $data) {
        $sql = "INSERT INTO orders 
                (user_id, address, contact_phone, service_type, 
                 other_service_description, service_date, service_time, payment_type) 
                VALUES (:user_id, :address, :contact_phone, :service_type, 
                        :other_service, :service_date, :service_time, :payment_type)";
        
        $stmt = $this->db->prepare($sql);
        
        $stmt->execute([
            ':user_id' => $userId,
            ':address' => $data['address'],
            ':contact_phone' => $data['contact_phone'],
            ':service_type' => $data['service_type'],
            ':other_service' => $data['service_type'] == 'other' ? ($data['other_service'] ?? null) : null,
            ':service_date' => $data['service_date'],
            ':service_time' => $data['service_time'],
            ':payment_type' => $data['payment_type']
        ]);
        
        return $this->db->lastInsertId();
    }
    
    public function findByUserId($userId, $filters = []) {
        $sql = "SELECT * FROM orders WHERE user_id = :user_id";
        $params = [':user_id' => $userId];
        
        // Добавляем фильтры, если есть
        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND service_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND service_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        // Пагинация
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = (int)$filters['limit'];
        }
        
        if (!empty($filters['offset'])) {
            $sql .= " OFFSET :offset";
            $params[':offset'] = (int)$filters['offset'];
        }
        
        $stmt = $this->db->prepare($sql);
        
        // Привязываем параметры
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function findById($id) {
        $sql = "SELECT o.*, u.full_name, u.login, u.email, u.phone as user_phone 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function findAll($filters = []) {
        $sql = "SELECT o.*, u.full_name, u.login, u.email, u.phone as user_phone 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE 1=1";
        
        $params = [];
        
        // Фильтр по статусу
        if (!empty($filters['status'])) {
            $sql .= " AND o.status = :status";
            $params[':status'] = $filters['status'];
        }
        
        // Поиск
        if (!empty($filters['search'])) {
            $sql .= " AND (u.full_name LIKE :search OR o.address LIKE :search OR u.phone LIKE :search)";
            $params[':search'] = "%{$filters['search']}%";
        }
        
        // Фильтр по дате от
        if (!empty($filters['date_from'])) {
            $sql .= " AND o.service_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        
        // Фильтр по дате до
        if (!empty($filters['date_to'])) {
            $sql .= " AND o.service_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        
        $sql .= " ORDER BY o.created_at DESC";
        
        // Пагинация
        $limit = $filters['limit'] ?? 10;
        $page = $filters['page'] ?? 1;
        $offset = ($page - 1) * $limit;
        
        $sql .= " LIMIT :limit OFFSET :offset";
        $params[':limit'] = (int)$limit;
        $params[':offset'] = (int)$offset;
        
        $stmt = $this->db->prepare($sql);
        
        // Привязываем параметры
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function countAll($filters = []) {
        $sql = "SELECT COUNT(*) as total 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND o.status = :status";
            $params[':status'] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.full_name LIKE :search OR o.address LIKE :search OR u.phone LIKE :search)";
            $params[':search'] = "%{$filters['search']}%";
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND o.service_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND o.service_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetch()['total'];
    }
    
    public function updateStatus($id, $status, $cancellationReason = null) {
        $sql = "UPDATE orders 
                SET status = :status, cancellation_reason = :reason 
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        
        $stmt->execute([
            ':id' => $id,
            ':status' => $status,
            ':reason' => $cancellationReason
        ]);
        
        return $stmt->rowCount();
    }
    
    public function getStats() {
        $stats = [];
        
        // Общее количество
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM orders");
        $stats['total'] = $stmt->fetch()['total'];
        
        // По статусам
        $statuses = ['new', 'in_progress', 'completed', 'cancelled'];
        foreach ($statuses as $status) {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM orders WHERE status = ?");
            $stmt->execute([$status]);
            $stats[$status] = $stmt->fetch()['count'];
        }
        
        // За последние 7 дней
        $stmt = $this->db->query("
            SELECT DATE(created_at) as date, COUNT(*) as count 
            FROM orders 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        $stats['last_7_days'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    }
}
?>