<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$botToken = "8379137624:AAEPebAGoDzIC4rqc3Xj2SZgL1aGRrsnt1U";
$chatId = "2058821705";

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Неправильный метод']);
    exit;
}

$name = trim(htmlspecialchars($_POST['name'] ?? ''));
$phone = trim(htmlspecialchars($_POST['phone'] ?? ''));
$form_type = $_POST['form_type'] ?? 'callback';

if (empty($name) || empty($phone)) {
    echo json_encode(['success' => false, 'error' => 'Заполните все поля']);
    exit;
}

$phone = preg_replace('/[^0-9+]/', '', $phone);
if (!preg_match('/^\+7/', $phone)) {
    $phone = '+7' . preg_replace('/^[78]/', '', $phone);
}

$appointment_id = null;
$db_success = false;

try {
    $stmt = $pdo->prepare("
        INSERT INTO appointments 
        (patient_name, phone, source, status, desired_date, desired_time, created_at) 
        VALUES (?, ?, 'website', 'new', CURDATE(), CURTIME(), NOW())
    ");
    
    $stmt->execute([$name, $phone]);
    
    $appointment_id = $pdo->lastInsertId();
    $db_success = true;
    
} catch (PDOException $e) {
    error_log('Lumiere Clinic DB Error: ' . $e->getMessage());
}

$telegram_sent = false;
$telegram_error = '';

$message = "🌟 *НОВАЯ ЗАЯВКА | LUMIERE CLINIC*\n\n";
$message .= "👤 *Имя клиента:* $name\n";
$message .= "📱 *Телефон:* `$phone`\n";
$message .= "📝 *Тип:* " . ($form_type === 'consultation' ? 'Консультация' : 'Заказ звонка') . "\n";

if ($appointment_id) {
    $message .= "🆔 *ID заявки:* $appointment_id\n";
}

$message .= "⏰ *Время:* " . date('d.m.Y H:i:s') . "\n";
$message .= "🌐 *Источник:* Сайт";

$url = "https://api.telegram.org/bot{$botToken}/sendMessage";
$data = [
    'chat_id' => $chatId,
    'text' => $message,
    'parse_mode' => 'Markdown',
    'disable_web_page_preview' => true
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$telegram_result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $telegram_sent = true;
} else {
    $telegram_error = $telegram_result;
    error_log('Telegram error: ' . $telegram_result);
}

if ($db_success || $telegram_sent) {
    echo json_encode([
        'success' => true,
        'db_saved' => $db_success,
        'telegram_sent' => $telegram_sent,
        'appointment_id' => $appointment_id,
        'message' => '✅ Заявка принята! Мы свяжемся с вами в ближайшее время.'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => '❌ Ошибка отправки. Пожалуйста, позвоните нам напрямую.',
        'db_error' => isset($e) ? $e->getMessage() : 'Unknown',
        'telegram_error' => $telegram_error
    ]);
}
?>