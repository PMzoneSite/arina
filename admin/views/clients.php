<?php
session_start();
require_once __DIR__ . '/../../includes/config.php';
// делаем массив из клиентов
$clients = [];
$sql = "SELECT * FROM clients ORDER BY name";
$result = mysqli_query($conn, $sql);
while($row = mysqli_fetch_assoc($result)) {
    $clients[] = $row;
}



?>

<!DOCTYPE html>
<html lang="ru" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SHARP • Записи</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel = "stylesheet" href="../css/style.css">
</head>
<body>
    <!-- Навигация -->
    <?php require '../components/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Сайдбар -->
             <?php require '../components/sidebar.php'?>
            <!-- Основной контент -->
            <main class="col-lg-10 col-md-9 content-area">
                <!-- Заголовок и фильтры -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h1 class="h3 mb-2 text-gradient">
                                    <i class="bi bi-people text-success me-2"></i>
                                    Управление клиентами
                                </h1>
                                <p class="text-muted mb-0">База постоянных клиентов и история посещений</p>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Статистика клиентов -->
                <div class="row g-4 mb-5">
                    <div class="col-md-12">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-success bg-opacity-10 text-success mx-auto mb-3">
                                <i class="bi bi-people fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= count($clients) ?></div>
                            <div class="text-white-50">Всего клиентов</div>
                        </div>
                    </div>  
                </div>

                <!-- Таблица клиентов -->
                <div class="table-sharp">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Клиент</th>
                                    <th>Телефон</th>
                                    <th>Зарегистрирован</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                               <?php foreach($clients as $client): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center mb-1">
                                            <div>
                                                <div class="fw-bold"><?=$client['name']?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?=$client['phone']?></div>
                                    </td>
                                    <td><small class="text-white-50"><?=$client['created_at']?></small></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#editClientModal">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Модальное окно добавления клиента -->
    <div class="modal fade" id="addClientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: var(--sharp-gray); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px;">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-white">
                        <i class="bi bi-plus-circle text-success me-2"></i>
                        Новый клиент
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Имя *</label>
                                <input type="text" class="form-control" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Телефон *</label>
                                <input type="tel" class="form-control" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" required placeholder="+7 (999) 123-45-67">
                            </div>
                            <div class="col-12">
                                <label class="form-label text-white fw-semibold">Примечания</label>
                                <textarea class="form-control" rows="3" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;"></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="vipClient">
                                    <label class="form-check-label text-white" for="vipClient">
                                        VIP клиент (скидки, приоритет)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-success">Добавить клиента</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
