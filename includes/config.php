<?php
session_start();

// Налаштування бази даних
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_system');

// Підключення до бази даних
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$GLOBALS['conn'] = $conn;

// Перевірка з'єднання
if ($conn->connect_error) {
    die("Помилка підключення до бази даних: " . $conn->connect_error);
}

// Встановлення кодування UTF-8
$conn->set_charset("utf8");

// Шляхи (коригуємо для правильної роботи)
define('BASE_PATH', dirname(__DIR__)); // Шлях до кореня проекту
define('UPLOAD_PATH', BASE_PATH . '/assets/images/uploads/');
?>