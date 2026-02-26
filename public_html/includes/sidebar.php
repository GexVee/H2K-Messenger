<?php
$active = [];
$stats = ['users' => 0, 'posts' => 0, 'threads' => 0];

try {
    $db = Database::getInstance();
    $active = $db->query(
        "SELECT username
         FROM users
         WHERE last_seen > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
         ORDER BY last_seen DESC
         LIMIT 12"
    )->fetchAll();

    $stats = $db->query(
        "SELECT
            (SELECT COUNT(*) FROM users) AS users,
            (SELECT COUNT(*) FROM posts) AS posts,
            (SELECT COUNT(*) FROM threads) AS threads"
    )->fetch() ?: $stats;
} catch (Throwable $exception) {
    error_log('Sidebar load warning: ' . $exception->getMessage());
}
?>

<aside class="sidebar card">
    <h3>Active Users</h3>
    <?php if (empty($active)): ?>
        <p class="muted">No online users right now.</p>
    <?php else: ?>
        <div class="chip-wrap">
            <?php foreach ($active as $user): ?>
                <div class="user-chip">● <?= e($user['username']) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <hr>
    <h3>Forum Stats</h3>
    <p class="muted">Members: <?= (int) $stats['users'] ?></p>
    <p class="muted">Threads: <?= (int) $stats['threads'] ?></p>
    <p class="muted">Posts: <?= (int) $stats['posts'] ?></p>
</aside>
