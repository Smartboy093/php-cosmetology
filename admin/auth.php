<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
    $current_page = basename($_SERVER['PHP_SELF']);
}

require_once 'config.php';

$action = $_GET['action'] ?? 'login';

switch ($action) {
    case 'logout':
        handleLogout();
        break;
        
    case 'reset_password':
        handleResetPassword();
        break;
        
    case 'login':
    default:
        handleLogin();
        break;
}

// ============ ФУНКЦИИ ============

/**
 * Обработка входа
 */
function handleLogin() {
    global $pdo, $error, $username;
    
    // Если уже авторизован - перенаправляем на главную
    if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
        $redirect_url = $_SESSION['redirect_after_login'] ?? 'index.php';
        unset($_SESSION['redirect_after_login']);
        
        header('Location: ' . $redirect_url);
        exit;
    }

    $error = '';
    $username = '';

    // Обработка формы входа
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Очищаем входные данные
        $username = cleanInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Валидация
        if (empty($username) || empty($password)) {
            $error = 'Пожалуйста, заполните все поля';
        } else {
            try {
                // Ищем администратора в БД
                $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? AND is_active = 1 LIMIT 1");
                $stmt->execute([$username]);
                $admin = $stmt->fetch();
                
                if ($admin) {
                    // ПРОСТАЯ ПРОВЕРКА БЕЗ ХЕШИРОВАНИЯ
                    // Сравниваем пароль как есть (в БД должен быть открытый пароль)
                    if ($password === $admin['password_hash']) {
                        // Успешный вход
                        $_SESSION['admin_logged_in'] = true;
                        $_SESSION['admin_id'] = $admin['id'];
                        $_SESSION['admin_username'] = $admin['username'];
                        $_SESSION['admin_role'] = $admin['role'];
                        $_SESSION['admin_name'] = $admin['full_name'] ?: $admin['username'];
                        $_SESSION['admin_email'] = $admin['email'];
                        
                        // Обновляем время последнего входа
                        $updateStmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
                        $updateStmt->execute([$admin['id']]);
                        
                        // Перенаправляем на сохраненный URL или на главную
                        $redirect_url = $_SESSION['redirect_after_login'] ?? 'index.php';
                        unset($_SESSION['redirect_after_login']);
                        
                        header('Location: ' . $redirect_url);
                        exit;
                    } else {
                        $error = 'Неверный логин или пароль';
                        // Задержка при неудачной попытке входа
                        sleep(1);
                    }
                } else {
                    $error = 'Неверный логин или пароль';
                    sleep(1);
                }
            } catch (Exception $e) {
                $error = 'Ошибка сервера. Попробуйте позже.';
                error_log('Login error: ' . $e->getMessage());
            }
        }
    }
    
    // Показываем форму входа
    showLoginForm($error, $username);
}

/**
 * Обработка выхода
 */
function handleLogout() {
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
    
    // Сообщение об успешном выходе
    session_start();
    $_SESSION['logout_message'] = 'Вы успешно вышли из системы';
    
    // Редирект на страницу входа
    header('Location: auth.php');
    exit;
}

/**
 * Обработка сброса пароля (для админов)
 */
function handleResetPassword() {
    // Проверяем авторизацию
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: auth.php');
        exit;
    }
    
    // Только для админов
    if ($_SESSION['admin_role'] !== 'admin') {
        die('Доступ запрещен. Требуются права администратора.');
    }
    
    // Генерация хэша пароля
    $password = 'admin123';
    $hash = password_hash($password, PASSWORD_BCRYPT);
    
    echo "<h2>Генератор хэша пароля</h2>";
    echo "Хэш для пароля '$password':<br>";
    echo "<code style='background: #f0f0f0; padding: 10px; display: block; margin: 10px 0;'>" . htmlspecialchars($hash) . "</code>";
    echo "<p><a href='auth.php'>← Назад к входу</a></p>";
    exit;
}

/**
 * Показать форму входа
 */
function showLoginForm($error = '', $username = '') {
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в панель управления - Lumiere Clinic</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body { 
            /* background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); */
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 450px;
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .login-header .logo {
            color: #667eea;
            font-size: 36px;
            margin-bottom: 15px;
            display: block;
        }
        
        .login-header p {
            color: #666;
            font-size: 15px;
            line-height: 1.5;
        }
        
        .clinic-name {
            color: #667eea;
            font-weight: bold;
        }
        
        .error-message {
            background: linear-gradient(to right, #ff6b6b, #ee5a52);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            text-align: center;
            animation: shake 0.5s;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .success-message {
            background: linear-gradient(to right, #4CAF50, #45a049);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group .input-with-icon {
            position: relative;
        }
        
        .form-group .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 18px;
        }
        
        .form-group input {
            width: 100%;
            padding: 15px 15px 15px 50px;
            border: 2px solid #e1e5eb;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
            background: #f8f9fa;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-group input.error {
            border-color: #ff6b6b;
            background: #fff5f5;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            font-size: 18px;
        }
        
        .password-toggle:hover {
            color: #667eea;
        }
        
        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(to right, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .btn-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .login-footer {
            margin-top: 30px;
            text-align: center;
            font-size: 14px;
            color: #666;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        
        .test-credentials {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 13px;
        }
        
        .test-credentials h4 {
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }
        
        .test-credentials code {
            background: #e9ecef;
            padding: 3px 6px;
            border-radius: 4px;
            font-family: monospace;
            color: #d63384;
        }
        
        .forgot-link {
            display: block;
            text-align: right;
            margin-top: 10px;
            font-size: 13px;
            color: #667eea;
            text-decoration: none;
        }
        
        .forgot-link:hover {
            text-decoration: underline;
        }
        
        /* Адаптивность */
        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
            }
            
            .login-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <i class="fas fa-clinic-medical logo"></i>
            <h1>Lumiere Clinic</h1>
            <p>Панель управления клиникой эстетической медицины</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['logout_message'])): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['logout_message']); ?>
            </div>
            <?php unset($_SESSION['logout_message']); ?>
        <?php endif; ?>
        
        <form method="POST" action="" id="loginForm">
            <div class="form-group">
                <label for="username"><i class="fas fa-user"></i> Логин</label>
                <div class="input-with-icon">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           required 
                           placeholder="Введите ваш логин" 
                           value="<?php echo htmlspecialchars($username); ?>"
                           autocomplete="username"
                           autofocus>
                </div>
            </div>
            
            <div class="form-group">
                <label for="password"><i class="fas fa-lock"></i> Пароль</label>
                <div class="input-with-icon">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required 
                           placeholder="Введите ваш пароль"
                           autocomplete="current-password">
                    <button type="button" class="password-toggle" id="togglePassword">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <a href="#" class="forgot-link">Забыли пароль?</a>
            </div>
            
            <button type="submit" class="btn-login" id="submitBtn">
                <i class="fas fa-sign-in-alt"></i> Войти в панель управления
            </button>
        </form>
        
        <div class="login-footer">
            <p>Для доступа требуется авторизация</p>
            
            <div class="test-credentials">
                <h4><i class="fas fa-info-circle"></i> Тестовые данные:</h4>
                <p><strong>Администратор:</strong> <code>admin</code> / <code>admin123</code></p>
                <p><strong>Менеджер:</strong> <code>manager</code> / <code>admin123</code></p>
            </div>
            
            <p style="margin-top: 15px; font-size: 12px; color: #999;">
                <i class="fas fa-shield-alt"></i> Ваши данные защищены
            </p>
        </div>
    </div>
    
    <script>
        // Показать/скрыть пароль
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Фокус на поле ввода при загрузке
        document.getElementById('username').focus();
        
        // Валидация формы
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username || !password) {
                e.preventDefault();
                alert('Пожалуйста, заполните все поля');
                return;
            }
            
            // Блокируем кнопку на время отправки
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Вход...';
            
            // Автоматически разблокируем через 5 секунд на всякий случай
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Войти в панель управления';
            }, 5000);
        });
        
        // Автозаполнение для тестирования
        document.addEventListener('keydown', function(e) {
            // Alt+1 для admin
            if (e.altKey && e.key === '1') {
                document.getElementById('username').value = 'admin';
                document.getElementById('password').value = 'admin123';
                e.preventDefault();
            }
            // Alt+2 для manager
            if (e.altKey && e.key === '2') {
                document.getElementById('username').value = 'manager';
                document.getElementById('password').value = 'admin123';
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
    <?php
}
?>