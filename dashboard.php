<?php
require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$pageTitle = 'Voter Dashboard';
$db = db();
$voterId = (int)$_SESSION['voter_id'];

$stmt = $db->prepare('SELECT v.*, r.name as region_name FROM voters v LEFT JOIN regions r ON v.region_id = r.id WHERE v.id = ?');
$stmt->bind_param('i', $voterId);
$stmt->execute();
$voter = $stmt->get_result()->fetch_assoc();

$canVote = Auth::canVote($voterId);
$stmt = $db->prepare('SELECT * FROM notifications WHERE (user_id = ? OR user_type = "all") ORDER BY created_at DESC LIMIT 5');
$stmt->bind_param('i', $voterId);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<section class="max-w-7xl mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-8">Welcome, <?= htmlspecialchars(explode(' ', $voter['full_name'])[0]) ?></h1>

    <?php if ($voter['has_voted']): ?>
    <div class="bg-amber-100 border-l-4 border-amber-500 p-6 rounded-xl mb-8" role="alert">
        <h2 class="text-xl font-bold text-amber-800"><?= t('already_voted', getLang()) ?></h2>
        <p class="text-amber-700 mt-2">Your ballot was cast on <?= formatDate($voter['voted_at']) ?>. Thank you for participating in democracy.</p>
    </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
            <!-- Digital Voter ID -->
            <div class="glass-card rounded-2xl p-6" id="voter-id-card">
                <h2 class="font-bold text-lg mb-4">Digital Voter ID Card</h2>
                <div class="flex flex-col md:flex-row gap-6 items-start">
                    <div class="w-32 h-32 bg-slate-200 dark:bg-slate-700 rounded-lg flex items-center justify-center overflow-hidden">
                        <?php if ($voter['profile_photo']): ?>
                        <img src="<?= APP_URL ?>/<?= htmlspecialchars($voter['profile_photo']) ?>" alt="Profile" class="w-full h-full object-cover">
                        <?php else: ?>
                        <span class="text-4xl">👤</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <p class="font-bold text-xl"><?= htmlspecialchars($voter['full_name']) ?></p>
                        <p class="text-sm text-slate-500">Card: <?= htmlspecialchars($voter['voter_card_number']) ?></p>
                        <p class="text-sm">National ID: <?= htmlspecialchars($voter['national_id']) ?></p>
                        <p class="text-sm">Region: <?= htmlspecialchars($voter['region_name'] ?? 'N/A') ?></p>
                        <p class="text-sm">Status: <span class="px-2 py-0.5 rounded text-xs font-medium <?= $voter['registration_status'] === 'approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>"><?= ucfirst($voter['registration_status']) ?></span></p>
                        <div class="mt-4 p-4 bg-white inline-block rounded" id="qrcode" data-voter="<?= htmlspecialchars($voter['voter_uuid']) ?>"></div>
                        <p class="text-xs mt-2">Scan QR to verify voter identity</p>
                    </div>
                </div>
                <button onclick="window.print()" class="btn-secondary mt-4 no-print">Print Voter Pass</button>
            </div>

            <!-- Quick Actions -->
            <div class="grid sm:grid-cols-3 gap-4">
                <?php if ($canVote['allowed']): ?>
                <a href="vote.php" class="glass-card p-6 rounded-xl text-center hover:border-gov-accent border-2 border-transparent transition">
                    <span class="text-3xl">🗳️</span>
                    <p class="font-semibold mt-2">Cast Vote</p>
                </a>
                <?php else: ?>
                <div class="glass-card p-6 rounded-xl text-center opacity-60">
                    <span class="text-3xl">🔒</span>
                    <p class="font-semibold mt-2">Vote Locked</p>
                    <p class="text-xs text-slate-500"><?= htmlspecialchars($canVote['reason'] ?? '') ?></p>
                </div>
                <?php endif; ?>
                <a href="results.php" class="glass-card p-6 rounded-xl text-center hover:border-gov-accent border-2 border-transparent transition">
                    <span class="text-3xl">📊</span>
                    <p class="font-semibold mt-2">Live Results</p>
                </a>
                <a href="profile.php" class="glass-card p-6 rounded-xl text-center hover:border-gov-accent border-2 border-transparent transition">
                    <span class="text-3xl">👤</span>
                    <p class="font-semibold mt-2">My Profile</p>
                </a>
            </div>
        </div>

        <div class="space-y-6">
            <div class="glass-card rounded-xl p-6">
                <h3 class="font-bold mb-4">Verification Status</h3>
                <ul class="space-y-2 text-sm">
                    <li class="flex justify-between"><span>Email</span><span><?= $voter['email_verified'] ? '✅' : '❌' ?></span></li>
                    <li class="flex justify-between"><span>Biometric</span><span><?= $voter['biometric_verified'] ? '✅' : '❌' ?></span></li>
                    <li class="flex justify-between"><span>Face ID</span><span><?= $voter['face_verified'] ? '✅' : '❌' ?></span></li>
                    <li class="flex justify-between"><span>Registration</span><span><?= ucfirst($voter['registration_status']) ?></span></li>
                </ul>
            </div>
            <div class="glass-card rounded-xl p-6">
                <h3 class="font-bold mb-4">Notifications</h3>
                <?php foreach ($notifications as $n): ?>
                <div class="text-sm py-2 border-b dark:border-slate-700 last:border-0">
                    <strong><?= htmlspecialchars($n['title']) ?></strong>
                    <p class="text-slate-500"><?= htmlspecialchars(substr($n['message'], 0, 80)) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('qrcode');
    if (el && typeof QRCode !== 'undefined') {
        QRCode.toCanvas(document.createElement('canvas'), el.dataset.voter, { width: 120 }, (err, canvas) => {
            if (!err) el.appendChild(canvas);
        });
    }
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
