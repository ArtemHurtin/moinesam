<?php
// Главный файл API - маршрутизатор

// Настройки CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json; charset=UTF-8");

// Для preflight запросов
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Автозагрузка классов
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/includes/',
        __DIR__ . '/models/'
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

// Обработка ошибок
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => "Ошибка: $errstr в файле $errfile на строке $errline"
    ]);
    exit();
});

set_exception_handler(function($exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Ошибка сервера: ' . $exception->getMessage()
    ]);
});

// Маршрутизация
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request_method = $_SERVER['REQUEST_METHOD'];

// Убираем базовый путь
$base_path = '/backend';
if (strpos($request_uri, $base_path) === 0) {
    $request_uri = substr($request_uri, strlen($base_path));
}

// Разбиваем путь на части
$path_parts = explode('/', trim($request_uri, '/'));

// Определяем маршрут
$route = $path_parts[0] ?? '';

try {
    switch ($route) {
        case 'api':
            handleApiRoute($path_parts, $request_method);
            break;
            
        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Маршрут не найден'
            ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function handleApiRoute($path_parts, $method) {
    $endpoint = $path_parts[1] ?? '';
    
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/includes/functions.php';
    
    switch ($endpoint) {
        case 'auth':
            require_once __DIR__ . '/api/auth.php';
            break;
            
        case 'logout':
            require_once __DIR__ . '/api/logout.php';
            break;
            
        case 'orders':
            require_once __DIR__ . '/api/orders.php';
            break;
            
        case 'admin':
            require_once __DIR__ . '/api/admin.php';
            break;
            
        case 'users':
            require_once __DIR__ . '/api/users.php';
            break;
            
        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'API endpoint не найден'
            ]);
    }
}
?>