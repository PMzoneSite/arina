document.addEventListener('DOMContentLoaded', function () {

    // ========== НАВИГАЦИЯ ==========
    const navLinks = document.querySelectorAll('.nav-link');
    const navbarToggler = document.querySelector('.navbar-toggler');
    const navbarCollapse = document.querySelector('.navbar-collapse');

    // Закрытие меню при клике на ссылку
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (navbarCollapse?.classList.contains('show')) {
                navbarToggler.click();
            }
        });
    });

    // Закрытие меню при клике вне его
    document.addEventListener('click', (e) => {
        const isInsideNavbar = e.target.closest('.navbar');
        const isOpen = navbarCollapse?.classList.contains('show');
        if (isOpen && !isInsideNavbar) {
            navbarToggler.click();
        }
    });

    // ========== АНИМАЦИЯ ==========
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate');
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

    document.querySelectorAll('.animate').forEach(el => {
        observer.observe(el);
    });

    // ========== ПЛАВНЫЙ СКРОЛЛ ==========
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;

            const target = document.querySelector(targetId);
            if (!target) return;

            if (navbarCollapse?.classList.contains('show')) {
                navbarToggler.click();
            }

            const navbarHeight = document.querySelector('.navbar')?.offsetHeight || 0;
            const targetPosition = target.offsetTop - navbarHeight - 20;

            window.scrollTo({
                top: targetPosition,
                behavior: 'smooth'
            });
        });
    });

    // ========== ФОРМА БРОНИРОВАНИЯ ==========
    const formElements = {
        serviceSelect: document.getElementById('serviceSelect'),
        barberSelect: document.getElementById('barberSelect'),
        bookingDate: document.getElementById('bookingDate'),
        bookingTime: document.getElementById('bookingTime'),
        priceSummary: document.getElementById('priceSummary'),
        workSchedule: document.getElementById('workSchedule'),
        submitBtn: document.getElementById('submitBtn'),
        finalPriceInput: document.getElementById('finalPrice')
    };

    let formState = {
        basePrice: 0,
        priceMultiplier: 1,
        serviceDuration: 60
    };

    //  ГЛОБАЛЬНЫЕ ФЛАГИ ПРОТИВ ДУБЛЕЙ
    window.isDateLoading = false;
    window.isLoadingSlots = false;
    window.dateTimeout = null;

    // Инициализация даты (минимум завтра)
    if (formElements.bookingDate) {
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        formElements.bookingDate.min = tomorrow.toISOString().split('T')[0];
    }

    // Обработчики событий
    if (formElements.serviceSelect) {
        formElements.serviceSelect.addEventListener('change', handleServiceChange);
    }
    if (formElements.barberSelect) {
        formElements.barberSelect.addEventListener('change', handleBarberChange);
    }
    if (formElements.bookingDate) {
        formElements.bookingDate.addEventListener('change', handleDateChange);
    }
    if (formElements.bookingTime) {
        formElements.bookingTime.addEventListener('change', updateFormState);
    }

    // Обработчик услуги
    function handleServiceChange() {
        if (!formElements.serviceSelect.value) {
            formElements.priceSummary.style.display = 'none';
            formState.basePrice = 0;
            formState.serviceDuration = 60;
            updateFinalPrice();
            updateFormState();
            return;
        }

        const selectedOption = formElements.serviceSelect.options[formElements.serviceSelect.selectedIndex];
        formState.basePrice = parseFloat(selectedOption.dataset.basePrice) || 0;
        formState.serviceDuration = parseInt(selectedOption.dataset.duration) || 60;

        document.getElementById('serviceName').textContent = selectedOption.dataset.name || 'Не указано';
        document.getElementById('basePrice').textContent = formState.basePrice.toLocaleString('ru-RU');
        document.getElementById('selectedDuration').textContent = formState.serviceDuration;

        updateFinalPrice();
        formElements.priceSummary.style.display = 'block';
        updateFormState();
    }

    // Обработчик барбера
    function handleBarberChange() {
        if (formElements.barberSelect.value) {
            const selectedOption = formElements.barberSelect.options[formElements.barberSelect.selectedIndex];
            formState.priceMultiplier = parseFloat(selectedOption.dataset.priceMultiplier) || 1;

            document.getElementById('barberLevel').textContent = selectedOption.dataset.levelName || 'Не указан';
            document.getElementById('priceMultiplier').textContent = formState.priceMultiplier;

            // Загружаем график
            formElements.workSchedule.innerHTML = '<span style="color: #666;">Загружаем график...</span>';
            loadBarberSchedule(formElements.barberSelect.value);

            // Активируем дату
            formElements.bookingDate.disabled = false;
            formElements.bookingDate.value = '';
            formElements.bookingTime.disabled = true;
            formElements.bookingTime.innerHTML = '<option value="">Выберите дату</option>';

            updateFinalPrice();
        } else {
            formElements.workSchedule.innerHTML = '<span style="color: #666;">Выберите барбера</span>';
            formElements.bookingDate.disabled = true;
            formElements.bookingDate.value = '';
            formElements.bookingTime.disabled = true;
            formElements.bookingTime.innerHTML = '<option value="">Выберите барбера</option>';
            formState.priceMultiplier = 1;
            updateFinalPrice();
        }
        updateFormState();
    }

    // Обработчик даты С DEBOUNCE (БЕЗ ДУБЛЕЙ)
    function handleDateChange() {
        if (window.isDateLoading) return;
        window.isDateLoading = true;

        clearTimeout(window.dateTimeout);
        window.dateTimeout = setTimeout(() => {
            window.isDateLoading = false;

            if (formElements.bookingDate?.value && formElements.barberSelect?.value) {
                //  ПОЛНАЯ замена текста
                formElements.workSchedule.innerHTML = 'Проверяем время...';

                if (formElements.serviceSelect?.value) {
                    loadAvailableSlots(
                        formElements.barberSelect.value,
                        formElements.bookingDate.value,
                        formElements.serviceSelect.value
                    );
                } else {
                    formElements.bookingTime.disabled = true;
                    formElements.bookingTime.innerHTML = '<option value="">Выберите услугу</option>';
                    formElements.workSchedule.innerHTML = '<span style="color: #ffc107;">Выберите услугу</span>';
                }
            }
            updateFormState();
        }, 500); // 500ms задержка
    }

    // Загрузка графика барбера
    async function loadBarberSchedule(barberId) {
        try {
            const response = await fetch(`get_barber_schedule.php?barber_id=${barberId}`);
            const data = await response.json();

            if (data.success && data.schedule?.length > 0) {
                // ПРОВЕРКА: есть ли РАБОЧИЕ дни в графике
                const workingDays = data.schedule.filter(day => !day.includes('Выходной'));

                if (workingDays.length > 0) {
                    let scheduleHTML = '<strong class="text-success">Рабочие дни:</strong>\n';
                    data.schedule.forEach(day => {
                        const dayClass = day.includes('Выходной') ? 'text-muted' : 'text-white';
                        scheduleHTML += `<small style="color: ${dayClass};">${day}</small>\n`;
                    });
                    formElements.workSchedule.innerHTML = scheduleHTML;
                } else {
                    formElements.workSchedule.innerHTML = '<span style="color: #dc3545;">Нет рабочих дней в ближайшую неделю</span>';
                }
            } else {
                formElements.workSchedule.innerHTML = `<span style="color: #dc3545;">${data.message || 'График не установлен'}</span>`;
            }
        } catch (error) {
            console.error('Ошибка загрузки графика:', error);
            formElements.workSchedule.innerHTML = '<span style="color: #dc3545;">Ошибка графика</span>';
        }
    }

    // Загрузка доступных слотов (БЕЗ ДУБЛЕЙ)
    async function loadAvailableSlots(barberId, date, serviceId) {
        if (window.isLoadingSlots) return; // Блокировка дублей
        window.isLoadingSlots = true;

        formElements.bookingTime.disabled = true;
        formElements.bookingTime.innerHTML = '<option value="">Загрузка...</option>';

        try {
            const response = await fetch(`get_available_slots.php?barber_id=${barberId}&date=${date}&service_id=${serviceId}`);
            const data = await response.json();

            // Полная очистка и заполнение
            formElements.bookingTime.innerHTML = '<option value="">Выберите время</option>';

            if (data.success && data.slots?.length > 0) {
                data.slots.forEach(slot => {
                    const option = document.createElement('option');
                    option.value = slot;
                    option.textContent = slot;
                    formElements.bookingTime.appendChild(option);
                });
                formElements.bookingTime.disabled = false;

                //  ПОЛНАЯ замена текста (НЕ replace!)
                formElements.workSchedule.innerHTML = `<span style="color: #28a745;"> ${data.slots.length} слотов</span>`;
            } else {
                formElements.bookingTime.innerHTML = `<option value="">${data.message || 'Нет свободного времени'}</option>`;
                formElements.workSchedule.innerHTML = `<span style="color: #dc3545;"> ${data.message || 'Нет слотов'}</span>`;
            }
        } catch (error) {
            console.error('Ошибка загрузки слотов:', error);
            formElements.bookingTime.innerHTML = '<option value="">Ошибка загрузки</option>';
            formElements.workSchedule.innerHTML = '<span style="color: #dc3545;">Ошибка соединения</span>';
        } finally {
            window.isLoadingSlots = false;
        }
    }

    //  Обновление цены
    function updateFinalPrice() {
        const finalPrice = Math.round(formState.basePrice * formState.priceMultiplier);
        const priceElement = document.getElementById('selectedPrice');
        if (priceElement) {
            priceElement.textContent = finalPrice.toLocaleString('ru-RU');
        }
        if (formElements.finalPriceInput) {
            formElements.finalPriceInput.value = finalPrice;
        }
    }

    // Состояние кнопки
    function updateFormState() {
        const isValid = formElements.serviceSelect?.value &&
            formElements.barberSelect?.value &&
            formElements.bookingDate?.value &&
            formElements.bookingTime?.value;

        if (formElements.submitBtn) {
            formElements.submitBtn.disabled = !isValid;

            if (isValid) {
                formElements.submitBtn.classList.remove('btn-secondary');
                formElements.submitBtn.classList.add('btn-success');
                formElements.submitBtn.style.backgroundColor = '#28a745';
                formElements.submitBtn.style.borderColor = '#28a745';
            } else {
                formElements.submitBtn.classList.remove('btn-success');
                formElements.submitBtn.classList.add('btn-secondary');
                formElements.submitBtn.style.backgroundColor = '';
                formElements.submitBtn.style.borderColor = '';
            }
        }
    }

    // Форматирование телефона
    const phoneInput = document.querySelector('input[name="phone"]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function (e) {
            let phone = e.target.value.replace(/\D/g, '');

            if (phone.startsWith('7') || phone.startsWith('8')) {
                phone = phone.substring(1);
            }
            phone = phone.substring(0, 10);

            let formatted = '+7';
            if (phone.length > 0) formatted += ' (' + phone.substring(0, 3);
            if (phone.length > 3) formatted += ') ' + phone.substring(3, 6);
            if (phone.length > 6) formatted += '-' + phone.substring(6, 8);
            if (phone.length > 8) formatted += '-' + phone.substring(8, 10);

            e.target.value = formatted;
        });
    }
});