<?php
session_start();
// подключаем к бд
require_once __DIR__ . '/../../includes/config.php';

$upload_dir = '../uploads/barbers/';
// Если нет такой папки, то создаем
if(!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}
// обработка формы добавления

if($_SERVER['REQUEST_METHOD'] == 'POST') 
{
    $full_name = $_POST['full_name'];
    $level_id = (int)$_POST['level_id'];
    $description = $_POST['description'];
    $is_active =  (int)(isset($_POST['is_active']) ? 1 : 0);
    // загрузка фото барбера
    $photo_path = NULL;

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
    }
    // Подготовка prepared statement
    // вставка в бд
    $stmt = $conn->prepare("INSERT INTO barbers (full_name, level_id, description, photo, is_active) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('ssssi', $full_name, $level_id, $description, $photo_path, $is_active);
    if($stmt->execute()) {
        $barber_id = mysqli_insert_id($conn);
        $stmt->close();
        $_SESSION['barber_add_success'] = true;
        header("Location: ../views/barbers.php?success=1&barber_id=" . $barber_id);
       exit();
    } else {
            $error_message = "Ошибка выполнения запроса: " . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
    }
}
?>
