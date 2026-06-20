<?php
require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();
$pageTitle = 'My Profile';
$voterId = (int)$_SESSION['voter_id'];
$stmt = db()->prepare('SELECT v.*, r.name as region_name FROM voters v LEFT JOIN regions r ON v.region_id = r.id WHERE v.id = ?');
$stmt->bind_param('i', $voterId);
$stmt->execute();
$voter = $stmt->get_result()->fetch_assoc();
require_once __DIR__ . '/includes/header.php';
?>
<section class="max-w-3xl mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold mb-8">My Profile</h1>
    <div class="glass-card rounded-xl p-8 space-y-4">
        <div class="grid md:grid-cols-2 gap-4 text-sm">
            <div><span class="text-slate-500">Full Name</span><p class="font-medium"><?= htmlspecialchars($voter['full_name']) ?></p></div>
            <div><span class="text-slate-500">Email</span><p class="font-medium"><?= htmlspecialchars($voter['email']) ?></p></div>
            <div><span class="text-slate-500">National ID</span><p class="font-medium"><?= htmlspecialchars($voter['national_id']) ?></p></div>
            <div><span class="text-slate-500">Voter Card</span><p class="font-medium"><?= htmlspecialchars($voter['voter_card_number']) ?></p></div>
            <div><span class="text-slate-500">Region</span><p class="font-medium"><?= htmlspecialchars($voter['region_name'] ?? '') ?></p></div>
            <div><span class="text-slate-500">Last Login</span><p class="font-medium"><?= $voter['last_login'] ? formatDate($voter['last_login']) : 'Never' ?></p></div>
        </div>
        <a href="settings.php" class="btn-primary inline-block mt-4">Account Settings</a>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
