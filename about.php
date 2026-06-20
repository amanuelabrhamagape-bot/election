<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'About the System';
require_once __DIR__ . '/includes/header.php';
?>
<section class="max-w-4xl mx-auto px-4 py-16">
    <h1 class="text-4xl font-bold mb-6">About INTL-VOTE</h1>
    <div class="prose dark:prose-invert max-w-none space-y-6">
        <p class="text-lg">The International National Online Voting System is an enterprise-grade digital election platform designed to meet the highest standards of security, transparency, and accessibility used by advanced democracies worldwide.</p>
        <div class="grid md:grid-cols-2 gap-6">
            <div class="glass-card p-6 rounded-xl"><h3 class="font-bold">Security</h3><p class="text-sm mt-2">AES-256 vote encryption, blockchain-inspired audit chains, MFA, biometric verification, and AI fraud detection.</p></div>
            <div class="glass-card p-6 rounded-xl"><h3 class="font-bold">Transparency</h3><p class="text-sm mt-2">Public results portal, international observer access, and comprehensive audit trails.</p></div>
            <div class="glass-card p-6 rounded-xl"><h3 class="font-bold">Accessibility</h3><p class="text-sm mt-2">WCAG 2.1 AA compliance, multilingual support, screen reader compatibility, and voice guidance.</p></div>
            <div class="glass-card p-6 rounded-xl"><h3 class="font-bold">Scalability</h3><p class="text-sm mt-2">Cloud-ready architecture supporting multi-region, multi-country elections.</p></div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
