-- Создание базы данных клинингового сервиса
CREATE DATABASE IF NOT EXISTS cleaning_service 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE cleaning_service;

-- Таблица пользователей
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    api_token VARCHAR(64) NULL,
    api_token_expires DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_login (login),
    INDEX idx_email (email),
    INDEX idx_token (api_token)
);

-- Таблица заявок
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address TEXT NOT NULL,
    contact_phone VARCHAR(20) NOT NULL,
    service_type ENUM('general', 'deep', 'post_construction', 'carpet_cleaning', 'other') NOT NULL,
    other_service_description TEXT NULL,
    service_date DATE NOT NULL,
    service_time TIME NOT NULL,
    payment_type ENUM('cash', 'card') NOT NULL,
    status ENUM('new', 'in_progress', 'completed', 'cancelled') DEFAULT 'new',
    cancellation_reason TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_service_date (service_date),
    INDEX idx_created_at (created_at)
);

-- Создание администратора по умолчанию
INSERT INTO users (login, password, full_name, phone, email, is_admin) 
VALUES (
    'adminka', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: cleanservic
    'Администратор', 
    '+7(999)-999-99-99', 
    'admin@cleaningservice.ru', 
    TRUE
);

-- Создание тестового пользователя
INSERT INTO users (login, password, full_name, phone, email) 
VALUES (
    'testuser', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    'Тестовый Пользователь', 
    '+7(123)-456-78-90', 
    'test@example.ru'
);

-- Создание тестовых заявок
INSERT INTO orders (user_id, address, contact_phone, service_type, service_date, service_time, payment_type, status) 
VALUES 
(2, 'ул. Ленина, д. 10, кв. 5', '+7(123)-456-78-90', 'general', '2024-03-15', '10:00:00', 'cash', 'completed'),
(2, 'ул. Пушкина, д. 25, офис 3', '+7(123)-456-78-90', 'deep', '2024-03-20', '14:30:00', 'card', 'in_progress'),
(2, 'пр. Мира, д. 15', '+7(123)-456-78-90', 'post_construction', '2024-03-25', '09:00:00', 'cash', 'new'),
(2, 'ул. Гагарина, д. 30, кв. 12', '+7(123)-456-78-90', 'carpet_cleaning', '2024-03-18', '16:00:00', 'card', 'cancelled');

-- Обновление причины отмены для тестовой заявки
UPDATE orders SET cancellation_reason = 'Клинер заболел' WHERE id = 4;

-- Создание представления для статистики
CREATE VIEW orders_statistics AS
SELECT 
    DATE(created_at) as date,
    COUNT(*) as total_orders,
    COUNT(CASE WHEN status = 'new' THEN 1 END) as new_orders,
    COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_orders,
    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_orders,
    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_orders
FROM orders
GROUP BY DATE(created_at);

-- Создание триггера для обновления времени изменения
DELIMITER //
CREATE TRIGGER update_order_timestamp 
BEFORE UPDATE ON orders 
FOR EACH ROW 
BEGIN
    SET NEW.updated_at = NOW();
END//
DELIMITER ;