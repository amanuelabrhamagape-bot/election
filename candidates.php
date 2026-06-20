<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Candidate Management';
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $stmt = $db->prepare('INSERT INTO candidates (party_id, full_name, biography, vice_name, position_title) VALUES (?, ?, ?, ?, ?)');
    $partyId = (int)$_POST['party_id'];
    $stmt->bind_param('issss', $partyId, $_POST['full_name'], $_POST['biography'], $_POST['vice_name'], $_POST['position_title']);
    $stmt->execute();
    setFlash('success', 'Candidate added.');
    redirect(APP_URL . '/admin/candidates.php');
}

$candidates = $db->query('SELECT c.*, p.name as party_name FROM candidates c LEFT JOIN political_parties p ON c.party_id = p.id ORDER BY c.sort_order')->fetch_all(MYSQLI_ASSOC);
$parties = $db->query('SELECT * FROM political_parties')->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/admin_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Candidates & Parties</h1>

<div class="grid lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2 bg-white dark:bg-slate-800 rounded-xl shadow overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50"><tr><th class="p-3 text-left">Candidate</th><th>Party</th><th>Votes</th><th>Active</th></tr></thead>
            <tbody>
            <?php foreach ($candidates as $c): ?>
            <tr class="border-t"><td class="p-3 font-medium"><?= htmlspecialchars($c['full_name']) ?></td><td><?= htmlspecialchars($c['party_name'] ?? '') ?></td><td><?= number_format($c['vote_count']) ?></td><td><?= $c['is_active'] ? 'Yes' : 'No' ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl p-6 shadow">
        <h2 class="font-bold mb-4">Add Candidate</h2>
        <form method="POST" class="space-y-3">
            <?= Security::csrfField() ?>
            <input name="full_name" placeholder="Full Name" required class="w-full border rounded px-3 py-2 text-sm">
            <select name="party_id" class="w-full border rounded px-3 py-2 text-sm">
                <?php foreach ($parties as $p): ?><option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option><?php endforeach; ?>
            </select>
            <input name="vice_name" placeholder="Vice Candidate" class="w-full border rounded px-3 py-2 text-sm">
            <textarea name="biography" placeholder="Biography" class="w-full border rounded px-3 py-2 text-sm" rows="3"></textarea>
            <input name="position_title" value="President" class="w-full border rounded px-3 py-2 text-sm">
            <button type="submit" class="w-full bg-gov-accent text-white py-2 rounded text-sm">Add</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
