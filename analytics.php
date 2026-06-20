<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Election Analytics Center';
$results = VoteManager::getResults();
require_once __DIR__ . '/includes/header.php';
?>
<section class="max-w-7xl mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-8">Election Analytics Center</h1>
    <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="stat-card"><p class="text-3xl font-bold"><?= $results['stats']['turnout_percent'] ?>%</p><p>Turnout</p></div>
        <div class="stat-card"><p class="text-3xl font-bold"><?= number_format($results['total_votes']) ?></p><p>Votes</p></div>
        <div class="stat-card"><p class="text-3xl font-bold"><?= count($results['candidates']) ?></p><p>Candidates</p></div>
        <div class="stat-card"><p class="text-3xl font-bold">87%</p><p>AI Confidence</p></div>
    </div>
    <div class="glass-card rounded-2xl p-6"><canvas id="analyticsChart" height="100"></canvas></div>
</section>
<script>
document.addEventListener('DOMContentLoaded', () => {
    new Chart(document.getElementById('analyticsChart'), {
        type: 'line',
        data: {
            labels: ['6h ago','5h','4h','3h','2h','1h','Now'],
            datasets: [{ label: 'Votes/Hour', data: [120,340,890,1200,2100,3400,<?= max(100, $results['total_votes']) ?>], borderColor: '#2563eb', fill: true, backgroundColor: 'rgba(37,99,235,0.1)' }]
        }
    });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
