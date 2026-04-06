<?php
session_start();
require_once __DIR__ . '../includes/config.php';
// Основные услуги
$basic_services = [];
$stmt = $conn->prepare("SELECT s.*, bl.name as barber_level_name FROM services s LEFT JOIN barber_levels bl ON s.barber_level_id = bl.id WHERE s.is_active = 1 AND s.category_id = 1 ORDER BY s.final_price ASC LIMIT 6");
$stmt->execute();
$result = $stmt->get_result();
while ($row = mysqli_fetch_assoc($result)) $basic_services[] = $row;
$stmt->close();
// комплексные услуги
$complex_services = [];
$stmt = $conn->prepare("SELECT s.*, bl.name as barber_level_name FROM services s LEFT JOIN barber_levels bl ON s.barber_level_id = bl.id WHERE s.is_active = 1 AND s.category_id = 2 ORDER BY s.final_price ASC LIMIT 6");
$stmt->execute();
$result = $stmt->get_result();
while ($row = mysqli_fetch_assoc($result)) $complex_services[] = $row;
$stmt->close();
// барберы (ВСЕ активные, без лимита)
$barbers = [];
$stmt = $conn->prepare("SELECT b.*, bl.name as level_name FROM barbers b LEFT JOIN barber_levels bl ON b.level_id = bl.id WHERE b.is_active = 1 ORDER BY b.id DESC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = mysqli_fetch_assoc($result)) $barbers[] = $row;
$stmt->close();
// ФУНКЦИЯ ДЛЯ ПУТЕЙ К ФОТО
function getBarberPhotoPath($db_path)
{
    if (empty($db_path)) return 'assets/images/barber-placeholder.jpg';
    // Если путь уже правильный - возвращаем
    if (strpos($db_path, '../admin/uploads/') === 0) {
        return $db_path;
    }
    // Исправляем путь из БД
    return str_replace('../uploads/', '../admin/uploads/', $db_path);
}
$all_services = [];
$stmt = $conn->prepare("SELECT id, name, final_price, duration_minutes FROM services WHERE is_active = 1 ORDER BY name ASC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $all_services[] = $row;
$stmt->close();

// Все барберы для формы с информацией об уровне
$all_barbers = [];
$stmt = $conn->prepare("
    SELECT b.id, b.full_name, b.level_id, 
           bl.name as level_name, bl.price_multiplier 
    FROM barbers b 
    LEFT JOIN barber_levels bl ON b.level_id = bl.id 
    WHERE b.is_active = 1 
    ORDER BY bl.price_multiplier DESC, b.full_name
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $all_barbers[] = $row;
$stmt->close();

?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>SHARP Barbershop</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999;" role="alert">
            <?= $_SESSION['success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php unset($_SESSION['success']);
    endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999;" role="alert">
            <?= $_SESSION['error'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php unset($_SESSION['error']);
    endif; ?>
    <script>
const servicesData = <?= json_encode($all_services) ?>;
const barbersData = <?= json_encode($all_barbers) ?>;
    </script>
</head>


<body>
    <!-- Навигация -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">SHARP</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Переключить навигацию">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#about">О нас</a></li>
                    <li class="nav-item"><a class="nav-link" href="#price">Прайс</a></li>
                    <li class="nav-item"><a class="nav-link" href="#barbers">Барберы</a></li>
                    <li class="nav-item"><a class="nav-link" href="#booking">Запись</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Герой секция -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-content">
                <div class="hero-text">
                    <h1 class="hero-title animate">
                        ОТТОЧЕННАЯ<br>
                        <span class="hero-title-accent">ТОЧНОСТЬ</span>
                    </h1>
                    <p class="hero-subtitle animate delay-1">Классика с характером. Городская точность.</p>
                    <a href="#booking" class="btn-primary animate delay-2">Забронировать время</a>
                </div>
            </div>
        </div>
    </section>

    <!-- О НАС -->
    <section id="about" class="section">
        <div class="container">
            <div class="section-header animate">
                <h2 class="section-title">О НАС</h2>
                <p class="section-subtitle">Классика с характером. Городская точность.</p>
            </div>

            <div class="about-section">
                <div class="about-content animate delay-1">
                    <p class="about-tagline">SHARP — ЭТО ГОРОДСКАЯ ТОЧНОСТЬ</p>
                    <p>
                        Это не про стрижку. Это про резкость взгляда, про чёткость линии горизонта, про ту самую форму,
                        в которой ты чувствуешь себя на своём пике.
                    </p>
                    <p>
                        Здесь правят бал геометрия и ритм. Мастер в SHARP — не парикмахер. Он — соавтор твоего стиля.
                        Слушает, как ты говоришь о себе, а потом на языке ножниц и машинки переводит это в безупречный
                        визуальный нарратив.
                    </p>
                    <p>
                        Мы не делаем «как у всех» или «как в журнале». Мы делаем как тебе идёт. От классики с безупречными
                        пропорциями до смелых текстурных экспериментов — наш диапазон это уверенность в любом материале.
                    </p>
                </div>
                <div class="about-image animate delay-2">
                    <img src="assets/images/barb.jpg"
                        alt="SHARP барбершоп интерьер"
                        loading="lazy"
                      >
                </div>
            </div>
        </div>
    </section>
    <!-- Прайс -->
    <section id="price" class="section" style="background: var(--light-bg);">
        <div class="container">
            <div class="section-header animate">
                <h2 class="section-title">Прайс-лист</h2>
                <p class="section-subtitle">Инвестиции в вашу остроту. Качество, оправданное каждой деталью.</p>
            </div>

<div class="price-category animate delay-1">
                <h3 class="category-title">Основные услуги</h3>
                <?php foreach ($basic_services as $bs): ?>
                    <div class="price-item">
                        <div>
                            <div class="service-name"><?= $bs['name'] ?></div>
                            <div class="service-desc"><?= $bs['description'] ?></div>
                        </div>
                        <div class="barber-level"><?= $bs['barber_level_name'] ?></div>
                        <div class="price-tag"><?= $bs['base_price'] ?> ₽</div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="price-category animate delay-2">
                <h3 class="category-title">Комплексные услуги</h3>
                <?php foreach ($complex_services as $cs): ?>
                    <div class="price-item">
                        <div>
                            <div class="service-name"><?= $cs['name'] ?></div>
                            <div class="service-desc"><?= $cs['description'] ?></div>
                        </div>
                        <div class="barber-level"><?= $cs['barber_level_name'] ?></div>
                        <div class="price-tag"><?= $cs['base_price'] ?> ₽</div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        </div>
    </section>
   <!-- Барберы - СЛАЙДЕР -->
<section id="barbers" class="section">
    <div class="container">
        <div class="section-header animate">
            <h2 class="section-title">Наши барберы</h2>
            <p class="section-subtitle">Мастера, которые формируют стиль. Художники, превращающие стрижку в искусство.</p>
        </div>

        <div id="barbersCarousel" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-inner">
                <?php 
                $barbersCount = count($barbers);
                $slidesCount = ceil($barbersCount / 3);
                for ($i = 0; $i < $slidesCount; $i++): 
                    $start = $i * 3;
                    $end = min($start + 3, $barbersCount);
                    $slideBarbers = array_slice($barbers, $start, $end - $start);
                ?>
                    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                        <div class="row g-4">
                            <?php foreach ($slideBarbers as $index => $barber): ?>
                                <div class="col-md-4">
                                    <div class="barber-card h-100 animate">
                                        <div class="barber-img">
                                            <img src="<?= getBarberPhotoPath($barber['photo']) ?>"
                                                alt="<?= htmlspecialchars($barber['full_name']) ?> - <?= $barber['level_name'] ?> Барбер"
                                                class="barber-photo"
                                                loading="lazy"
                                                decoding="async">
                                            <div class="barber-img-overlay"></div>
                                        </div>
                                        <div class="barber-info">
                                            <div class="barber-level-tag"><?= $barber['level_name'] ?></div>
                                            <h3 class="barber-name"><?= htmlspecialchars($barber['full_name']) ?></h3>
                                            <p class="barber-desc"><?= htmlspecialchars($barber['description']) ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
            
            <!-- Навигация слайдера - аккуратная -->
            <?php if ($slidesCount > 1): ?>


<button class="carousel-control-prev" type="button" data-bs-target="#barbersCarousel" data-bs-slide="prev" style="
                width: 5%; 
                opacity: 0.7; 
                z-index: 10;
            ">
                <span class="carousel-control-prev-icon bg-dark bg-opacity-50 rounded-circle p-2" 
                      style="width: 2rem; height: 2rem; background-size: 60%; filter: invert(1);" 
                      aria-hidden="true"></span>
                <span class="visually-hidden">Предыдущий</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#barbersCarousel" data-bs-slide="next" style="
                width: 5%; 
                opacity: 0.7; 
                z-index: 10;
            ">
                <span class="carousel-control-next-icon bg-dark bg-opacity-50 rounded-circle p-2" 
                      style="width: 2rem; height: 2rem; background-size: 60%; filter: invert(1);" 
                      aria-hidden="true"></span>
                <span class="visually-hidden">Следующий</span>
            </button>
            <?php endif; ?>
        </div>
    </div>
</section>


   <!-- Запись -->
<section id="booking" class="section" style="background: var(--light-bg);">
    <div class="container">
        <div class="section-header animate">
            <h2 class="section-title">Запись онлайн</h2>
            <p class="section-subtitle">Выберите услугу, барбера и удобное время. Мы подтвердим запись в течение 15 минут.</p>
        </div>

        <div class="booking-container animate delay-1">
            <form id="bookingForm" action="process_booking.php" method="POST">
                <!-- Имя -->
                <div class="form-group mb-4">
                    <label class="form-label text-light">Ваше имя <span class="text-danger">*</span></label>
                    <input type="text" name="client_name" class="form-control  bg-dark text-light" required
                        placeholder="Иван Иванов" minlength="2" maxlength="100">
                </div>

                <!-- Телефон -->
                <div class="form-group mb-4">
                    <label class="form-label text-light">Телефон <span class="text-danger">*</span></label>
                    <input type="tel" name="phone" class="form-control  bg-dark text-light" required
                        placeholder="+7 (999) 123-45-67">
                </div>

                <!-- УСЛУГИ ИЗ БД -->
                <div class="form-group mb-4">
                    <label class="form-label text-light">Услуга <span class="text-danger">*</span></label>
                    <select name="service_id" class="form-control bg-dark text-light" id="serviceSelect" required>
                        <option value="">Выберите услугу</option>
                        <?php foreach ($all_services as $service): ?>
                            <option value="<?= $service['id'] ?>"
                                data-base-price="<?= $service['final_price'] ?>"
                                data-duration="<?= $service['duration_minutes'] ?>"
                                data-name="<?= htmlspecialchars($service['name']) ?>">
                                <?= htmlspecialchars($service['name']) ?> — <?= number_format($service['final_price'], 0, ',', ' ') ?> ₽ (<?= $service['duration_minutes'] ?> мин)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

<!-- БАРБЕРЫ ИЗ БД с множителями цены -->
                <div class="form-group mb-4">
                    <label class="form-label text-light">Барбер <span class="text-danger">*</span></label>
                    <select name="barber_id" class="form-control bg-dark text-light" id="barberSelect" required>
                        <option value="">Выберите барбера</option>
                        <?php foreach ($all_barbers as $barber): 
                            // Получаем информацию об уровне барбера с множителем
                            $stmt = $conn->prepare("SELECT price_multiplier FROM barber_levels WHERE id = ?");
                            $stmt->bind_param("i", $barber['level_id']);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $level = $result->fetch_assoc();
                            $multiplier = $level['price_multiplier'] ?? 1;
                            $stmt->close();
                        ?>
                            <option value="<?= $barber['id'] ?>"
                                data-level-id="<?= $barber['level_id'] ?>"
                                data-level-name="<?= htmlspecialchars($barber['level_name']) ?>"
                                data-price-multiplier="<?= $multiplier ?>">
                                <?= htmlspecialchars($barber['full_name']) ?> (<?= htmlspecialchars($barber['level_name']) ?>) — множитель <?= $multiplier ?>x
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- ДАТА -->
                <div class="form-group mb-4">
                    <label class="form-label text-light">Дата <span class="text-danger">*</span></label>
                    <input type="date" name="booking_date" class="form-control bg-dark text-light" id="bookingDate" required disabled>
                    <div id="workSchedule" class="text-secondary mt-1 text-light" style="font-size: 0.875rem; min-height: 1.5em;">Сначала выберите барбера</div>
                </div>

                <!-- ВРЕМЯ -->
                <div class="form-group mb-4">
                    <label class="form-label text-light">Время <span class="text-danger">*</span></label>
                    <select name="booking_time" class="form-control text-light bg-dark" id="bookingTime" required disabled>
                        <option class = "text-light" value="">Сначала выберите дату</option>
                    </select>
                </div>

                <!-- Скрытые поля -->
                <input type="hidden" name="final_price" id="finalPrice" value="0">
                <input type="hidden" name="source" value="website">
                <input type="hidden" name="status_id" value="1">

                <!-- ИНФО О УСЛУГЕ С ИТОГОВОЙ ЦЕНОЙ -->
                <div class="alert alert-info mb-4" id="priceSummary" style="display: none;">
                    <div class="row">
                        <div class="col-md-8">
                            <strong>Услуга:</strong> <span id="serviceName">-</span><br>
                            <strong>Барбер:</strong> <span id="barberLevel">-</span>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="mb-2">
                                <small>Базовая цена: <span id="basePrice">0</span> ₽</small><br>
                                <small>Множитель уровня: <span id="priceMultiplier">1</span>x</small>
                            </div>
                            <div class="h4 mb-0">
                                <span id="selectedPrice">0</span> ₽
                            </div>
                            <small><i class="bi bi-clock"></i> <span id="selectedDuration">0</span> мин</small>
                        </div>
                    </div>
                </div>

Anna, [18.02.2026 20:00]
<!-- КНОПКА -->
                <button type="submit" class="btn btn-success btn-lg w-100 px-5 py-3" id="submitBtn" disabled>
                    <i class="bi bi-calendar-check me-2"></i>
                    Записаться онлайн
                </button>
                <div class="mt-3 small text-secondary text-center">
                    Нажимая кнопку, вы соглашаетесь с обработкой персональных данных
                </div>
            </form>
        </div>
    </div>
</section>

    <!-- Футер -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content row text-center">
                <div class="col">
                    <h3 class="footer-title">SHARP</h3>
                    <p style="color: var(--text-muted); line-height: 1.6; margin-top: 1rem;">
                        Пространство для мужчин, ценящих лаконичность. Где нет лишних слов — только тишина, сосредоточенность и безупречное отражение.
                    </p>
                    <a href="./admin/views/login.php" class="text-secondary">Панель управления</a>
                </div>

                <div class="col">
                    <h3 class="footer-title">Контакты</h3>
                    <div class="contact-info">
                        <strong>Телефон</strong>
                        <a href="tel:88000000" style="color: var(--primary-green); text-decoration: none; font-size: 1.2rem;">8-800-00-00</a>

                        <strong>Адрес</strong>
                        ул. Маяковского, д. 7

                        <strong>Часы работы</strong>
                        с 10:00 до 22:00
                    </div>
                </div>

                <div class="col text-center">
                    <h3 class="footer-title">Навигация</h3>
                    <ul class="footer-links" style="margin-right: 7%;">
                        <li><a href="#about">О нас</a></li>
                        <li><a href="#price">Прайс</a></li>
                        <li><a href="#barbers">Барберы</a></li>
                        <li><a href="#booking">Запись</a></li>
                    </ul>
                </div>
            </div>

            <div class="copyright">
                © SHARP Barbershop. Все права защищены.
            </div>
        </div>
    </footer>
    <script src="assets/js/script.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>