<?php
session_start();
require_once __DIR__ . '/../../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $base_price = (float)($_POST['base_price'] ?? 0);
    $duration_minutes = (int)($_POST['duration_minutes'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $barber_level_id = (int)($_POST['barber_level_id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0); 

    // Получаем множитель ПО ID уровня
    $stmt = $conn->prepare("SELECT price_multiplier FROM barber_levels WHERE id = ?");
    $stmt->bind_param("i", $barber_level_id);
    $stmt->execute();
    $level = $stmt->get_result()->fetch_assoc();
    $multiplier = $level['price_multiplier'] ?? 1.0;

    $final_price = round($base_price * $multiplier);

    if (empty($name) || $base_price <= 0 || $barber_level_id <= 0 || $category_id <= 0) {
        $_SESSION['error'] = "Заполните все обязательные поля!";
    } else {
        // Добавили category_id в INSERT
        $stmt = $conn->prepare("
            INSERT INTO services 
            (name, description, base_price, final_price, duration_minutes, is_active, barber_level_id, category_id, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("ssdiiiis", $name, $description, $base_price, $final_price, $duration_minutes, $is_active, $barber_level_id, $category_id);

        if ($stmt->execute()) {
            $_SESSION['service_add_success'] = " Услуга '$name' создана! Финальная цена: " . number_format($final_price, 0, ',', ' ') . "₽";
        } else {
            $_SESSION['error'] = "Ошибка БД: " . $stmt->error;
        }
        $stmt->close();
    }

    header("Location: ../views/services.php" . ($_GET['cat'] ?? '' ? '?cat=' . $_GET['cat'] : ''));
    exit();
}
?>
