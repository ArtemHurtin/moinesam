<?php
// Функции для очистки данных

function sanitizeString($string) {
    $string = trim($string);
    $string = stripslashes($string);
    $string = htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    return $string;
}

function sanitizeEmail($email) {
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    return $email;
}

function sanitizePhone($phone) {
 
    $phone = preg_replace('/[^\d+]/', '', $phone);
    
   
    if (preg_match('/^(\+7|8)(\d{3})(\d{3})(\d{2})(\d{2})$/', $phone, $matches)) {
        return "+7({$matches[2]})-{$matches[3]}-{$matches[4]}-{$matches[5]}";
    }
    
    return $phone;
}

function sanitizeArray($array) {
    foreach ($array as $key => $value) {
        if (is_array($value)) {
            $array[$key] = sanitizeArray($value);
        } else {
            $array[$key] = sanitizeString($value);
        }
    }
    return $array;
}

function sanitizeOrderData($data) {
    $sanitized = [];
    
    if (isset($data['address'])) {
        $sanitized['address'] = sanitizeString($data['address']);
    }
    
    if (isset($data['contact_phone'])) {
        $sanitized['contact_phone'] = sanitizePhone($data['contact_phone']);
    }
    
    if (isset($data['service_type'])) {
        $sanitized['service_type'] = sanitizeString($data['service_type']);
    }
    
    if (isset($data['other_service'])) {
        $sanitized['other_service'] = sanitizeString($data['other_service']);
    }
    
    if (isset($data['service_date'])) {
        $sanitized['service_date'] = sanitizeString($data['service_date']);
    }
    
    if (isset($data['service_time'])) {
        $sanitized['service_time'] = sanitizeString($data['service_time']);
    }
    
    if (isset($data['payment_type'])) {
        $sanitized['payment_type'] = sanitizeString($data['payment_type']);
    }
    
    return $sanitized;
}

function sanitizeUserData($data) {
    $sanitized = [];
    
    if (isset($data['login'])) {
        $sanitized['login'] = sanitizeString($data['login']);
    }
    
    if (isset($data['full_name'])) {
        $sanitized['full_name'] = sanitizeString($data['full_name']);
    }
    
    if (isset($data['phone'])) {
        $sanitized['phone'] = sanitizePhone($data['phone']);
    }
    
    if (isset($data['email'])) {
        $sanitized['email'] = sanitizeEmail($data['email']);
    }
    
    return $sanitized;
}
?>