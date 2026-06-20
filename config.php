<?php
/**
 * International National Online Voting System - Configuration
 */

declare(strict_types=1);

define('APP_NAME', 'INTL-VOTE');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/Election');
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_PATH', APP_ROOT . '/uploads');
define('LOG_PATH', APP_ROOT . '/logs');
define('BACKUP_PATH', APP_ROOT . '/backups');

// Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'election_db');
define('DB_CHARSET', 'utf8mb4');

// Security
define('SESSION_LIFETIME', 1800); // 30 minutes
define('SESSION_NAME', 'INTLVOTE_SESS');
define('CSRF_TOKEN_NAME', 'csrf_token');
define('ENCRYPTION_KEY', 'CHANGE_THIS_TO_32_CHAR_SECRET_KEY!!'); // Change in production
define('VOTE_ENCRYPTION_KEY', 'VOTE_KEY_32_CHARS_CHANGE_PRODUCTION!');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_MINUTES', 15);
define('RATE_LIMIT_WINDOW', 60);
define('MAX_REQUESTS_PER_MINUTE', 60);

// Election
define('MIN_VOTER_AGE', 18);
define('ALLOWED_UPLOAD_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB

// Email simulation
define('MAIL_FROM', 'noreply@election.gov');
define('SMS_SIMULATION', true);

// Registration: show OTP on verify page in local/demo (disable in production)
define('DEMO_SHOW_OTP', true);

// Timezone
date_default_timezone_set('UTC');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_PATH . '/php_errors.log');

// Create directories if missing
foreach ([UPLOAD_PATH, LOG_PATH, BACKUP_PATH, UPLOAD_PATH . '/profiles', UPLOAD_PATH . '/documents', UPLOAD_PATH . '/signatures'] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}
