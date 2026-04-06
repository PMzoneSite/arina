<?php
session_start();
require_once __DIR__ . '/../../includes/config.php';

$error = ''; // Инициализируем переменную для ошибок

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Базовая валидация
    if (empty($username) || empty($password)) {
        $error = 'Пожалуйста, заполните все поля.';
    } else {
        $stmt = $conn->prepare("SELECT id, password_hash FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_id'] = $admin['id'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Неверный логин или пароль.';
        }
    }
}
?>

  <!DOCTYPE html>
<html lang="ru" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SHARP • Записи</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- <link rel="stylesheet" href="./css/style.css"> -->
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background:linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)),
                url('../../assets/images/inst.jpg') no-repeat center center fixed;
            background-size: cover;
            /* background-color: #ffffff; */
        }
        
        .login-form {
            width: 100%;
            max-width: 380px;
            padding: 2rem 1.5rem !important;
            border: 1px solid #444;
            backdrop-filter: blur(14px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
        }
        
        .form-control {
            padding: 0.5rem 0.75rem;
            font-size: 0.9rem;
            background-color: #000000;
        }
        
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        
        h4 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1.5rem !important;
        }
        
        .btn {
            padding: 0.5rem;
            font-weight: 500;
        }
        
        .alert {
            font-size: 0.85rem;
            padding: 0.5rem 0.75rem;
            margin-bottom: 1rem;
            background: #7a0707;
            color: #fff;
        }
        @media (max-width: 576px) {
            .login-form {
                max-width: 320px;
                padding: 1.5rem 1.25rem !important;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <form method="post" class="rounded login-form mx-auto">
            <h4 class="text-light text-center">SHARP <span class="admin_span">Admin</span></h4>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger text-center mb-3"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <input name="username" class="form-control mb-3" placeholder="Логин" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
            <input type="password" name="password" class="form-control mb-4" placeholder="Пароль" required>

            <button class="btn btn-success w-100">Войти</button>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>