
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
    <?php require '../components/header.php'?>

    <div class="container-fluid">
        <div class="row">
            <!-- Сайдбар -->
            <?php require '../components/sidebar.php'?>

            <!-- Основной контент -->
            <main class="col-lg-10 col-md-9 content-area fade-in">
                <!-- Быстрые действия -->
                 <div class="row g-3">
                    <div class="col-lg-12" style="background: url('../../assets/images/conf.jpg') center; background-size: cover; width: 100%; height: 400px; border-radius: 15px;">
                         <!-- <img src="../../assets/images/conf.jpg" style="width: 100%; height: 80%;"> -->
                    </div>
                    <!-- <div class="col-lg-4">
                         <img src="../../assets/images/.png" style="width: 100%;">
                    </div>
                    <div class="col-lg-4">
                         <img src="../../assets/images/barb.jpg" style="width: 100%;">
                    </div> -->
                <div class="row g-3">
                    <div class="col-lg-4">
                        <a href="appointments.php?action=create" class="btn btn-success w-100 py-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-plus-circle fs-4 me-3"></i>
                            <div class="text-start">
                                <div class="fw-semibold">Новая запись</div>
                                <small class="opacity-75">Добавить клиента</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-4">
                        <a href="barbers.php" class="btn btn-outline-success w-100 py-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-person-plus fs-4 me-3"></i>
                            <div class="text-start">
                                <div class="fw-semibold">Управление барберами</div>
                                <small class="opacity-75">Редактировать команду</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-4">
                        <a href="schedule.php" class="btn btn-outline-light w-100 py-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-calendar-week fs-4 me-3"></i>
                            <div class="text-start">
                                <div class="fw-semibold">График работы</div>
                                <small class="opacity-75">Настроить расписание</small>
                            </div>
                        </a>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>