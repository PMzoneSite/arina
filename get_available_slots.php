<?php
// Подключаем файл конфигурации для работы с базой данных
require_once __DIR__ . '/includes/config.php';

// Устанавливаем заголовок ответа в формате JSON
header('Content-Type: application/json');

// ========== ПОЛУЧЕНИЕ ВХОДНЫХ ПАРАМЕТРОВ ==========

// ID барбера из GET-параметра, преобразуем к целому числу
$barber_id = (int)($_GET['barber_id'] ?? 0);

// Дата для проверки доступности (в формате YYYY-MM-DD)
$date = $_GET['date'] ?? '';

// ID услуги, преобразуем к целому числу
$service_id = (int)($_GET['service_id'] ?? 0);

// ЛОГИРОВАНИЕ ДЛЯ ОТЛАДКИ
// Записываем полученные параметры в лог сервера для отладки
error_log("get_available_slots: barber_id=$barber_id, date=$date, service_id=$service_id");

// ========== ПРОВЕРКА ВХОДНЫХ ДАННЫХ ==========

// Проверяем, что все необходимые параметры переданы и корректны
if ($barber_id <= 0 || empty($date) || $service_id <= 0) {
    // Если какой-то параметр невалидный, возвращаем ошибку
    echo json_encode(['success' => false, 'message' => 'Неверные параметры']);
    exit;
}

// ========== ШАГ 1: ПОЛУЧЕНИЕ РАБОЧЕЙ СМЕНЫ БАРБЕРА ==========

// СТАНДАРТНОЕ РАСПИСАНИЕ ПО УМОЛЧАНИЮ (10:00-22:00, рабочий день)
$shift = [
    'start_time' => '10:00:00',  // Время начала смены в формате HH:MM:SS
    'end_time' => '22:00:00',    // Время окончания смены
    'is_day_off' => 0           // 0 - рабочий день, 1 - выходной
];

// Запрашиваем расписание барбера из базы данных на указанную дату
$stmt = $conn->prepare("
    SELECT start_time, end_time, is_day_off
    FROM barber_working_shifts 
    WHERE barber_id = ? AND work_date = ?
");
$stmt->bind_param("is", $barber_id, $date); // "i" - integer, "s" - string
$stmt->execute();
$db_shift = $stmt->get_result()->fetch_assoc(); // Получаем одну строку результата
$stmt->close();

// Если в базе есть запись и это не выходной день
if ($db_shift && $db_shift['is_day_off'] != 1 && $db_shift['start_time'] && $db_shift['end_time']) {
    // Используем расписание из базы данных
    $shift = $db_shift;
}
// Если в базе нет данных или это выходной - используем стандартное расписание

// ========== ШАГ 2: ПОЛУЧЕНИЕ ДЛИТЕЛЬНОСТИ УСЛУГИ ==========

// Значение по умолчанию - 60 минут
$duration_minutes = 60;

// Запрашиваем информацию об услуге из базы данных
$stmt = $conn->prepare("SELECT duration_minutes FROM services WHERE id = ? AND is_active = 1");
$stmt->bind_param("i", $service_id);
$stmt->execute();
$service = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Если услуга найдена и у нее указана длительность
if ($service) {
    // Используем длительность из базы или оставляем 60 минут по умолчанию
    $duration_minutes = (int)$service['duration_minutes'] ?: 60;
}

// ========== ШАГ 3: ПОЛУЧЕНИЕ ЗАНЯТЫХ ВРЕМЕННЫХ ИНТЕРВАЛОВ ==========

// Массив для хранения времени начала занятых слотов
$busy_intervals = [];

// Запрашиваем все занятые записи у барбера на указанную дату
// status_id != 4 означает, что учитываются все записи кроме отмененных (если 4 - статус "отменено")
$stmt = $conn->prepare("
    SELECT TIME(appointment_datetime) as appointment_time
    FROM appointments 
    WHERE barber_id = ? AND DATE(appointment_datetime) = ? AND status_id != 4
");
$stmt->bind_param("is", $barber_id, $date);
$stmt->execute();
$result = $stmt->get_result();

// Преобразуем каждое время начала записи в Unix timestamp для удобства расчетов
while ($row = $result->fetch_assoc()) {
    $busy_intervals[] = strtotime($row['appointment_time']);
}
$stmt->close();

// ========== ШАГ 4: ГЕНЕРАЦИЯ ДОСТУПНЫХ СЛОТОВ ==========

$slots = []; // Массив для доступных слотов

// Преобразуем время начала и окончания смены в Unix timestamp
$start_time = strtotime($shift['start_time']);
$end_time = strtotime($shift['end_time']);

// Интервал между слотами (30 минут в секундах)
$interval = 30 * 60;

// Текущее время для итерации (начинаем с начала смены)
$current = $start_time;

// Генерируем слоты, пока текущий слот + длительность услуги помещается в смену
while ($current + ($duration_minutes * 60) <= $end_time) {
    // Форматируем время начала слота в формат HH:MM
    $slot_time = date('H:i', $current);
    
    // Вычисляем время окончания слота
    $slot_end = $current + ($duration_minutes * 60);
    
    // Флаг доступности слота (изначально считаем, что слот свободен)
    $is_available = true;
    
    // Проверяем пересечение с каждым занятым интервалом
    foreach ($busy_intervals as $busy_start) {
        // Предполагаем, что каждая занятая запись имеет такую же длительность
        $busy_end = $busy_start + ($duration_minutes * 60);
        
        // Проверка пересечения интервалов:
        // Если текущий слот начинается раньше окончания занятого
        // И заканчивается позже начала занятого - есть пересечение
        if ($current < $busy_end && $slot_end > $busy_start) {
            $is_available = false; // Слот занят
            break; // Прерываем проверку, т.к. слот уже недоступен
        }
    }
    
    // Если слот свободен, добавляем его в массив доступных
    if ($is_available) {
        $slots[] = $slot_time;
    }
    
    // Переходим к следующему слоту (через 30 минут)
    $current += $interval;
}

// ========== ШАГ 5: ФОРМИРОВАНИЕ ОТВЕТА ==========

// Формируем финальный JSON-ответ с результатами
echo json_encode([
    'success' => true,  // Флаг успешного выполнения
    'slots' => $slots,  // Массив доступных слотов в формате ['10:00', '10:30', ...]
    
    // Сообщение для пользователя
    'message' => empty($slots) 
        ? 'Свободных слотов нет' 
        : 'Доступно ' . count($slots) . ' слотов',
    
    // Отладочная информация для разработчиков
    'debug' => [
        'date' => $date,  // Проверяемая дата
        'barber_id' => $barber_id,  // ID барбера
        'service_id' => $service_id,  // ID услуги
        'shift_start' => $shift['start_time'],  // Начало смены
        'shift_end' => $shift['end_time'],  // Окончание смены
        'duration' => $duration_minutes,  // Длительность услуги в минутах
        'busy_count' => count($busy_intervals),  // Количество занятых записей
        'slots_count' => count($slots)  // Количество найденных свободных слотов
    ]
]);
?>