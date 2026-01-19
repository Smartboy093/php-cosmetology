<?php
// Начинаем сессию
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Подключаем конфиг
require_once __DIR__ . '/../config.php';

// Проверяем авторизацию
checkAdminAuth();

// Устанавливаем заголовок страницы
$page_title = "Управление услугами";

// Получаем данные для меню (должно быть в config.php или layout.php)
$menu_items = [
    'dashboard.php' => ['icon' => 'fas fa-tachometer-alt', 'title' => 'Дашборд'],
    '../index.html' => ['icon' => 'fas fa-eye', 'title' => 'Посмотреть сайт', 'target' => '_blank'],
    'services/index.php' => ['icon' => 'fas fa-concierge-bell', 'title' => 'Услуги'],
    'doctors/index.php' => ['icon' => 'fas fa-user-md', 'title' => 'Врачи'],
    'reviews/index.php' => ['icon' => 'fas fa-star', 'title' => 'Отзывы'],
    'appointments/index.php' => ['icon' => 'fas fa-calendar-check', 'title' => 'Записи'],
    'logout.php' => ['icon' => 'fas fa-sign-out-alt', 'title' => 'Выйти']
];

$current_page = basename($_SERVER['PHP_SELF']);

// Включаем буферизацию для содержимого
ob_start();
?>

<style>
    .services-container {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    }
    
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 1px solid #eef1f6;
    }
    
    .page-title {
        color: #394760;
        font-size: 24px;
        font-weight: 600;
    }
    
    .btn {
        padding: 12px 24px;
        border-radius: 40px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 16px;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .btn-primary {
        background: #55678b;
        color: white;
    }
    
    .btn-primary:hover {
        background: #394760;
        transform: translateY(-2px);
    }
    
    .btn-secondary {
        background: #647087;
        color: white;
    }
    
    .btn-secondary:hover {
        background: #4a5568;
    }
    
    .services-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    
    .services-table th {
        background: #fafcff;
        color: #55678b;
        font-weight: 600;
        text-align: left;
        padding: 15px;
        border-bottom: 2px solid #eef1f6;
    }
    
    .services-table td {
        padding: 15px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .services-table tr:hover {
        background: #fafcff;
    }
    
    .service-name {
        color: #394760;
        font-weight: 500;
    }
    
    .service-price {
        color: #55678b;
        font-weight: 600;
    }
    
    .status-active {
        background: #d4edda;
        color: #155724;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
    }
    
    .status-inactive {
        background: #f8d7da;
        color: #721c24;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
    }
    
    .action-buttons {
        display: flex;
        gap: 8px;
    }
    
    .btn-action {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        font-size: 14px;
    }
    
    .btn-edit {
        background: #e3f2fd;
        color: #1565c0;
    }
    
    .btn-delete {
        background: #ffebee;
        color: #c62828;
    }
    
    .stats-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        border-top: 4px solid #55678b;
    }
    
    .stat-card h3 {
        color: #647087;
        font-size: 14px;
        margin-bottom: 10px;
    }
    
    .stat-value {
        color: #394760;
        font-size: 28px;
        font-weight: 700;
    }
</style>

<div class="services-container">
    <div class="page-header">
        <h1 class="page-title">
            <i class="fas fa-concierge-bell"></i> Управление услугами
        </h1>
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Добавить услугу
        </a>
    </div>
    
    <!-- Статистика -->
    <div class="stats-cards">
        <?php
        try {
            $total = 0;
            $active = 0;
            $categories = 0;
            
            // Подключение к БД уже есть в config.php через $pdo
            if (isset($pdo)) {
                $total = $pdo->query("SELECT COUNT(*) as total FROM services")->fetch()['total'];
                $active = $pdo->query("SELECT COUNT(*) as active FROM services WHERE is_active = 1")->fetch()['active'];
                $categories = $pdo->query("SELECT COUNT(DISTINCT category) as categories FROM services")->fetch()['categories'];
            }
        } catch(Exception $e) {
            $total = $active = $categories = 0;
        }
        ?>
        
        <div class="stat-card">
            <h3>Всего услуг</h3>
            <div class="stat-value"><?php echo $total; ?></div>
        </div>
        
        <div class="stat-card">
            <h3>Активных</h3>
            <div class="stat-value"><?php echo $active; ?></div>
        </div>
        
        <div class="stat-card">
            <h3>Категорий</h3>
            <div class="stat-value"><?php echo $categories; ?></div>
        </div>
    </div>
    
    <!-- Таблица услуг -->
    <div class="table-container">
        <table class="services-table">
            <thead>
                <tr>
                    <th width="50">ID</th>
                    <th>Название услуги</th>
                    <th width="150">Категория</th>
                    <th width="120">Цена</th>
                    <th width="100">Статус</th>
                    <th width="150">Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php
                try {
                    if (isset($pdo)) {
                        $stmt = $pdo->query("
                            SELECT id, title, category, price, is_active 
                            FROM services 
                            ORDER BY id DESC 
                            LIMIT 20
                        ");
                        
                        if ($stmt->rowCount() > 0) {
                            while ($service = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                $status_class = $service['is_active'] ? 'status-active' : 'status-inactive';
                                $status_text = $service['is_active'] ? 'Активна' : 'Неактивна';
                                ?>
                                <tr>
                                    <td>#<?php echo $service['id']; ?></td>
                                    <td class="service-name"><?php echo htmlspecialchars($service['title']); ?></td>
                                    <td><?php echo htmlspecialchars($service['category'] ?: '—'); ?></td>
                                    <td class="service-price"><?php echo number_format($service['price'], 0, '', ' '); ?> ₽</td>
                                    <td><span class="<?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit.php?id=<?php echo $service['id']; ?>" class="btn-action btn-edit" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="delete.php?id=<?php echo $service['id']; ?>" class="btn-action btn-delete" title="Удалить" onclick="return confirm('Удалить услугу?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo '<tr><td colspan="6" style="text-align: center; padding: 40px; color: #647087;">Услуги не найдены</td></tr>';
                        }
                    } else {
                        echo '<tr><td colspan="6" style="text-align: center; padding: 40px; color: #721c24;">Ошибка подключения к БД</td></tr>';
                    }
                } catch(PDOException $e) {
                    echo '<tr><td colspan="6" style="text-align: center; padding: 40px; color: #721c24;">Ошибка БД: ' . htmlspecialchars($e->getMessage()) . '</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
    
    <!-- Информация о таблице -->
    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eef1f6; color: #647087; font-size: 14px;">
        <p><strong>Структура таблицы services:</strong> id, category, title, duration, price, description, sort_order, is_active, created_at, updated_at</p>
    </div>
    
    <div style="margin-top: 30px;">
        <a href="../dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Назад в дашборд
        </a>
    </div>
</div>

<?php
// Захватываем содержимое в переменную
$content = ob_get_clean();

// Подключаем layout.php
require_once __DIR__ . '/../includes/layout.php';
?>