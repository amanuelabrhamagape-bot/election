<?php
$lang = getLang();
$election = getElectionSettings();
$stats = getVoteStats();
$pageTitle = $pageTitle ?? APP_NAME;
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" class="<?= ($_COOKIE['theme'] ?? 'light') === 'dark' ? 'dark' : '' ?> <?= $lang === 'am' ? 'lang-am' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="International National Online Voting System - Secure Government Elections">
    <title><?= htmlspecialchars($pageTitle) ?> | <?= APP_NAME ?></title>
    <?php if ($lang === 'am'): ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php endif; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        gov: { primary: '#1e3a5f', secondary: '#c9a227', accent: '#2563eb' }
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.6s ease-out',
                        'slide-up': 'slideUp 0.5s ease-out',
                        'pulse-slow': 'pulse 3s infinite',
                    },
                    keyframes: {
                        fadeIn: { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
                        slideUp: { '0%': { transform: 'translateY(20px)', opacity: '0' }, '100%': { transform: 'translateY(0)', opacity: '1' } },
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/custom.css">
    <?php if (!empty($loadMap)): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <?php if (!empty($loadMap)): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script defer src="<?= APP_URL ?>/assets/js/election-map.js"></script>
    <?php endif; ?>
    <script defer src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script defer src="<?= APP_URL ?>/assets/js/accessibility.js"></script>
</head>
<body class="bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 min-h-screen flex flex-col <?= $bodyClass ?>" data-app-url="<?= APP_URL ?>">
<a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 bg-gov-accent text-white px-4 py-2 rounded z-50">Skip to main content</a>

<!-- Emergency banner -->
<?php if (!empty($election['emergency_message'])): ?>
<div class="bg-red-600 text-white text-center py-2 px-4 text-sm animate-pulse" role="alert">
    <strong>Emergency:</strong> <?= htmlspecialchars($election['emergency_message']) ?>
</div>
<?php endif; ?>

<nav class="glass-nav sticky top-0 z-40 border-b border-white/20 dark:border-slate-700/50" aria-label="Main navigation">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
            <a href="<?= APP_URL ?>/index.php" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-gov-primary to-gov-accent flex items-center justify-center text-white font-bold text-sm">IV</div>
                <div>
                    <span class="font-bold text-gov-primary dark:text-white text-lg">INTL-VOTE</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400"><?= t('official_portal', $lang) ?></span>
                </div>
            </a>
            <div class="hidden md:flex items-center gap-1">
                <a href="<?= APP_URL ?>/index.php" class="nav-link"><?= t('home', $lang) ?></a>
                <a href="<?= APP_URL ?>/about.php" class="nav-link"><?= t('about', $lang) ?></a>
                <a href="<?= APP_URL ?>/results.php" class="nav-link"><?= t('results', $lang) ?></a>
                <a href="<?= APP_URL ?>/locator.php" class="nav-link"><?= t('locator', $lang) ?></a>
                <a href="<?= APP_URL ?>/announcements.php" class="nav-link"><?= t('announcements', $lang) ?></a>
                <a href="<?= APP_URL ?>/faq.php" class="nav-link"><?= t('faq', $lang) ?></a>
                <?php if (isLoggedIn()): ?>
                <a href="<?= APP_URL ?>/dashboard.php" class="nav-link"><?= t('dashboard', $lang) ?></a>
                <a href="<?= APP_URL ?>/vote.php" class="btn-primary-sm"><?= t('vote', $lang) ?></a>
                <?php else: ?>
                <a href="<?= APP_URL ?>/register.php" class="nav-link"><?= t('register', $lang) ?></a>
                <a href="<?= APP_URL ?>/login.php" class="btn-primary-sm"><?= t('login', $lang) ?></a>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-2">
                <select id="lang-switcher" class="text-sm border rounded px-2 py-1 dark:bg-slate-800 min-w-[5rem]" aria-label="<?= t('language', $lang) ?>">
                    <option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>English</option>
                    <option value="am" <?= $lang === 'am' ? 'selected' : '' ?>>አማርኛ</option>
                    <option value="es" <?= $lang === 'es' ? 'selected' : '' ?>>Español</option>
                    <option value="fr" <?= $lang === 'fr' ? 'selected' : '' ?>>Français</option>
                    <option value="ar" <?= $lang === 'ar' ? 'selected' : '' ?>>العربية</option>
                    <option value="zh" <?= $lang === 'zh' ? 'selected' : '' ?>>中文</option>
                </select>
                <button id="theme-toggle" class="p-2 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700" aria-label="Toggle dark mode">
                    <svg class="w-5 h-5 hidden dark:block" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/></svg>
                    <svg class="w-5 h-5 block dark:hidden" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
                </button>
                <button id="mobile-menu-btn" class="md:hidden p-2" aria-label="Open menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>
    </div>
    <div id="mobile-menu" class="hidden md:hidden border-t dark:border-slate-700 px-4 py-3 space-y-2">
        <a href="<?= APP_URL ?>/index.php" class="block py-2"><?= t('home', $lang) ?></a>
        <a href="<?= APP_URL ?>/register.php" class="block py-2"><?= t('register', $lang) ?></a>
        <a href="<?= APP_URL ?>/login.php" class="block py-2"><?= t('login', $lang) ?></a>
        <a href="<?= APP_URL ?>/results.php" class="block py-2"><?= t('results', $lang) ?></a>
        <a href="<?= APP_URL ?>/locator.php" class="block py-2"><?= t('locator', $lang) ?></a>
    </div>
</nav>

<?php $flash = getFlash(); if ($flash): ?>
<div class="max-w-7xl mx-auto px-4 mt-4">
    <div class="rounded-lg p-4 <?= $flash['type'] === 'success' ? 'bg-green-100 text-green-800' : ($flash['type'] === 'error' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') ?>" role="alert">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
</div>
<?php endif; ?>

<main id="main-content" class="flex-1">
