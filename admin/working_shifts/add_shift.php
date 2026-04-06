<?php
session_start();
require_once __DIR__ . '/../../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $barber_name = trim($_POST['barber']);
    $work_date = $_POST['date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $is_dayoff = isset($_POST['is_dayoff']);

    if (!strtotime($work_date)) {
        $_SESSION['error'] = 'Неверный формат даты';
        header('Location: ../views/schedule.php');
        exit;
    }

    if ($barber_name === 'Выберите барбера') {
        $_SESSION['error'] = 'Пожалуйста, выберите барбера';
        header('Location: ../views/schedule.php');
        exit;
    }

    if (!$is_dayoff) {
        if (empty($start_time) && empty($end_time)) {
            $_SESSION['error'] = 'Пожалуйста, введите дату начала и окончания смены';
            header('Location: ../views/schedule.php');
            exit;
        }
    }
    // Проверка, что время окончания позже времени начала
    if (strtotime($end_time) <= strtotime($start_time)) {
        $_SESSION['error'] = 'Время окончания смены должно быть позже времени начала';
        header('Location: ../views/schedule.php');
        exit;
    }

    // ========== ПОЛУЧЕНИЕ ID БАРБЕРА ==========
    $stmt = $conn->prepare("SELECT id FROM barbers WHERE full_name = ?");
    $stmt->bind_param("s", $barber_name);
    $stmt->execute();
    $result = $stmt->get_result();
    // Проверяем найден ли барбер
    if ($result->num_rows == 0) {
        $_SESSION['error'] = 'Барбер не найден в системе';
        $stmt->close();
        header('Location: ../views/schedule.php');
    }

    // Получаем ID барбера
    $barber = $result->fetch_assoc();
    $barber_id = $barber['id'];
    $stmt->close();

    // Проверяем дубликат смены
    $stmt_check = $conn->prepare("SELECT id FROM barber_working_shifts WHERE barber_id = ? AND work_date = ?");
    $stmt_check->bind_param("is", $barber_id, $work_date);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        $_SESSION['error'] = 'У этого барбера уже есть смена на указанную дату';
        $stmt_check->close();
        header('Location: ../views/schedule.php');
        exit;
    }
    $stmt_check->close();

    // INSERT 
    if ($is_dayoff) {
        // Выходной день
        $stmt = $conn->prepare("
        INSERT INTO barber_working_shifts 
        (barber_id, work_date, start_time, end_time, is_day_off) 
        VALUES (?, ?, NULL, NULL, 1)
    ");
        $stmt->bind_param("is", $barber_id, $work_date);
    } else {
        // Рабочая смена
        $stmt = $conn->prepare("
        INSERT INTO barber_working_shifts 
        (barber_id, work_date, start_time, end_time, is_day_off) 
        VALUES (?, ?, ?, ?, 0)
    ");
        $stmt->bind_param("isss", $barber_id, $work_date, $start_time, $end_time);
    }

    if ($stmt->execute()) {
        $_SESSION['success'] = 'Смена успешно добавлена';
    } else {
        $_SESSION['error'] = 'Ошибка: ' . $stmt->error;
    }

    // Закрываем соединения
    $stmt->close();
    $conn->close();

    // Перенаправляем обратно на страницу смен
    header('Location: ../views/schedule.php');
    exit;
}
