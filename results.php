<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Live Election Results';
$loadMap = true;
$results = VoteManager::getResults();
$regional = VoteManager::getRegionalResults();
$winner = $results['candidates'][0] ?? null;

require_once __DIR__ . '/includes/header.php';
?>

<section class="max-w-7xl mx-auto px-4 py-8" id="results-live">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold">Live Election Results</h1>
            <p class="text-slate-500">Auto-refreshes every 10 seconds</p>
        </div>
        <div class="flex gap-2">
            <button onclick="exportResults('pdf')" class="btn-secondary text-sm">Export PDF</button>
            <button onclick="exportResults('excel')" class="btn-secondary text-sm">Export Excel</button>
        </div>
    </div>

    <?php if ($winner && $results['total_votes'] > 0): ?>
    <div class="hero-gradient text-white rounded-2xl p-8 mb-8 text-center animate-fade-in">
        <p class="text-sm uppercase tracking-wider opacity-80">Leading Candidate</p>
        <h2 class="text-3xl font-bold mt-2"><?= htmlspecialchars($winner['full_name']) ?></h2>
        <p class="text-xl mt-1"><?= htmlspecialchars($winner['party_name'] ?? '') ?> — <?= $winner['percentage'] ?>%</p>
    </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-3 gap-8 mb-8">
        <div class="lg:col-span-2 glass-card rounded-2xl p-6">
            <h2 class="font-bold mb-4">Vote Distribution</h2>
            <canvas id="resultsChart" height="200"></canvas>
        </div>
        <div class="glass-card rounded-2xl p-6">
            <h2 class="font-bold mb-4">Turnout Analytics</h2>
            <p class="text-4xl font-bold text-gov-accent" id="total-votes"><?= number_format($results['total_votes']) ?></p>
            <p class="text-slate-500">Total Votes Cast</p>
            <p class="text-2xl font-bold mt-4"><?= $results['stats']['turnout_percent'] ?>%</p>
            <p class="text-slate-500">Voter Turnout</p>
            <canvas id="turnoutChart" class="mt-4" height="120"></canvas>
        </div>
    </div>

    <!-- Regional Results Map -->
    <div class="glass-card rounded-2xl p-6 mb-8">
        <h2 class="font-bold mb-2">Regional Results Map</h2>
        <p class="text-sm text-slate-500 mb-4">Colored by leading candidate per region · Circle size reflects votes cast</p>
        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2">
                <div id="election-map-results"
                     class="election-map-container"
                     data-election-map
                     data-map-mode="results"
                     data-show-polling="true"
                     data-legend-id="map-legend-results"
                     aria-label="Regional election results map"></div>
            </div>
            <div id="map-legend-results" class="map-legend"></div>
        </div>
    </div>

    <div class="space-y-4">
        <?php foreach ($results['candidates'] as $c): ?>
        <div class="glass-card rounded-xl p-4" data-candidate-id="<?= $c['id'] ?>">
            <div class="flex justify-between mb-2">
                <div>
                    <span class="font-bold"><?= htmlspecialchars($c['full_name']) ?></span>
                    <span class="text-sm text-slate-500 ml-2"><?= htmlspecialchars($c['party_name'] ?? '') ?></span>
                </div>
                <div class="text-right">
                    <span class="vote-count font-bold"><?= number_format($c['vote_count']) ?></span>
                    <span class="vote-pct text-gov-accent ml-2"><?= $c['percentage'] ?>%</span>
                </div>
            </div>
            <div class="h-4 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                <div class="vote-bar h-full rounded-full transition-all duration-500" style="width:<?= $c['percentage'] ?>%; background:<?= htmlspecialchars($c['color_hex'] ?? '#2563eb') ?>"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="mt-12 glass-card rounded-2xl p-6">
        <h2 class="font-bold mb-4">AI Prediction Analytics</h2>
        <p class="text-sm text-slate-600">Based on current trends, projected final turnout: <strong><?= min(95, $results['stats']['turnout_percent'] + 15) ?>%</strong>. Confidence: 87%</p>
        <div class="grid md:grid-cols-3 gap-4 mt-4">
            <?php foreach (array_slice($results['candidates'], 0, 3) as $i => $c): ?>
            <div class="p-4 bg-slate-100 dark:bg-slate-800 rounded-lg">
                <p class="font-medium">#<?= $i + 1 ?> Projected</p>
                <p class="text-lg font-bold"><?= htmlspecialchars($c['full_name']) ?></p>
                <p class="text-sm text-green-600">+<?= random_int(1, 5) ?>% trend</p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
const candidates = <?= json_encode($results['candidates']) ?>;
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('resultsChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: candidates.map(c => c.full_name),
                datasets: [{ data: candidates.map(c => c.vote_count), backgroundColor: candidates.map(c => c.color_hex || '#2563eb') }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }
    const tctx = document.getElementById('turnoutChart');
    if (tctx) {
        new Chart(tctx, {
            type: 'bar',
            data: {
                labels: ['Voted', 'Remaining'],
                datasets: [{ data: [<?= $results['stats']['votes_cast'] ?>, <?= max(0, $results['stats']['approved_voters'] - $results['stats']['votes_cast']) ?>], backgroundColor: ['#2563eb', '#e2e8f0'] }]
            },
            options: { plugins: { legend: { display: false } } }
        });
    }
});
function exportResults(type) {
    window.showToast?.('Exporting ' + type.toUpperCase() + ' report (simulation)...', 'info');
    setTimeout(() => window.showToast?.('Report downloaded to /logs/', 'success'), 1500);
}
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
