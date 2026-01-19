<?php
require_once 'config.php';
checkAdminAuth();

function getSetting($key, $settings_array) {
    return $settings_array[$key] ?? null;
}

$section = $_GET['section'] ?? 'dashboard';

$settings_result = $pdo->query("SELECT * FROM settings")->fetchAll();
$settings = [];
foreach ($settings_result as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}


//  ОБРАБОТКА ВСЕХ POST-ЗАПРОСОВ 
if (isset($_POST['action'])) {
    // 1. УСЛУГИ
    if ($_POST['action'] == 'add_service' || $_POST['action'] == 'edit_service') {
        if (!empty($_POST['title']) && !empty($_POST['price'])) {
            $stmt = $pdo->prepare("INSERT INTO services (title, category, duration, price, description, sort_order, is_active) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['title'],
                $_POST['category'] ?? '',
                $_POST['duration'] ?? '',
                $_POST['price'],
                $_POST['description'] ?? '',
                $_POST['sort_order'] ?? 0,
                isset($_POST['is_active']) ? 1 : 0
            ]);
            $_SESSION['flash_message'] = 'Услуга добавлена успешно!';
            $_SESSION['flash_type'] = 'success';
        }
    }
    
    if ($_POST['action'] == 'delete_service') {
        if (!empty($_POST['id'])) {
            $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $_SESSION['flash_message'] = 'Услуга удалена успешно!';
            $_SESSION['flash_type'] = 'success';
        }
    }

    // 2. ВРАЧИ
    if ($_POST['action'] == 'add_doctor' || $_POST['action'] == 'edit_doctor') {
        if (!empty($_POST['name']) && !empty($_POST['specialization'])) {
            // Загрузка фото
            $photo_url = '';
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                $upload_dir = __DIR__ . '/../img/doctors/';
                if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $filename = 'doctor_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                $filepath = $upload_dir . $filename;
                
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (in_array($_FILES['photo']['type'], $allowed_types)) {
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $filepath)) {
                        $photo_url = '/img/doctors/' . $filename;
                    }
                }
            }
            
            $stmt = $pdo->prepare("INSERT INTO doctors (name, specialty, description, experience, education, photo, is_active, sort_order) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['name'],
                $_POST['specialization'],
                $_POST['description'] ?? '',
                $_POST['experience'] ?? 0,
                $_POST['education'] ?? '',
                $photo_url,
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['sort_order'] ?? 0
            ]);
            $_SESSION['flash_message'] = 'Врач добавлен успешно!';
            $_SESSION['flash_type'] = 'success';
        }
    }

    if ($_POST['action'] == 'delete_doctor') {
        if (!empty($_POST['id'])) {
            $stmt = $pdo->prepare("DELETE FROM doctors WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $_SESSION['flash_message'] = 'Врач удален успешно!';
            $_SESSION['flash_type'] = 'success';
        }
    }

    // 3. ОТЗЫВЫ
    if ($_POST['action'] == 'approve_review') {
        if (!empty($_POST['id'])) {
            $stmt = $pdo->prepare("UPDATE reviews SET status = 'approved' WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $_SESSION['flash_message'] = 'Отзыв одобрен!';
            $_SESSION['flash_type'] = 'success';
        }
    }

    if ($_POST['action'] == 'reject_review') {
        if (!empty($_POST['id'])) {
            $stmt = $pdo->prepare("UPDATE reviews SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $_SESSION['flash_message'] = 'Отзыв отклонен!';
            $_SESSION['flash_type'] = 'success';
        }
    }

    if ($_POST['action'] == 'delete_review') {
        if (!empty($_POST['id'])) {
            $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $_SESSION['flash_message'] = 'Отзыв удален!';
            $_SESSION['flash_type'] = 'success';
        }
    }

    // 4. ЗАПИСИ НА ПРИЕМ
    if ($_POST['action'] == 'update_appointment_status') {
        if (!empty($_POST['id']) && !empty($_POST['status'])) {
            $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
            $stmt->execute([$_POST['status'], $_POST['id']]);
            
            if (!empty($_POST['appointment_date']) && !empty($_POST['appointment_time'])) {
                $stmt = $pdo->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ? WHERE id = ?");
                $stmt->execute([$_POST['appointment_date'], $_POST['appointment_time'], $_POST['id']]);
            }
            
            if (!empty($_POST['admin_notes'])) {
                $current_notes = $pdo->query("SELECT admin_notes FROM appointments WHERE id = " . intval($_POST['id']))->fetchColumn();
                $new_notes = $current_notes ? $current_notes . "\n---\n" . $_POST['admin_notes'] : $_POST['admin_notes'];
                $stmt = $pdo->prepare("UPDATE appointments SET admin_notes = ? WHERE id = ?");
                $stmt->execute([$new_notes, $_POST['id']]);
            }
            
            $_SESSION['flash_message'] = 'Статус записи обновлен!';
            $_SESSION['flash_type'] = 'success';
        }
    }

    if ($_POST['action'] == 'delete_appointment') {
        if (!empty($_POST['id'])) {
            $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $_SESSION['flash_message'] = 'Запись удалена!';
            $_SESSION['flash_type'] = 'success';
        }
    }
    
    if ($section == 'services') {
        header("Location: index.php?section=services");
        exit;
    }
    
    if ($section == 'doctors') {
        header("Location: index.php?section=doctors");
        exit;
    }
    
    if ($section == 'reviews') {
        header("Location: index.php?section=reviews");
        exit;
    }
    
    if ($section == 'appointments') {
        header("Location: index.php?section=appointments");
        exit;
    }
}

// ============ ПОЛУЧЕНИЕ ДАННЫХ ДЛЯ ОТОБРАЖЕНИЯ ============

// 1. УСЛУГИ
if ($section == 'services') {
    $services = $pdo->query("SELECT * FROM services ORDER BY sort_order ASC, title ASC")->fetchAll();
}

// 2. ВРАЧИ
if ($section == 'doctors') {
    $doctors = $pdo->query("SELECT * FROM doctors ORDER BY sort_order ASC, name ASC")->fetchAll();
}

// 3. ОТЗЫВЫ
if ($section == 'reviews') {
    $reviews_query = "
        SELECT r.*, 
               d.name as doctor_name,
               s.title as service_title
        FROM reviews r
        LEFT JOIN doctors d ON r.doctor_id = d.id
        LEFT JOIN services s ON r.service_id = s.id
        ORDER BY r.created_at DESC
    ";
    $reviews = $pdo->query($reviews_query)->fetchAll();
    
    $pending_count = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
    $approved_count = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'approved'")->fetchColumn();
    $rejected_count = $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'rejected'")->fetchColumn();
}

// 4. ЗАПИСИ НА ПРИЕМ
if ($section == 'appointments') {
    $status_filter = $_GET['status'] ?? 'all';
    $where = '';
    if ($status_filter != 'all') {
        $where = " WHERE a.status = " . $pdo->quote($status_filter);
    }
    
    $appointments_query = "
        SELECT a.*, 
               s.title as service_title,
               s.duration as service_duration,
               d.name as doctor_name,
               d.specialty as doctor_specialty
        FROM appointments a
        LEFT JOIN services s ON a.service_id = s.id
        LEFT JOIN doctors d ON a.doctor_id = d.id
        $where
        ORDER BY a.desired_date DESC, a.desired_time DESC
        LIMIT 100
    ";
    $appointments = $pdo->query($appointments_query)->fetchAll();
    
    $stats_query = "SELECT status, COUNT(*) as count FROM appointments GROUP BY status";
    $status_stats = $pdo->query($stats_query)->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $new_count = $status_stats['new'] ?? 0;
    $confirmed_count = $status_stats['confirmed'] ?? 0;
    $completed_count = $status_stats['completed'] ?? 0;
    $cancelled_count = $status_stats['cancelled'] ?? 0;
    $total_count = array_sum($status_stats);
}

// 5. СТАТИСТИКА ДЛЯ ДАШБОРДА
$stats = [];
$stmt = $pdo->query("SELECT COUNT(*) as count FROM services WHERE is_active = 1");
$stats['services'] = $stmt->fetch()['count'];
$stmt = $pdo->query("SELECT COUNT(*) as count FROM doctors WHERE is_active = 1");
$stats['doctors'] = $stmt->fetch()['count'];
$stmt = $pdo->query("SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'");
$stats['pending_reviews'] = $stmt->fetch()['count'];
$stmt = $pdo->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'new'");
$stats['new_appointments'] = $stmt->fetch()['count'];

$recent_appointments = $pdo->query("SELECT a.*, s.title as service_name, d.name as doctor_name 
                                   FROM appointments a 
                                   LEFT JOIN services s ON a.service_id = s.id 
                                   LEFT JOIN doctors d ON a.doctor_id = d.id 
                                   ORDER BY a.created_at DESC LIMIT 5")->fetchAll();

$pending_reviews = $pdo->query("SELECT r.*, d.name as doctor_name 
                               FROM reviews r 
                               LEFT JOIN doctors d ON r.doctor_id = d.id 
                               WHERE r.status = 'pending' 
                               ORDER BY r.created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель управления - Lumiere Clinic</title>
    <link rel="stylesheet" href="css/normalize.css" />
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="css/media.css">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="admin-header">
        <h1><i class="fas fa-clinic-medical logo"></i> Панель управления Lumiere Clinic</h1>
        <div class="user-info">
            <span>Вы вошли как: <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? $_SESSION['admin_username']); ?></strong></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Выйти</a>
        </div>
    </header>
    <div class="admin-container">
        <nav class="sidebar">
            <ul class="sidebar-nav">
                <li><a href="index.php?section=dashboard"><i class="fas fa-tachometer-alt"></i> Дашборд</a></li>
                <li><a href="../index.php" target="_blank"><i class="fas fa-eye"></i> Посмотреть сайт</a></li>
                <li><a href="index.php?section=services"><i class="fas fa-concierge-bell"></i> Услуги</a></li>
                <li><a href="index.php?section=doctors"><i class="fas fa-user-md"></i> Врачи</a></li>
                <li><a href="index.php?section=reviews"><i class="fas fa-star"></i> Отзывы</a></li>
                <li><a href="index.php?section=appointments"><i class="fas fa-calendar-check"></i> Записи</a></li>
                <li><a href="index.php?section=settings"><i class="fas fa-cog"></i> Настройки</a></li>
            </ul>
        </nav>
        <main class="main-content">
            <?php if (isset($_SESSION['flash_message'])): ?>
                <div class="flash-message flash-<?php echo $_SESSION['flash_type'] ?? 'success'; ?>">
                    <?php echo $_SESSION['flash_message']; ?>
                    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
                </div>
            <?php endif; ?>
            <?php if ($section == 'services'): ?>
                <div class="services-container">
                    <h2 style="color: var(--color-primary-dark); margin-bottom: 20px;">
                        <i class="fas fa-concierge-bell"></i> Управление услугами
                    </h2>
                    
                    <!-- Форма добавления услуги -->
                    <div class="service-form">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="add_service">
                            
                            <div class="form-group">
                                <label>Название услуги *</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Описание</label>
                                <textarea name="description" class="form-control" rows="3"></textarea>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div class="form-group">
                                    <label>Категория</label>
                                    <input type="text" name="category" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>Длительность</label>
                                    <input type="text" name="duration" class="form-control" placeholder="30-60 мин">
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div class="form-group">
                                    <label>Цена (руб) *</label>
                                    <input type="number" name="price" class="form-control" required min="0" step="100">
                                </div>
                                <div class="form-group">
                                    <label>Порядок сортировки</label>
                                    <input type="number" name="sort_order" class="form-control" value="0">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="is_active" checked> Активна
                                </label>
                            </div>
                            
                            <button type="submit" class="action-btn primary">
                                <i class="fas fa-plus"></i> Добавить услугу
                            </button>
                        </form>
                    </div>
                    
                    <!-- Таблица услуг -->
                    <table class="services-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Название</th>
                                <th>Категория</th>
                                <th>Цена</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($services)): ?>
                                <?php foreach ($services as $service): ?>
                                    <tr>
                                        <td>#<?php echo $service['id']; ?></td>
                                        <td><?php echo htmlspecialchars($service['title']); ?></td>
                                        <td><?php echo htmlspecialchars($service['category'] ?: '—'); ?></td>
                                        <td><?php echo number_format(floatval($service['price']), 0, '', ' ') . ' ₽'; ?></td>
                                        <td>
                                            <?php if ($service['is_active']): ?>
                                                <span class="status-badge status-active">Активна</span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive">Неактивна</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="action" value="delete_service">
                                                <input type="hidden" name="id" value="<?php echo $service['id']; ?>">
                                                <button class="btn-delete" type="submit" onclick="return confirm('Удалить услугу?')">
                                                    <i class="fas fa-trash"></i> Удалить
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 30px; color: var(--color-gray);">
                                        Услуги не найдены. Добавьте первую услугу.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($section == 'doctors'): ?>
                <div class="services-container">
                    <h2 style="color: var(--color-primary-dark); margin-bottom: 20px;">
                        <i class="fas fa-user-md"></i> Управление врачами
                    </h2>
                    
                    <!-- Форма добавления врача -->
                    <div class="service-form">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add_doctor">
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                <div class="form-group">
                                    <label>ФИО врача *</label>
                                    <input type="text" name="name" class="form-control" required placeholder="Иванов Иван Иванович">
                                </div>
                                
                                <div class="form-group">
                                    <label>Специализация *</label>
                                    <input type="text" name="specialization" class="form-control" required placeholder="Пластический хирург">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Описание/Биография</label>
                                <textarea name="description" class="form-control" rows="4" placeholder="Образование, достижения, опыт..."></textarea>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div class="form-group">
                                    <label>Стаж (лет)</label>
                                    <input type="number" name="experience" class="form-control" min="0" max="50" value="5">
                                </div>
                                
                                <div class="form-group">
                                    <label>Образование</label>
                                    <input type="text" name="education" class="form-control" placeholder="МГМУ им. Сеченова">
                                </div>
                                
                                <div class="form-group">
                                    <label>Ссылка на фото</label>
                                    <input type="file" name="photo" class="form-control" accept="image/*" placeholder="/img/doctors/ivanov.jpg">
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div class="form-group">
                                    <label>Порядок сортировки</label>
                                    <input type="number" name="sort_order" class="form-control" value="0">
                                </div>
                                
                                <div class="form-group" style="padding-top: 25px;">
                                    <label>
                                        <input type="checkbox" name="is_active" checked> Активен
                                    </label>
                                </div>
                            </div>
                            
                            <button type="submit" class="action-btn primary">
                                <i class="fas fa-user-plus"></i> Добавить врача
                            </button>
                        </form>
                    </div>
                    
                    <!-- Таблица врачей -->
                    <table class="services-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Фото</th>
                                <th>ФИО</th>
                                <th>Специализация</th>
                                <th>Описание</th>
                                <th>Стаж</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($doctors)): ?>
                                <?php foreach ($doctors as $doctor): ?>
                                    <tr>
                                        <td>#<?php echo $doctor['id']; ?></td>
                                        <td>
                                            <?php if (!empty($doctor['photo'])): ?>
                                                <img src="<?php echo htmlspecialchars($doctor['photo']); ?>" 
                                                    alt="<?php echo htmlspecialchars($doctor['name']); ?>"
                                                    style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; border: 2px solid var(--color-gray-light);">
                                            <?php else: ?>
                                                <div style="width: 60px; height: 60px; border-radius: 50%; background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-user-md" style="color: #ccc; font-size: 24px;"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($doctor['name']); ?></strong>
                                            <?php if (!empty($doctor['education'])): ?>
                                                <br><small style="color: var(--color-gray); font-size: 12px;"><?php echo htmlspecialchars($doctor['education']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($doctor['specialty'])): ?>
                                                <?php echo htmlspecialchars($doctor['specialty']); ?>
                                            <?php else: ?>
                                                <span style="color: #999; font-style: italic;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($doctor['description'])): ?>
                                                <?php echo mb_substr(htmlspecialchars($doctor['description']), 0, 250) . '...'; ?>
                                            <?php else: ?>
                                                <span style="color: #999; font-style: italic;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $doctor['experience']; ?> лет</td>
                                        <td>
                                            <?php if ($doctor['is_active']): ?>
                                                <span class="status-badge status-active">Активен</span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive">Неактивен</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="action" value="delete_doctor">
                                                <input type="hidden" name="id" value="<?php echo $doctor['id']; ?>">
                                                <button type="submit" onclick="return confirm('Удалить врача?')" class="btn-delete">
                                                    <i class="fas fa-trash"></i> Удалить
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 30px; color: var(--color-gray);">
                                        Врачи не найдены. Добавьте первого врача.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($section == 'reviews'): ?>
                <div class="services-container">
                    <h2 style="color: var(--color-primary-dark); margin-bottom: 20px;">
                        <i class="fas fa-star"></i> Модерация отзывов
                    </h2>
                    
                    <!-- Статистика -->
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 30px;">
                        <div class="stat-card" style="border-top: 4px solid #FF9800;">
                            <i class="fas fa-clock" style="color: #FF9800; background: rgba(255, 152, 0, 0.1);"></i>
                            <div class="number"><?php echo $pending_count; ?></div>
                            <div class="label">На модерации</div>
                        </div>
                        <div class="stat-card" style="border-top: 4px solid #4CAF50;">
                            <i class="fas fa-check-circle" style="color: #4CAF50; background: rgba(76, 175, 80, 0.1);"></i>
                            <div class="number"><?php echo $approved_count; ?></div>
                            <div class="label">Одобрено</div>
                        </div>
                        <div class="stat-card" style="border-top: 4px solid #F44336;">
                            <i class="fas fa-times-circle" style="color: #F44336; background: rgba(244, 67, 54, 0.1);"></i>
                            <div class="number"><?php echo $rejected_count; ?></div>
                            <div class="label">Отклонено</div>
                        </div>
                    </div>

                    <!-- Фильтры -->
                    <div style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                        <button onclick="filterReviews('all')" class="filter-btn active">
                            <i class="fas fa-list"></i> Все (<?php echo count($reviews); ?>)
                        </button>
                        <button onclick="filterReviews('pending')" class="filter-btn" style="border-left: 3px solid #FF9800;">
                            <i class="fas fa-clock"></i> На модерации (<?php echo $pending_count; ?>)
                        </button>
                        <button onclick="filterReviews('approved')" class="filter-btn" style="border-left: 3px solid #4CAF50;">
                            <i class="fas fa-check-circle"></i> Одобрено (<?php echo $approved_count; ?>)
                        </button>
                        <button onclick="filterReviews('rejected')" class="filter-btn" style="border-left: 3px solid #F44336;">
                            <i class="fas fa-times-circle"></i> Отклонено (<?php echo $rejected_count; ?>)
                        </button>
                    </div>
                    
                    <!-- Таблица отзывов -->
                    <div style="overflow-x: auto;">
                        <table class="services-table" style="margin-top: 20px;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Пациент</th>
                                    <th>Врач / Услуга</th>
                                    <th>Оценки</th>
                                    <th>Текст отзыва</th>
                                    <th>Статус</th>
                                    <th>Дата</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($reviews)): ?>
                                    <?php foreach ($reviews as $review): ?>
                                        <tr>
                                            <td>#<?php echo $review['id']; ?></td>
                                            
                                            <!-- Пациент -->
                                            <td>
                                                <strong><?php echo htmlspecialchars($review['patient_name']); ?></strong>
                                                <?php if ($review['patient_age']): ?>
                                                    <br><small><?php echo $review['patient_age']; ?> лет</small>
                                                <?php endif; ?>
                                                <?php if ($review['phone']): ?>
                                                    <br><small><?php echo htmlspecialchars($review['phone']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <!-- Врач / Услуга -->
                                            <td>
                                                <?php if ($review['doctor_name']): ?>
                                                    <div><strong>Врач:</strong> <?php echo htmlspecialchars($review['doctor_name']); ?></div>
                                                <?php endif; ?>
                                                <?php if ($review['service_title']): ?>
                                                    <div><strong>Услуга:</strong> <?php echo htmlspecialchars($review['service_title']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <!-- Оценки -->
                                            <td>
                                                <div style="font-size: 12px; line-height: 1.4;">
                                                    <?php if ($review['rating']): ?>
                                                        <div>Общая: <?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?></div>
                                                    <?php endif; ?>
                                                    <?php if ($review['rating_procedure']): ?>
                                                        <div>Процедура: <?php echo $review['rating_procedure']; ?>/5</div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            
                                            <!-- Текст отзыва -->
                                            <td style="max-width: 250px;">
                                                <?php echo mb_substr(htmlspecialchars($review['review_text']), 0, 80) . '...'; ?>
                                                <?php if (strlen($review['review_text']) > 80): ?>
                                                    <br><button type="button" 
                                                                onclick="showFullReview(<?php echo $review['id']; ?>, '<?php echo htmlspecialchars(addslashes($review['review_text'])); ?>', '<?php echo $review['status']; ?>')"
                                                                style="background: none; border: none; color: var(--color-primary); cursor: pointer; font-size: 12px; display: flex; align-items: center; gap: 5px;">
                                                            <i class="fas fa-eye"></i> Подробнее
                                                        </button>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <!-- Статус -->
                                            <td>
                                                <?php if ($review['status'] == 'pending'): ?>
                                                    <span class="status-badge" style="background: #FFF3CD; color: #856404;">На модерации</span>
                                                <?php elseif ($review['status'] == 'approved'): ?>
                                                    <span class="status-badge status-active">Одобрено</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-inactive">Отклонено</span>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <!-- Дата -->
                                            <td>
                                                <?php echo date('d.m.Y', strtotime($review['created_at'])); ?>
                                            </td>
                                            
                                            <!-- Действия -->
                                            <td>
                                                <div style="display: flex; flex-direction: column; gap: 5px;">
                                                    <?php if ($review['status'] == 'pending'): ?>
                                                        <form method="POST" action="" style="margin: 0;">
                                                            <input type="hidden" name="action" value="approve_review">
                                                            <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                                                            <button type="submit" class="btn-approve">
                                                                <i class="fas fa-check"></i> Одобрить
                                                            </button>
                                                        </form>
                                                        
                                                        <form method="POST" action="" style="margin: 0;">
                                                            <input type="hidden" name="action" value="reject_review">
                                                            <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                                                            <button type="submit" class="btn-reject">
                                                                <i class="fas fa-times"></i> Отклонить
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    
                                                    <form method="POST" action="" style="margin: 0;">
                                                        <input type="hidden" name="action" value="delete_review">
                                                        <input type="hidden" name="id" value="<?php echo $review['id']; ?>">
                                                        <button type="submit" onclick="return confirm('Удалить отзыв?')" class="btn-delete">
                                                            <i class="fas fa-trash"></i> Удалить
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 40px; color: var(--color-gray);">
                                            <i class="fas fa-comment-slash" style="font-size: 48px; color: #ddd; margin-bottom: 15px; display: block;"></i>
                                            Отзывов пока нет
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif ($section == 'appointments'): ?>
                <div class="services-container">
                    <h2 style="color: var(--color-primary-dark); margin-bottom: 20px;">
                        <i class="fas fa-calendar-check"></i> Управление записями
                    </h2>
                    
                    <!-- Статистика -->
                    <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px; margin-bottom: 30px;">
                        <div class="stat-card" style="border-top: 4px solid #2196F3;">
                            <i class="fas fa-plus-circle" style="color: #2196F3; background: rgba(33, 150, 243, 0.1);"></i>
                            <div class="number"><?php echo $total_count; ?></div>
                            <div class="label">Всего записей</div>
                        </div>
                        <div class="stat-card" style="border-top: 4px solid #FF9800;">
                            <i class="fas fa-clock" style="color: #FF9800; background: rgba(255, 152, 0, 0.1);"></i>
                            <div class="number"><?php echo $new_count; ?></div>
                            <div class="label">Новые</div>
                        </div>
                        <div class="stat-card" style="border-top: 4px solid #4CAF50;">
                            <i class="fas fa-check-circle" style="color: #4CAF50; background: rgba(76, 175, 80, 0.1);"></i>
                            <div class="number"><?php echo $confirmed_count; ?></div>
                            <div class="label">Подтверждены</div>
                        </div>
                        <div class="stat-card" style="border-top: 4px solid #9C27B0;">
                            <i class="fas fa-check-double" style="color: #9C27B0; background: rgba(156, 39, 176, 0.1);"></i>
                            <div class="number"><?php echo $completed_count; ?></div>
                            <div class="label">Выполнены</div>
                        </div>
                        <div class="stat-card" style="border-top: 4px solid #F44336;">
                            <i class="fas fa-times-circle" style="color: #F44336; background: rgba(244, 67, 54, 0.1);"></i>
                            <div class="number"><?php echo $cancelled_count; ?></div>
                            <div class="label">Отменены</div>
                        </div>
                    </div>
                    
                    <!-- Фильтры -->
                    <div style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                        <a href="index.php?section=appointments&status=all" 
                        class="filter-btn <?php echo (!isset($_GET['status']) || $_GET['status'] == 'all') ? 'active' : ''; ?>">
                            <i class="fas fa-list"></i> Все
                        </a>
                        <a href="index.php?section=appointments&status=new" 
                        class="filter-btn <?php echo (isset($_GET['status']) && $_GET['status'] == 'new') ? 'active' : ''; ?>" 
                        style="border-left: 3px solid #FF9800;">
                            <i class="fas fa-clock"></i> Новые
                        </a>
                        <a href="index.php?section=appointments&status=confirmed" 
                        class="filter-btn <?php echo (isset($_GET['status']) && $_GET['status'] == 'confirmed') ? 'active' : ''; ?>" 
                        style="border-left: 3px solid #4CAF50;">
                            <i class="fas fa-check-circle"></i> Подтверждены
                        </a>
                        <a href="index.php?section=appointments&status=completed" 
                        class="filter-btn <?php echo (isset($_GET['status']) && $_GET['status'] == 'completed') ? 'active' : ''; ?>" 
                        style="border-left: 3px solid #9C27B0;">
                            <i class="fas fa-check-double"></i> Выполнены
                        </a>
                        <a href="index.php?section=appointments&status=cancelled" 
                        class="filter-btn <?php echo (isset($_GET['status']) && $_GET['status'] == 'cancelled') ? 'active' : ''; ?>" 
                        style="border-left: 3px solid #F44336;">
                            <i class="fas fa-times-circle"></i> Отменены
                        </a>
                    </div>
                    
                    <!-- Таблица записей -->
                    <div style="overflow-x: auto;">
                        <table class="services-table" style="margin-top: 20px;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Пациент</th>
                                    <th>Контакты</th>
                                    <th>Услуга / Врач</th>
                                    <th>Дата и время</th>
                                    <th>Источник</th>
                                    <th>Статус</th>
                                    <th>Дата создания</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($appointments)): ?>
                                    <?php foreach ($appointments as $appointment): ?>
                                        <tr>
                                            <td>#<?php echo $appointment['id']; ?></td>
                                            
                                            <!-- Пациент -->
                                            <td>
                                                <strong><?php echo htmlspecialchars($appointment['patient_name']); ?></strong>
                                                <?php if ($appointment['patient_age']): ?>
                                                    <br><small><?php echo $appointment['patient_age']; ?> лет</small>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <!-- Контакты -->
                                            <td>
                                                <div><strong>Тел:</strong> <?php echo htmlspecialchars($appointment['phone']); ?></div>
                                                <?php if ($appointment['patient_email']): ?>
                                                    <div><strong>Email:</strong> <?php echo htmlspecialchars($appointment['patient_email']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <!-- Услуга / Врач -->
                                            <td>
                                                <?php if ($appointment['service_title']): ?>
                                                    <div><strong>Услуга:</strong> <?php echo htmlspecialchars($appointment['service_title']); ?></div>
                                                <?php endif; ?>
                                                <?php if ($appointment['doctor_name']): ?>
                                                    <div><strong>Врач:</strong> <?php echo htmlspecialchars($appointment['doctor_name']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <!-- Дата и время -->
                                            <td>
                                                <div><strong>Желаемое:</strong></div>
                                                <div><?php echo date('d.m.Y', strtotime($appointment['desired_date'])); ?> в <?php echo substr($appointment['desired_time'], 0, 5); ?></div>
                                                <?php if ($appointment['appointment_date']): ?>
                                                    <div style="margin-top: 5px;"><strong>Назначено:</strong></div>
                                                    <div><?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?> в <?php echo substr($appointment['appointment_time'] ?? '', 0, 5); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <!-- Источник -->
                                            <td>
                                                <?php 
                                                $source_labels = [
                                                    'website' => 'Сайт',
                                                    'phone' => 'Телефон',
                                                    'admin' => 'Админка'
                                                ];
                                                echo $source_labels[$appointment['source']] ?? $appointment['source'];
                                                ?>
                                            </td>
                                            
                                            <!-- Статус -->
                                            <td>
                                                <?php 
                                                $status_classes = [
                                                    'new' => 'status-new',
                                                    'confirmed' => 'status-confirmed',
                                                    'completed' => 'status-completed',
                                                    'cancelled' => 'status-cancelled'
                                                ];
                                                $status_labels = [
                                                    'new' => 'Новая',
                                                    'confirmed' => 'Подтверждена',
                                                    'completed' => 'Выполнена',
                                                    'cancelled' => 'Отменена'
                                                ];
                                                $status_class = $status_classes[$appointment['status']] ?? 'status-new';
                                                $status_label = $status_labels[$appointment['status']] ?? $appointment['status'];
                                                ?>
                                                <span class="appointment-status <?php echo $status_class; ?>">
                                                    <?php echo $status_label; ?>
                                                </span>
                                            </td>
                                            
                                            <!-- Дата создания -->
                                            <td>
                                                <?php echo date('d.m.Y H:i', strtotime($appointment['created_at'])); ?>
                                            </td>
                                            
                                            <!-- Действия -->
                                            <td>
                                                <div style="display: flex; flex-direction: column; gap: 5px; min-width: 120px;">
                                                    <!-- Модальное окно изменения статуса -->
                                                    <button type="button" onclick="showAppointmentModal(<?php echo $appointment['id']; ?>)" 
                                                            class="btn-edit" style="width: 100%;">
                                                        <i class="fas fa-edit"></i> Изменить
                                                    </button>
                                                    
                                                    <!-- Удаление -->
                                                    <form method="POST" action="" style="margin: 0; width: 100%;">
                                                        <input type="hidden" name="action" value="delete_appointment">
                                                        <input type="hidden" name="id" value="<?php echo $appointment['id']; ?>">
                                                        <button type="submit" onclick="return confirm('Удалить запись?')" 
                                                                class="btn-delete" style="width: 100%;">
                                                            <i class="fas fa-trash"></i> Удалить
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" style="text-align: center; padding: 40px; color: var(--color-gray);">
                                            <i class="fas fa-calendar-times" style="font-size: 48px; color: #ddd; margin-bottom: 15px; display: block;"></i>
                                            Записей пока нет
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif ($section == 'settings'): ?>
                <div class="services-container">
                    <h2 style="color: var(--color-primary-dark); margin-bottom: 20px;">
                        <i class="fas fa-cog"></i> Настройки сайта
                    </h2>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings">
                        
                        <!-- Общие настройки -->
                        <div class="service-form" style="margin-bottom: 30px;">
                            <h3 style="color: var(--color-primary); margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--color-gray-light);">
                                <i class="fas fa-clinic-medical"></i> Основная информация
                            </h3>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                <div class="form-group">
                                    <label>Название клиники</label>
                                    <input type="text" name="settings[clinic_name]" class="form-control" 
                                        value="<?php echo htmlspecialchars($settings['clinic_name'] ?? 'Lumiere Clinic'); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Телефон</label>
                                    <input type="text" name="settings[clinic_phone]" class="form-control" 
                                        value="<?php echo htmlspecialchars($settings['clinic_phone'] ?? '+7 (999) 123-45-67'); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Email для связи</label>
                                <input type="email" name="settings[clinic_email]" class="form-control" 
                                    value="<?php echo htmlspecialchars($settings['clinic_email'] ?? 'info@lumiereclinic.ru'); ?>">
                            </div>
                        </div>
                        
                        <!-- Контакты и расписание -->
                        <div class="service-form" style="margin-bottom: 30px;">
                            <h3 style="color: var(--color-primary); margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid var(--color-gray-light);">
                                <i class="fas fa-clock"></i> Расписание и контакты
                            </h3>
                            
                            <div class="form-group">
                                <label>Режим работы</label>
                                <textarea name="settings[work_hours]" class="form-control" rows="2"><?php echo htmlspecialchars($settings['work_hours'] ?? 'Пн-Пт: 9:00-21:00, Сб: 10:00-18:00'); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label>Email для уведомлений</label>
                                <input type="email" name="settings[notification_email]" class="form-control" 
                                    value="<?php echo htmlspecialchars($settings['notification_email'] ?? 'admin@lumiereclinic.ru'); ?>">
                                <small style="color: var(--color-gray);">На этот email будут приходить уведомления о новых записях и отзывах</small>
                            </div>
                        </div>
                        
                        <!-- Кнопка сохранения -->
                        <div style="text-align: center; margin-top: 30px;">
                            <button type="submit" class="action-btn primary" style="padding: 15px 40px; font-size: 16px;">
                                <i class="fas fa-save"></i> Сохранить все настройки
                            </button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <section class="welcome-section">
                    <h2>Добро пожаловать, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Администратор'); ?>!</h2>
                    <p>Здесь вы можете управлять услугами клиники, врачами, отзывами пациентов и записями на приём.</p>
                </section>
                <div class="stats-grid">
                    <div class="stat-card card-services">
                        <i class="fas fa-concierge-bell"></i>
                        <div class="number"><?php echo $stats['services']; ?></div>
                        <div class="label">Активных услуг</div>
                    </div>
                    
                    <div class="stat-card card-doctors">
                        <i class="fas fa-user-md"></i>
                        <div class="number"><?php echo $stats['doctors']; ?></div>
                        <div class="label">Врачей в штате</div>
                    </div>
                    
                    <div class="stat-card card-reviews">
                        <i class="fas fa-star"></i>
                        <div class="number"><?php echo $stats['pending_reviews']; ?></div>
                        <div class="label">Отзывов на модерации</div>
                    </div>
                    
                    <div class="stat-card card-appointments">
                        <i class="fas fa-calendar-check"></i>
                        <div class="number"><?php echo $stats['new_appointments']; ?></div>
                        <div class="label">Новых записей</div>
                    </div>
                </div>
                <div class="recent-section">
                    <div class="recent-card">
                        <h3><i class="fas fa-calendar-day"></i> Последние записи</h3>
                        <?php if (count($recent_appointments) > 0): ?>
                            <ul class="recent-list">
                                <?php foreach ($recent_appointments as $appointment): ?>
                                    <li>
                                        <div class="appointment-info">
                                            <div class="patient"><?php echo htmlspecialchars($appointment['patient_name']); ?></div>
                                            <div class="details">
                                                <?php 
                                                echo htmlspecialchars($appointment['desired_date']) . ' в ' . substr($appointment['desired_time'], 0, 5);
                                                if ($appointment['service_name']): 
                                                    echo ' • ' . htmlspecialchars($appointment['service_name']);
                                                endif;
                                                ?>
                                            </div>
                                        </div>
                                        <span class="appointment-status status-<?php echo $appointment['status']; ?>">
                                            <?php 
                                            $statusLabels = [
                                                'new' => 'Новая',
                                                'confirmed' => 'Подтверждена',
                                                'completed' => 'Завершена',
                                                'cancelled' => 'Отменена'
                                            ];
                                            echo $statusLabels[$appointment['status']] ?? $appointment['status'];
                                            ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="empty-message">Нет новых записей</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="recent-card">
                        <h3><i class="fas fa-comment-medical"></i> Отзывы на модерации</h3>
                        <?php if (count($pending_reviews) > 0): ?>
                            <ul class="recent-list">
                                <?php foreach ($pending_reviews as $review): ?>
                                    <li>
                                        <div class="review-info">
                                            <div class="patient"><?php echo htmlspecialchars($review['patient_name']); ?></div>
                                            <div class="text"><?php echo htmlspecialchars(mb_substr($review['review_text'], 0, 60) . '...'); ?></div>
                                        </div>
                                        <div class="review-rating">
                                            <?php for ($i = 0; $i < $review['rating']; $i++): ?>
                                                ★
                                            <?php endfor; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="empty-message">Нет отзывов на модерации</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="quick-actions">
                    <h3>Быстрые действия</h3>
                    <div class="action-buttons">
                        <a href="index.php?section=services" class="action-btn primary">
                            <i class="fas fa-concierge-bell"></i> Управление услугами
                        </a>
                        <a href="index.php?section=doctors" class="action-btn primary">
                            <i class="fas fa-user-md"></i> Управление врачами
                        </a>
                        <a href="index.php?section=reviews" class="action-btn secondary">
                            <i class="fas fa-star"></i> Управление отзывами
                        </a>
                        <a href="index.php?section=appointments" class="action-btn secondary">
                            <i class="fas fa-calendar-alt"></i> Управление записями
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <div id="reviewModal" class="review-modal" style="display: none;">
        <div class="review-modal-content">
            <h3 style="margin-bottom: 20px; color: var(--color-primary-dark);">
                <i class="fas fa-star"></i> Полный текст отзыва
            </h3>
            <div id="reviewModalContent" style="white-space: pre-wrap; line-height: 1.6; margin-bottom: 25px;"></div>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <button onclick="closeReviewModal()" 
                        style="padding: 10px 20px; background: var(--color-gray-light); color: var(--color-gray); border: none; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-times"></i> Закрыть
                </button>
                <div>
                    <button id="modalApproveBtn" 
                            style="display: none; padding: 10px 20px; background: #4CAF50; color: white; border: none; border-radius: 8px; cursor: pointer; margin-right: 10px; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-check"></i> Одобрить
                    </button>
                    <button id="modalRejectBtn" 
                            style="display: none; padding: 10px 20px; background: #F44336; color: white; border: none; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-times"></i> Отклонить
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div id="appointmentModal" class="review-modal" style="display: none;">
        <div class="review-modal-content" style="max-width: 500px;">
            <h3 style="margin-bottom: 20px; color: var(--color-primary-dark);">
                <i class="fas fa-edit"></i> Изменить запись #<span id="modalAppointmentId"></span>
            </h3>
            
            <form id="appointmentForm" method="POST" action="">
                <input type="hidden" name="action" value="update_appointment_status">
                <input type="hidden" name="id" id="modalAppointmentIdInput">
                
                <!-- Статус -->
                <div class="form-group">
                    <label>Статус записи</label>
                    <select name="status" id="modalStatus" class="form-control" required>
                        <option value="new">Новая</option>
                        <option value="confirmed">Подтверждена</option>
                        <option value="completed">Выполнена</option>
                        <option value="cancelled">Отменена</option>
                    </select>
                </div>
                
                <!-- Фактическая дата и время -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 20px 0;">
                    <div class="form-group">
                        <label>Дата приема</label>
                        <input type="date" name="appointment_date" id="modalAppointmentDate" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Время приема</label>
                        <input type="time" name="appointment_time" id="modalAppointmentTime" class="form-control">
                    </div>
                </div>
                
                <!-- Заметки администратора -->
                <div class="form-group">
                    <label>Заметки администратора</label>
                    <textarea name="admin_notes" id="modalAdminNotes" class="form-control" rows="3" 
                            placeholder="Добавьте заметки о пациенте, особенностях записи..."></textarea>
                </div>
                
                <!-- Кнопки -->
                <div style="display: flex; justify-content: space-between; margin-top: 25px;">
                    <button type="button" onclick="closeAppointmentModal()" 
                            style="padding: 10px 20px; background: var(--color-gray-light); color: var(--color-gray); border: none; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-times"></i> Отмена
                    </button>
                    <button type="submit" 
                            style="padding: 10px 20px; background: var(--color-primary); color: white; border: none; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-save"></i> Сохранить изменения
                    </button>
                </div>
            </form>
        </div>
    </div>
    <script>
        // Подсветка активного меню
        document.querySelectorAll('.sidebar-nav a').forEach(link => {
            if (link.href.includes('section=<?php echo $section; ?>')) {
                link.classList.add('active');
            }
        });

        function filterReviews(status) {
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            event.target.classList.add('active');
            
            document.querySelectorAll('.services-table tbody tr').forEach(row => {
                if (row.cells.length < 6) return;
                
                if (status === 'all') {
                    row.style.display = '';
                } else {
                    const statusCell = row.cells[5];
                    if (!statusCell) return;
                    
                    const statusBadge = statusCell.querySelector('span');
                    if (!statusBadge) return;
                    
                    const statusText = statusBadge.textContent.toLowerCase();

                    let show = false;
                    if (status === 'pending' && statusText.includes('модерации')) show = true;
                    else if (status === 'approved' && statusText.includes('одобрено')) show = true;
                    else if (status === 'rejected' && statusText.includes('отклонено')) show = true;
                    
                    row.style.display = show ? '' : 'none';
                }
            });
            
            const visibleRows = document.querySelectorAll('.services-table tbody tr[style=""]').length;
            const allRows = document.querySelectorAll('.services-table tbody tr').length;
            
            if (status !== 'all' && visibleRows === 0) {
                alert('Нет отзывов с таким статусом');
            }
        }

        let currentReviewId = null;

        function showFullReview(reviewId, reviewText, status) {
            currentReviewId = reviewId;
            document.getElementById('reviewModalContent').textContent = reviewText;
            
            // Показываем/скрываем кнопки действий
            const approveBtn = document.getElementById('modalApproveBtn');
            const rejectBtn = document.getElementById('modalRejectBtn');
            
            if (status === 'pending') {
                approveBtn.style.display = 'inline-block';
                rejectBtn.style.display = 'inline-block';
                
                // Назначаем действия для кнопок
                approveBtn.onclick = function() {
                    const form = document.querySelector(`form input[value="${reviewId}"][name="id"]`).closest('form');
                    form.querySelector('[name="action"]').value = 'approve_review';
                    form.submit();
                };
                rejectBtn.onclick = function() {
                    const form = document.querySelector(`form input[value="${reviewId}"][name="id"]`).closest('form');
                    form.querySelector('[name="action"]').value = 'reject_review';
                    form.submit();
                };
            } else {
                approveBtn.style.display = 'none';
                rejectBtn.style.display = 'none';
            }
            
            document.getElementById('reviewModal').style.display = 'flex';
        }

        function closeReviewModal() {
            document.getElementById('reviewModal').style.display = 'none';
            currentReviewId = null;
        }

        document.getElementById('reviewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReviewModal();
            }
        });

        // ==================== БЫСТРЫЕ ДЕЙСТВИЯ (AJAX) ====================
        // Обработка кликов по кнопкам "Одобрить/Отклонить"
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-approve, .btn-reject');
            if (btn) {
                e.preventDefault();
                
                const form = btn.closest('form');
                const action = form.querySelector('[name="action"]').value;
                const reviewId = form.querySelector('[name="id"]').value;
                const row = form.closest('tr');
                
                fetch('', {
                    method: 'POST',
                    body: new FormData(form)
                })
                .then(response => {
                    if (response.ok) {
                        const statusCell = row.cells[5];
                        
                        if (action === 'approve_review') {
                            statusCell.innerHTML = '<span class="status-badge status-active">Одобрено</span>';
                            row.querySelectorAll('.btn-approve, .btn-reject').forEach(b => b.style.display = 'none');
                        } else if (action === 'reject_review') {
                            statusCell.innerHTML = '<span class="status-badge status-inactive">Отклонено</span>';
                            row.querySelectorAll('.btn-approve, .btn-reject').forEach(b => b.style.display = 'none');
                        }
                        
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    }
                });
            }
        });

        // ==================== ИНИЦИАЛИЗАЦИЯ ====================
        // Устанавливаем первую кнопку активной при загрузке
        document.addEventListener('DOMContentLoaded', function() {
            const firstFilterBtn = document.querySelector('.filter-btn');
            if (firstFilterBtn) {
                firstFilterBtn.classList.add('active');
            }
        });

        // ==================== МОДАЛЬНОЕ ОКНО ЗАПИСЕЙ ====================
        function showAppointmentModal(appointmentId) {
            document.getElementById('modalAppointmentId').textContent = appointmentId;
            document.getElementById('modalAppointmentIdInput').value = appointmentId;
            
            document.getElementById('modalAppointmentDate').value = '';
            document.getElementById('modalAppointmentTime').value = '';
            document.getElementById('modalAdminNotes').value = '';
            document.getElementById('modalStatus').value = 'new';
            
            document.getElementById('appointmentModal').style.display = 'flex';
        }

        function closeAppointmentModal() {
            document.getElementById('appointmentModal').style.display = 'none';
        }

        document.getElementById('appointmentModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAppointmentModal();
            }
        });

        document.getElementById('modalStatus').addEventListener('change', function() {
            if (this.value === 'confirmed') {
                const today = new Date().toISOString().split('T')[0];
                const nextHour = new Date();
                nextHour.setHours(nextHour.getHours() + 1, 0, 0, 0);
                const timeString = nextHour.toTimeString().substring(0, 5);
                
                document.getElementById('modalAppointmentDate').value = today;
                document.getElementById('modalAppointmentTime').value = timeString;
            }
        });

        document.getElementById('appointmentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            fetch('', {
                method: 'POST',
                body: new FormData(this)
            })
            .then(response => {
                if (response.ok) {
                    closeAppointmentModal();
                    location.reload();
                }
            });
        });
    </script>
</body>
</html>