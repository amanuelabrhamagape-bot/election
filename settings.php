<?php
require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();
$pageTitle = 'Settings';
$voterId = (int)$_SESSION['voter_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $lang = $_POST['language'] ?? 'en';
    $stmt = db()->prepare('UPDATE voters SET preferred_language = ? WHERE id = ?');
    $stmt->bind_param('si', $lang, $voterId);
    $stmt->execute();
    $_SESSION['lang'] = $lang;
    setFlash('success', 'Settings updated.');
    redirect(APP_URL . '/settings.php');
}

$stmt = db()->prepare('SELECT preferred_language FROM voters WHERE id = ?');
$stmt->bind_param('i', $voterId);
$stmt->execute();
$voter = $stmt->get_result()->fetch_assoc();
require_once __DIR__ . '/includes/header.php';
?>
<section class="max-w-xl mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold mb-8">Settings</h1>
    <form method="POST" class="glass-card p-8 rounded-xl space-y-4">
        <?= Security::csrfField() ?>
        <div>
            <label class="form-label">Preferred Language</label>
            <select name="language" class="form-input">
                <option value="en" <?= ($voter['preferred_language'] ?? '') === 'en' ? 'selected' : '' ?>>English</option>
                <option value="am" <?= ($voter['preferred_language'] ?? '') === 'am' ? 'selected' : '' ?>>አማርኛ (Amharic)</option>
                <option value="es" <?= ($voter['preferred_language'] ?? '') === 'es' ? 'selected' : '' ?>>Español</option>
                <option value="fr" <?= ($voter['preferred_language'] ?? '') === 'fr' ? 'selected' : '' ?>>Français</option>
            </select>
        </div>
        <button type="submit" class="btn-primary">Save</button>
    </form>
    <a href="logout.php" class="inline-block mt-6 text-red-600 hover:underline">Logout</a>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
