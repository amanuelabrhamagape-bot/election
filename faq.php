<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'FAQ';
$faqs = [
    ['q' => 'Who can register to vote?', 'a' => 'Citizens aged 18 or older with valid National ID can register online.'],
    ['q' => 'How do I verify my registration?', 'a' => 'Complete OTP verification via email/SMS, then await admin approval.'],
    ['q' => 'Can I change my vote?', 'a' => 'No. Once submitted, your encrypted ballot cannot be modified.'],
    ['q' => 'Is online voting secure?', 'a' => 'Yes. We use AES-256 encryption, MFA, biometric verification, and blockchain-style audit logs.'],
    ['q' => 'What if I already voted?', 'a' => 'You will see "You Have Already Voted" and cannot cast another ballot.'],
];
require_once __DIR__ . '/includes/header.php';
?>
<section class="max-w-3xl mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold mb-8">Frequently Asked Questions</h1>
    <div class="space-y-4">
        <?php foreach ($faqs as $f): ?>
        <details class="glass-card rounded-xl p-4">
            <summary class="font-semibold cursor-pointer"><?= htmlspecialchars($f['q']) ?></summary>
            <p class="mt-3 text-slate-600 dark:text-slate-400"><?= htmlspecialchars($f['a']) ?></p>
        </details>
        <?php endforeach; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
