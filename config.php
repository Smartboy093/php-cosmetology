<?php
// config.php - подключение к БД Lumiere Clinic

// Настройки для OpenServer (локальная разработка)
$host = 'localhost';
$dbname = 'lumiere_clinic';
$user = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

// Функция для безопасного вывода данных
function safe_output($data) {
    if (is_null($data) || $data === '') {
        return '';
    }
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
?>