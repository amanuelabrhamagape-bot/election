<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'National Election Portal';
$loadMap = true;
$election = getElectionSettings();
$stats = getVoteStats();
$lang = getLang();

$db = db();
$announcements = $db->query("SELECT * FROM announcements WHERE is_active = 1 ORDER BY priority DESC, published_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$news = $db->query("SELECT * FROM cms_content WHERE category = 'news' AND is_published = 1 ORDER BY created_at DESC LIMIT 4")->fetch_all(MYSQLI_ASSOC);
$regions = $db->query('SELECT * FROM regions')->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-gradient text-white relative overflow-hidden">
    <div class="absolute inset-0 opacity-20">
        <div class="absolute top-10 left-10 w-72 h-72 bg-white rounded-full blur-3xl animate-pulse-slow"></div>
        <div class="absolute bottom-10 right-10 w-96 h-96 bg-gov-secondary rounded-full blur-3xl animate-pulse-slow"></div>
    </div>
    <div class="max-w-7xl mx-auto px-4 py-20 relative z-10">
        <div class="grid lg:grid-cols-2 gap-12 items-center">
            <div class="animate-fade-in">
                <span class="inline-block px-4 py-1 bg-white/20 rounded-full text-sm mb-4"><?= t('official_portal', $lang) ?></span>
                <h1 class="text-4xl md:text-5xl font-bold leading-tight mb-6"><?= t('hero_title', $lang) ?></h1>
                <p class="text-xl text-blue-100 mb-8"><?= t('hero_subtitle', $lang) ?></p>
                <div class="flex flex-wrap gap-4">
                    <a href="register.php" class="btn-primary bg-white text-gov-primary hover:bg-blue-50"><?= t('register_now', $lang) ?></a>
                    <a href="vote.php" class="btn-secondary border-white text-white hover:bg-white/10"><?= t('cast_vote', $lang) ?></a>
                    <a href="results.php" class="px-6 py-3 rounded-lg border border-white/50 hover:bg-white/10 transition"><?= t('view_results', $lang) ?></a>
                </div>
            </div>
            <div class="glass-card rounded-2xl p-8 text-slate-800 dark:text-white animate-slide-up">
                <h2 class="text-xl font-bold mb-4 text-gov-primary dark:text-white"><?= t('election_countdown', $lang) ?></h2>
                <div id="election-countdown" data-end="<?= htmlspecialchars($election['end_datetime'] ?? date('Y-m-d', strtotime('+30 days'))) ?>">
                    <div class="grid grid-cols-4 gap-4 text-center">
                        <div><span class="text-4xl font-bold text-gov-accent" data-days>00</span><p class="text-sm mt-1">Days</p></div>
                        <div><span class="text-4xl font-bold text-gov-accent" data-hours>00</span><p class="text-sm mt-1">Hours</p></div>
                        <div><span class="text-4xl font-bold text-gov-accent" data-mins>00</span><p class="text-sm mt-1">Minutes</p></div>
                        <div><span class="text-4xl font-bold text-gov-accent" data-secs>00</span><p class="text-sm mt-1">Seconds</p></div>
                    </div>
                </div>
                <p class="mt-4 text-sm text-slate-600 dark:text-slate-400"><?= htmlspecialchars($election['election_name'] ?? 'National Election') ?></p>
            </div>
        </div>
    </div>
</section>

<!-- National Statistics -->
<section class="max-w-7xl mx-auto px-4 -mt-8 relative z-20">
    <h2 class="sr-only"><?= t('national_stats', $lang) ?></h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="stat-card">
            <p class="text-3xl font-bold text-gov-accent" id="stat-registered"><?= number_format($stats['total_registered']) ?></p>
            <p class="text-slate-600 dark:text-slate-400 mt-1"><?= t('registered_voters', $lang) ?></p>
        </div>
        <div class="stat-card">
            <p class="text-3xl font-bold text-green-600"><?= number_format($stats['approved_voters']) ?></p>
            <p class="text-slate-600 dark:text-slate-400 mt-1"><?= t('approved_voters', $lang) ?></p>
        </div>
        <div class="stat-card">
            <p class="text-3xl font-bold text-gov-secondary"><?= number_format($stats['votes_cast']) ?></p>
            <p class="text-slate-600 dark:text-slate-400 mt-1"><?= t('votes_cast', $lang) ?></p>
        </div>
        <div class="stat-card">
            <p class="text-3xl font-bold text-purple-600"><?= $stats['turnout_percent'] ?>%</p>
            <p class="text-slate-600 dark:text-slate-400 mt-1"><?= t('voter_turnout', $lang) ?></p>
        </div>
    </div>
</section>

<!-- Interactive Election Map -->
<section class="max-w-7xl mx-auto px-4 py-16" aria-labelledby="election-map-heading">
    <div class="flex flex-wrap justify-between items-end gap-4 mb-6">
        <div>
            <h2 id="election-map-heading" class="text-2xl font-bold"><?= t('regional_map', $lang) ?></h2>
            <p class="text-slate-600 dark:text-slate-400 text-sm mt-1"><?= t('map_hint', $lang) ?></p>
        </div>
        <a href="locator.php" class="btn-secondary text-sm"><?= t('locator', $lang) ?> →</a>
    </div>
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <div id="election-map-home"
                 class="election-map-container glass-card"
                 data-election-map
                 data-map-mode="overview"
                 data-legend-id="map-legend-home"
                 role="application"
                 aria-label="Interactive election map showing regions and polling stations"></div>
            <div id="map-legend-home" class="map-legend mt-4"></div>
        </div>
        <div class="space-y-4">
            <div class="glass-card rounded-xl p-4">
                <h3 class="font-semibold mb-3"><?= t('election_regions', $lang) ?></h3>
                <div class="map-region-list max-h-48 overflow-y-auto space-y-1">
                    <?php foreach ($regions as $r): ?>
                    <button type="button" data-map-region-id="<?= $r['id'] ?>">
                        <span><?= htmlspecialchars($r['name']) ?></span>
                        <span class="text-slate-400">→</span>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <h3 class="text-lg font-bold mb-3"><?= t('emergency_alerts', $lang) ?></h3>
                <div class="space-y-3">
                    <?php foreach (array_slice($announcements, 0, 3) as $a): ?>
                    <div class="glass-card rounded-xl p-4 border-l-4 <?= $a['priority'] === 'emergency' ? 'border-red-500' : ($a['priority'] === 'high' ? 'border-amber-500' : 'border-blue-500') ?>">
                        <h4 class="font-semibold text-sm"><?= htmlspecialchars($a['title']) ?></h4>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1"><?= htmlspecialchars(substr($a['content'], 0, 100)) ?>...</p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Election News -->
<section class="bg-slate-100 dark:bg-slate-800/50 py-16">
    <div class="max-w-7xl mx-auto px-4">
        <h2 class="text-2xl font-bold mb-8"><?= t('election_news', $lang) ?></h2>
        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($news as $n): ?>
            <article class="glass-card rounded-xl overflow-hidden hover:shadow-lg transition">
                <div class="h-32 bg-gradient-to-br from-gov-primary to-gov-accent"></div>
                <div class="p-4">
                    <h3 class="font-semibold"><?= htmlspecialchars($n['title']) ?></h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400 mt-2"><?= htmlspecialchars(substr($n['body'], 0, 100)) ?>...</p>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Accessibility Panel -->
<aside class="fixed left-4 bottom-24 z-40" id="a11y-panel">
    <details class="glass-card rounded-xl p-4 w-64">
        <summary class="font-semibold cursor-pointer"><?= t('accessibility', $lang) ?></summary>
        <div class="mt-4 space-y-3 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" id="a11y-high-contrast"> <?= t('high_contrast', $lang) ?></label>
            <label class="flex items-center gap-2"><?= t('font_size', $lang) ?>: <input type="range" id="a11y-font-size" min="90" max="130" value="100"></label>
            <label class="flex items-center gap-2"><input type="checkbox" id="a11y-reduce-motion"> <?= t('reduce_motion', $lang) ?></label>
            <button id="voice-guidance-btn" class="w-full btn-primary-sm" data-speak="<?= $lang === 'am' ? 'እንኳን ወደ ብሔራዊ የኦንላይን የምርጫ መግቢያ በደህና መጡ። ለማሰስ ታብ ይጠቀሙ።' : 'Welcome to the national online voting portal. Use tab to navigate.' ?>"><?= t('voice_guidance', $lang) ?></button>
        </div>
    </details>
</aside>

<!-- Security badges -->
<section class="max-w-7xl mx-auto px-4 py-12">
    <div class="grid md:grid-cols-3 gap-6 text-center">
        <div class="glass-card p-6 rounded-xl">
            <div class="text-4xl mb-2">🔐</div>
            <h3 class="font-bold"><?= t('security_title', $lang) ?></h3>
            <p class="text-sm text-slate-600 dark:text-slate-400"><?= t('security_desc', $lang) ?></p>
        </div>
        <div class="glass-card p-6 rounded-xl">
            <div class="text-4xl mb-2">🤖</div>
            <h3 class="font-bold"><?= t('fraud_title', $lang) ?></h3>
            <p class="text-sm text-slate-600 dark:text-slate-400"><?= t('fraud_desc', $lang) ?></p>
        </div>
        <div class="glass-card p-6 rounded-xl">
            <div class="text-4xl mb-2">🌍</div>
            <h3 class="font-bold"><?= t('standards_title', $lang) ?></h3>
            <p class="text-sm text-slate-600 dark:text-slate-400"><?= t('standards_desc', $lang) ?></p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
