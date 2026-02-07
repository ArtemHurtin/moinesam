<?php
// Константы приложения

define('STATUS_NEW', 'new');
define('STATUS_IN_PROGRESS', 'in_progress');
define('STATUS_COMPLETED', 'completed');
define('STATUS_CANCELLED', 'cancelled');

define('SERVICE_GENERAL', 'general');
define('SERVICE_DEEP', 'deep');
define('SERVICE_POST_CONSTRUCTION', 'post_construction');
define('SERVICE_CARPET_CLEANING', 'carpet_cleaning');
define('SERVICE_OTHER', 'other');

define('PAYMENT_CASH', 'cash');
define('PAYMENT_CARD', 'card');

// Соответствия статусов для отображения
$statusLabels = [
    STATUS_NEW => 'Новая',
    STATUS_IN_PROGRESS => 'В работе',
    STATUS_COMPLETED => 'Выполнена',
    STATUS_CANCELLED => 'Отменена'
];

// Соответствия услуг для отображения
$serviceLabels = [
    SERVICE_GENERAL => 'Общий клининг',
    SERVICE_DEEP => 'Генеральная уборка',
    SERVICE_POST_CONSTRUCTION => 'Послестроительная уборка',
    SERVICE_CARPET_CLEANING => 'Химчистка ковров и мебели',
    SERVICE_OTHER => 'Иная услуга'
];

// Соответствия типов оплаты
$paymentLabels = [
    PAYMENT_CASH => 'Наличные',
    PAYMENT_CARD => 'Банковская карта'
];

// Лимиты для пагинации
define('ORDERS_PER_PAGE', 10);
define('ADMIN_ORDERS_PER_PAGE', 20);
?>