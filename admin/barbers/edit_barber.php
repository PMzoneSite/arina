<?php
session_start();
// подключаем к бд
require_once __DIR__ . '/../../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_barber'])) 
{
    $id = (int)$_POST['barber_id'];
    $full_name = trim($_POST['full_name']);
    $level_id = (int)$_POST['level_id'];
    $description = trim($_POST['description']);
    $is_active = (int)(isset($_POST['is_active']) ? 1 : 0);

    $upload_dir = '../uploads/barbers';
    // Получаем старое фото барбера
    $old_photo = null;
    $stmt = $conn->prepare("SELECT photo FROM barbers WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $old_photo = $row['photo'];
    }
    $stmt->close();
    // загрузка нового фото
    $photo_path = $old_photo;
    if(isset($_FILES['photo_file']) && $_FILES['photo_file']['error'] == UPLOAD_ERR_OK) {
        $file_name = time() . '_' . basename($_FILES['photo_file']['name']);
        $file_path = $upload_dir . $file_name;
    }
    // ПРоверка типа файла
    $allowed_types = ['image/jpg', 'image/jpeg', 'image/png', 'image/gif'];
    if(in_array($_FILES['photo_file']['type'], $allowed_types)) {
        if(move_uploaded_file($_FILES['photo_file']['tmp_name'], $file_path)) {
            $photo_path = $file_path;
        }
        // Удаляем старое фото
        if ($old_photo && file_exists(__DIR__ . '/../../' . $old_photo)) {
            unlink(__DIR__ . '/../../' . $old_photo);
        }
    }

    // Обновление в БД
    $stmt = $conn->prepare("UPDATE barbers SET full_name=?, level_id=?, description=?, photo=?, is_active=? WHERE id=?");
    $stmt->bind_param('sssssi', $full_name, $level_id, $description, $photo_path, $is_active, $id);
    
    if ($stmt->execute()) {
        $stmt->close();
        $_SESSION['barber_edit_success'] = true;
        header("Location: ../views/barbers.php?edit_success=1&barber_id=" . $id);
        exit();
} else {
        $error_message = "Ошибка выполнения запроса: " . mysqli_stmt_error($stmt);
        $stmt->close();
    }

}