<?php
// СТРОКА 1
if (session_status() === PHP_SESSION_NONE) {
    session_start();  // СТРОКА 3
}
require_once __DIR__ . '/../config.php';
checkAdminAuth();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Lumiere Clinic</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Основные стили из вашего dashboard */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            z-index: 1000;
        }
        .admin-header h1 {
            font-size: 24px;
            font-weight: 600;
        }
        .admin-header .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .admin-header .user-info span {
            font-size: 14px;
        }
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        .admin-container {
            display: flex;
            min-height: 100vh;
            padding-top: 70px; /* Высота header */
        }
        .sidebar {
            width: 250px;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            padding: 20px 0;
            position: fixed;
            top: 70px;
            left: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 999;
        }
        .sidebar-nav {
            list-style: none;
        }
        .sidebar-nav li {
            border-bottom: 1px solid #f0f0f0;
        }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: #555;
            text-decoration: none;
            transition: all 0.3s;
        }
        .sidebar-nav a:hover {
            background: #f8f9fa;
            color: #667eea;
            border-left: 4px solid #667eea;
            padding-left: 21px;
        }
        .sidebar-nav a.active {
            background: #f8f9fa;
            color: #667eea;
            border-left: 4px solid #667eea;
            font-weight: 500;
        }
        .sidebar-nav i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }
        .main-content {
            flex: 1;
            padding: 30px;
            margin-left: 250px;
            min-height: calc(100vh - 70px);
        }
        
        /* Утилиты */
        .stat-card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .stat-card:hover { transform: translateY(-5px); transition: transform 0.3s; }
        .card-services { border-top: 4px solid #4CAF50; }
        .card-doctors { border-top: 4px solid #2196F3; }
        .card-reviews { border-top: 4px solid #FF9800; }
        .card-appointments { border-top: 4px solid #E91E63; }
        .status-new { background: #E3F2FD; color: #1565C0; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 500; }
        .status-confirmed { background: #E8F5E9; color: #2E7D32; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 500; }
        .empty-message { text-align: center; color: #999; padding: 20px; font-style: italic; }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block;
            }
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <h1><i class="fas fa-clinic-medical"></i> Панель управления Lumiere Clinic</h1>
        <div class="user-info">
            <span>Вы вошли как: <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? $_SESSION['admin_username']); ?></strong></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Выйти</a>
        </div>
    </header>
    
    <div class="admin-container">
        <nav class="sidebar" id="sidebar">
            <ul class="sidebar-nav">
                <?php foreach ($menu_items as $url => $item): ?>
                    <li>
                        <a href="<?php echo $url; ?>" 
                           class="<?php echo ($current_page == basename($url) || strpos($_SERVER['REQUEST_URI'], $url) !== false) ? 'active' : ''; ?>"
                           <?php echo isset($item['target']) ? 'target="' . $item['target'] . '"' : ''; ?>>
                            <i class="<?php echo $item['icon']; ?>"></i>
                            <?php echo $item['title']; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        
        <main class="main-content">
            <?php 
            // Здесь будет вставлен контент конкретной страницы
            if (isset($content)) {
                echo $content;
            }
            ?>
        </main>
    </div>
    
    <script>
        // Мобильное меню
        const menuToggle = document.createElement('button');
        menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
        menuToggle.style.cssText = 'position:fixed;top:80px;left:20px;z-index:1001;background:#667eea;color:white;border:none;width:40px;height:40px;border-radius:50%;display:none;';
        menuToggle.addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('active');
        });
        document.body.appendChild(menuToggle);
        
        // Показываем кнопку на мобильных
        if (window.innerWidth <= 768) {
            menuToggle.style.display = 'flex';
            menuToggle.style.alignItems = 'center';
            menuToggle.style.justifyContent = 'center';
        }
        
        // Проверка сессии
        setInterval(() => {
            fetch('check_session.php').then(r => r.json()).then(data => {
                if (!data.logged_in) {
                    window.location.href = 'login.php';
                }
            });
        }, 300000);
    </script>
</body>
</html>