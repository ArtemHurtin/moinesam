<?php
// Конфигурация приложения
return [
    // Настройки базы данных
    'db_host' => 'localhost',
    'db_name' => 'cleaning_service',
    'db_user' => 'root',
    'db_pass' => '',
    
    // Настройки JWT
    'jwt_secret' => 'your-secret-key-change-in-production',
    'jwt_expire' => 86400, // 24 часа в секундах
    
    // Настройки приложения
    'app_name' => 'Мой Не Сам',
    'admin_login' => 'adminka',
    'admin_password' => 'cleanservic',
    
    // Настройки безопасности
    'password_min_length' => 8,
    'max_login_attempts' => 5,
    'lockout_time' => 300, // 5 минут в секундах
];
?>