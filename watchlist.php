<?php
require_once __DIR__ . '/functions.php';

if (!isLoggedIn()) {
    redirect('/login.php');
}

require_once 'header.php';

$user = currentUser();

// Получаем избранные фильмы
try {
    $stmt = $pdo->prepare("
        SELECT m.*, g.name AS genre_name, w.created_at AS added_at
        FROM watchlist w
        JOIN movies m ON m.id = w.movie_id
        JOIN genres g ON g.id = m.genre_id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
    ");
    $stmt->execute([$user['id']]);
    $watchlistMovies = $stmt->fetchAll();
} catch (PDOException $e) {
    $watchlistMovies = [];
}

$pageTitle = 'Мое избранное';
?>

<h1 class="h-page">Мое избранное</h1>

<?php if (empty($watchlistMovies)): ?>
    <div class="empty-state">
        <div class="empty-state__icon">⭐</div>
        <h3 class="empty-state__title">Избранное пусто</h3>
        <p class="empty-state__text">Добавьте фильмы в избранное, чтобы не пропустить интересные сеансы</p>
        <a href="/index.php" class="seat-next-btn" style="text-decoration: none; display: inline-block; margin-top: 16px;">
            Перейти к афише
        </a>
    </div>
<?php else: ?>
    <div class="schedule__movies-grid">
        <?php foreach ($watchlistMovies as $movie): ?>
            <?php $poster = $movie['poster_url'] ?: 'https://via.placeholder.com/260x360.png?text=Poster'; ?>
            <article class="movie-card" data-movie-id="<?= $movie['id'] ?>">
                <div class="movie-card__poster-wrap">
                    <img src="<?= esc($poster) ?>" alt="<?= esc($movie['title']) ?>"
                         class="movie-card__poster">
                    <div class="movie-card__age"><?= esc($movie['age_rating']) ?></div>
                    <div class="movie-card__play-overlay">▶</div>
                    <button class="watchlist-btn watchlist-btn--active" 
                            data-movie-id="<?= $movie['id'] ?>"
                            title="Удалить из избранного">
                        <svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                        </svg>
                    </button>
                </div>
                <div class="movie-card__body">
                    <h3 class="movie-card__title"><?= esc($movie['title']) ?></h3>
                    <div class="movie-card__meta">
                        <?= esc($movie['genre_name']) ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
// Удаление из избранного
document.querySelectorAll('.watchlist-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        const movieId = this.dataset.movieId;
        
        fetch('/api/watchlist.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=remove&movie_id=${movieId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.closest('.movie-card').style.opacity = '0.5';
                setTimeout(() => {
                    this.closest('.movie-card').remove();
                    if (document.querySelectorAll('.movie-card').length === 0) {
                        location.reload();
                    }
                }, 300);
            }
        });
    });
});
</script>

<?php require 'footer.php'; ?>

