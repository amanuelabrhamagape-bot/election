<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Contact';
$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
    simulateEmail('support@election.gov', 'Contact Form', $_POST['message'] ?? '');
    $sent = true;
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="max-w-xl mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold mb-8">Contact Election Commission</h1>
    <?php if ($sent): ?><div class="bg-green-100 p-4 rounded mb-4">Message sent successfully.</div><?php endif; ?>
    <form method="POST" class="glass-card p-8 rounded-xl space-y-4">
        <?= Security::csrfField() ?>
        <div><label class="form-label">Name</label><input name="name" required class="form-input"></div>
        <div><label class="form-label">Email</label><input type="email" name="email" required class="form-input"></div>
        <div><label class="form-label">Message</label><textarea name="message" required rows="5" class="form-input"></textarea></div>
        <button type="submit" class="btn-primary">Send Message</button>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
