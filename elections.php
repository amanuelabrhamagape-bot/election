<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Election Management';
$db = db();
$election = getElectionSettings();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $action = $_POST['action'] ?? '';
    if ($action === 'update' && $election) {
        $stmt = $db->prepare('UPDATE election_settings SET election_name=?, start_datetime=?, end_datetime=?, status=?, emergency_message=? WHERE id=?');
        $stmt->bind_param('sssssi', $_POST['election_name'], $_POST['start_datetime'], $_POST['end_datetime'], $_POST['status'], $_POST['emergency_message'], $election['id']);
        $stmt->execute();
        Security::logAudit('election_updated', 'admin', (int)$_SESSION['admin_id']);
    } elseif ($action === 'suspend') {
        $stmt = $db->prepare("UPDATE election_settings SET status = 'suspended' WHERE id = ?");
        $stmt->bind_param('i', $election['id']);
        $stmt->execute();
        Security::logAudit('election_suspended', 'admin', (int)$_SESSION['admin_id'], null, null, [], 'critical');
    }
    setFlash('success', 'Election settings updated.');
    redirect(APP_URL . '/admin/elections.php');
}

$election = getElectionSettings();
require_once __DIR__ . '/includes/admin_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Election Management</h1>

<form method="POST" class="bg-white dark:bg-slate-800 rounded-xl p-6 shadow max-w-2xl space-y-4">
    <?= Security::csrfField() ?>
    <input type="hidden" name="action" value="update">
    <div><label class="block text-sm font-medium mb-1">Election Name</label><input name="election_name" value="<?= htmlspecialchars($election['election_name'] ?? '') ?>" class="w-full border rounded px-3 py-2"></div>
    <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium mb-1">Start</label><input type="datetime-local" name="start_datetime" value="<?= date('Y-m-d\TH:i', strtotime($election['start_datetime'] ?? 'now')) ?>" class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">End</label><input type="datetime-local" name="end_datetime" value="<?= date('Y-m-d\TH:i', strtotime($election['end_datetime'] ?? 'now')) ?>" class="w-full border rounded px-3 py-2"></div>
    </div>
    <div><label class="block text-sm font-medium mb-1">Status</label>
        <select name="status" class="w-full border rounded px-3 py-2">
            <?php foreach (['scheduled','active','paused','completed','suspended'] as $s): ?>
            <option value="<?= $s ?>" <?= ($election['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div><label class="block text-sm font-medium mb-1">Emergency Message</label><textarea name="emergency_message" class="w-full border rounded px-3 py-2" rows="2"><?= htmlspecialchars($election['emergency_message'] ?? '') ?></textarea></div>
    <button type="submit" class="bg-gov-accent text-white px-6 py-2 rounded">Save Settings</button>
</form>

<form method="POST" class="mt-4" onsubmit="return confirm('Suspend election?')">
    <?= Security::csrfField() ?>
    <input type="hidden" name="action" value="suspend">
    <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded">Emergency Suspend</button>
</form>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
