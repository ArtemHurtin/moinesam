<?php
class User {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function create($data) {
        $sql = "INSERT INTO users (login, password, full_name, phone, email) 
                VALUES (:login, :password, :full_name, :phone, :email)";
        
        $stmt = $this->db->prepare($sql);
        
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt->execute([
            ':login' => $data['login'],
            ':password' => $hashedPassword,
            ':full_name' => $data['full_name'],
            ':phone' => $data['phone'],
            ':email' => $data['email']
        ]);
        
        return $this->db->lastInsertId();
    }
    
    public function findByLogin($login) {
        $sql = "SELECT * FROM users WHERE login = :login";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':login' => $login]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function findById($id) {
        $sql = "SELECT id, login, full_name, phone, email, created_at FROM users WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function verifyCredentials($login, $password) {
        $user = $this->findByLogin($login);
        
        if (!$user) {
            return false;
        }
        
        if (!password_verify($password, $user['password'])) {
            return false;
        }
        
        // Удаляем пароль из результата
        unset($user['password']);
        
        return $user;
    }
    
    public function isLoginUnique($login, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM users WHERE login = :login";
        $params = [':login' => $login];
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetch()['count'] == 0;
    }
}
?>