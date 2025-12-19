<?php
// footer.php
?>
    </div> <!-- .page__inner -->
</main>

<footer class="footer">
    <div class="footer__contacts">
        <div class="footer__contacts-inner">
            <div class="footer__contact-item">
                <div class="footer__contact-icon">📍</div>
                <div class="footer__contact-info">
                    <div class="footer__contact-label">Адрес</div>
                    <div class="footer__contact-value">г. Калининград, ул. Примерная, д. 1</div>
                </div>
            </div>
            <div class="footer__contact-item">
                <div class="footer__contact-icon">📞</div>
                <div class="footer__contact-info">
                    <div class="footer__contact-label">Телефон</div>
                    <div class="footer__contact-value">
                        <a href="tel:+74012345678" class="footer__contact-link">+7 (4012) 34-56-78</a>
                    </div>
                </div>
            </div>
            <div class="footer__contact-item">
                <div class="footer__contact-icon">✉️</div>
                <div class="footer__contact-info">
                    <div class="footer__contact-label">Email</div>
                    <div class="footer__contact-value">
                        <a href="mailto:info@cinemapoint.ru" class="footer__contact-link">info@cinemapoint.ru</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer__inner">
        <div class="footer__left">© 2025 CinemaPoint</div>
        <div class="footer__right">
            <a href="/news.php" class="footer__link">Новости</a>
            <a href="/visit-rules.php" class="footer__link">Правила посещения</a>
            <a href="/privacy-policy.php" class="footer__link">Политика конфиденциальности</a>
        </div>
    </div>
</footer>

<script src="/assets/js/main.js"></script>
<script src="/assets/js/init.js"></script>
<script>
// Переключение эффекта летающих частиц
(function() {
    const particlesContainer = document.getElementById('cinema-particles');
    const toggleBtn = document.getElementById('particles-toggle-btn');
    
    if (!particlesContainer || !toggleBtn) return;
    
    // Проверяем сохраненную настройку
    const particlesEnabled = localStorage.getItem('particlesEnabled') !== 'false';
    
    // Применяем сохраненную настройку
    if (!particlesEnabled) {
        particlesContainer.classList.add('cinema-particles--hidden');
        toggleBtn.style.opacity = '0.5';
    }
    
    // Обработчик клика
    toggleBtn.addEventListener('click', function() {
        const isHidden = particlesContainer.classList.contains('cinema-particles--hidden');
        
        if (isHidden) {
            // Включаем частицы
            particlesContainer.classList.remove('cinema-particles--hidden');
            toggleBtn.style.opacity = '1';
            localStorage.setItem('particlesEnabled', 'true');
        } else {
            // Выключаем частицы
            particlesContainer.classList.add('cinema-particles--hidden');
            toggleBtn.style.opacity = '0.5';
            localStorage.setItem('particlesEnabled', 'false');
        }
    });
})();
</script>
</body>
</html>
