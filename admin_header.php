<?php
if (!isAdminLoggedIn() && basename($_SERVER['PHP_SELF']) !== 'login.php') {
    redirect(APP_URL . '/admin/login.php');
}
$adminName = $_SESSION['admin_name'] ?? 'Admin';
$adminRole = $_SESSION['admin_role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en" class="<?= ($_COOKIE['theme'] ?? '') === 'dark' ? 'dark' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Admin') ?> | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' }</script>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/custom.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script defer src="<?= APP_URL ?>/assets/js/app.js"></script>
</head>
<body class="bg-slate-100 dark:bg-slate-900 min-h-screen">
<div class="flex">
    <aside class="w-64 bg-gov-primary text-white min-h-screen fixed">
        <div class="p-6 border-b border-white/10">
            <h1 class="font-bold text-lg">Election Admin</h1>
            <p class="text-xs text-slate-300"><?= htmlspecialchars($adminRole) ?></p>
        </div>
        <nav class="p-4 space-y-1 text-sm">
            <a href="dashboard.php" class="block px-4 py-2 rounded hover:bg-white/10">Dashboard</a>
            <a href="voters.php" class="block px-4 py-2 rounded hover:bg-white/10">Voters</a>
            <a href="candidates.php" class="block px-4 py-2 rounded hover:bg-white/10">Candidates</a>
            <a href="elections.php" class="block px-4 py-2 rounded hover:bg-white/10">Elections</a>
            <a href="results.php" class="block px-4 py-2 rounded hover:bg-white/10">Results</a>
            <a href="security.php" class="block px-4 py-2 rounded hover:bg-white/10">Security</a>
            <a href="settings.php" class="block px-4 py-2 rounded hover:bg-white/10">Settings</a>
            <a href="<?= APP_URL ?>/index.php" class="block px-4 py-2 rounded hover:bg-white/10 mt-4">← Public Site</a>
            <a href="logout.php" class="block px-4 py-2 rounded hover:bg-white/10 text-red-300">Logout</a>
        </nav>
    </aside>
    <main class="ml-64 flex-1 p-8">
