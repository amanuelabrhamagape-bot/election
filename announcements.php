<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Announcements';
$items = db()->query('SELECT * FROM announcements WHERE is_active = 1 ORDER BY priority DESC, published_at DESC')->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/includes/header.php';
?>
<section class="max-w-4xl mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold mb-8">Official Announcements</h1>
    <div class="space-y-6">
        <?php foreach ($items as $a): ?>
        <article class="glass-card rounded-xl p-6 border-l-4 <?= $a['priority'] === 'emergency' ? 'border-red-500' : 'border-blue-500' ?>">
            <span class="text-xs font-medium uppercase"><?= htmlspecialchars($a['priority']) ?></span>
            <h2 class="text-xl font-bold mt-1"><?= htmlspecialchars($a['title']) ?></h2>
            <p class="mt-3 text-slate-600 dark:text-slate-400"><?= nl2br(htmlspecialchars($a['content'])) ?></p>
            <time class="text-xs text-slate-400 mt-4 block"><?= formatDate($a['published_at']) ?></time>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
