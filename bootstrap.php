<?php
/**
 * Application bootstrap - load all core dependencies
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
require_once dirname(__DIR__) . '/security/Security.php';
require_once dirname(__DIR__) . '/security/FraudDetection.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/VoteManager.php';

Security::initSession();

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'am', 'es', 'fr', 'ar', 'zh', 'sw'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
    setcookie('lang', $_GET['lang'], time() + 86400 * 365, '/');
}

// Block malicious IPs
$clientIp = Security::getClientIp();
if (Security::isIpBlocked($clientIp)) {
    http_response_code(403);
    die('Access denied. Your IP has been blocked.');
}
