<?php
// Функции для формирования ответов

function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function sendSuccess($data = [], $statusCode = 200) {
    $response = [
        'success' => true,
        'timestamp' => time(),
        'data' => $data
    ];
    
    sendResponse($response, $statusCode);
}

function sendError($message, $statusCode = 400, $errors = []) {
    $response = [
        'success' => false,
        'timestamp' => time(),
        'message' => $message
    ];
    
    if (!empty($errors)) {
        $response['errors'] = $errors;
    }
    
    sendResponse($response, $statusCode);
}

function sendValidationError($errors) {
    sendError('Ошибка валидации', 400, $errors);
}

function sendNotFound($message = 'Ресурс не найден') {
    sendError($message, 404);
}

function sendUnauthorized($message = 'Требуется авторизация') {
    sendError($message, 401);
}

function sendForbidden($message = 'Доступ запрещен') {
    sendError($message, 403);
}
?>