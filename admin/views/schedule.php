<?php
session_start();
require_once __DIR__ . '/../../includes/config.php';

// SQL запрос
$sql = "
    SELECT 
        bws.id,
        bws.created_at,
        b.full_name AS barber_name,
        b1.name AS level_name,
        DATE_FORMAT(bws.work_date, '%d.%m.%Y') AS formatted_date,
        TIME_FORMAT(bws.start_time, '%H:%i') AS start_time_fmt,
        TIME_FORMAT(bws.end_time, '%H:%i') AS end_time_fmt,
        bws.is_day_off
    FROM barber_working_shifts bws
    INNER JOIN barbers b ON bws.barber_id = b.id
    INNER JOIN barber_levels b1 ON b1.id = b.level_id
    ORDER BY bws.work_date DESC, b.full_name
";

$bws_result = mysqli_query($conn, $sql);
$shifts = [];  // Массив для всех смен
while ($row = mysqli_fetch_assoc($bws_result)) {
    $shifts[] = $row;
}

// Барберы для модального окна
$barbers = [];
$sql_barbers = "SELECT id, full_name FROM barbers WHERE is_active = 1 ORDER BY full_name";
$barbers_result = mysqli_query($conn, $sql_barbers);
while ($row = mysqli_fetch_assoc($barbers_result)) {
    $barbers[] = $row;
}
// количсетво барберов
$barbers_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barbers WHERE is_active = 1"))['total'];
// количесвто смен
$shifts_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barber_working_shifts"))['total'];
// кол-во рабочих дней
$workDates_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM barber_working_shifts WHERE is_day_off = 0"))['total'];
// кол-во выходных
$isdayOff_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*)  as total FROM barber_working_shifts WHERE is_day_off = 1"))['total']; 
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
    <?php require '../components/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Сайдбар -->
            <?php require '../components/sidebar.php' ?>

            <!-- Основной контент -->
            <main class="col-lg-10 col-md-9 content-area">
                <!-- Заголовок и фильтры -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h1 class="h3 mb-2 text-gradient">
                                    <i class="bi bi-clock text-success me-2"></i>
                                    График работы
                                </h1>
                                <p class="text-muted mb-0">Управление расписанием барберов и выходными днями</p>
                            </div>
                            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addShiftModal">
                                <i class="bi bi-plus-circle me-2"></i>Добавить смену
                            </button>
                        </div>

                    </div>
                </div>

                <!-- Статистика графика -->
                <div class="row g-4 mb-5">
                <div class="col-md-3">
                    <div class="stat-card p-4 text-center">
                        <div class="stat-icon bg-info bg-opacity-10 text-info mx-auto mb-3">
                            <i class="bi bi-people fs-2"></i>
                        </div>
                        <div class="h2 fw-bold text-white"><?= $barbers_count ?></div>
                        <div class="text-white-50">Барберов</div>
                    </div>
                </div>
                     <div class="col-md-3">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-success bg-opacity-10 text-success mx-auto mb-3">
                                <i class="bi bi-calendar-week fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= $workDates_count ?></div>
                            <div class="text-white-50">Рабочих дней</div>
                        </div>
                    </div> 
                    <div class="col-md-3">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-secondary bg-opacity-25 text-white mx-auto mb-3">
                                <i class="bi bi-calendar-x fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= $isdayOff_count ?></div>
                            <div class="text-white-50">Выходных</div>
                        </div>
                    </div> 
                    <div class="col-md-3">
                        <div class="stat-card p-4 text-center">
                            <div class="stat-icon bg-secondary bg-opacity-25 text-white mx-auto mb-3">
                                <i class="bi bi-calendar fs-2"></i>
                            </div>
                            <div class="h2 fw-bold text-white"><?= $shifts_count ?></div>
                            <div class="text-white-50">Смен</div>
                        </div>
                    </div> 
                <!-- уведомление об ошибке -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                <!-- уведомление добавления -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $_SESSION['success'] ?>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <!-- Таблица расписания -->
                <div class="table-sharp">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Барбер</th>
                                    <th>Дата</th>
                                    <th>Начало</th>
                                    <th>Конец</th>
                                    <th>Статус</th>
                                    <!-- <th>Создано</th> -->
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($shifts as $shift): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?= $shift['barber_name'] ?></div>
                                            <small class="text-white-50"><?= $shift['level_name'] ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= $shift['formatted_date'] ?></div>
                                        </td>
                                        <td><span class="badge bg-success-subtle text-success"><?= $shift['start_time_fmt'] ?></span></td>
                                        <td><span class="badge bg-success-subtle text-success"><?= $shift['end_time_fmt'] ?></span></td>
                                        <td>
                                            <?php if($shift['is_day_off'] == 1): ?>
                                            <span class="badge shift-active px-3 py-2" style="background: #505050; color:#fff; ">
                                                <i class="bi bi-check-circle me-1"></i>
                                                Выходной
                                            </span>
                                            <?php else:?>
                                                <span class="badge shift-active px-3 py-2">
                                                <i class="bi bi-check-circle me-1"></i>
                                                Рабочий день
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- <td><small class="text-white-50">15.01.2026</small></td> -->
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-outline-warning btn-edit-shift"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editShiftModal"
                                                    data-shift-id="<?= $shift['id'] ?>"
                                                    data-barber="<?= htmlspecialchars($shift['barber_name']) ?>"
                                                    data-date="<?= $shift['formatted_date'] ?>"
                                                    data-start-time="<?= $shift['start_time_fmt'] ?>"
                                                    data-end-time="<?= $shift['end_time_fmt'] ?>"
                                                    data-is-dayoff="<?= $shift['is_day_off'] ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form action="../working_shifts/delete_shift.php" method="POST"
                                                 onsubmit="return confirm('Удалить смену на «<?= htmlspecialchars($shift['formatted_date']) ?>»?');">
                                                <input type="hidden" name="shift_id" value="<?= $shift['id'] ?>">
                                                <button class="btn btn-sm btn-outline-danger">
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

    <!-- Модальное окно добавления смены -->
    <div class="modal fade" id="addShiftModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: var(--sharp-gray); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px;">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-white">
                        <i class="bi bi-plus-circle text-success me-2"></i>
                        Новая смена
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="../working_shifts/add_shift.php" method="POST">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Барбер</label>
                                <select class="form-select" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" name="barber">
                                    <option class="bg-dark">Выберите барбера</option>
                                    <?php foreach ($barbers as $barber): ?>
                                        <option class="bg-dark"><?= $barber['full_name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Дата</label>
                                <input type="date" class="form-control" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" name="date">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Начало</label>
                                <input type="time" class="form-control" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" name="start_time">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Конец</label>
                                <input type="time" class="form-control" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" name="end_time">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="isDayOff" name="is_dayoff">
                                    <label class="form-check-label text-white" for="isDayOff">
                                        Выходной день
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-success">Добавить смену</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editShiftModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: var(--sharp-gray); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px;">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-white">
                        <i class="bi bi-plus-circle text-success me-2"></i>
                        Изменить смену
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="../working_shifts/edit_shift.php" method="POST">
                    <input type="hidden" name="shift_id" id="editShiftId" value="0">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Барбер</label>
                                <select class="form-select" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" name="barber">
                                    <option class="bg-dark">Выберите барбера</option>
                                    <?php foreach ($barbers as $barber): ?>
                                        <option class="bg-dark"><?= $barber['full_name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Дата</label>
                                <input type="date" class="form-control" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" name="date">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Начало</label>
                                <input type="time" class="form-control" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" name="start_time">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-white fw-semibold">Конец</label>
                                <input type="time" class="form-control" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" name="end_time">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="isDayOff" name="is_dayoff">
                                    <label class="form-check-label text-white" for="isDayOff">
                                        Выходной день
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-success">Внести изменения</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
       document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.btn-edit-shift').forEach(function(button) {
        button.addEventListener('click', function() {
            // Получаем данные
            const shiftId = this.dataset.shiftId;
            const barberName = this.dataset.barber;
            const workDate = this.dataset.date; // "15.01.2026" - нужно преобразовать
            const startTime = this.dataset.startTime;
            const endTime = this.dataset.endTime;
            const isDayOff = this.dataset.isDayoff === '1';

            // 1. Преобразование даты из DD.MM.YYYY в YYYY-MM-DD
            function formatDateForInput(dateStr) {
                if (!dateStr) return '';
                const parts = dateStr.split('.');
                if (parts.length === 3) {
                    return `${parts[2]}-${parts[1]}-${parts[0]}`; // YYYY-MM-DD
                }
                return dateStr;
            }

            const formattedDate = formatDateForInput(workDate);

            // 2. Находим форму редактирования
            const editForm = document.querySelector('#editShiftModal form');
            
            // 3. Заполняем поля (ищем по name атрибутам)
            editForm.querySelector('input[name="shift_id"]').value = shiftId;
            
            // Находим select барбера и выбираем нужного
            const barberSelect = editForm.querySelector('select[name="barber"]');
            for (let option of barberSelect.options) {
                if (option.text === barberName) {
                    option.selected = true;
                    break;
                }
            }
            
            // Заполняем дату
            editForm.querySelector('input[name="date"]').value = formattedDate;
            
            // Заполняем время (только если не выходной)
            if (!isDayOff) {
                editForm.querySelector('input[name="start_time"]').value = startTime;
                editForm.querySelector('input[name="end_time"]').value = endTime;
            } else {
                editForm.querySelector('input[name="start_time"]').value = '';
                editForm.querySelector('input[name="end_time"]').value = '';
            }
            
            // Устанавливаем чекбокс
            editForm.querySelector('input[name="is_dayoff"]').checked = isDayOff;

            console.log('✅ Заполнено:', {
                shiftId,
                barberName,
                workDate,
                formattedDate,
                startTime,
                endTime,
                isDayOff
            });
        });
    });
});
    </script>
</body>

</html>