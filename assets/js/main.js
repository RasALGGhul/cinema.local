// Проверка загрузки скрипта
console.log('=== main.js загружен ===');

(function () {
    console.log('=== Начало выполнения main.js ===');
    // Делаем функции доступными глобально для использования на других страницах
    window.openBookingModal = null;
    window.loadBookingMovieSessions = null;
    window.loadBookingSession = null;
    window.switchBookingTab = null;

    const moviesById = {};
    
    // Делаем moviesById доступным глобально для других IIFE
    // Обновляем ссылку при каждом изменении
    Object.defineProperty(window, 'moviesById', {
        get: function() { return moviesById; },
        configurable: true
    });
    
    // Функция для загрузки фильмов в карту
    function loadMoviesToMap() {
        if (!window.CINEMA_DATA) return;
        
        // Добавляем фильмы из основного списка
        if (window.CINEMA_DATA.movies) {
            window.CINEMA_DATA.movies.forEach(m => {
                const id = typeof m.id === 'number' ? m.id : parseInt(m.id);
                moviesById[id] = m;
                console.log('Добавлен фильм в moviesById:', m.title, 'ID:', id);
            });
        }
        // Добавляем фильмы из карусели (allMovies) - они перезапишут фильмы из movies, если есть дубликаты
        if (window.CINEMA_DATA.allMovies) {
            window.CINEMA_DATA.allMovies.forEach(m => {
                const id = typeof m.id === 'number' ? m.id : parseInt(m.id);
                moviesById[id] = m;
                console.log('Добавлен фильм в moviesById из allMovies:', m.title, 'ID:', id);
            });
        }
        console.log('Всего фильмов в moviesById:', Object.keys(moviesById).length);
        console.log('Фильмы в moviesById:', Object.keys(moviesById).map(id => ({id: id, title: moviesById[id]?.title})));
    }
    
    // Загружаем фильмы сразу, если CINEMA_DATA уже есть
    loadMoviesToMap();

    const modal = document.getElementById('booking-modal');
    const closeBtn = document.getElementById('booking-close');
    const tabs = document.querySelectorAll('.booking-tab');
    const tabContents = document.querySelectorAll('.booking-tab-content');
    
    // Элементы для вкладки "Места"
    const seatsContainer = document.getElementById('booking-seats');
    const sessionInfoEl = document.getElementById('booking-session-info');
    const timeNavEl = document.getElementById('booking-time-nav');
    const selectedListEl = document.getElementById('booking-selected-list');
    const countEl = document.getElementById('booking-count');
    const totalEl = document.getElementById('booking-total');
    const nextBtn = document.getElementById('booking-next');
    
    // Элементы для вкладки "Оплата"
    const paymentForm = document.getElementById('booking-payment');
    const paySessionId = document.getElementById('pay-session-id');
    const paySeatIds = document.getElementById('pay-seat-ids');
    const payTotal = document.getElementById('pay-total');
    const paymentTotalAmount = document.getElementById('payment-total-amount');
    const paymentOrderItems = document.getElementById('payment-order-items');
    const paymentSubmitBtn = document.querySelector('.payment-submit-btn');
    const paymentSessionInfo = document.getElementById('booking-payment-session-info');
    const paymentSeatsContainer = document.getElementById('booking-payment-seats');
    
    // Элементы для вкладки "Сеанс"
    const moviePosterEl = document.getElementById('booking-movie-poster');
    const movieInfoEl = document.getElementById('booking-movie-info');
    const sessionsListEl = document.getElementById('booking-sessions-list');

    let currentMovie = null;
    let currentSession = null;
    let allSessions = []; // все сеансы для текущего фильма
    let selectedSeats = new Map(); // id -> {row, num, price}

    // Переключение вкладок
    function switchTab(tabName) {
        tabs.forEach(tab => {
            if (tab.dataset.tab === tabName) {
                tab.classList.add('booking-tab--active');
            } else {
                tab.classList.remove('booking-tab--active');
            }
        });
        
        // Обновляем атрибут для CSS анимации
        const tabsContainer = document.querySelector('.booking-modal__tabs');
        if (tabsContainer) {
            tabsContainer.setAttribute('data-active', tabName);
        }
        
        tabContents.forEach((content, index) => {
            if (content.id === `booking-tab-${tabName}`) {
                content.style.opacity = '0';
                content.style.transform = 'translateY(10px)';
                setTimeout(() => {
                    content.classList.add('booking-tab-content--active');
                    content.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    content.style.opacity = '1';
                    content.style.transform = 'translateY(0)';
                }, 50);
            } else {
                content.classList.remove('booking-tab-content--active');
                content.style.opacity = '0';
                content.style.transform = 'translateY(10px)';
            }
        });
    }

    function openModal(movie) {
        console.log('=== openModal вызван ===', movie);
        
        if (!modal) {
            console.error('Модальное окно не найдено');
            return;
        }
        
        // Если передан объект фильма, используем его напрямую
        if (movie && movie.id) {
            console.log('openModal вызван с фильмом:', movie.title, 'ID:', movie.id);
            // Используем переданный объект фильма напрямую, не ищем его снова
            loadMovieSessions(movie);
        } else {
            console.warn('openModal вызван без объекта фильма');
        }
        
        modal.classList.remove('booking-modal--hidden');
        document.body.style.overflow = 'hidden';
        // Анимация появления
        const dialog = modal.querySelector('.booking-modal__dialog');
        if (dialog) {
            dialog.style.opacity = '0';
            dialog.style.transform = 'scale(0.95) translateY(20px)';
            setTimeout(() => {
                dialog.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                dialog.style.opacity = '1';
                dialog.style.transform = 'scale(1) translateY(0)';
            }, 10);
        }
        
        // Переключаемся на вкладку "Сеанс"
        switchTab('session');
    }
    
    // Функция извлечения RuTube ID из URL
    function getRuTubeId(url) {
        if (!url) return null;
        // Очищаем URL от пробелов и лишних символов
        url = url.trim();
        const patterns = [
            /rutube\.ru\/video\/([^\/\?\n&#]+)/,
            /rutube\.ru\/play\/embed\/([^\/\?\n&#]+)/,
            /rutube\.ru\/video\/embed\/([^\/\?\n&#]+)/
        ];
        for (const pattern of patterns) {
            const match = url.match(pattern);
            if (match && match[1]) {
                // Очищаем ID от лишних символов
                return match[1].trim();
            }
        }
        return null;
    }
    
    // Функция проверки, является ли URL embed-ссылкой
    function isEmbedUrl(url) {
        if (!url) return false;
        return url.includes('rutube.ru/play/embed/') || 
               url.includes('rutube.ru/video/embed/') ||
               url.includes('player.vimeo.com/video/');
    }

    // Функция открытия трейлера
    function openTrailerModal(videoUrl, movieTitle = '') {
        console.log('openTrailerModal вызвана:', videoUrl, movieTitle);
        if (!videoUrl) {
            console.error('URL трейлера не указан');
            return;
        }

        // Очищаем URL от пробелов и лишних символов
        videoUrl = videoUrl.trim();

        // Создаем модальное окно для трейлера, если его еще нет
        let trailerModal = document.getElementById('booking-trailer-modal');
        if (!trailerModal) {
            trailerModal = document.createElement('div');
            trailerModal.id = 'booking-trailer-modal';
            trailerModal.className = 'trailer-modal';
            trailerModal.style.display = 'none';
            document.body.appendChild(trailerModal);
        }
        
        // Проверяем тип URL
        let videoHtml = '';
        
        if (isEmbedUrl(videoUrl)) {
            // Если это уже embed URL (RuTube embed или Vimeo), используем напрямую
            videoHtml = `
                <iframe 
                    id="booking-trailer-video"
                    class="trailer-modal__video trailer-modal__video--iframe"
                    src="${videoUrl}"
                    frameborder="0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    allowfullscreen
                    style="width: 100%; height: 100%; border: none;">
                </iframe>
            `;
        } else {
            // Пытаемся извлечь RuTube ID из обычного URL
            const rutubeId = getRuTubeId(videoUrl);
            if (rutubeId) {
                // Используем RuTube embed URL с параметрами для показа контролов
                videoHtml = `
                    <iframe 
                        id="booking-trailer-video"
                        class="trailer-modal__video trailer-modal__video--iframe"
                        src="https://rutube.ru/play/embed/${rutubeId}?autoplay=1&controls=1"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen
                        style="width: 100%; height: 100%; border: none;">
                    </iframe>
                `;
            } else {
                // Используем HTML5 video для прямых ссылок на видео
                videoHtml = `
                    <video 
                        id="booking-trailer-video"
                        class="trailer-modal__video trailer-modal__video--html5"
                        controls
                        controlsList="nodownload"
                        preload="metadata"
                        playsinline
                        autoplay
                        style="width: 100%; height: 100%;">
                        <source src="${videoUrl}" type="video/mp4">
                        Ваш браузер не поддерживает воспроизведение видео.
                    </video>
                `;
            }
        }
        
        trailerModal.innerHTML = `
            <div class="trailer-modal__backdrop"></div>
            <div class="trailer-modal__content">
                <button class="trailer-modal__close">×</button>
                <div class="trailer-modal__video-wrapper">
                    ${videoHtml}
                    ${movieTitle ? `<div class="trailer-modal__title">${movieTitle}</div>` : ''}
                </div>
            </div>
        `;
        
        // Обработчики закрытия
        const backdrop = trailerModal.querySelector('.trailer-modal__backdrop');
        const closeBtn = trailerModal.querySelector('.trailer-modal__close');
        const video = trailerModal.querySelector('#booking-trailer-video');
        
        function closeTrailer() {
            // Останавливаем видео (для HTML5 video)
            if (video && video.tagName === 'VIDEO') {
                video.pause();
                video.currentTime = 0;
            }
            // Для YouTube iframe удаляем src, чтобы остановить воспроизведение
            if (video && video.tagName === 'IFRAME') {
                video.src = '';
            }
            trailerModal.style.display = 'none';
            document.body.style.overflow = '';
        }
        
        backdrop.addEventListener('click', closeTrailer);
        closeBtn.addEventListener('click', closeTrailer);
        
        // Автовоспроизведение при открытии
        trailerModal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Пытаемся запустить воспроизведение только для HTML5 video элементов
        if (video && video.tagName === 'VIDEO' && typeof video.play === 'function') {
            video.play().catch(e => {
                console.log('Автовоспроизведение заблокировано браузером');
            });
        }
        // Для iframe автовоспроизведение уже включено через параметр autoplay=1 в src
    }

    // Экспортируем функции глобально
    window.openBookingModal = openModal;
    window.loadBookingMovieSessions = loadMovieSessions;
    window.loadBookingSession = loadSession;
    window.switchBookingTab = switchTab;
    window.openTrailerModal = openTrailerModal;
    console.log('Функции экспортированы в window:', {
        openBookingModal: typeof window.openBookingModal,
        openTrailerModal: typeof window.openTrailerModal
    });
    console.log('Функции экспортированы в window:', {
        openBookingModal: typeof window.openBookingModal,
        openTrailerModal: typeof window.openTrailerModal
    });
    window.openTrailerModal = openTrailerModal;

    function closeModal() {
        modal.classList.add('booking-modal--hidden');
        document.body.style.overflow = '';
        selectedSeats.clear();
        currentMovie = null;
        currentSession = null;
        allSessions = [];
        renderSelected();
        seatsContainer.innerHTML = '';
        sessionInfoEl.innerHTML = '';
        timeNavEl.innerHTML = '';
        moviePosterEl.innerHTML = '';
        movieInfoEl.innerHTML = '';
        sessionsListEl.innerHTML = '';
        switchTab('session');
    }

    function renderSelected() {
        if (!selectedListEl) return;
        
        selectedListEl.innerHTML = '';
        if (selectedSeats.size === 0) {
            selectedListEl.innerHTML = '<div class="booking-selected-empty">Пока ничего не выбрано.</div>';
        } else {
            selectedSeats.forEach(info => {
                const div = document.createElement('div');
                div.className = 'booking-selected-item';
                div.innerHTML = `
                    <div>Ряд ${info.row}, место ${info.num}</div>
                    <div>${info.price.toFixed(0)} ₽</div>
                `;
                selectedListEl.appendChild(div);
            });
        }
        if (countEl && totalEl) {
        let count = 0;
        let total = 0;
        selectedSeats.forEach(info => {
            count++;
            total += info.price;
        });
        countEl.textContent = count;
        totalEl.textContent = total.toFixed(0);
            if (nextBtn) {
        nextBtn.disabled = count === 0;
            }
        }
    }

    function zoneFactor(zone) {
        if (zone === 2) return 1.1;
        if (zone === 3) return 1.2;
        return 1.0;
    }

    // Загрузка всех сеансов для фильма
    function loadMovieSessions(movieIdOrMovie) {
        // Если передан объект фильма, используем его напрямую
        let movie = null;
        if (typeof movieIdOrMovie === 'object' && movieIdOrMovie.id) {
            // Передан объект фильма - используем его напрямую
            movie = movieIdOrMovie;
            console.log('loadMovieSessions: используем переданный объект фильма:', movie.title, 'ID:', movie.id);
        } else {
            // Передан ID - ищем фильм в moviesById
            const movieId = typeof movieIdOrMovie === 'number' ? movieIdOrMovie : parseInt(movieIdOrMovie);
            movie = moviesById[movieId];
            console.log('loadMovieSessions: ищем фильм по ID:', movieId, 'Найден:', movie ? movie.title : 'не найден');
        }
        
        if (!movie) {
            console.error('Фильм не найден:', movieIdOrMovie);
            return;
        }
        console.log('loadMovieSessions: загружаем сеансы для фильма:', movie.title, 'ID:', movie.id);
        currentMovie = movie;
        allSessions = movie.allSessions || movie.sessions || [];

        // Постер фильма
        const poster = movie.poster || 'https://via.placeholder.com/200x300.png?text=Poster';
        moviePosterEl.innerHTML = `<img src="${poster}" alt="${movie.title}">`;

        // Информация о фильме
        movieInfoEl.innerHTML = `
            <h2 class="booking-movie-info__title">${movie.title}</h2>
            <div class="booking-movie-info__meta">
                ${movie.genre} · ${movie.duration} мин · ${movie.age}
            </div>
            <div class="booking-movie-info__description">
                ${movie.description || 'Описание фильма будет здесь...'}
            </div>
            ${movie.teaser_url ? `<button type="button" class="booking-trailer-btn" data-video-url="${movie.teaser_url}">
                ▶ Смотреть трейлер
            </button>` : ''}
        `;
        
        // Обработчик клика на кнопку трейлера
        if (movie.teaser_url) {
            const trailerBtn = movieInfoEl.querySelector('.booking-trailer-btn');
            if (trailerBtn) {
                trailerBtn.addEventListener('click', () => {
                    openTrailerModal(movie.teaser_url, movie.title);
                });
            }
        }

        // Группировка сеансов по датам
        const sessionsByDate = {};
        const dateOrder = []; // Массив для сохранения порядка дат
        
        allSessions.forEach(session => {
            const date = new Date(session.start_iso);
            // Форматируем дату: "завтра, 6 декабря" или "7 декабря"
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const sessionDate = new Date(date);
            sessionDate.setHours(0, 0, 0, 0);
            
            let dateKey;
            const diffDays = Math.round((sessionDate - today) / (1000 * 60 * 60 * 24));
            if (diffDays === 0) {
                dateKey = 'сегодня, ' + date.toLocaleDateString('ru-RU', { day: 'numeric', month: 'long' });
            } else if (diffDays === 1) {
                dateKey = 'завтра, ' + date.toLocaleDateString('ru-RU', { day: 'numeric', month: 'long' });
            } else {
                dateKey = date.toLocaleDateString('ru-RU', { day: 'numeric', month: 'long' });
            }
            
            if (!sessionsByDate[dateKey]) {
                sessionsByDate[dateKey] = [];
                dateOrder.push({ key: dateKey, date: sessionDate }); // Сохраняем дату для сортировки
            }
            sessionsByDate[dateKey].push(session);
        });

        // Сортируем даты по хронологическому порядку
        dateOrder.sort((a, b) => a.date - b.date);
        
        // Сортируем сеансы внутри каждой даты по времени
        dateOrder.forEach(item => {
            sessionsByDate[item.key].sort((a, b) => {
                return new Date(a.start_iso) - new Date(b.start_iso);
            });
        });

        // Рендер списка сеансов
        sessionsListEl.innerHTML = '';
        dateOrder.forEach(item => {
            const dateKey = item.key;
            const dateDiv = document.createElement('div');
            dateDiv.className = 'booking-sessions-date';
            dateDiv.innerHTML = `<div class="booking-sessions-date__label">${dateKey}</div>`;
            
            const timesDiv = document.createElement('div');
            timesDiv.className = 'booking-sessions-times';
            
            sessionsByDate[dateKey].forEach(session => {
                const btn = document.createElement('button');
                btn.className = 'booking-session-time-btn';
                btn.innerHTML = `
                    ${session.start_time}<br>
                    <small>от ${session.price} ₽, зал ${session.hall}</small>
                `;
                btn.addEventListener('click', () => {
                    loadSession(session.id);
                    // Автоматический переход на вкладку "Места" после выбора сеанса
                    setTimeout(() => {
                        switchTab('seats');
                    }, 300);
                });
                timesDiv.appendChild(btn);
            });
            
            dateDiv.appendChild(timesDiv);
            sessionsListEl.appendChild(dateDiv);
        });
    }

    function loadSession(sessionId) {
        seatsContainer.innerHTML = '<div class="booking-loading">Загрузка схемы зала...</div>';

        fetch('/api/session_seats.php?session_id=' + sessionId)
            .then(r => {
                if (!r.ok) {
                    throw new Error('Ошибка сети');
                }
                return r.json();
            })
            .then(data => {
                if (data.error) {
                    const message = data.message || 'Ошибка загрузки данных.';
                    seatsContainer.innerHTML = `<div class="booking-error">${message}</div>`;
                    if (data.error === 'no_seats') {
                        seatsContainer.innerHTML += '<div style="margin-top: 12px; font-size: 13px; color: var(--text-muted);">В этом зале еще не настроены места. Обратитесь к администратору.</div>';
                    }
                    return;
                }
                if (!data.rows || data.rows.length === 0) {
                    seatsContainer.innerHTML = '<div class="booking-error">В этом зале нет мест.</div>';
                    return;
                }
                currentSession = data.session;
                selectedSeats.clear();

                // Обновляем цены в легенде
                const basePrice = parseFloat(data.session.base_price) || 0;
                const legendEl = document.querySelector('.booking-legend');
                if (legendEl) {
                    const price1 = Math.round(basePrice * zoneFactor(1));
                    const price2 = Math.round(basePrice * zoneFactor(2));
                    const price3 = Math.round(basePrice * zoneFactor(3));
                    legendEl.innerHTML = `
                        <span><span class="legend-box legend-box--zone1"></span> <span class="legend-price">${price1}₽</span></span>
                        <span><span class="legend-box legend-box--zone2"></span> <span class="legend-price">${price2}₽</span></span>
                        <span><span class="legend-box legend-box--zone3"></span> <span class="legend-price">${price3}₽</span></span>
                        <span><span class="legend-box legend-box--busy"></span> занято</span>
                    `;
                }

                // Информация о сеансе
                sessionInfoEl.innerHTML = `
                    <div class="booking-session-line">
                        <div>
                            <div class="booking-session-title">${data.session.title}</div>
                            <div class="booking-session-meta">
                                Длительность: ${data.session.duration} мин<br>
                                Реклама: 10 мин 31 сек<br>
                                ${data.session.age} · 2D · Зал ${data.session.hall_name}
                            </div>
                        </div>
                    </div>
                `;

                // Навигация по времени
                const currentIndex = allSessions.findIndex(s => s.id === sessionId);
                const prevSession = currentIndex > 0 ? allSessions[currentIndex - 1] : null;
                const nextSession = currentIndex < allSessions.length - 1 ? allSessions[currentIndex + 1] : null;
                
                timeNavEl.innerHTML = `
                    ${prevSession ? `<button class="booking-time-nav__prev">← ${prevSession.start_time}</button>` : '<span></span>'}
                    <div class="booking-time-nav__current">
                        <div class="booking-time-nav__time">${data.session.time}</div>
                        <div class="booking-time-nav__date">${data.session.date}</div>
                    </div>
                    ${nextSession ? `<button class="booking-time-nav__next">${nextSession.start_time} →</button>` : '<span></span>'}
                `;
                
                if (prevSession) {
                    timeNavEl.querySelector('.booking-time-nav__prev').addEventListener('click', () => {
                        loadSession(prevSession.id);
                    });
                }
                if (nextSession) {
                    timeNavEl.querySelector('.booking-time-nav__next').addEventListener('click', () => {
                        loadSession(nextSession.id);
                    });
                }

                // Схема мест
                seatsContainer.innerHTML = '';
                data.rows.forEach(row => {
                    const rowEl = document.createElement('div');
                    rowEl.className = 'booking-row';
                    const labelLeft = document.createElement('div');
                    labelLeft.className = 'booking-row-label';
                    labelLeft.textContent = row.row_number;
                    const seatsWrap = document.createElement('div');
                    seatsWrap.className = 'booking-row-seats';
                    const labelRight = document.createElement('div');
                    labelRight.className = 'booking-row-label';
                    labelRight.textContent = row.row_number;

                    row.seats.forEach(s => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        let classes = 'seat seat--zone' + s.price_zone;
                        if (s.is_taken) classes += ' seat--busy';
                        btn.className = classes;
                        btn.textContent = s.seat_number;
                        btn.dataset.id = s.id;
                        btn.dataset.row = row.row_number;
                        btn.dataset.num = s.seat_number;
                        btn.dataset.zone = s.price_zone;

                        if (!s.is_taken) {
                            btn.addEventListener('click', () => {
                                const id = s.id;
                                if (selectedSeats.has(id)) {
                                    selectedSeats.delete(id);
                                    btn.classList.remove('seat--active');
                                    // Анимация снятия выбора
                                    btn.style.transform = 'scale(1)';
                                } else {
                                    const base = parseFloat(data.session.base_price);
                                    const price = base * zoneFactor(s.price_zone);
                                    selectedSeats.set(id, {
                                        row: row.row_number,
                                        num: s.seat_number,
                                        price: price,
                                    });
                                    btn.classList.add('seat--active');
                                    // Анимация выбора
                                    btn.style.transform = 'scale(1.3)';
                                    setTimeout(() => {
                                        btn.style.transform = 'scale(1.2)';
                                    }, 200);
                                }
                                renderSelected();
                            });
                        }

                        seatsWrap.appendChild(btn);
                    });

                    rowEl.appendChild(labelLeft);
                    rowEl.appendChild(seatsWrap);
                    rowEl.appendChild(labelRight);
                    seatsContainer.appendChild(rowEl);
                });

                renderSelected();
            })
            .catch((error) => {
                console.error('Ошибка загрузки мест:', error);
                seatsContainer.innerHTML = '<div class="booking-error">Ошибка загрузки данных. Проверьте консоль браузера для деталей.</div>';
            });
    }

    function renderPaymentTab() {
        if (!currentSession || selectedSeats.size === 0) return;

        const seatIds = Array.from(selectedSeats.keys());
        let total = 0;
        const orderItems = [];
        
        selectedSeats.forEach((info, id) => {
            total += info.price;
            orderItems.push({
                text: `Ряд ${info.row}, Место ${info.num}`,
                price: info.price
            });
        });

        paySessionId.value = currentSession.id;
        paySeatIds.value = seatIds.join(',');
        
        // Сбрасываем промокод при изменении мест
        appliedPromocode = null;
        appliedDiscount = 0;
        if (promoCodeInput) promoCodeInput.value = '';
        
        // Скрываем статус промокода
        const promoStatus = document.getElementById('promo-status');
        if (promoStatus) promoStatus.style.display = 'none';
        
        // Сбрасываем скрытые поля промокода
        const payPromocodeId = document.getElementById('pay-promocode-id');
        const payDiscountAmount = document.getElementById('pay-discount-amount');
        if (payPromocodeId) payPromocodeId.value = '';
        if (payDiscountAmount) payDiscountAmount.value = '';
        
        // Сохраняем исходную сумму без скидки в скрытое поле
        const originalTotalInput = document.getElementById('pay-original-total');
        if (originalTotalInput) {
            originalTotalInput.value = total.toFixed(0);
        }
        
        if (payTotal) {
            payTotal.value = total.toFixed(0);
        }
        
        updatePaymentTotal();

        // Детали заказа
        if (paymentOrderItems) {
            paymentOrderItems.innerHTML = `
                <div class="payment-order-item">
                    <span>${selectedSeats.size} билет</span>
                </div>
                ${orderItems.map(item => `
                    <div class="payment-order-item">
                        <span>${item.text}</span>
                        <span>${item.price.toFixed(0)} ₽</span>
                    </div>
                `).join('')}
            `;
        }

        // Информация о сеансе для оплаты
        if (paymentSessionInfo) {
            paymentSessionInfo.innerHTML = `
                <div class="booking-session-line">
                    <div>
                        <div class="booking-session-title">${currentSession.title}</div>
                        <div class="booking-session-meta">
                            ${currentSession.time} · ${currentSession.date}
                        </div>
                    </div>
                </div>
            `;
        }

        // Схема мест для оплаты (упрощенная)
        if (paymentSeatsContainer) {
            paymentSeatsContainer.innerHTML = '';
            selectedSeats.forEach((info, id) => {
                const seatEl = document.createElement('div');
                seatEl.className = 'booking-selected-item';
                seatEl.textContent = `Ряд ${info.row}, Место ${info.num}`;
                paymentSeatsContainer.appendChild(seatEl);
            });
        }

        // Валидация формы
        validatePaymentForm();
    }

    // Делаем функции доступными глобально
    window.loadMoviesToMap = loadMoviesToMap;
    
    // Функция инициализации кликов по карточкам фильмов
    function initMovieCards() {
        const cards = document.querySelectorAll('.movie-card');
        console.log('Инициализация карточек фильмов:', cards.length);
        
        cards.forEach(card => {
            card.addEventListener('click', function(e) {
                // Не переходим, если кликнули на кнопку избранного или другие интерактивные элементы
                if (e.target.closest('.watchlist-btn') || 
                    e.target.closest('button') || 
                    e.target.tagName === 'BUTTON') {
                    return;
                }
                
                e.preventDefault();
                e.stopPropagation();
                
                const movieId = parseInt(card.dataset.movieId);
                console.log('Клик по карточке фильма, ID:', movieId);
                
                if (movieId) {
                    // Сначала ищем в moviesById
                    let movie = moviesById[movieId];
                    
                    // Если не нашли, ищем в CINEMA_DATA
                    if (!movie && window.CINEMA_DATA) {
                        if (window.CINEMA_DATA.movies) {
                            movie = window.CINEMA_DATA.movies.find(m => {
                                const mId = typeof m.id === 'number' ? m.id : parseInt(m.id);
                                return mId === movieId;
                            });
                        }
                        if (!movie && window.CINEMA_DATA.allMovies) {
                            movie = window.CINEMA_DATA.allMovies.find(m => {
                                const mId = typeof m.id === 'number' ? m.id : parseInt(m.id);
                                return mId === movieId;
                            });
                        }
                    }
                    
                    if (movie && window.openBookingModal) {
                        console.log('Открытие модального окна для фильма:', movie.title);
                        window.openBookingModal(movie);
                    } else {
                        console.error('Фильм не найден или функция openBookingModal недоступна', {
                            movieId: movieId,
                            movie: movie,
                            openBookingModal: typeof window.openBookingModal
                        });
                    }
                }
            });
        });
    }
    
    // Делаем функцию доступной глобально
    window.initMovieCards = initMovieCards;
    
    // Инициализируем клики по карточкам после загрузки DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(initMovieCards, 200);
        });
    } else {
        setTimeout(initMovieCards, 200);
    }

    // Клик по кнопкам времени на странице фильма
    document.querySelectorAll('.session-time-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const sessionId = parseInt(btn.dataset.sessionId);
            const movieId = parseInt(btn.dataset.movieId);
            if (movieId && sessionId) {
                openModal();
                loadMovieSessions(movieId);
                setTimeout(() => {
                    loadSession(sessionId);
                    // Автоматический переход на вкладку "Места" после загрузки сеанса
                    setTimeout(() => {
                        switchTab('seats');
                    }, 300);
                }, 100);
            }
        });
    });


    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        // Закрываем модальное окно при клике на backdrop или на сам modal (но не на dialog)
        if (e.target.classList.contains('booking-modal__backdrop') || 
            (e.target === modal && !e.target.closest('.booking-modal__dialog'))) {
            closeModal();
        }
    });

    // Предотвращаем закрытие при клике внутри dialog
    const dialog = modal.querySelector('.booking-modal__dialog');
    if (dialog) {
        dialog.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    }

    // Переход к оплате
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (!currentSession || selectedSeats.size === 0) return;
            renderPaymentTab();
            setTimeout(() => {
                switchTab('payment');
            }, 300);
        });
    }

    // Применение промокода
    const applyPromoBtn = document.getElementById('apply-promo');
    const promoCodeInput = document.getElementById('promo-code');
    let appliedPromocode = null;
    let appliedDiscount = 0;
    
    if (applyPromoBtn && promoCodeInput) {
        applyPromoBtn.addEventListener('click', () => {
            const promoCode = promoCodeInput.value.trim().toUpperCase();
            const promoStatus = document.getElementById('promo-status');
            
            if (!promoCode) {
                showPromoStatus('Введите промокод', 'error');
                return;
            }
            
            const originalTotalInput = document.getElementById('pay-original-total');
            const currentTotal = originalTotalInput ? parseFloat(originalTotalInput.value) : parseFloat(payTotal.value) || 0;
            if (currentTotal <= 0) {
                showPromoStatus('Сначала выберите места', 'error');
                return;
            }
            
            // Показываем загрузку
            showPromoStatus('Проверка промокода...', 'loading');
            
            // Проверяем промокод через API
            fetch(`/api/check_promocode.php?code=${encodeURIComponent(promoCode)}&total=${currentTotal}`)
                .then(r => r.json())
                .then(data => {
                    if (data.error) {
                        showPromoStatus(data.message || 'Промокод недействителен', 'error');
                        appliedPromocode = null;
                        appliedDiscount = 0;
                        updatePaymentTotal();
                    } else {
                        appliedPromocode = {
                            id: data.promocode_id,
                            code: data.code,
                            discount: data.discount
                        };
                        appliedDiscount = data.discount;
                        
                        // Обновляем скрытые поля
                        const payPromocodeId = document.getElementById('pay-promocode-id');
                        const payDiscountAmount = document.getElementById('pay-discount-amount');
                        if (payPromocodeId) payPromocodeId.value = data.promocode_id;
                        if (payDiscountAmount) payDiscountAmount.value = data.discount;
                        
                        showPromoStatus(data.message, 'success');
                        updatePaymentTotal();
                    }
                })
                .catch(() => {
                    showPromoStatus('Ошибка при проверке промокода', 'error');
                });
        });
        
        // Функция для отображения статуса промокода
        function showPromoStatus(message, type) {
            const promoStatus = document.getElementById('promo-status');
            if (!promoStatus) return;
            
            promoStatus.textContent = message;
            promoStatus.className = 'promo-status promo-status--' + type;
            promoStatus.style.display = 'block';
            
            // Автоматически скрываем сообщение об успехе через 5 секунд
            if (type === 'success') {
                setTimeout(() => {
                    if (promoStatus.textContent === message) {
                        promoStatus.style.display = 'none';
                    }
                }, 5000);
            }
        }
    }
    
    function updatePaymentTotal() {
        const originalTotalInput = document.getElementById('pay-original-total');
        let originalTotal = 0;
        
        if (originalTotalInput && originalTotalInput.value) {
            originalTotal = parseFloat(originalTotalInput.value) || 0;
        } else if (payTotal && payTotal.value) {
            originalTotal = parseFloat(payTotal.value) || 0;
        }
        
        // Если все еще 0, пытаемся получить из выбранных мест
        if (originalTotal === 0 && selectedSeats.size > 0) {
            selectedSeats.forEach((info) => {
                originalTotal += info.price || 0;
            });
        }
        
        const finalTotal = Math.max(0, originalTotal - appliedDiscount);
        
        if (paymentTotalAmount) {
            if (appliedDiscount > 0 && originalTotal > 0) {
                paymentTotalAmount.innerHTML = `
                    <div style="text-decoration: line-through; color: var(--text-muted); font-size: 14px;">
                        ${originalTotal.toFixed(0)} ₽
                    </div>
                    <div style="color: var(--accent); font-size: 18px;">
                        ${finalTotal.toFixed(0)} ₽
                    </div>
                    <div style="color: var(--text-muted); font-size: 12px; margin-top: 4px;">
                        Скидка: -${appliedDiscount.toFixed(0)} ₽
                    </div>
                `;
            } else if (originalTotal > 0) {
                paymentTotalAmount.textContent = originalTotal.toFixed(0) + ' ₽';
            } else {
                paymentTotalAmount.textContent = '0 ₽';
            }
        }
        
        // Обновляем скрытое поле для отправки (итоговая сумма с учетом скидки)
        if (payTotal) {
            payTotal.value = finalTotal.toFixed(0);
        }
        
        // Обновляем исходную сумму, если поле существует
        if (originalTotalInput && originalTotal > 0) {
            originalTotalInput.value = originalTotal.toFixed(0);
        }
    }

    // Валидация формы оплаты
    if (paymentForm) {
        const nameInput = paymentForm.querySelector('input[name="customer_name"]');
        const phoneInput = paymentForm.querySelector('input[name="customer_phone"]');
        const emailInput = paymentForm.querySelector('input[name="customer_email"]');
        
        if (nameInput) {
            nameInput.addEventListener('input', validatePaymentForm);
        }
        if (phoneInput) {
            phoneInput.addEventListener('input', validatePaymentForm);
        }
        if (emailInput) {
            emailInput.addEventListener('input', validatePaymentForm);
        }
    }

    function validatePaymentForm() {
        if (!paymentForm) return;
        
        const name = paymentForm.querySelector('input[name="customer_name"]')?.value.trim();
        const phone = paymentForm.querySelector('input[name="customer_phone"]')?.value.trim();
        const email = paymentForm.querySelector('input[name="customer_email"]')?.value.trim();
        
        const isValid = name && phone && email && selectedSeats.size > 0;
        if (paymentSubmitBtn) {
            paymentSubmitBtn.disabled = !isValid;
        }
    }

    // Кнопка "Назад" на вкладке оплаты
    const backBtn = document.getElementById('booking-back-btn');
    if (backBtn) {
        backBtn.addEventListener('click', () => {
            switchTab('seats');
        });
    }
})(); // eslint-disable-line
// Закрытие первой основной IIFE

// КАЛЕНДАРЬ - МОДАЛЬНОЕ ОКНО
(function() {
    function initCalendar() {
        console.log('=== Инициализация календаря ===');
        const calendarBtn = document.getElementById('calendar-btn');
        const calendarModal = document.getElementById('calendar-modal');
        
        if (!calendarBtn) {
            console.warn('Кнопка календаря не найдена');
            return false;
        }
        
        if (!calendarModal) {
            console.warn('Модальное окно календаря не найдено');
            return false;
        }
        
        const calendarClose = document.getElementById('calendar-close');
        const calendarBackdrop = calendarModal.querySelector('.calendar-modal__backdrop');

        console.log('Элементы календаря найдены:', {
            calendarBtn: !!calendarBtn,
            calendarModal: !!calendarModal,
            calendarClose: !!calendarClose,
            calendarBackdrop: !!calendarBackdrop
        });

        console.log('Настройка обработчиков календаря');
        
        // Удаляем старые обработчики, если есть
        const newBtn = calendarBtn.cloneNode(true);
        calendarBtn.parentNode.replaceChild(newBtn, calendarBtn);
        
        newBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Клик по кнопке календаря');
            calendarModal.classList.remove('calendar-modal--hidden');
            document.body.style.overflow = 'hidden';
        });

        if (calendarClose) {
            calendarClose.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Закрытие календаря');
                calendarModal.classList.add('calendar-modal--hidden');
                document.body.style.overflow = '';
            });
        }

        if (calendarBackdrop) {
            calendarBackdrop.addEventListener('click', function(e) {
                e.preventDefault();
                console.log('Закрытие календаря по клику на backdrop');
                calendarModal.classList.add('calendar-modal--hidden');
                document.body.style.overflow = '';
            });
        }

        // Закрытие по ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !calendarModal.classList.contains('calendar-modal--hidden')) {
                calendarModal.classList.add('calendar-modal--hidden');
                document.body.style.overflow = '';
            }
        });
        
        console.log('✓ Календарь инициализирован успешно');
        return true;
    }
    
    function tryInitCalendar(attempt = 0) {
        const maxAttempts = 10;
        
        function doInit() {
            const result = initCalendar();
            if (!result && attempt < maxAttempts) {
                console.log(`Повторная попытка инициализации календаря (${attempt + 1}/${maxAttempts})`);
                setTimeout(() => tryInitCalendar(attempt + 1), 500);
            } else if (!result) {
                console.error('Не удалось инициализировать календарь после', maxAttempts, 'попыток');
            }
        }
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(doInit, 500);
            });
        } else {
            setTimeout(doInit, 500);
        }
    }
    
    // Запускаем инициализацию календаря
    tryInitCalendar();
})();

// МОБИЛЬНОЕ МЕНЮ
(function() {
    function initMobileMenu() {
        console.log('=== Инициализация мобильного меню ===');
        const menuBtn = document.getElementById('menu-btn');
        const topbarNav = document.querySelector('.topbar__nav');
        
        if (!menuBtn) {
            console.warn('Кнопка меню не найдена');
            return false;
        }
        
        if (!topbarNav) {
            console.warn('Навигация не найдена');
            return false;
        }
        
        console.log('Элементы меню найдены');
        console.log('Настройка обработчиков мобильного меню');
        
        // Удаляем старые обработчики, если есть
        const newMenuBtn = menuBtn.cloneNode(true);
        menuBtn.parentNode.replaceChild(newMenuBtn, menuBtn);
        
        newMenuBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Клик по кнопке меню');
            topbarNav.classList.toggle('topbar__nav--mobile-open');
            newMenuBtn.classList.toggle('topbar__icon-btn--active');
        });
        
        // Закрытие меню при клике вне его
        document.addEventListener('click', function(e) {
            if (!topbarNav.contains(e.target) && !newMenuBtn.contains(e.target)) {
                topbarNav.classList.remove('topbar__nav--mobile-open');
                newMenuBtn.classList.remove('topbar__icon-btn--active');
            }
        });
        
        // Закрытие меню при клике на ссылку
        topbarNav.querySelectorAll('.topbar__link').forEach(link => {
            link.addEventListener('click', function() {
                topbarNav.classList.remove('topbar__nav--mobile-open');
                newMenuBtn.classList.remove('topbar__icon-btn--active');
            });
        });
        
        console.log('✓ Мобильное меню инициализировано успешно');
        return true;
    }
    
    function tryInitMobileMenu(attempt = 0) {
        const maxAttempts = 10;
        
        function doInit() {
            const result = initMobileMenu();
            if (!result && attempt < maxAttempts) {
                console.log(`Повторная попытка инициализации меню (${attempt + 1}/${maxAttempts})`);
                setTimeout(() => tryInitMobileMenu(attempt + 1), 500);
            } else if (!result) {
                console.error('Не удалось инициализировать меню после', maxAttempts, 'попыток');
            }
        }
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(doInit, 500);
            });
        } else {
            setTimeout(doInit, 500);
        }
    }
    
    // Запускаем инициализацию мобильного меню
    tryInitMobileMenu();
})();

// Инициализация карусели баннеров и меню жанров
// ВАЖНО: Эта функция должна быть внутри первой IIFE, но она объявлена здесь
// из-за структуры кода. Она будет доступна через замыкание.
(function() {
    // Инициализация карусели баннеров и меню жанров (внутри первой IIFE)
    function initHeroBanner() {
        console.log('=== Инициализация карусели баннеров ===');
        const banner = document.querySelector('.hero-banner');
        if (!banner) {
            console.warn('Баннер не найден');
            return false;
        }

        const slides = banner.querySelectorAll('.hero-banner__slide');
        const dots = banner.querySelectorAll('.hero-banner__dot');
        const prevBtn = banner.querySelector('.hero-banner__arrow--prev');
        const nextBtn = banner.querySelector('.hero-banner__arrow--next');

        console.log('Элементы карусели:', {
            slides: slides.length,
            dots: dots.length,
            prevBtn: !!prevBtn,
            nextBtn: !!nextBtn
        });

        if (slides.length === 0) {
            console.warn('Слайды не найдены');
            return false;
        }
        
        if (!prevBtn || !nextBtn) {
            console.warn('Стрелки навигации не найдены');
        }

        let currentSlide = 0;
        let autoSlideInterval = null;

        // Обработчик клика на слайд для открытия модального окна
        // ВАЖНО: берем данные из АКТИВНОГО слайда, а не из того, на который кликнули
        banner.addEventListener('click', (e) => {
            // Не открываем модальное окно при клике на кнопки навигации
            if (e.target.closest('.hero-banner__arrow') || e.target.closest('.hero-banner__dot')) {
                return;
            }
            
            // Находим активный слайд
            const activeSlide = banner.querySelector('.hero-banner__slide--active');
            if (!activeSlide) {
                console.error('Активный слайд не найден');
                return;
            }
            
            const movieId = parseInt(activeSlide.dataset.movieId);
            const movieTitleFromBanner = activeSlide.dataset.movieTitle || activeSlide.querySelector('.hero-banner__title')?.textContent;
            
            console.log('=== КЛИК ПО БАННЕРУ ===');
            console.log('Активный слайд:', activeSlide);
            console.log('MovieId из активного слайда:', movieId);
            console.log('Название фильма на активном слайде:', movieTitleFromBanner);
            console.log('Текст заголовка на активном слайде:', activeSlide.querySelector('.hero-banner__title')?.textContent);
            
            if (movieId && movieTitleFromBanner) {
                // Сразу ищем фильм по названию, если оно указано (более надежный способ)
                let movie = null;
                
                if (window.CINEMA_DATA) {
                    // Сначала ищем по названию - это самый надежный способ
                    if (window.CINEMA_DATA.allMovies) {
                        movie = window.CINEMA_DATA.allMovies.find(m => m.title === movieTitleFromBanner);
                    }
                    if (!movie && window.CINEMA_DATA.movies) {
                        movie = window.CINEMA_DATA.movies.find(m => m.title === movieTitleFromBanner);
                    }
                    
                    if (movie) {
                        console.log('✓ Найден фильм по названию:', movie.title, 'ID:', movie.id);
                    } else {
                        // Если не нашли по названию, ищем по ID
                        const searchId = parseInt(movieId);
                        
                        if (window.CINEMA_DATA.allMovies) {
                            movie = window.CINEMA_DATA.allMovies.find(m => {
                                const mId = typeof m.id === 'number' ? m.id : parseInt(m.id);
                                return mId === searchId;
                            });
                        }
                        
                        if (!movie && window.CINEMA_DATA.movies) {
                            movie = window.CINEMA_DATA.movies.find(m => {
                                const mId = typeof m.id === 'number' ? m.id : parseInt(m.id);
                                return mId === searchId;
                            });
                        }
                        
                        if (!movie && window.moviesById && window.moviesById[searchId]) {
                            movie = window.moviesById[searchId];
                        }
                        
                        if (movie) {
                            console.log('✓ Найден фильм по ID:', movie.title, 'ID:', movie.id);
                        }
                    }
                    
                    // Проверяем соответствие названия
                    if (movie && movie.title !== movieTitleFromBanner) {
                        console.warn('⚠ Название не совпадает! На баннере:', movieTitleFromBanner, 'Найден:', movie.title);
                    }
                }
                
                // Если нашли фильм, открываем модальное окно
                if (movie && window.openBookingModal) {
                    console.log('✓ Найден фильм по названию:', movie.title, 'ID:', movie.id);
                    window.openBookingModal(movie);
                } else if (window.openBookingModal) {
                    console.error('✗ Фильм не найден. ID:', movieId, 'Название:', movieTitleFromBanner);
                } else {
                    console.error('✗ Функция openBookingModal не доступна');
                }
            }
        });

        // Функция показа слайда
        function showSlide(index) {
            // Ограничиваем индекс
            if (index < 0) {
                index = slides.length - 1;
            } else if (index >= slides.length) {
                index = 0;
            }

            // Убираем активный класс со всех слайдов и точек
            slides.forEach(slide => slide.classList.remove('hero-banner__slide--active'));
            dots.forEach(dot => dot.classList.remove('hero-banner__dot--active'));

            // Добавляем активный класс текущему слайду и точке
            slides[index].classList.add('hero-banner__slide--active');
            if (dots[index]) {
                dots[index].classList.add('hero-banner__dot--active');
            }

            currentSlide = index;
        }

        // Переход к следующему слайду
        function nextSlide() {
            showSlide(currentSlide + 1);
        }

        // Переход к предыдущему слайду
        function prevSlide() {
            showSlide(currentSlide - 1);
        }

        // Обработчики для кнопок - удаляем старые и добавляем новые
        if (nextBtn) {
            // Удаляем старые обработчики
            const newNextBtn = nextBtn.cloneNode(true);
            nextBtn.parentNode.replaceChild(newNextBtn, nextBtn);
            
            newNextBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Клик по кнопке "Следующий"');
                // Останавливаем автолистание перед ручным переключением
                if (autoSlideInterval) {
                    clearInterval(autoSlideInterval);
                    autoSlideInterval = null;
                }
                nextSlide();
                resetAutoSlide();
            });
            console.log('Обработчик для кнопки "Следующий" установлен');
        } else {
            console.warn('Кнопка "Следующий" не найдена');
        }

        if (prevBtn) {
            // Удаляем старые обработчики
            const newPrevBtn = prevBtn.cloneNode(true);
            prevBtn.parentNode.replaceChild(newPrevBtn, prevBtn);
            
            newPrevBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Клик по кнопке "Предыдущий"');
                // Останавливаем автолистание перед ручным переключением
                if (autoSlideInterval) {
                    clearInterval(autoSlideInterval);
                    autoSlideInterval = null;
                }
                prevSlide();
                resetAutoSlide();
            });
            console.log('Обработчик для кнопки "Предыдущий" установлен');
        } else {
            console.warn('Кнопка "Предыдущий" не найдена');
        }

        // Обработчики для точек
        dots.forEach((dot, index) => {
            dot.addEventListener('click', (e) => {
                e.stopPropagation();
                // Останавливаем автолистание перед ручным переключением
                if (autoSlideInterval) {
                    clearInterval(autoSlideInterval);
                    autoSlideInterval = null;
                }
                showSlide(index);
                resetAutoSlide();
            });
        });

        // Автоматическое листание каждые 15 секунд
        function startAutoSlide() {
            autoSlideInterval = setInterval(() => {
                nextSlide();
            }, 15000); // 15 секунд
        }

        function resetAutoSlide() {
            if (autoSlideInterval) {
                clearInterval(autoSlideInterval);
                autoSlideInterval = null;
            }
            // Запускаем автолистание с задержкой, чтобы избежать двойного листания
            setTimeout(() => {
                startAutoSlide();
            }, 1000);
        }

        // Запускаем автоматическое листание
        startAutoSlide();
        console.log('Автолистание запущено');

        // Останавливаем автолистание при наведении
        banner.addEventListener('mouseenter', function() {
            if (autoSlideInterval) {
                clearInterval(autoSlideInterval);
                autoSlideInterval = null;
            }
        });

        // Возобновляем автолистание при уходе курсора
        banner.addEventListener('mouseleave', function() {
            startAutoSlide();
        });
        
        console.log('Карусель инициализирована успешно');
        return true;
    }
    
    // Делаем функцию доступной глобально
    window._initHeroBanner = initHeroBanner;
})();

// Возвращаемся к первой IIFE
(function() {
    // Используем функцию из предыдущего блока
    const initHeroBanner = window._initHeroBanner || function() {
        console.error('initHeroBanner не найдена');
        return false;
    };

    function initGenresDropdown() {
        const genresBtn = document.getElementById('genres-btn');
        const genresMenu = document.getElementById('genres-menu');
        const genresDropdown = genresBtn?.closest('.genres-dropdown');

        if (!genresBtn || !genresMenu || !genresDropdown) return;

        // Открытие/закрытие меню по клику
        genresBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            genresDropdown.classList.toggle('genres-dropdown--open');
        });

        // Закрытие меню при клике вне его
        document.addEventListener('click', (e) => {
            if (!genresDropdown.contains(e.target)) {
                genresDropdown.classList.remove('genres-dropdown--open');
            }
        });

        // Закрытие меню при клике на элемент меню
        const menuItems = genresMenu.querySelectorAll('.genres-dropdown__item');
        menuItems.forEach(item => {
            item.addEventListener('click', () => {
                // Небольшая задержка для визуального эффекта
                setTimeout(() => {
                    genresDropdown.classList.remove('genres-dropdown--open');
                }, 100);
            });
        });
    }

    // Инициализируем карусель и меню жанров независимо от CINEMA_DATA
    function initUI() {
        console.log('=== Инициализация UI компонентов ===');
        try {
            const bannerResult = initHeroBanner();
            if (!bannerResult) {
                console.warn('Карусель не инициализирована, повторная попытка через 500мс');
                setTimeout(() => {
                    initHeroBanner();
                }, 500);
            }
            initGenresDropdown();
            console.log('UI компоненты инициализированы');
        } catch (error) {
            console.error('Ошибка при инициализации UI:', error);
        }
    }
    
    // Инициализируем карточки фильмов после загрузки CINEMA_DATA
    function initMovieData() {
        if (window.loadMoviesToMap) {
            window.loadMoviesToMap();
        }
        
        if (!window.CINEMA_DATA) {
            console.warn('CINEMA_DATA еще не загружен, ждем...');
            setTimeout(initMovieData, 100);
            return;
        }
        
        console.log('Инициализация карточек фильмов');
        if (window.initMovieCards) {
            window.initMovieCards();
        }
    }
    
    // Инициализация при загрузке страницы
    function startInit() {
        console.log('=== Начало инициализации ===');
        console.log('readyState:', document.readyState);
        
        function doInit() {
            console.log('Выполнение инициализации...');
            try {
                initUI();
                initMovieData();
            } catch (error) {
                console.error('Ошибка при инициализации:', error);
            }
        }
        
        if (document.readyState === 'loading') {
            console.log('DOM еще загружается, ждем DOMContentLoaded');
            document.addEventListener('DOMContentLoaded', function() {
                console.log('DOM загружен, запускаем инициализацию');
                setTimeout(doInit, 500);
            });
        } else {
            console.log('DOM уже загружен, запускаем инициализацию');
            setTimeout(doInit, 500);
        }
    }
    
    // Запускаем инициализацию сразу
    startInit();
})();
// Закрытие второй IIFE с функциями инициализации

// Автодополнение поиска в header
(function() {
    const searchInput = document.getElementById('header-search-input');
    const suggestionsDiv = document.getElementById('header-search-suggestions');
    let searchTimeout = null;
    
    if (!searchInput || !suggestionsDiv) return;
    
    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        
        clearTimeout(searchTimeout);
        
        if (query.length < 2) {
            suggestionsDiv.style.display = 'none';
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(`/api/movie_search.php?q=${encodeURIComponent(query)}&limit=5`)
                .then(response => response.json())
                .then(data => {
                    if (data.movies && data.movies.length > 0) {
                        suggestionsDiv.innerHTML = data.movies.map(movie => `
                            <a href="/movie.php?id=${movie.id}" class="search-suggestion-item" style="display: flex; gap: 12px; padding: 12px; text-decoration: none; color: var(--text-main); border-bottom: 1px solid var(--border-subtle); transition: background 0.2s;">
                                <img src="${movie.poster || 'https://via.placeholder.com/40x60.png'}" alt="" style="width: 40px; height: 60px; object-fit: cover; border-radius: 4px;">
                                <div>
                                    <div style="font-weight: 600;">${movie.title}</div>
                                    <div style="font-size: 12px; color: var(--text-muted);">${movie.genre}</div>
                                </div>
                            </a>
                        `).join('');
                        suggestionsDiv.style.display = 'block';
                    } else {
                        suggestionsDiv.style.display = 'none';
                    }
                })
                .catch(() => {
                    suggestionsDiv.style.display = 'none';
                });
        }, 300);
    });
    
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !suggestionsDiv.contains(e.target)) {
            suggestionsDiv.style.display = 'none';
        }
    });
})(); // eslint-disable-line
