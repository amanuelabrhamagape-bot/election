<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Security Center';
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $ip = $_POST['ip_address'] ?? '';
    if ($ip && filter_var($ip, FILTER_VALIDATE_IP)) {
        $stmt = $db->prepare('INSERT INTO blocked_ips (ip_address, reason) VALUES (?, ?) ON DUPLICATE KEY UPDATE reason = VALUES(reason)');
        $reason = 'Manual block by admin';
        $stmt->bind_param('ss', $ip, $reason);
        $stmt->execute();
        setFlash('success', "IP $ip blocked.");
    }
    redirect(APP_URL . '/admin/security.php');
}

$securityLogs = $db->query('SELECT * FROM security_logs ORDER BY created_at DESC LIMIT 50')->fetch_all(MYSQLI_ASSOC);
$blockedIps = $db->query('SELECT * FROM blocked_ips ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/admin_header.php';
?>

<h1 class="text-2xl font-bold mb-6">Cybersecurity Center</h1>

<div class="grid lg:grid-cols-3 gap-6 mb-8">
    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 rounded-xl p-4">
        <h3 class="font-bold text-red-800">Critical Alerts</h3>
        <p class="text-2xl font-bold mt-2"><?= (int)$db->query("SELECT COUNT(*) as c FROM security_logs WHERE event_type LIKE '%fraud%' AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetch_assoc()['c'] ?></p>
    </div>
    <div class="bg-amber-50 rounded-xl p-4"><h3 class="font-bold">Brute Force Blocks</h3><p class="text-2xl font-bold mt-2"><?= (int)$db->query("SELECT COUNT(*) as c FROM security_logs WHERE event_type = 'rate_limit_exceeded'")->fetch_assoc()['c'] ?></p></div>
    <div class="bg-green-50 rounded-xl p-4"><h3 class="font-bold">Firewall Status</h3><p class="text-2xl font-bold mt-2 text-green-600">Active</p></div>
</div>

<form method="POST" class="flex gap-2 mb-8">
    <?= Security::csrfField() ?>
    <input name="ip_address" placeholder="Block IP address" class="border rounded px-3 py-2">
    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded">Block IP</button>
</form>

<div class="grid lg:grid-cols-2 gap-8">
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow overflow-auto max-h-96">
        <h2 class="font-bold p-4 border-b">Security Logs</h2>
        <table class="w-full text-xs">
            <?php foreach ($securityLogs as $log): ?>
            <tr class="border-b"><td class="p-2"><?= htmlspecialchars($log['event_type']) ?></td><td><?= htmlspecialchars($log['ip_address'] ?? '') ?></td><td><?= formatDate($log['created_at']) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow p-4">
        <h2 class="font-bold mb-4">Blocked IPs</h2>
        <ul class="text-sm space-y-2">
            <?php foreach ($blockedIps as $b): ?>
            <li class="flex justify-between"><span><?= htmlspecialchars($b['ip_address']) ?></span><span class="text-slate-400"><?= formatDate($b['created_at']) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
