<?php
session_start();
require_once __DIR__ . '/includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $client_name = trim($_POST['client_name'] ?? '');
    $phone = preg_replace('/\D/', '', $_POST['phone'] ?? '');
    $service_id = (int)($_POST['service_id'] ?? 0);
    $barber_id = (int)($_POST['barber_id'] ?? 0);
    $booking_date = $_POST['booking_date'] ?? '';
    $booking_time = $_POST['booking_time'] ?? '';
    $final_price = (int)($_POST['final_price'] ?? 0);
    
    // Валидация обязательных полей
    if (empty($client_name) || empty($phone) || $service_id <= 0 || empty($booking_date) || empty($booking_time)) {
        $_SESSION['error'] = 'Пожалуйста, заполните все обязательные поля';
        header('Location: index.php#booking');
        exit;
    }
    
    // Проверяем, что дата не в прошлом
    $selected_date = strtotime($booking_date);
    $today = strtotime(date('Y-m-d'));
    if ($selected_date < $today) {
        $_SESSION['error'] = 'Нельзя выбрать прошедшую дату';
        header('Location: index.php#booking');
        exit;
    }
    
    // Формируем дату и время
    $datetime = $booking_date . ' ' . $booking_time . ':00';
    
    // 1. Проверяем, есть ли уже клиент с таким телефоном
    $stmt = $conn->prepare("SELECT id FROM clients WHERE phone = ?");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Клиент уже существует
        $client_row = $result->fetch_assoc();
        $client_id = $client_row['id'];
        
        // Обновляем имя клиента (на случай, если изменилось)
        $stmt = $conn->prepare("UPDATE clients SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $client_name, $client_id);
        $stmt->execute();
        $stmt->close();
    } else {
        // Создаем нового клиента
        $stmt = $conn->prepare("INSERT INTO clients (name, phone) VALUES (?, ?)");
        $stmt->bind_param("ss", $client_name, $phone);
        
        if ($stmt->execute()) {
            $client_id = $conn->insert_id;
        } else {
            $_SESSION['error'] = 'Ошибка при сохранении клиента: ' . $stmt->error;
            $stmt->close();
            header('Location: index.php#booking');
            exit;
        }
        $stmt->close();
    }
    
    // 2. Проверяем, что время не занято
    if ($barber_id > 0) {
        $stmt = $conn->prepare("SELECT id FROM appointments WHERE barber_id = ? AND appointment_datetime = ? AND status_id != 4");
        $stmt->bind_param("is", $barber_id, $datetime);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['error'] = 'Это время уже занято. Пожалуйста, выберите другое время';
            $stmt->close();
            header('Location: index.php#booking');
            exit;
        }
        $stmt->close();
    }
    
    // 3. Создаем запись
    if ($barber_id > 0) {
        // С выбранным барбером
        $stmt = $conn->prepare("
            INSERT INTO appointments (client_id, service_id, barber_id, status_id, appointment_datetime, final_price) 
            VALUES (?, ?, ?, 1, ?, ?)
        ");
        $stmt->bind_param("iiisd", $client_id, $service_id, $barber_id, $datetime, $final_price);
    } else {
        // Без выбора барбера
        $stmt = $conn->prepare("
            INSERT INTO appointments (client_id, service_id, status_id, appointment_datetime, final_price) 
            VALUES (?, ?, 1, ?, ?)
        ");
        $stmt->bind_param("iisd", $client_id, $service_id, $datetime, $final_price);
    }
    
    if ($stmt->execute()) {
        $appointment_id = $conn->insert_id;
        
        // Получаем информацию о записи для сообщения
        $stmt_info = $conn->prepare("
            SELECT 
                c.name as client_name,
                c.phone,
                s.name as service_name,
                b.full_name as barber_name,
                a.appointment_datetime,
                a.final_price
            FROM appointments a
            JOIN clients c ON a.client_id = c.id
            JOIN services s ON a.service_id = s.id
            LEFT JOIN barbers b ON a.barber_id = b.id
            WHERE a.id = ?
        ");
        $stmt_info->bind_param("i", $appointment_id);
        $stmt_info->execute();
        $appointment_info = $stmt_info->get_result()->fetch_assoc();
        $stmt_info->close();
        
        $_SESSION['success'] = 'Запись успешно создана!<br>' .
                               'Имя: ' . htmlspecialchars($appointment_info['client_name']) . '<br>' .
                               'Телефон: ' . $appointment_info['phone'] . '<br>' .
                               'Услуга: ' . htmlspecialchars($appointment_info['service_name']) . '<br>' .
                               'Барбер: ' . ($appointment_info['barber_name'] ? htmlspecialchars($appointment_info['barber_name']) : 'Любой доступный') . '<br>' .
                               'Дата и время: ' . date('d.m.Y H:i', strtotime($appointment_info['appointment_datetime'])) . '<br>' .
                               'Цена: ' . number_format($appointment_info['final_price'], 0, ',', ' ') . ' руб.';
    } else {
        $_SESSION['error'] = 'Ошибка при создании записи: ' . $stmt->error;
    }
    $stmt->close();
}

header('Location: index.php#booking');
exit;
?>