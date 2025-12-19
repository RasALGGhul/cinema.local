// Простая и надежная инициализация всех компонентов
// Этот файл загружается после main.js

(function() {
    'use strict';
    
    console.log('=== init.js загружен ===');
    
    // Ждем полной загрузки DOM и функций из main.js
    function waitForMainJS(callback, maxAttempts) {
        maxAttempts = maxAttempts || 50;
        let attempts = 0;
        
        function check() {
            attempts++;
            // Проверяем, что функции экспортированы и не равны null
            if (window.openBookingModal && 
                typeof window.openBookingModal === 'function' && 
                window.openBookingModal !== null) {
                console.log('✓ Функции из main.js загружены (попытка', attempts, ')');
                callback();
            } else if (attempts < maxAttempts) {
                if (attempts % 10 === 0) {
                    console.log('Ожидание загрузки main.js...', attempts, '/', maxAttempts);
                }
                setTimeout(check, 100);
            } else {
                console.warn('⚠ Функции из main.js не загружены после', maxAttempts, 'попыток');
                console.warn('openBookingModal:', typeof window.openBookingModal, window.openBookingModal);
                callback();
            }
        }
        
        check();
    }
    
    // Ждем полной загрузки DOM
    function initAll() {
        console.log('=== Начало инициализации всех компонентов ===');
        console.log('DOM readyState:', document.readyState);
        console.log('openBookingModal доступна:', typeof window.openBookingModal);
        
        // Инициализация календаря
        function initCalendar() {
            const calendarBtn = document.getElementById('calendar-btn');
            const calendarModal = document.getElementById('calendar-modal');
            
            if (!calendarBtn || !calendarModal) {
                console.warn('Элементы календаря не найдены');
                return false;
            }
            
            console.log('Инициализация календаря...');
            
            calendarBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Клик по кнопке календаря');
                calendarModal.classList.remove('calendar-modal--hidden');
                document.body.style.overflow = 'hidden';
            });
            
            const calendarClose = document.getElementById('calendar-close');
            if (calendarClose) {
                calendarClose.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    calendarModal.classList.add('calendar-modal--hidden');
                    document.body.style.overflow = '';
                });
            }
            
            const calendarBackdrop = calendarModal.querySelector('.calendar-modal__backdrop');
            if (calendarBackdrop) {
                calendarBackdrop.addEventListener('click', function(e) {
                    e.preventDefault();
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
            
            console.log('✓ Календарь инициализирован');
            return true;
        }
        
        // Инициализация мобильного меню
        function initMobileMenu() {
            const menuBtn = document.getElementById('menu-btn');
            const topbarNav = document.querySelector('.topbar__nav');
            
            if (!menuBtn || !topbarNav) {
                console.warn('Элементы меню не найдены');
                return false;
            }
            
            console.log('Инициализация мобильного меню...');
            
            menuBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Клик по кнопке меню');
                topbarNav.classList.toggle('topbar__nav--mobile-open');
                menuBtn.classList.toggle('topbar__icon-btn--active');
            });
            
            // Закрытие меню при клике вне его
            document.addEventListener('click', function(e) {
                if (!topbarNav.contains(e.target) && !menuBtn.contains(e.target)) {
                    topbarNav.classList.remove('topbar__nav--mobile-open');
                    menuBtn.classList.remove('topbar__icon-btn--active');
                }
            });
            
            // Закрытие меню при клике на ссылку
            topbarNav.querySelectorAll('.topbar__link').forEach(function(link) {
                link.addEventListener('click', function() {
                    topbarNav.classList.remove('topbar__nav--mobile-open');
                    menuBtn.classList.remove('topbar__icon-btn--active');
                });
            });
            
            console.log('✓ Мобильное меню инициализировано');
            return true;
        }
        
        // Инициализация карусели баннеров
        function initHeroBanner() {
            const banner = document.querySelector('.hero-banner');
            if (!banner) {
                console.warn('Баннер не найден');
                return false;
            }
            
            const slides = banner.querySelectorAll('.hero-banner__slide');
            const dots = banner.querySelectorAll('.hero-banner__dot');
            const prevBtn = banner.querySelector('.hero-banner__arrow--prev');
            const nextBtn = banner.querySelector('.hero-banner__arrow--next');
            
            if (slides.length === 0) {
                console.warn('Слайды не найдены');
                return false;
            }
            
            console.log('Инициализация карусели...', {
                slides: slides.length,
                prevBtn: !!prevBtn,
                nextBtn: !!nextBtn
            });
            
            let currentSlide = 0;
            let autoSlideInterval = null;
            
            // Функция показа слайда
            function showSlide(index) {
                if (index < 0) {
                    index = slides.length - 1;
                } else if (index >= slides.length) {
                    index = 0;
                }
                
                slides.forEach(function(slide) {
                    slide.classList.remove('hero-banner__slide--active');
                });
                dots.forEach(function(dot) {
                    dot.classList.remove('hero-banner__dot--active');
                });
                
                slides[index].classList.add('hero-banner__slide--active');
                if (dots[index]) {
                    dots[index].classList.add('hero-banner__dot--active');
                }
                
                currentSlide = index;
            }
            
            // Обработчики для стрелок
            if (prevBtn) {
                prevBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Клик по кнопке "Предыдущий"');
                    if (autoSlideInterval) {
                        clearInterval(autoSlideInterval);
                        autoSlideInterval = null;
                    }
                    showSlide(currentSlide - 1);
                    startAutoSlide();
                });
            }
            
            if (nextBtn) {
                nextBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Клик по кнопке "Следующий"');
                    if (autoSlideInterval) {
                        clearInterval(autoSlideInterval);
                        autoSlideInterval = null;
                    }
                    showSlide(currentSlide + 1);
                    startAutoSlide();
                });
            }
            
            // Обработчики для точек
            dots.forEach(function(dot, index) {
                dot.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (autoSlideInterval) {
                        clearInterval(autoSlideInterval);
                        autoSlideInterval = null;
                    }
                    showSlide(index);
                    startAutoSlide();
                });
            });
            
            // Автолистание
            function startAutoSlide() {
                if (autoSlideInterval) {
                    clearInterval(autoSlideInterval);
                }
                autoSlideInterval = setInterval(function() {
                    showSlide(currentSlide + 1);
                }, 15000);
            }
            
            // Обработчик клика на баннер для открытия модального окна
            banner.addEventListener('click', function(e) {
                if (e.target.closest('.hero-banner__arrow') || e.target.closest('.hero-banner__dot')) {
                    return;
                }
                
                const activeSlide = banner.querySelector('.hero-banner__slide--active');
                if (!activeSlide) return;
                
                const movieId = parseInt(activeSlide.dataset.movieId);
                if (movieId && window.openBookingModal) {
                    // Ищем фильм в CINEMA_DATA
                    let movie = null;
                    if (window.CINEMA_DATA) {
                        if (window.CINEMA_DATA.allMovies) {
                            movie = window.CINEMA_DATA.allMovies.find(function(m) {
                                return (typeof m.id === 'number' ? m.id : parseInt(m.id)) === movieId;
                            });
                        }
                        if (!movie && window.CINEMA_DATA.movies) {
                            movie = window.CINEMA_DATA.movies.find(function(m) {
                                return (typeof m.id === 'number' ? m.id : parseInt(m.id)) === movieId;
                            });
                        }
                    }
                    
                    if (movie) {
                        console.log('Открытие модального окна для фильма:', movie.title);
                        window.openBookingModal(movie);
                    }
                }
            });
            
            // Запускаем автолистание
            startAutoSlide();
            
            // Останавливаем при наведении
            banner.addEventListener('mouseenter', function() {
                if (autoSlideInterval) {
                    clearInterval(autoSlideInterval);
                    autoSlideInterval = null;
                }
            });
            
            banner.addEventListener('mouseleave', function() {
                startAutoSlide();
            });
            
            console.log('✓ Карусель инициализирована');
            return true;
        }
        
        // Инициализация карточек фильмов
        function initMovieCards() {
            const cards = document.querySelectorAll('.movie-card');
            console.log('Инициализация карточек фильмов:', cards.length);
            
            cards.forEach(function(card) {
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
                    
                    if (movieId && window.openBookingModal) {
                        // Ищем фильм в CINEMA_DATA
                        let movie = null;
                        if (window.CINEMA_DATA) {
                            if (window.CINEMA_DATA.movies) {
                                movie = window.CINEMA_DATA.movies.find(function(m) {
                                    const mId = typeof m.id === 'number' ? m.id : parseInt(m.id);
                                    return mId === movieId;
                                });
                            }
                            if (!movie && window.CINEMA_DATA.allMovies) {
                                movie = window.CINEMA_DATA.allMovies.find(function(m) {
                                    const mId = typeof m.id === 'number' ? m.id : parseInt(m.id);
                                    return mId === movieId;
                                });
                            }
                        }
                        
                        // Также проверяем в window.moviesById
                        if (!movie && window.moviesById && window.moviesById[movieId]) {
                            movie = window.moviesById[movieId];
                        }
                        
                        if (movie) {
                            console.log('Открытие модального окна для фильма:', movie.title);
                            window.openBookingModal(movie);
                        } else {
                            console.error('Фильм не найден, ID:', movieId);
                        }
                    } else {
                        console.error('openBookingModal недоступна или movieId не найден');
                    }
                });
            });
            
            console.log('✓ Карточки фильмов инициализированы');
        }
        
        // Запускаем все инициализации
        initCalendar();
        initMobileMenu();
        initHeroBanner();
        
        // Инициализируем карточки фильмов с небольшой задержкой, чтобы CINEMA_DATA успел загрузиться
        setTimeout(function() {
            initMovieCards();
        }, 300);
        
        console.log('=== Инициализация завершена ===');
    }
    
    // Запускаем инициализацию после загрузки DOM и main.js
    function startInit() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                waitForMainJS(function() {
                    setTimeout(initAll, 200);
                });
            });
        } else {
            waitForMainJS(function() {
                setTimeout(initAll, 200);
            });
        }
    }
    
    startInit();
})();

