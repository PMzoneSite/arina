<?php
session_start();
require_once __DIR__ . '/../../includes/config.php';

// Уведомления
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}

// ========== ОБРАБОТКА ДЕЙСТВИЙ ==========
// Подтверждение записи
if (isset($_GET['confirm']) && is_numeric($_GET['confirm'])) {
    $appointment_id = (int)$_GET['confirm'];
    $stmt = $conn->prepare("UPDATE appointments SET status_id = 2 WHERE id = ?"); // 2 - статус "Подтверждена"
    $stmt->bind_param("i", $appointment_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Запись #{$appointment_id} успешно подтверждена";
    } else {
        $_SESSION['error'] = "Ошибка подтверждения записи: " . $stmt->error;
    }
    $stmt->close();
    header('Location: appointments.php');
    exit;
}

// Отмена записи
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $appointment_id = (int)$_GET['cancel'];
    $stmt = $conn->prepare("UPDATE appointments SET status_id = 4 WHERE id = ?"); // 4 - статус "Отменена"
    $stmt->bind_param("i", $appointment_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Запись #{$appointment_id} отменена";
    } else {
        $_SESSION['error'] = "Ошибка отмены записи: " . $stmt->error;
    }
    $stmt->close();
    header('Location: appointments.php');
    exit;
}

// Удаление записи (полное удаление из БД)
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $appointment_id = (int)$_GET['delete'];
    
    // Получаем информацию о записи для лога
    $stmt = $conn->prepare("SELECT id FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $stmt_delete = $conn->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt_delete->bind_param("i", $appointment_id);
        if ($stmt_delete->execute()) {
            $_SESSION['success'] = "Запись #{$appointment_id} удалена из системы";
        } else {
            $_SESSION['error'] = "Ошибка удаления записи: " . $stmt_delete->error;
        }
        $stmt_delete->close();
    } else {
        $_SESSION['error'] = "Запись не найдена";
    }
    $stmt->close();
    header('Location: appointments.php');
    exit;
}

// Дни работы барберов (ближайшие 30 дней)
$barber_dates = [];
$sql_dates = "
    SELECT DISTINCT b.id as barber_id, bws.work_date 
    FROM barbers b 
    JOIN barber_working_shifts bws ON b.id = bws.barber_id 
    WHERE b.is_active = 1 
    AND bws.is_day_off = 0 
    AND bws.work_date >= CURDATE() 
    AND bws.work_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY bws.work_date
";
$dates_result = mysqli_query($conn, $sql_dates);
while ($row = mysqli_fetch_assoc($dates_result)) {
    $barber_dates[$row['barber_id']][] = $row['work_date'];
}

// Услуги
$services = [];
$sql_services = "SELECT id, name, base_price, duration_minutes FROM services WHERE is_active = 1";
$result = mysqli_query($conn, $sql_services);
while ($row = mysqli_fetch_assoc($result)) {
    $services[] = $row;
}

// Барберы с уровнями
$sql_barbers = "
    SELECT 
        b.id,
        b.full_name AS barber_name, 
        bl.name AS level_name,
        bl.price_multiplier
    FROM barbers b 
    JOIN barber_levels bl ON b.level_id = bl.id
    WHERE b.is_active = 1
    ORDER BY b.full_name
";
$barbers_result = mysqli_query($conn, $sql_barbers);
$barbers = [];
while ($row = mysqli_fetch_assoc($barbers_result)) {
    $barbers[] = $row;
}

// Статусы
$sql_statuses = "SELECT id, name FROM appointment_statuses ORDER BY id";
$statuses_result = mysqli_query($conn, $sql_statuses);
$statuses = [];
while ($row = mysqli_fetch_assoc($statuses_result)) {
    $statuses[] = $row;
}

// Записи с JOIN для получения всех данных
$app_sql = "
    SELECT 
        a.id,
        a.appointment_datetime,
        a.final_price,
        a.status_id,
        c.id as client_id,
        c.name as client_name,
        c.phone as client_phone,
        s.id as service_id,
        s.name as service_name,
        b.id as barber_id,
        b.full_name as barber_name,
        st.name as status_name
    FROM appointments a
    LEFT JOIN clients c ON a.client_id = c.id
    LEFT JOIN services s ON a.service_id = s.id
    LEFT JOIN barbers b ON a.barber_id = b.id
    LEFT JOIN appointment_statuses st ON a.status_id = st.id
    ORDER BY a.appointment_datetime DESC
";
$result_app = mysqli_query($conn, $app_sql);
$appointments_data = [];
while ($row = mysqli_fetch_assoc($result_app)) {
    // Форматирование даты
    $date_obj = date_create($row['appointment_datetime']);
    $date_formatted = date_format($date_obj, 'd.m.Y');
    $time_formatted = date_format($date_obj, 'H:i');
    
    $appointments_data[] = [
        'id' => $row['id'],
        'date' => $date_formatted,
        'time' => $time_formatted,
        'datetime_full' => $row['appointment_datetime'],
        'client_name' => $row['client_name'] ?? 'Неизвестно',
        'client_phone' => $row['client_phone'] ?? '',
        'service_name' => $row['service_name'] ?? 'Неизвестно',
        'service_id' => $row['service_id'],
        'barber_name' => $row['barber_name'] ?? 'Без барбера',
        'barber_id' => $row['barber_id'],
        'final_price' => $row['final_price'],
        'status_id' => $row['status_id'],
        'status_name' => $row['status_name'] ?? 'Неизвестно'
    ];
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
    <style>
        .badge-confirmed {
            background-color: #28a745;
            color: white;
        }
        .badge-warning {
            background-color: #ffc107;
            color: #000;
        }
        .badge-success {
            background-color: #17a2b8;
            color: white;
        }
        .badge-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-action {
            padding: 0.25rem 0.5rem;
            margin: 0 0.125rem;
        }
        .btn-action:hover {
            transform: translateY(-2px);
            transition: all 0.2s ease;
        }
        .table-sharp tbody tr {
            transition: all 0.2s ease;
        }
        .table-sharp tbody tr:hover {
            background: rgba(29, 185, 84, 0.1);
        }
    </style>
</head>

<body>
    <?php require '../components/header.php' ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Сайдбар -->
            <?php require '../components/sidebar.php' ?>

            <!-- Основной контент -->
            <main class="col-lg-10 col-md-9 content-area">
                <!-- Заголовок и статистика -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-2 text-gradient">
                            <i class="bi bi-calendar-check text-success me-2"></i>
                            Все записи
                        </h1>
                        <p class="text-muted mb-0">Просмотр и управление записями клиентов</p>
                    </div>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addAppointModal">
                        <i class="bi bi-plus-circle me-2"></i>Добавить запись
                    </button>
                </div>
                
                <!-- УВЕДОМЛЕНИЯ -->
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?= htmlspecialchars($success_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?= htmlspecialchars($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Таблица записей -->
                <div class="table-container mt-5">
                    <div class="table-responsive">
                        <table class="table table-sharp mb-0">
                            <thead>
                                <tr>
                                    <th>Дата и время</th>
                                    <th>Клиент</th>
                                    <th>Услуга</th>
                                    <th>Барбер</th>
                                    <th>Стоимость</th>
                                    <th>Статус</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments_data as $app): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= $app['date'] ?></div>
                                            <div class="text-white-50 small"><?= $app['time'] ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($app['client_name']) ?></div>
                                            <?php if ($app['client_phone']): ?>
                                                <small class="text-white-50">
                                                    <?php
                                                    $phone = $app['client_phone'];
                                                    if (strlen($phone) == 11) {
                                                        echo '+7 (' . substr($phone, 0, 3) . ') ' . 
                                                             substr($phone, 3, 3) . '-' . 
                                                             substr($phone, 6, 2) . '-' . 
                                                             substr($phone, 8, 2);
                                                    } else {
                                                        echo $phone;
                                                    }
                                                    ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($app['service_name']) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($app['barber_name']) ?></div>
                                        </td>
                                        <td>
                                            <div class="h5 fw-bold text-success"><?= number_format($app['final_price'], 0, ' ', ' ') ?> ₽</div>
                                        </td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            $status_icon = '';
                                            switch ($app['status_name']) {
                                                case 'Подтверждена':
                                                    $status_class = 'badge-confirmed';
                                                    $status_icon = 'bi-check-circle-fill';
                                                    break;
                                                case 'Ожидает':
                                                    $status_class = 'badge-warning';
                                                    $status_icon = 'bi-clock-fill';
                                                    break;
                                                case 'Выполнена':
                                                    $status_class = 'badge-success';
                                                    $status_icon = 'bi-check2-circle';
                                                    break;
                                                case 'Отменена':
                                                    $status_class = 'badge-danger';
                                                    $status_icon = 'bi-x-circle-fill';
                                                    break;
                                                default:
                                                    $status_class = 'bg-secondary';
                                                    $status_icon = 'bi-question-circle';
                                            }
                                            ?>
                                            <span class="badge <?= $status_class ?> px-3 py-2">
                                                <i class="bi <?= $status_icon ?> me-1"></i><?= htmlspecialchars($app['status_name']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <?php if ($app['status_name'] == 'Ожидает'): ?>
                                                    <a href="?confirm=<?= $app['id'] ?>" 
                                                       class="btn btn-sm btn-outline-success btn-action" 
                                                       title="Подтвердить запись"
                                                       onclick="return confirm('Подтвердить запись #<?= $app['id'] ?>?')">
                                                        <i class="bi bi-check-lg"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($app['status_name'] != 'Отменена' && $app['status_name'] != 'Выполнена'): ?>
                                                    <a href="?cancel=<?= $app['id'] ?>" 
                                                       class="btn btn-sm btn-outline-warning btn-action" 
                                                       title="Отменить запись"
                                                       onclick="return confirm('Отменить запись #<?= $app['id'] ?>?')">
                                                        <i class="bi bi-x-lg"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <button class="btn btn-sm btn-outline-info btn-action" 
                                                        title="Просмотр"
                                                        onclick="viewAppointment(<?= htmlspecialchars(json_encode($app)) ?>)">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                
                                                <a href="?delete=<?= $app['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger btn-action" 
                                                   title="Удалить запись"
                                                   onclick="return confirm('ВНИМАНИЕ! Это действие удалит запись #<?= $app['id'] ?> из базы данных без возможности восстановления. Продолжить?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if (empty($appointments_data)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-white-50">
                                            <i class="bi bi-calendar-x fs-1 mb-3 opacity-50"></i>
                                            <div class="h5 mb-1">Нет записей</div>
                                            <small>Добавьте первую запись кнопкой выше</small>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Модальное окно для добавления записи -->
                <div class="modal fade" id="addAppointModal" tabindex="-1" aria-labelledby="addAppointModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-dark text-white border-0">
                                <h1 class="modal-title fs-5" id="addAppointModalLabel">
                                    <i class="bi bi-plus-circle text-success me-2"></i>Добавить запись
                                </h1>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <form action="../appointments/add_appointment.php" method="POST">
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <!-- Клиент -->
                                        <div class="col-md-6">
                                            <label class="form-label">Имя клиента <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="client_name" required maxlength="100">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Телефон <span class="text-danger">*</span></label>
                                            <input type="tel" class="form-control" name="client_phone" required placeholder="+7 (999) 123-45-67">
                                        </div>

                                        <!-- Барбер -->
                                        <div class="col-md-6">
                                            <label class="form-label">Барбер</label>
                                            <select class="form-select barber-select" name="barber_id" onchange="updateDateOptions(); calcPrice();">
                                                <option value="">Выберите барбера</option>
                                                <?php foreach ($barbers as $barber): ?>
                                                    <option value="<?= $barber['id'] ?>" data-multiplier="<?= $barber['price_multiplier'] ?>">
                                                        <?= htmlspecialchars($barber['barber_name']) ?> (<?= htmlspecialchars($barber['level_name']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <!-- Дата/время -->
                                        <div class="col-md-6">
                                            <label class="form-label">Дата <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" id="appointment_date" name="appointment_date" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Время <span class="text-danger">*</span></label>
                                            <input type="time" class="form-control" name="appointment_time" required>
                                        </div>

                                        <!-- Услуга -->
                                        <div class="col-12">
                                            <label class="form-label">Услуга <span class="text-danger">*</span></label>
                                            <select class="form-select service-select" name="service_id" required onchange="calcPrice()">
                                                <option value="">Выберите услугу</option>
                                                <?php foreach ($services as $service): ?>
                                                    <option value="<?= $service['id'] ?>" data-base-price="<?= $service['base_price'] ?>">
                                                        <?= htmlspecialchars($service['name']) ?> (<?= number_format($service['base_price'], 0, ',', ' ') ?> ₽)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <!-- Цена (автоподсчет) -->
                                        <div class="col-md-6">
                                            <label class="form-label">Итоговая цена (₽) <span class="text-success">*</span></label>
                                            <input type="number" class="form-control" id="final_price" name="final_price" min="0" step="10" readonly>
                                            <small class="form-text text-muted">Автоматический расчет: base_price × multiplier</small>
                                        </div>

                                        <!-- Статус -->
                                        <div class="col-12">
                                            <label class="form-label">Статус <span class="text-danger">*</span></label>
                                            <select class="form-select" name="status_id" required>
                                                <option value="">Выберите статус</option>
                                                <?php foreach ($statuses as $status): ?>
                                                    <option value="<?= $status['id'] ?>"><?= htmlspecialchars($status['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-dark border-0">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        <i class="bi bi-x-circle me-1"></i>Отмена
                                    </button>
                                    <button type="submit" class="btn btn-success">
                                        <i class="bi bi-check-circle me-1"></i>Добавить запись
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Модальное окно для просмотра записи -->
                <div class="modal fade" id="viewAppointmentModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-dark text-white border-0">
                                <h1 class="modal-title fs-5">
                                    <i class="bi bi-info-circle text-info me-2"></i>Детали записи
                                </h1>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" id="viewAppointmentContent">
                                <!-- Контент будет загружен динамически -->
                            </div>
                            <div class="modal-footer bg-dark border-0">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Данные о рабочих днях барберов
        let barberDates = <?= json_encode($barber_dates) ?>;

        // Тестовые данные если БД пустая
        if (Object.keys(barberDates).length === 0) {
            barberDates = {
                '1': ['2026-01-26', '2026-01-27', '2026-01-28'],
                '2': ['2026-01-26', '2026-01-28'],
                '3': ['2026-01-27', '2026-01-29']
            };
            console.log('🔧 Тестовые данные загружены');
        }

        // Расчет цены
        function calcPrice() {
            setTimeout(() => {
                const serviceSelect = document.querySelector('#addAppointModal .service-select');
                const barberSelect = document.querySelector('#addAppointModal .barber-select');
                const priceInput = document.querySelector('#addAppointModal #final_price');

                if (!serviceSelect || !barberSelect || !priceInput) return;

                const serviceIndex = serviceSelect.selectedIndex;
                const barberIndex = barberSelect.selectedIndex;

                if (serviceIndex > 0 && barberIndex > 0) {
                    const serviceOption = serviceSelect.options[serviceIndex];
                    const barberOption = barberSelect.options[barberIndex];

                    if (serviceOption.dataset.basePrice && barberOption.dataset.multiplier) {
                        const basePrice = parseInt(serviceOption.dataset.basePrice);
                        const multiplier = parseFloat(barberOption.dataset.multiplier);
                        const finalPrice = Math.round(basePrice * multiplier / 10) * 10;

                        priceInput.value = finalPrice;
                        priceInput.classList.add('border-success');
                    }
                } else {
                    priceInput.value = '';
                    priceInput.classList.remove('border-success');
                }
            }, 50);
        }

        // Обновление доступных дат
        function updateDateOptions() {
            const barberSelect = document.querySelector('#addAppointModal .barber-select');
            const dateInput = document.querySelector('#addAppointModal #appointment_date');

            if (!barberSelect || !dateInput) return;

            const barberId = barberSelect.value;
            dateInput.value = '';

            if (barberId && barberDates[barberId] && barberDates[barberId].length > 0) {
                const firstDate = barberDates[barberId][0];
                dateInput.value = firstDate;
                dateInput.min = firstDate;
                dateInput.classList.add('border-success');
            } else {
                dateInput.classList.remove('border-success');
            }
        }

        // Просмотр деталей записи
        function viewAppointment(appointment) {
            const modalBody = document.getElementById('viewAppointmentContent');
            if (!modalBody) return;
            
            modalBody.innerHTML = `
                <div class="mb-3">
                    <label class="text-muted small text-uppercase mb-1">ID записи</label>
                    <div class="fw-bold h5 mb-0">#${appointment.id}</div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small text-uppercase mb-1">Дата и время</label>
                        <div class="fw-semibold">${appointment.date} в ${appointment.time}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small text-uppercase mb-1">Статус</label>
                        <div><span class="badge ${appointment.status_name === 'Подтверждена' ? 'badge-confirmed' : (appointment.status_name === 'Отменена' ? 'badge-danger' : 'badge-warning')} px-3 py-2">${appointment.status_name}</span></div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="text-muted small text-uppercase mb-1">Клиент</label>
                    <div class="fw-semibold">${escapeHtml(appointment.client_name)}</div>
                    <div class="text-white-50">${formatPhone(appointment.client_phone)}</div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small text-uppercase mb-1">Услуга</label>
                        <div class="fw-semibold">${escapeHtml(appointment.service_name)}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="text-muted small text-uppercase mb-1">Барбер</label>
                        <div class="fw-semibold">${escapeHtml(appointment.barber_name)}</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="text-muted small text-uppercase mb-1">Стоимость</label>
                    <div class="h3 text-success fw-bold mb-0">${new Intl.NumberFormat('ru-RU').format(appointment.final_price)} ₽</div>
                </div>
            `;
            
            const modal = new bootstrap.Modal(document.getElementById('viewAppointmentModal'));
            modal.show();
        }

        // Вспомогательные функции
        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }

        function formatPhone(phone) {
            if (!phone) return '';
            const cleaned = phone.replace(/\D/g, '');
            if (cleaned.length === 11) {
                return `+7 (${cleaned.substring(0, 3)}) ${cleaned.substring(3, 6)}-${cleaned.substring(6, 8)}-${cleaned.substring(8, 10)}`;
            }
            return phone;
        }

        // Инициализация модалки
        function initModal() {
            setTimeout(() => {
                updateDateOptions();
                calcPrice();
            }, 300);
        }

        // События
        document.addEventListener('change', function(e) {
            if (e.target.matches('#addAppointModal .barber-select')) {
                updateDateOptions();
                calcPrice();
            }
            if (e.target.matches('#addAppointModal .service-select')) {
                calcPrice();
            }
        }, true);

        // Модалка показана
        const addModal = document.getElementById('addAppointModal');
        if (addModal) {
            addModal.addEventListener('shown.bs.modal', initModal);
        }

        // Автоматическое скрытие уведомлений через 5 секунд
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                setTimeout(() => bsAlert.close(), 5000);
            });
        }, 1000);
    </script>
</body>

</html>