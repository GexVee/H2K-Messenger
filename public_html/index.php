<?php
require_once __DIR__ . '/includes/header.php';

$threads = [];
$dbOnline = true;

try {
    $db = Database::getInstance();
    $threads = $db->query(
        "SELECT t.id, t.title, t.content, t.is_pinned, t.views, t.created_at
         FROM threads t
         JOIN users u ON u.id = t.created_by
         WHERE u.role = 'owner'
         ORDER BY t.is_pinned DESC, t.created_at DESC
         LIMIT 10"
    )->fetchAll();
} catch (Throwable $exception) {
    $dbOnline = false;
    error_log('Index load warning: ' . $exception->getMessage());
}
?>

<section class="content-stack">
    <section class="hero card pixel-grid">
        <p class="badge">PRIVATE • 2026 STYLE</p>
        <h1>H2K Members-Only Platform</h1>
        <p class="muted">
            Modern pixel aesthetic with dark-green and brown palette, role-based moderation,
            and owner-controlled threads/groups for private communities.
        </p>
        <div class="hero-actions">
            <a class="btn" href="/threads.php">Browse Threads</a>
            <a class="btn btn-ghost" href="/groups.php">Explore Groups</a>
        </div>
    </section>

    <section class="card">
        <h2>Latest Owner Threads</h2>
        <?php if (!$dbOnline): ?>
            <p class="muted">Database not connected yet. Run <code>install.php</code> to finish setup.</p>
        <?php elseif (empty($threads)): ?>
            <p class="muted">No threads yet. Owner can create the first discussion.</p>
        <?php else: ?>
            <div class="thread-list">
                <?php foreach ($threads as $thread): ?>
                    <article class="thread-item">
                        <h3>
                            <a href="/thread.php?id=<?= (int) $thread['id'] ?>"><?= e($thread['title']) ?></a>
                            <?php if ((int) $thread['is_pinned'] === 1): ?>
                                <span class="badge">PINNED</span>
                            <?php endif; ?>
                        </h3>
                        <p><?= e(mb_strimwidth(strip_tags((string) $thread['content']), 0, 180, '...')) ?></p>
                        <small class="muted">Views: <?= (int) $thread['views'] ?> • <?= e((string) $thread['created_at']) ?></small>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</section>

<?php require __DIR__ . '/includes/sidebar.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
