<?php
// Определяем текущую страницу из URL
$current_page = basename($_SERVER['PHP_SELF']);

// Массив для сопоставления страниц с пунктами меню
$pages = [
    'dashboard.php' => 'dashboard',
    'appointments.php' => 'appointments', 
    'barbers.php' => 'barbers',
    'services.php' => 'services',
    'services_basic.php' => 'services_basic',     // ← НОВОЕ
    'services_complex.php' => 'services_complex', // ← НОВОЕ  
    'schedule.php' => 'schedule',
    'clients.php' => 'clients'
];


// Определяем активный пункт меню
$active_page = $pages[$current_page] ?? 'dashboard';

// Функция для проверки активности пункта
function isActive($page, $active_page)
{
    return $page === $active_page ? 'active' : '';
}
?>

<div class="col-lg-2 col-md-3 sidebar p-0">
    <div class="d-flex flex-column h-100 p-3">
        <!-- Навигация -->
       <nav class="sidebar-nav mt-4">
    <a href="dashboard.php" class="nav-link <?php echo isActive('dashboard', $active_page); ?>">
        <i class="bi bi-speedometer2 me-3"></i>
        <span>Дашборд</span>
    </a>
    <a href="appointments.php" class="nav-link <?php echo isActive('appointments', $active_page); ?>">
        <i class="bi bi-calendar-check me-3"></i>
        <span>Записи</span>
    </a>
    
    <!-- ГРУППА УСЛУГ -->
    <div class="sidebar-group mt-3 mb-2">
        <p class="text-muted d-block mb-2 ps-4">Услуги</p>
        <a href="services_basic.php" class="nav-link ps-5 <?php echo isActive('services_basic', $active_page); ?>">
            <i class="bi bi-scissors me-2"></i>
            <span>Основные</span>
        </a>
        <a href="services_complex.php" class="nav-link ps-5 <?php echo isActive('services_complex', $active_page); ?>">
            <i class="bi bi-list-stars me-2"></i>
            <span>Комплексные</span>
        </a>
    </div>
    
    <a href="barbers.php" class="nav-link <?php echo isActive('barbers', $active_page); ?>">
        <i class="bi bi-person-badge me-3"></i>
        <span>Барберы</span>
    </a>
    <a href="schedule.php" class="nav-link <?php echo isActive('schedule', $active_page); ?>">
        <i class="bi bi-clock-history me-3"></i>
        <span>График</span>
    </a>
    <a href="clients.php" class="nav-link <?php echo isActive('clients', $active_page); ?>">
        <i class="bi bi-people me-3"></i>
        <span>Клиенты</span>
    </a>
</nav>


        <!-- Инфо о системе -->
        <div class="mt-auto pt-4 border-top border-secondary">
            <div class="text-center">
                <small class="text-muted">SHARP Barbershop</small>
                <div class="text-success small">v1.0.0</div>
            </div>
        </div>
    </div>
</div>
<style>
    @media (max-width: 991px) {
    .sidebar {
        position: fixed !important;
        z-index: 1040;
        transform: translateX(-100%);
        transition: transform 0.3s ease;
    }}
    
</style>