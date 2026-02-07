<?php
// Функции валидации данных

function validateRegistration($data) {
    $errors = [];
    
    // Логин
    if (empty($data['login'])) {
        $errors[] = 'Логин обязателен';
    } elseif (strlen($data['login']) < 3) {
        $errors[] = 'Логин должен содержать минимум 3 символа';
    } elseif (strlen($data['login']) > 50) {
        $errors[] = 'Логин не должен превышать 50 символов';
    }
    
    // Пароль
    $config = require_once __DIR__ . '/../config/config.php';
    if (empty($data['password'])) {
        $errors[] = 'Пароль обязателен';
    } elseif (strlen($data['password']) < $config['password_min_length']) {
        $errors[] = 'Пароль должен содержать минимум ' . $config['password_min_length'] . ' символов';
    }
    
    // ФИО
    if (empty($data['full_name'])) {
        $errors[] = 'ФИО обязательно';
    } elseif (!preg_match('/^[А-Яа-яЁё\s]+$/u', $data['full_name'])) {
        $errors[] = 'ФИО должно содержать только кириллицу и пробелы';
    }
    
    // Телефон
    if (empty($data['phone'])) {
        $errors[] = 'Телефон обязателен';
    } elseif (!preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/', $data['phone'])) {
        $errors[] = 'Телефон должен быть в формате +7(XXX)-XXX-XX-XX';
    }
    
    // Email
    if (empty($data['email'])) {
        $errors[] = 'Email обязателен';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный email адрес';
    }
    
    return $errors;
}

function validateLogin($data) {
    $errors = [];
    
    if (empty($data['login'])) {
        $errors[] = 'Логин обязателен';
    }
    
    if (empty($data['password'])) {
        $errors[] = 'Пароль обязателен';
    }
    
    return $errors;
}

function validateOrder($data) {
    $errors = [];
    
    // Адрес
    if (empty($data['address'])) {
        $errors[] = 'Адрес обязателен';
    } elseif (strlen($data['address']) < 5) {
        $errors[] = 'Адрес должен содержать минимум 5 символов';
    }
    
    // Телефон
    if (empty($data['contact_phone'])) {
        $errors[] = 'Контактный телефон обязателен';
    } elseif (!preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/', $data['contact_phone'])) {
        $errors[] = 'Телефон должен быть в формате +7(XXX)-XXX-XX-XX';
    }
    
    // Тип услуги
    $validServices = ['general', 'deep', 'post_construction', 'carpet_cleaning', 'other'];
    if (empty($data['service_type'])) {
        $errors[] = 'Тип услуги обязателен';
    } elseif (!in_array($data['service_type'], $validServices)) {
        $errors[] = 'Неверный тип услуги';
    }
    
    // Описание для "иной услуги"
    if ($data['service_type'] === 'other' && empty($data['other_service'])) {
        $errors[] = 'Опишите иную услугу';
    }
    
    // Дата
    if (empty($data['service_date'])) {
        $errors[] = 'Дата обязательна';
    } elseif (strtotime($data['service_date']) < strtotime('today')) {
        $errors[] = 'Дата не может быть в прошлом';
    }
    
    // Время
    if (empty($data['service_time'])) {
        $errors[] = 'Время обязательно';
    }
    
    // Тип оплаты
    if (empty($data['payment_type'])) {
        $errors[] = 'Тип оплаты обязателен';
    } elseif (!in_array($data['payment_type'], ['cash', 'card'])) {
        $errors[] = 'Неверный тип оплаты';
    }
    
    return $errors;
}

function validateOrderStatus($data) {
    $errors = [];
    
    if (empty($data['order_id'])) {
        $errors[] = 'ID заявки обязателен';
    }
    
    $validStatuses = ['new', 'in_progress', 'completed', 'cancelled'];
    if (empty($data['status'])) {
        $errors[] = 'Статус обязателен';
    } elseif (!in_array($data['status'], $validStatuses)) {
        $errors[] = 'Неверный статус';
    }
    
    if ($data['status'] === 'cancelled' && empty($data['cancellation_reason'])) {
        $errors[] = 'Укажите причину отмены';
    }
    
    return $errors;
}

function sanitizeInput($input) {
    if (is_array($input)) {
        foreach ($input as $key => $value) {
            $input[$key] = sanitizeInput($value);
        }
    } else {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
    
    return $input;
}
?>