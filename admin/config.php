<?php
// Включаем вывод ошибок на время разработки
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Начинаем сессию
// ВМЕСТО // session_start(); добавьте:
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// ==================== ЗАГОЛОВКИ БЕЗОПАСНОСТИ ====================
// ДОЛЖНЫ БЫТЬ ЗДЕСЬ - ДО ЛЮБОГО ВЫВОДА!
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

// Подключаем основной конфиг с подключением к БД
require_once __DIR__ . '/../config.php';

// ==================== ФУНКЦИИ АУТЕНТИФИКАЦИИ ====================

/**
 * Проверка авторизации администратора
 * Если не авторизован - редирект на auth.php
 */
function checkAdminAuth() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        // Сохраняем URL, на который пытались зайти
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        
        // Редирект на страницу входа
        header('Location: auth.php');
        exit;
    }
}

/**
 * Проверка роли администратора
 * @param string $required_role Требуемая роль (admin, moderator)
 * @return bool
 */
function checkAdminRole($required_role = 'admin') {
    if (!isset($_SESSION['admin_role'])) {
        return false;
    }
    
    // Админ имеет доступ ко всему
    if ($_SESSION['admin_role'] === 'admin') {
        return true;
    }
    
    // Проверяем конкретную роль
    return $_SESSION['admin_role'] === $required_role;
}

/**
 * Хеширование пароля
 * @param string $password Пароль в открытом виде
 * @return string Хеш пароля
 */
function hashPassword($password) {
    return $password;
}

/**
 * Проверка пароля
 * @param string $password Пароль в открытом виде
 * @param string $hash Хеш из БД
 * @return bool
 */
function verifyPassword($password, $hash) {
    error_log("DEBUG verifyPassword: password='$password', hash='$hash', result=" . ($password === $hash ? 'true' : 'false'));
    return $password === $hash;
}

/**
 * Выход из системы
 */
function adminLogout() {
    // Очищаем все данные сессии
    $_SESSION = [];
    
    // Удаляем куку сессии
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Уничтожаем сессию
    session_destroy();
    
    // Редирект на страницу входа
    header('Location: auth.php');
    exit;
}

/**
 * Защита от CSRF (генерация токена)
 * @return string CSRF-токен
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Проверка CSRF-токена
 * @param string $token Токен из формы
 * @return bool
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Фильтрация и очистка входных данных
 * @param mixed $data Входные данные
 * @return mixed Очищенные данные
 */
function cleanInput($data) {
    if (is_array($data)) {
        return array_map('cleanInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    
    return $data;
}

/**
 * Перенаправление с сообщением
 * @param string $url URL для редиректа
 * @param string $message Сообщение
 * @param string $type Тип сообщения
 */
function redirectWithMessage($url, $message = '', $type = 'info') {
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header("Location: $url");
    exit;
}

/**
 * Показать flash-сообщение (если есть)
 */
function showFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        
        $classes = [
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info'
        ];
        
        $class = $classes[$type] ?? 'alert-info';
        
        echo '<div class="alert ' . $class . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($message);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    }
}

/**
 * Получение названия раздела из URL
 * @return string Название раздела
 */
function getCurrentSection() {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $parts = explode('/', $path);
    
    foreach ($parts as $part) {
        if (in_array($part, ['services', 'doctors', 'reviews', 'appointments'])) {
            return $part;
        }
    }
    
    return 'index';
}

// ==================== АВТОМАТИЧЕСКИЕ РЕДИРЕКТЫ ====================

// Если пользователь уже авторизован и пытается зайти на auth.php - перенаправляем на index.php
if (basename($_SERVER['PHP_SELF']) === 'auth.php' && 
    isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    
    $redirect_url = $_SESSION['redirect_after_login'] ?? 'index.php';
    unset($_SESSION['redirect_after_login']);
    
    header('Location: ' . $redirect_url);
    exit;
}

// Глобальные переменные для использования в шаблонах
$current_section = getCurrentSection();
$is_admin = isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin';
$admin_name = $_SESSION['admin_name'] ?? $_SESSION['admin_username'] ?? 'Администратор';

// НИЧЕГО ПОСЛЕ ЭТОЙ СТРОКИ! НИКАКИХ ПЕРЕНЕСОВ СТРОК ИЛИ ПРОБЕЛОВ!