<?php
session_start();
require_once __DIR__ . '/../../includes/config.php';
// Загрузка уровней барберов
$barber_levels = [];
$sql_levels = "SELECT id, name FROM barber_levels ORDER BY price_multiplier DESC";
$result_levels = mysqli_query($conn, $sql_levels);
while ($row = mysqli_fetch_assoc($result_levels)) {
    $barber_levels[] = $row;
}
// 
// Получаем всех барберов из БД
$barbers = [];
$sql_barbers = "SELECT b.*, bl.name as level_name 
                FROM barbers b 
                JOIN barber_levels bl ON b.level_id = bl.id 
                ORDER BY b.id DESC";
$result_barbers = mysqli_query($conn, $sql_barbers);
while ($row = mysqli_fetch_assoc($result_barbers)) {
    $barbers[] = $row;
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
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>
    <!-- Навигация -->
    <?php require '../components/header.php' ?>
    <?php
    // показ уведомлений
    if (isset($_SESSION['barber_edit_success'])) {
        echo '<div class="alert alert-success alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999;" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                Данные барбера обновлены!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
        unset($_SESSION['barber_edit_success']);
    }

    if (isset($_SESSION['barber_add_success'])) {
        echo '<div class="alert alert-success alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999;" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                Барбер успешно добавлен!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
        unset($_SESSION['barber_add_success']);
    } ?>
    <div class="container-fluid">
        <div class="row">
            <!-- Сайдбар -->
            <?php require '../components/sidebar.php' ?>

            <!-- Основной контент -->
            <main class="col-lg-10 col-md-9 content-area">
                <!-- Заголовок и кнопка добавления -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-2 text-gradient">
                            <i class="bi bi-person-badge text-success me-2"></i>
                            Барберы
                        </h1>
                        <p class="text-muted mb-0">Управление мастерами барбершопа</p>
                    </div>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addBarberModal">
                        <i class="bi bi-plus-circle me-2"></i>Добавить барбера
                    </button>
                </div>
                <?php
                //  активные барберы
                $active_barbers = array_filter($barbers, fn($b) => $b['is_active'] == 1);
                //  не активные барберы
                $not_active_barbers = array_filter($barbers, fn($b) => $b['is_active'] == 0);
                // top барберы
                $top_barbers = array_filter($barbers, fn($b) => in_array($b['level_name'], ['ТОП Барбер', 'Бренд Барбер']));
                ?>
                <!-- Статистика барберов -->
                <div class="row g-4 mb-5">
                    <div class="col-md-3">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-success bg-opacity-10 text-success mx-auto mb-3">
                                <i class="bi bi-people fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= count($barbers) ?></div>
                            <div class="text-white-50">Всего барберов</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-success bg-opacity-25 text-white mx-auto mb-3">
                                <i class="bi bi-check-circle fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"> <?= count($active_barbers) ?></div>
                            <div class="text-white-50">Активных</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-secondary bg-opacity-25 text-white mx-auto mb-3">
                                <i class="bi bi-x-circle fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= count($not_active_barbers) ?></div>
                            <div class="text-white-50">Неактивных</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-warning bg-opacity-10 text-warning mx-auto mb-3">
                                <i class="bi bi-star fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= count($top_barbers) ?></div>
                            <div class="text-white-50">ТОП барберов</div>
                        </div>
                    </div>
                </div>

                <!-- Фильтр по активности
                <div class="filter-card mb-4">
                    <form class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Фильтр по статусу</label>
                            <select class="form-select form-control-sharp">
                                <option>Все барберы</option>
                                <option>Активные</option>
                                <option>Неактивные</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Уровень</label>
                            <select class="form-select form-control-sharp">
                                <option>Все уровни</option>
                                <option>Барбер</option>
                                <option>ТОП Барбер</option>
                                <option>Бренд Барбер</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted">Поиск по имени</label>
                            <input type="text" class="form-control form-control-sharp" placeholder="Александр, Михаил...">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-funnel me-2"></i>Применить
                            </button>
                        </div>
                    </form>
                </div> -->

                <!-- Таблица барберов -->
                <div class="table-container">
                    <div class="table-responsive">
                        <table class="table table-sharp mb-0">
                            <thead>
                                <tr>
                                    <th>Барбер</th>
                                    <th>Уровень</th>
                                    <th>Описание</th>
                                    <th>Статус</th>
                                    <th>Дата добавления</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Барбер 1 -->
                                <!-- В цикле для каждого барбера из $barbers -->
                                <?php foreach ($barbers as $barber): ?>
                                    <tr>

                                        <td>
                                            <div class="d-flex align-items-center mb-1">
                                                <?php if ($barber['photo']): ?>
                                                    <img src="<?= htmlspecialchars($barber['photo']) ?>" class="barber-avatar-img rounded-circle me-2" width="52" height="48" alt="<?= htmlspecialchars($barber['full_name']) ?>">
                                                <?php else: ?>
                                                    <div class="barber-avatar bg-success text-white"><?= strtoupper(substr($barber['full_name'], 0, 1)) ?></div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="fw-bold"><?= htmlspecialchars($barber['full_name']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge-level badge-top px-3 py-2">
                                                <i class="bi bi-trophy me-1"></i><?= htmlspecialchars($barber['level_name']) ?>
                                            </span>
                                        </td>
                                        <td class="text-white-50"><?= htmlspecialchars($barber['description']) ?></td>
                                        <td>
                                            <?php if ($barber['is_active']): ?>
                                                <span class="badge-level badge-active px-3 py-2">
                                                    <i class="bi bi-check-circle me-1"></i>Активен
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-level badge-inactive px-3 py-2">
                                                    <i class="bi bi-x-circle me-1"></i>Неактивен
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small class="text-white-50"><?= date('d.m.Y', strtotime($barber['created_at'])) ?></small></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <!-- КНОПКА РЕДАКТИРОВАНИЯ с data-атрибутами -->
                                                <button class="btn btn-sm btn-outline-success edit-barber-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editBarberModal"
                                                    data-id="<?= $barber['id'] ?>"
                                                    data-full_name="<?= htmlspecialchars($barber['full_name']) ?>"
                                                    data-level_id="<?= $barber['level_id'] ?>"
                                                    data-description="<?= htmlspecialchars($barber['description']) ?>"
                                                    data-is_active="<?= $barber['is_active'] ?>"
                                                    data-photo="<?= htmlspecialchars($barber['photo']) ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <!-- В цикле foreach($barbers as $barber) -->
                                                <button class="btn btn-sm btn-outline-info"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#viewBarber<?= $barber['id'] ?>">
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

    <!-- Модальное окно добавления барбера -->
    <div class="modal fade" id="addBarberModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="../barbers/add_barber.php" enctype="multipart/form-data">
                <div class="modal-content" style="background: var(--sharp-gray); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px;">
                    <div class="modal-header border-0">
                        <h5 class="modal-title text-white">
                            <i class="bi bi-plus-circle text-success me-2"></i>Новый барбер
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <div class="row g-3">
                            <!-- Фото -->
                            <div class="col-12">
                                <label class="form-label text-white fw-semibold">Фото барбера</label>
                                <input type="file" name="photo_file" class="form-control"
                                    style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;"
                                    accept="image/jpeg,image/png,image/gif">
                                <div class="form-text text-white-50 small">Макс. 2MB, JPG/PNG/GIF</div>
                            </div>

                            <!-- Имя -->
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Полное имя *</label>
                                <input type="text" name="full_name" class="form-control"
                                    style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;"
                                    required>
                            </div>

                            <!-- Уровень -->
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Уровень *</label>
                                <select name="level_id" class="form-select"
                                    style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" required>
                                    <option class="bg-success" value="">Выберите уровень</option>
                                    <?php foreach ($barber_levels as $level): ?>
                                        <option class="bg-success" value="<?= $level['id'] ?>"><?= htmlspecialchars($level['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Описание -->
                            <div class="col-12">
                                <label class="form-label text-white fw-semibold">Описание</label>
                                <textarea name="description" class="form-control" rows="3"
                                    style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;"></textarea>
                            </div>

                            <!-- Статус -->
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" checked>
                                    <label class="form-check-label text-white" for="isActive">
                                        Активный статус
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <input type="hidden" name="add_barber" value="1">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-lg me-1"></i>Добавить барбера
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!-- Модальное окно РЕДАКТИРОВАНИЯ -->
    <div class="modal fade" id="editBarberModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="../barbers/edit_barber.php" enctype="multipart/form-data" id="editBarberForm">
                <div class="modal-content" style="background: var(--sharp-gray); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px;">
                    <div class="modal-header border-0">
                        <h5 class="modal-title text-white" id="editModalTitle">
                            <i class="bi bi-pencil text-success me-2"></i>Изменить данные барбера
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <!-- СКРЫТОЕ ПОЛЕ ID -->
                        <input type="hidden" name="barber_id" id="editBarberId" value="">

                        <div class="row g-3">
                            <!-- Текущее фото -->
                            <div class="col-12 mb-3">
                                <div id="currentPhotoPreview" class="d-flex align-items-center gap-2" style="display: none;">
                                    <img id="currentPhotoImg" src="" class="rounded-circle" width="50" height="50" style="object-fit: cover;" alt="Текущее фото">
                                    <div>
                                        <small class="text-white d-block">Текущее фото</small>
                                        <small class="text-white-50">Новое фото заменит это</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Новое фото -->
                            <div class="col-12">
                                <label class="form-label text-white fw-semibold">Новое фото</label>
                                <input type="file" name="photo_file" class="form-control photo-input"
                                    style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;"
                                    accept="image/jpeg,image/png,image/gif">
                                <div class="form-text text-white-50 small">Макс. 2MB, JPG/PNG/GIF (оставить пустым = без изменений)</div>
                            </div>

                            <!-- Имя -->
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Полное имя <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" id="editFullName" class="form-control" required
                                    style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;"
                                    value="">
                            </div>

                            <!-- Уровень -->
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Уровень <span class="text-danger">*</span></label>
                                <select name="level_id" id="editLevelId" class="form-select" required
                                    style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;">
                                    <option value="">Выберите уровень</option>
                                    <?php foreach ($barber_levels as $level): ?>
                                        <option value="<?= $level['id'] ?>"><?= htmlspecialchars($level['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Описание -->
                            <div class="col-12">
                                <label class="form-label text-white fw-semibold">Описание</label>
                                <textarea name="description" id="editDescription" class="form-control" rows="3"
                                    style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;"></textarea>
                            </div>

                            <!-- Статус -->
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="editIsActive" value="1">
                                    <label class="form-check-label text-white" for="editIsActive">
                                        Активный статус
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <input type="hidden" name="edit_barber" value="1">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-lg me-1"></i>Сохранить изменения
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!-- Просмотр барбера -->
    <?php foreach ($barbers as $barber): ?>
        <div class="modal fade" id="viewBarber<?= $barber['id'] ?>" tabindex="-1" aria-labelledby="viewBarberLabel<?= $barber['id'] ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content" style="background: var(--sharp-gray); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px;">
                    <div class="modal-header border-0">
                        <h5 class="modal-title text-white" id="viewBarberLabel<?= $barber['id'] ?>">
                            <i class="bi bi-eye text-info me-2"></i>Карточка: <?= htmlspecialchars($barber['full_name']) ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-4">
                            <!-- Фото -->
                            <div class="col-md-12 text-center mx-2">
                                <?php if ($barber['photo']):  ?>
                                    <img src="<?= htmlspecialchars($barber['photo']) ?>" class="mx-auto mb-3"
                                        width="400" height="300" style="object-fit: cover; border: 4px solid rgba(255,255,255,0.2);"
                                        alt="<?= htmlspecialchars($barber['full_name']) ?>">
                                <?php else: ?>
                                    <div class="bg-gradient-success mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center text-white fw-bold fs-2"
                                        style="width: 120px; height: 120px; border: 4px solid rgba(255,255,255,0.2);">
                                        <?= strtoupper(substr($barber['full_name'], 0, 1)) ?>
                                    </div>
                                    <span class="text-white-50 small">Фото отсутствует</span>
                                <?php endif; ?>
                            </div>

                            <!-- Информация -->
                            <div class="col-md-12">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label text-white fw-semibold">Полное имя</label>
                                        <div class="form-control-plaintext p-3 text-white fs-5 bg-opacity-10"
                                            style="background: rgba(255,255,255,0.05); min-height: 50px; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px;">
                                            <?= htmlspecialchars($barber['full_name']) ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-white fw-semibold">Уровень</label>
                                        <div class="form-control-plaintext p-3"
                                            style="background: rgba(255,255,255,0.05); min-height: 50px; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px;">
                                            <span class="badge bg-success px-3 py-2 fs-6">
                                                <i class="bi bi-trophy me-1"></i><?= htmlspecialchars($barber['level_name']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-white fw-semibold">Статус</label>
                                        <div class="form-control-plaintext p-3"
                                            style="background: rgba(255,255,255,0.05); min-height: 50px; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px;">
                                            <?php if ($barber['is_active']): ?>
                                                <span class="badge bg-success px-3 py-2">
                                                    <i class="bi bi-check-circle me-1"></i>Активен
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger px-3 py-2">
                                                    <i class="bi bi-x-circle me-1"></i>Неактивен
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-white fw-semibold">ID</label>
                                        <div class="form-control-plaintext p-3 small"
                                            style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px;">
                                            #<?= $barber['id'] ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-white fw-semibold">Дата добавления</label>
                                        <div class="form-control-plaintext p-3 small"
                                            style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px;">
                                            <?= date('d.m.Y H:i', strtotime($barber['created_at'])) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Описание -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <label class="form-label text-white fw-semibold">Описание</label>
                                <div class="form-control-plaintext p-3"
                                    style="background: rgba(255,255,255,0.05); min-height: 100px; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px;">
                                    <?= htmlspecialchars($barber['description'] ?: 'Описание отсутствует') ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1"></i>Закрыть
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>






    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Функция заполнения формы редактирования
            window.fillEditForm = function(barberData) {
                // Заполняем поля
                document.getElementById('editBarberId').value = barberData.id;
                document.getElementById('editFullName').value = barberData.full_name;
                document.getElementById('editLevelId').value = barberData.level_id;
                document.getElementById('editDescription').value = barberData.description || '';
                document.getElementById('editIsActive').checked = (barberData.is_active == '1');

                // Обновляем заголовок
                document.getElementById('editModalTitle').innerHTML =
                    `<i class="bi bi-pencil text-success me-2"></i>Редактировать: ${barberData.full_name}`;

                // Показываем текущее фото
                const currentPhotoDiv = document.getElementById('currentPhotoPreview');
                const currentPhotoImg = document.getElementById('currentPhotoImg');

                if (barberData.photo) {
                    currentPhotoImg.src = barberData.photo;
                    currentPhotoDiv.style.display = 'flex';
                } else {
                    currentPhotoDiv.style.display = 'none';
                }
            };

            // Обработчики кнопок редактирования
            document.querySelectorAll('.edit-barber-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const barberData = {
                        id: this.dataset.id,
                        full_name: this.dataset.full_name,
                        level_id: this.dataset.level_id,
                        description: this.dataset.description,
                        is_active: this.dataset.is_active,
                        photo: this.dataset.photo
                    };
                    window.fillEditForm(barberData);
                });
            });
        });
    </script>
</body>

</html>