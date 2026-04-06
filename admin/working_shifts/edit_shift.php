<?php 
session_start();
require_once __DIR__ . '/../../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $barber_name = trim($_POST['barber']);
    $work_date = $_POST['date'];
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $is_dayoff = isset($_POST['is_dayoff']);
    $shift_id = (int)($_POST['shift_id'] ?? 0); // ID смены для редактирования

    // Валидация
    if ($barber_name === 'Выберите барбера') {
        $_SESSION['error'] = 'Выберите барбера';
        header('Location: ../views/schedule.php');
        exit;
    }

    if (!$is_dayoff && (empty($start_time) || empty($end_time))) {
        $_SESSION['error'] = 'Укажите время смены';
        header('Location: ../views/schedule.php');
        exit;
    }

    if (!$is_dayoff && strtotime($end_time) <= strtotime($start_time)) {
        $_SESSION['error'] = 'Конец смены должен быть позже начала';
        header('Location: ../views/schedule.php');
        exit;
    }

    // Получаем ID барбера
    $stmt = $conn->prepare("SELECT id FROM barbers WHERE full_name = ?");
    $stmt->bind_param("s", $barber_name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        $_SESSION['error'] = 'Барбер не найден';
        exit;
    }
    
    $barber = $result->fetch_assoc();
    $barber_id = $barber['id'];
    $stmt->close();

    if ($shift_id > 0) {
        // РЕДАКТИРОВАНИЕ существующей смены
        $stmt_check = $conn->prepare("
            SELECT id FROM barber_working_shifts 
            WHERE id = ? AND barber_id = ?
        ");
        $stmt_check->bind_param("ii", $shift_id, $barber_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows == 0) {
            $_SESSION['error'] = 'Смена не найдена';
            $stmt_check->close();
            header('Location: ../views/schedule.php');
            exit;
        }
        $stmt_check->close();

        // UPDATE смена
        if ($is_dayoff) {
            $stmt = $conn->prepare("
                UPDATE barber_working_shifts 
                SET start_time = NULL, end_time = NULL, is_day_off = 1 
                WHERE id = ?
            ");
            $stmt->bind_param("i", $shift_id);
        } else {
            $stmt = $conn->prepare("
                UPDATE barber_working_shifts 
                SET barber_id = ?, work_date = ?, start_time = ?, end_time = ?, is_day_off = 0 
                WHERE id = ?
            ");
            $stmt->bind_param("isssi", $barber_id, $work_date, $start_time, $end_time, $shift_id);
        }
    } else {
        // НОВАЯ смена (INSERT)
        $stmt_check = $conn->prepare("
            SELECT id FROM barber_working_shifts 
            WHERE barber_id = ? AND work_date = ?
        ");
        $stmt_check->bind_param("is", $barber_id, $work_date);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows > 0) {
            $_SESSION['error'] = 'Смена уже существует';
            $stmt_check->close();
            header('Location: ../views/schedule.php');
            exit;
        }
        $stmt_check->close();

        if ($is_dayoff) {
            $stmt = $conn->prepare("
                INSERT INTO barber_working_shifts (barber_id, work_date, is_day_off, created_at) 
                VALUES (?, ?, 1, NOW())
            ");
            $stmt->bind_param("is", $barber_id, $work_date);
        } else {
            $stmt = $conn->prepare("
                INSERT INTO barber_working_shifts (barber_id, work_date, start_time, end_time, is_day_off, created_at) 
                VALUES (?, ?, ?, ?, 0, NOW())
            ");
            $stmt->bind_param("isss", $barber_id, $work_date, $start_time, $end_time);
        }
    }

    // Выполняем запрос
    if ($stmt->execute()) {
        $action = $shift_id > 0 ? 'обновлена' : 'добавлена';
        $_SESSION['success'] = " Смена успешно $action!";
    } else {
        $_SESSION['error'] = 'Ошибка: ' . $stmt->error;
    }

    $stmt->close();
    header('Location: ../views/schedule.php');
    exit;
}
?>
