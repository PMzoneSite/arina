<?php
session_start();
require_once __DIR__ . '/../../includes/config.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $shift_id = (int)($_POST['shift_id'] ?? 0);
    // валидность ID
    if($shift_id < 0) {
        $_SESSION['error'] = 'ID должна быть положительным числом';
        header('Location: ../views/schedule.php');
        exit;
    }
    $stmt = $conn->prepare("SELECT work_date FROM barber_working_shifts WHERE id = ?");
    $stmt->bind_param("i", $shift_id);
    $stmt->execute();
    $result = $stmt->get_result();
    // проверяем на существование
    if($result->num_rows == 0) {
        $_SESSION['error'] = 'Смена не найдена, возможно она была удалена';
        $stmt->close();
        // header('Location: ../views/schedule.php');
        exit;
    }
    // массив из смен
    $shift = $result->fetch_assoc();
    $stmt->close();
    // Запрос на удаление
    $stmt = $conn->prepare("DELETE FROM barber_working_shifts WHERE id = ?");
    $stmt->bind_param("s", $shift_id);
    if($stmt->execute()) {
        $stmt->close();
        $_SESSION['success'] = 'Смена ' . $shift['work_date'] . ' успушно удалена';
        header('Location: ../views/schedule.php');
    }
    header("Location: ../views/schedule.php");
    exit;
}















?>