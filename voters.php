<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Voter Management';
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $id = (int)$_POST['voter_id'];
    $action = $_POST['action'] ?? '';
    if ($action === 'approve') {
            $stmt = $db->prepare("UPDATE voters SET registration_status = 'approved' WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            Security::logAudit('voter_approved', 'admin', (int)$_SESSION['admin_id'], 'voter', $id);
        } elseif ($action === 'reject') {
            $stmt = $db->prepare("UPDATE voters SET registration_status = 'rejected' WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
        setFlash('success', 'Voter updated.');
        redirect(APP_URL . '/admin/voters.php');
    }

    $filter = $_GET['status'] ?? '';
    if ($filter) {
        $stmt = $db->prepare('SELECT v.*, r.name as region_name FROM voters v LEFT JOIN regions r ON v.region_id = r.id WHERE v.registration_status = ? ORDER BY v.created_at DESC LIMIT 100');
        $stmt->bind_param('s', $filter);
    } else {
        $stmt = $db->prepare('SELECT v.*, r.name as region_name FROM voters v LEFT JOIN regions r ON v.region_id = r.id ORDER BY v.created_at DESC LIMIT 100');
    }
    $stmt->execute();
    $voters = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    require_once __DIR__ . '/includes/admin_header.php';
    $flash = getFlash();
?>

<h1 class="text-2xl font-bold mb-6">Voter Management</h1>
<?php if ($flash): ?><div class="bg-green-100 p-3 rounded mb-4"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>

<div class="flex gap-2 mb-6">
    <a href="?status=" class="px-4 py-2 rounded bg-white shadow text-sm">All</a>
    <a href="?status=pending" class="px-4 py-2 rounded bg-white shadow text-sm">Pending</a>
    <a href="?status=approved" class="px-4 py-2 rounded bg-white shadow text-sm">Approved</a>
</div>

<div class="bg-white dark:bg-slate-800 rounded-xl shadow overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 dark:bg-slate-700">
            <tr>
                <th class="text-left p-3">Name</th>
                <th>National ID</th>
                <th>Email</th>
                <th>Region</th>
                <th>Status</th>
                <th>Fraud</th>
                <th>Voted</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($voters as $v): ?>
        <tr class="border-t dark:border-slate-700">
            <td class="p-3"><?= htmlspecialchars($v['full_name']) ?></td>
            <td><?= htmlspecialchars($v['national_id']) ?></td>
            <td><?= htmlspecialchars($v['email']) ?></td>
            <td><?= htmlspecialchars($v['region_name'] ?? '') ?></td>
            <td><span class="px-2 py-0.5 rounded text-xs <?= $v['registration_status'] === 'approved' ? 'bg-green-100' : 'bg-yellow-100' ?>"><?= $v['registration_status'] ?></span></td>
            <td><?= $v['fraud_score'] ?></td>
            <td><?= $v['has_voted'] ? 'Yes' : 'No' ?></td>
            <td class="p-3">
                <?php if ($v['registration_status'] === 'pending'): ?>
                <form method="POST" class="inline"><?= Security::csrfField() ?><input type="hidden" name="voter_id" value="<?= $v['id'] ?>">
                    <button name="action" value="approve" class="text-green-600 text-xs">Approve</button>
                    <button name="action" value="reject" class="text-red-600 text-xs ml-2">Reject</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
