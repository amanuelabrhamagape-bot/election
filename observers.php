<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Election Observers';
$results = VoteManager::getResults();
require_once __DIR__ . '/includes/header.php';
?>
<section class="max-w-7xl mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold mb-4">International Observer Dashboard</h1>
    <p class="text-slate-600 mb-8">Read-only transparency portal for accredited election monitors.</p>
    <div class="grid md:grid-cols-3 gap-6 mb-8">
        <div class="stat-card"><p class="text-2xl font-bold"><?= number_format($results['total_votes']) ?></p><p>Total Votes</p></div>
        <div class="stat-card"><p class="text-2xl font-bold text-green-600">Active</p><p>Election Status</p></div>
        <div class="stat-card"><p class="text-2xl font-bold">45</p><p>Observer Nations</p></div>
    </div>
    <div class="glass-card rounded-xl p-6">
        <h2 class="font-bold mb-4">Public API (Simulation)</h2>
        <code class="block bg-slate-900 text-green-400 p-4 rounded text-sm">GET <?= APP_URL ?>/api/results.php</code>
        <p class="text-sm mt-4 text-slate-500">Returns JSON with live vote counts and turnout statistics.</p>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
