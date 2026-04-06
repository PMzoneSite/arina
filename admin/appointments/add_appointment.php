<?php
session_start();
require_once __DIR__ . '/../../includes/config.php';

// Функция для конвертации времени в минуты (для проверки графика работы)
function timeToMinutes($time)
{
    $parts = explode(':', $time);
    return (int)$parts[0] * 60 + (int)$parts[1];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Получение данных с валидацией
    $client_name = trim($_POST['client_name'] ?? '');
    $client_phone = preg_replace('/\D/', '', $_POST['client_phone'] ?? ''); // Оставляем только цифры
    $appointment_date_raw = trim($_POST['appointment_date'] ?? '');
    $appointment_time_raw = trim($_POST['appointment_time'] ?? '');
    $service_id = (int)($_POST['service_id'] ?? 0);
    $barber_id = !empty($_POST['barber_id']) ? (int)$_POST['barber_id'] : 0;
    $status_id = (int)($_POST['status_id'] ?? 0);
    $final_price = (int)($_POST['final_price'] ?? 0);

    // ВАЛИДАЦИЯ ДАТЫ/ВРЕМЕНИ
    if (empty($appointment_date_raw) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointment_date_raw)) {
        $_SESSION['error'] = 'Дата обязательна (YYYY-MM-DD)';
        header('Location: ../views/appointments.php');
        exit;
    }

    if (empty($appointment_time_raw) || !preg_match('/^\d{2}:\d{2}$/', $appointment_time_raw)) {
        $_SESSION['error'] = 'Время обязательно (HH:MM)';
        header('Location: ../views/appointments.php');
        exit;
    }

    // Формирование корректного DATETIME для MySQL
    $appointment_datetime = $appointment_date_raw . ' ' . $appointment_time_raw . ':00';

    // Проверка всех остальных обязательных полей
    if (empty($client_name) || strlen($client_phone) < 10 || $service_id <= 0 || $status_id <= 0 || $final_price <= 0) {
        $_SESSION['error'] = 'Заполните все обязательные поля';
        header('Location: ../views/appointments.php');
        exit;
    }

    // ========== КЛИЕНТ ==========
    // Проверяем, существует ли клиент с таким телефоном
    $stmt = $conn->prepare("SELECT id FROM clients WHERE phone = ?");
    $stmt->bind_param("s", $client_phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        // Создаем нового клиента
        $insert_client = $conn->prepare("INSERT INTO clients (name, phone) VALUES (?, ?)");
        $insert_client->bind_param("ss", $client_name, $client_phone);
        $insert_client->execute();
        $client_id = $conn->insert_id;
        $insert_client->close();
    } else {
        // Клиент уже существует, обновляем его имя
        $client_row = $result->fetch_assoc();
        $client_id = $client_row['id'];
        $update_client = $conn->prepare("UPDATE clients SET name = ? WHERE id = ?");
        $update_client->bind_param("si", $client_name, $client_id);
        $update_client->execute();
        $update_client->close();
    }
    $stmt->close();

    // ========== ПРОВЕРКА БАРБЕРА ==========
    if ($barber_id > 0) {
        // Проверяем, работает ли барбер в выбранную дату
        $stmt_shift = $conn->prepare("SELECT start_time, end_time FROM barber_working_shifts WHERE barber_id = ? AND work_date = ? AND is_day_off = 0");
        $stmt_shift->bind_param("is", $barber_id, $appointment_date_raw);
        $stmt_shift->execute();
        $shift_result = $stmt_shift->get_result();

        if ($shift_result->num_rows == 0) {
            $_SESSION['error'] = "Барбер не работает $appointment_date_raw";
            $stmt_shift->close();
            header('Location: ../views/appointments.php');
            exit;
        }

        $shift = $shift_result->fetch_assoc();
        $stmt_shift->close();

        // Проверка времени смены (чтобы запись не выходила за рамки рабочего дня барбера)
        $start_minutes = timeToMinutes($shift['start_time']);   // Начало смены в минутах
        $end_minutes = timeToMinutes($shift['end_time']);       // Конец смены в минутах
        $request_minutes = timeToMinutes($appointment_time_raw); // Время записи в минутах

        // Получаем длительность услуги
        $stmt_service = $conn->prepare("SELECT duration_minutes FROM services WHERE id = ?");
        $stmt_service->bind_param("i", $service_id);
        $stmt_service->execute();
        $service_result = $stmt_service->get_result();
        $duration = $service_result->num_rows > 0 ? $service_result->fetch_assoc()['duration_minutes'] : 60; // По умолчанию 60 минут
        $stmt_service->close();

        // Проверяем, что запись начинается не раньше начала смены и заканчивается не позже конца смены
        if ($request_minutes < $start_minutes || ($request_minutes + $duration) > $end_minutes) {
            $_SESSION['error'] = "⏰ Время за сменой ({$shift['start_time']}-{$shift['end_time']})";
            header('Location: ../views/appointments.php');
            exit;
        }
    }

    // ========== INSERT ЗАПИСИ ==========
    // Важно: типы параметров для bind_param:
    // i - integer, s - string, d - double, b - blob

    if ($barber_id > 0) {
        // Типы: i, i, i, i, s, i (клиент_id, услуга_id, барбер_id, статус_id, дата_время, цена)
        $stmt = $conn->prepare("
            INSERT INTO appointments 
            (client_id, service_id, barber_id, status_id, appointment_datetime, final_price) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iiiisi", $client_id, $service_id, $barber_id, $status_id, $appointment_datetime, $final_price);
    } else {
        // Типы: i, i, i, s, i (клиент_id, услуга_id, статус_id, дата_время, цена) - без барбера
        $stmt = $conn->prepare("
            INSERT INTO appointments 
            (client_id, service_id, status_id, appointment_datetime, final_price) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iiisi", $client_id, $service_id, $status_id, $appointment_datetime, $final_price);
    }

    if ($stmt->execute()) {
        // Успех: запись создана
        $_SESSION['success'] = 'Запись создана! ID: ' . $conn->insert_id;
    } else {
        // Ошибка при выполнении запроса
        $_SESSION['error'] = 'Ошибка БД: ' . $stmt->error;
        error_log("Appointment error: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

    // Перенаправляем обратно на страницу записей
    header('Location: ../views/appointments.php');
    exit;
}
