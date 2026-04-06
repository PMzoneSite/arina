<?php
// Начало сессии для хранения данных пользователя между запросами
session_start();

// Подключение файла конфигурации с настройками базы данных
require_once __DIR__ . '/../../includes/config.php';

// ========== КАТЕГОРИИ УСЛУГ ==========

// Инициализация фильтра категорий (0 - все категории)
$category_filter = 0;

// Обработка GET-параметра для фильтрации услуг по категории
if (isset($_GET['cat'])) {
    $category_filter = $_GET['cat'] == 'basic' ? 1 : ($_GET['cat'] == 'complex' ? 2 : 0);
}

// Массив для хранения услуг
$services = [];

// Базовый SQL-запрос для получения услуг с объединением таблиц
$sql_services = "
    SELECT s.*, sc.name as category_name, bl.name as barber_level_name, bl.price_multiplier 
    FROM services s 
    LEFT JOIN service_categories sc ON s.category_id = sc.id
    LEFT JOIN barber_levels bl ON s.barber_level_id = bl.id 
    WHERE 1=1"; // WHERE 1=1 позволяет легко добавлять условия через AND

// Параметры и типы для подготовленного запроса
$params = [];
$types = "";

// Добавление условия фильтрации по категории, если выбрана конкретная категория
if ($category_filter > 0) {
    $sql_services .= " AND s.category_id = ?";
    $params[] = $category_filter;
    $types .= "i"; // 'i' означает integer тип параметра
}

// Сортировка услуг по дате создания (новые первыми)
$sql_services .= " ORDER BY s.created_at DESC";

// Подготовка запроса с использованием подготовленных выражений для безопасности
$stmt = mysqli_prepare($conn, $sql_services);

// Привязка параметров к запросу, если они есть
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

// Выполнение запроса
mysqli_stmt_execute($stmt);

// Получение результата запроса
$result_services = mysqli_stmt_get_result($stmt);

// Преобразование результата в ассоциативный массив
while ($row = mysqli_fetch_assoc($result_services)) {
    $services[] = $row;
}

// Закрытие подготовленного запроса
mysqli_stmt_close($stmt);

// ========== УРОВНИ БАРБЕРОВ ==========

// Массив для хранения уровней барберов
$barber_levels = [];

// SQL-запрос для получения всех уровней барберов, отсортированных по множителю цены
$sql_levels = "SELECT id, name, price_multiplier FROM barber_levels ORDER BY price_multiplier DESC";

// Выполнение запроса для уровней барберов
$result_levels = mysqli_query($conn, $sql_levels);

// Преобразование результата в ассоциативный массив
while ($row = mysqli_fetch_assoc($result_levels)) {
    $barber_levels[] = $row;
}

// ========== БАРБЕРЫ ==========

// Массив для хранения информации о барберах
$barbers = [];

// SQL-запрос для получения барберов с их уровнями квалификации
$sql_barbers = "SELECT b.*, bl.name as level_name 
                FROM barbers b 
                JOIN barber_levels bl ON b.level_id = bl.id 
                ORDER BY b.id DESC";

// Выполнение запроса для барберов
$result_barbers = mysqli_query($conn, $sql_barbers);

// Преобразование результата в ассоциативный массив
while ($row = mysqli_fetch_assoc($result_barbers)) {
    $barbers[] = $row;
}
?>

<!DOCTYPE html>
<html lang="ru" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SHARP • <?php echo $category_filter == 1 ? 'Основные услуги' : ($category_filter == 2 ? 'Комплексные услуги' : 'Услуги'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>
    <?php require '../components/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php require '../components/sidebar.php'; ?>

            <main class="col-lg-10 col-md-9 content-area">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-2 text-gradient">
                            <i class="bi bi-scissors text-success me-2"></i>
                            Управление услугами
                        </h1>
                        <p class="text-muted mb-0">Создание, редактирование и управление услугами барбершопа</p>
                    </div>
                    <div>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addServiceModal">
                            <i class="bi bi-plus-circle me-2"></i>Добавить услугу
                        </button>
                    </div>
                </div>

                <?php
                $total_services = count($services);
                $active_services = array_filter($services, fn($s) => $s['is_active']);
                $inactive_services = $total_services - count($active_services);
                ?>
                <div class="row g-4 mb-5">
                    <div class="col-md-4">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-success bg-opacity-10 text-success mx-auto mb-3">
                                <i class="bi bi-scissors fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= $total_services ?></div>
                            <div class="text-white-50">Всего услуг</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-success bg-opacity-25 text-white mx-auto mb-3">
                                <i class="bi bi-check-circle fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= count($active_services) ?></div>
                            <div class="text-white-50">Активных</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-secondary bg-opacity-25 text-white mx-auto mb-3">
                                <i class="bi bi-x-circle fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= $inactive_services ?></div>
                            <div class="text-white-50">Неактивных</div>
                        </div>
                    </div>
                </div>

                <!--  ПЕРЕКЛЮЧАТЕЛЬ КАТЕГОРИЙ -->
                <div class="d-flex justify-content-end mb-4">
                    <div class="btn-group" role="group">
                        <a href="services.php" class="btn <?= $category_filter == 0 ? 'btn-success' : 'btn-outline-success' ?>">
                            <i class="bi bi-list-ul me-1"></i> Все (<?= count($services) ?>)
                        </a>
                        <a href="services.php?cat=basic" class="btn <?= $category_filter == 1 ? 'btn-success' : 'btn-outline-success' ?>">
                            <i class="bi bi-scissors me-1"></i> Основные
                        </a>
                        <a href="services.php?cat=complex" class="btn <?= $category_filter == 2 ? 'btn-success' : 'btn-outline-success' ?>">
                            <i class="bi bi-list-stars me-1"></i> Комплексные
                        </a>
                    </div>
                </div>

                <?php if (isset($_SESSION['service_add_success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $_SESSION['service_add_success'] ?>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['service_add_success']); ?>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                <?php if (isset($_SESSION['service_delete_success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>
                        <?= $_SESSION['service_delete_success'] ?>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['service_delete_success']); ?>
                <?php endif; ?>

                <div class="table-sharp">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Название</th>
                                    <th>Описание</th>
                                    <th>Цена</th>
                                    <th>Длительность</th>
                                    <th>Категория</th>
                                    <th>Статус</th>
                                    <th>Уровень</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($services as $service): ?>
                                    <tr>
                                        <td><div class="fw-bold"><?= htmlspecialchars($service['name']) ?></div></td>
                                        <td class="text-white-50"><?= htmlspecialchars($service['description']) ?></td>
                                        <td>
                                            <div class="h5 fw-bold text-success mb-0">
                                                <?= number_format($service['final_price'] ?? 0, 0, ',', ' ') ?> руб
                                            </div>
                                        </td>
                                        <td>
                                            <div class="badge bg-success-subtle text-success">
                                                <?= htmlspecialchars($service['duration_minutes']) ?> минут
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $service['category_name'] == 'Основные услуги' ? 'info-subtle text-info' : 'warning-subtle text-warning' ?> px-3 py-2">
                                                <?= htmlspecialchars($service['category_name'] ?? 'Не указана') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $service['is_active'] ? 'success-subtle text-success' : 'secondary-subtle text-secondary' ?> px-3 py-2">
                                                <i class="bi bi-<?= $service['is_active'] ? 'check-circle' : 'x-circle' ?> me-1"></i>
                                                <?= $service['is_active'] ? 'Активна' : 'Неактивна' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-white-50">
                                                <?= htmlspecialchars($service['barber_level_name'] ?? 'Не указан') ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal"
                                                        data-bs-target="#editServiceModal"
                                                        data-id="<?= $service['id'] ?>"
                                                        data-name="<?= htmlspecialchars($service['name']) ?>"
                                                        data-description="<?= htmlspecialchars($service['description']) ?>"
                                                        data-base_price="<?= $service['base_price'] ?? 0 ?>"
                                                        data-duration="<?= $service['duration_minutes'] ?>"
                                                        data-level="<?= $service['barber_level_id'] ?>"
                                                        data-category="<?= $service['category_id'] ?>"
                                                        data-active="<?= $service['is_active'] ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form method="POST" action="../services/delete_service.php" style="display: inline;" 
                                                      onsubmit="return confirm('Удалить услугу «<?= htmlspecialchars($service['name']) ?>»?');">
                                                    <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Удалить">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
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

    <!-- Модальное окно с выбором уровня и расчетом цены -->
    <div class="modal fade" id="addServiceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content modal-content-sharp">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-gradient">
                        <i class="bi bi-plus-circle text-success me-2"></i>Новая услуга
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="../services/add_service.php<?= $category_filter > 0 ? '?cat=' . ($_GET['cat'] ?? '') : '' ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Категория услуги *</label>
                            <select class="form-select form-control-sharp bg-dark" name="category_id" required>
                                <option value="">Выберите категорию</option>
                                <option value="1">Основные услуги</option>
                                <option value="2">Комплексные услуги</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Уровень барбера *</label>
                            <select class="form-select form-control-sharp bg-dark" name="barber_level_id" id="barber_level_id" required>
                                <?php foreach ($barber_levels as $level): ?>
                                    <option value="<?= $level['id'] ?>" data-multiplier="<?= $level['price_multiplier'] ?>">
                                        <?= htmlspecialchars($level['name']) ?> (×<?= $level['price_multiplier'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Название услуги *</label>
                            <input type="text" class="form-control form-control-sharp" name="name" required
                                   placeholder="Например: THE CONTOUR">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Описание</label>
                            <textarea class="form-control form-control-sharp" name="description" rows="3"
                                      placeholder="Краткое описание услуги..."></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Базовая цена (₽) *</label>
                                <input type="number" class="form-control form-control-sharp" name="base_price" id="base_price"
                                       required min="0" step="0.01" placeholder="1500">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Финальная цена (₽)</label>
                                <input type="text" class="form-control form-control-sharp bg-light text-dark" id="final_price" readonly
                                       placeholder="0 ₽">
                                <small class="text-muted">Автоматический расчет по уровню</small>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Длительность (мин) *</label>
                                <input type="number" class="form-control form-control-sharp" name="duration_minutes"
                                       required min="15" max="300" placeholder="60">
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" checked>
                                    <label class="form-check-label" for="isActive">Активная услуга</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-success">Создать услугу</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Модальное окно редактирования -->
    <div class="modal fade" id="editServiceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content modal-content-sharp">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-gradient">
                        <i class="bi bi-pencil text-success me-2"></i>Редактировать услугу
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="../services/edit_service.php<?= $category_filter > 0 ? '?cat=' . ($_GET['cat'] ?? '') : '' ?>">
                    <div class="modal-body">
                        <input type="hidden" name="service_id" id="edit_service_id">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Категория услуги *</label>
                            <select class="form-select form-control-sharp bg-dark" name="category_id" id="edit_category_id" required>
                                <option value="1">Основные услуги</option>
                                <option value="2">Комплексные услуги</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Уровень барбера *</label>
                            <select class="form-select form-control-sharp bg-dark" name="barber_level_id" id="edit_barber_level_id" required>
                                <?php foreach ($barber_levels as $level): ?>
                                    <option value="<?= $level['id'] ?>" data-multiplier="<?= $level['price_multiplier'] ?>">
                                        <?= htmlspecialchars($level['name']) ?> (×<?= $level['price_multiplier'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Название услуги *</label>
                            <input type="text" class="form-control form-control-sharp" name="name" id="edit_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Описание</label>
                            <textarea class="form-control form-control-sharp" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Базовая цена (₽) *</label>
                                <input type="number" class="form-control form-control-sharp" name="base_price" id="edit_base_price"
                                       min="0" step="0.01" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Финальная цена (₽)</label>
                                <input type="text" class="form-control form-control-sharp bg-light text-dark" id="edit_final_price" readonly>
                                <small class="text-muted">Авторасчет по уровню</small>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Длительность (мин) *</label>
                                <input type="number" class="form-control form-control-sharp" name="duration_minutes" id="edit_duration_minutes"
                                       min="15" max="300" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch pt-2">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active" value="1">
                                    <label class="form-check-label" for="edit_is_active">Активная услуга</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-success">Сохранить изменения</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteServiceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content modal-content-sharp">
                <div class="modal-header border-0 bg-danger bg-opacity-25">
                    <h5 class="modal-title text-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i>Удалить услугу
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center py-4">
                        <i class="bi bi-trash3-fill fs-1 text-danger mb-3"></i>
                        <h5 id="deleteServiceName" class="mb-3"></h5>
                        <p class="text-muted mb-0">Эта операция необратима. Услуга будет удалена навсегда.</p>
                    </div>
                    <input type="hidden" id="delete_service_id">
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                        <i class="bi bi-trash me-2"></i>Удалить навсегда
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const levelSelect = document.getElementById('barber_level_id');
            const basePriceInput = document.getElementById('base_price');
            const finalPriceInput = document.getElementById('final_price');

            function calculateFinalPrice() {
                const multiplier = parseFloat(levelSelect?.selectedOptions[0]?.dataset.multiplier || 1);
                const basePrice = parseFloat(basePriceInput?.value || 0);
                if (multiplier && basePrice > 0) {
                    const finalPrice = basePrice * multiplier;
                    finalPriceInput.value = finalPrice.toLocaleString('ru-RU') + ' ₽';
                } else {
                    finalPriceInput.value = '';
                }
            }

            if (levelSelect && basePriceInput && finalPriceInput) {
                levelSelect.addEventListener('change', calculateFinalPrice);
                basePriceInput.addEventListener('input', calculateFinalPrice);
            }

            const editLevelSelect = document.getElementById('edit_barber_level_id');
            const editBasePriceInput = document.getElementById('edit_base_price');
            const editFinalPriceInput = document.getElementById('edit_final_price');

            function calculateEditFinalPrice() {
                const multiplier = parseFloat(editLevelSelect?.selectedOptions[0]?.dataset.multiplier || 1);
                const basePrice = parseFloat(editBasePriceInput?.value || 0);
                if (multiplier && basePrice > 0) {
                    const finalPrice = basePrice * multiplier;
                    editFinalPriceInput.value = finalPrice.toLocaleString('ru-RU') + ' ₽';
                } else {
                    editFinalPriceInput.value = '';
                }
            }

            if (editLevelSelect && editBasePriceInput && editFinalPriceInput) {
                editLevelSelect.addEventListener('change', calculateEditFinalPrice);
                editBasePriceInput.addEventListener('input', calculateEditFinalPrice);
            }

            document.querySelectorAll('[data-bs-target="#editServiceModal"]').forEach(btn => {
                btn.addEventListener('click', function() {
                    const serviceId = this.dataset.id;
                    const row = this.closest('tr');
                    const name = row.cells[0].querySelector('.fw-bold').textContent;
                    const description = row.cells[1].textContent;
                    const finalPriceText = row.cells[2].querySelector('.text-success').textContent;
                    const basePrice = parseFloat(finalPriceText.replace(/[^\d]/g, '')) || 0;
                    const duration = parseInt(row.cells[3].querySelector('.badge').textContent);
                    const isActive = row.cells[5].querySelector('.badge').textContent.includes('Активна');
                    const levelName = row.cells[6].querySelector('small').textContent.trim();
                    const categoryId = this.dataset.category || 1;

                    document.getElementById('edit_service_id').value = serviceId;
                    document.getElementById('edit_name').value = name;
                    document.getElementById('edit_description').value = description;
                    document.getElementById('edit_base_price').value = basePrice;
                    document.getElementById('edit_duration_minutes').value = duration;
                    document.getElementById('edit_is_active').checked = isActive;
                    document.getElementById('edit_category_id').value = categoryId;

                    const levelSelect = document.getElementById('edit_barber_level_id');
                    for (let option of levelSelect.options) {
                        if (option.text.includes(levelName)) {
                            option.selected = true;
                            break;
                        }
                    }
                    calculateEditFinalPrice();
                });
            });
        });
    </script>
</body>
</html>
