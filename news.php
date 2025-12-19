<?php
require_once 'header.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    $stmt = $pdo->prepare("
        SELECT n.*, u.name AS author_name
        FROM news n
        LEFT JOIN users u ON u.id = n.author_id
        WHERE n.is_published = 1 
          AND (n.published_at IS NULL OR n.published_at <= NOW())
        ORDER BY n.published_at DESC, n.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$perPage, $offset]);
    $news = $stmt->fetchAll();
    
    $countStmt = $pdo->query("
        SELECT COUNT(*) as total
        FROM news
        WHERE is_published = 1 
          AND (published_at IS NULL OR published_at <= NOW())
    ");
    $total = $countStmt->fetch()['total'];
    $totalPages = ceil($total / $perPage);
} catch (PDOException $e) {
    $news = [];
    $totalPages = 0;
}

$pageTitle = 'Новости и события';
?>

<h1 class="h-page">Новости и события</h1>

<?php if (empty($news)): ?>
    <div class="empty-state">
        <div class="empty-state__icon">📰</div>
        <h3 class="empty-state__title">Новостей пока нет</h3>
        <p class="empty-state__text">Следите за обновлениями</p>
    </div>
<?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 24px;">
        <?php foreach ($news as $item): ?>
            <article style="background: var(--bg-elevated); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--border-subtle);">
                <?php if ($item['image_url']): ?>
                    <img src="<?= esc($item['image_url']) ?>" alt="<?= esc($item['title']) ?>" 
                         style="width: 100%; max-width: 800px; border-radius: var(--radius-md); margin-bottom: 16px;">
                <?php endif; ?>
                <h2 style="margin-top: 0; margin-bottom: 12px;">
                    <a href="/news_item.php?id=<?= $item['id'] ?>" style="color: var(--text-main); text-decoration: none;">
                        <?= esc($item['title']) ?>
                    </a>
                </h2>
                <div style="color: var(--text-muted); font-size: 14px; margin-bottom: 16px;">
                    <?php if ($item['author_name']): ?>
                        <?= esc($item['author_name']) ?> · 
                    <?php endif; ?>
                    <?= date('d.m.Y', strtotime($item['published_at'] ?: $item['created_at'])) ?>
                </div>
                <div style="color: var(--text-main); line-height: 1.6;">
                    <?= nl2br(esc(mb_substr($item['content'], 0, 300))) ?>
                    <?php if (mb_strlen($item['content']) > 300): ?>
                        ... <a href="/news_item.php?id=<?= $item['id'] ?>" style="color: var(--accent);">Читать далее</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    
    <?php if ($totalPages > 1): ?>
        <div style="display: flex; gap: 8px; justify-content: center; margin-top: 32px;">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>" class="seat-next-btn" style="text-decoration: none;">← Назад</a>
            <?php endif; ?>
            <span style="display: flex; align-items: center; padding: 0 16px; color: var(--text-muted);">
                Страница <?= $page ?> из <?= $totalPages ?>
            </span>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>" class="seat-next-btn" style="text-decoration: none;">Вперед →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require 'footer.php'; ?>

