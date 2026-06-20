<?php
/**
 * Global helper functions
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['voter_id']);
}

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect(APP_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        redirect(APP_URL . '/admin/login.php');
    }
}

function getElectionSettings(): ?array
{
    $db = db();
    $result = $db->query('SELECT * FROM election_settings ORDER BY id DESC LIMIT 1');
    return $result->fetch_assoc() ?: null;
}

function isElectionActive(): bool
{
    $election = getElectionSettings();
    if (!$election) {
        return false;
    }
    if ($election['status'] !== 'active') {
        return false;
    }
    $now = time();
    return $now >= strtotime($election['start_datetime']) && $now <= strtotime($election['end_datetime']);
}

function formatDate(string $datetime, string $format = 'M d, Y H:i'): string
{
    return date($format, strtotime($datetime));
}

function generateUuid(): string
{
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        random_int(0, 0xffff), random_int(0, 0xffff),
        random_int(0, 0xffff),
        random_int(0, 0x0fff) | 0x4000,
        random_int(0, 0x3fff) | 0x8000,
        random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff)
    );
}

function generateReceiptCode(): string
{
    return strtoupper(bin2hex(random_bytes(8)));
}

function generateVoterCardNumber(): string
{
    return 'VC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function t(string $key, ?string $lang = null): string
{
    static $cache = [];
    $lang = $lang ?? getLang();
    if (!isset($cache[$lang])) {
        $file = dirname(__DIR__) . '/includes/lang/' . preg_replace('/[^a-z]/', '', $lang) . '.php';
        $cache[$lang] = file_exists($file) ? require $file : require dirname(__DIR__) . '/includes/lang/en.php';
    }
    if (!isset($cache['en'])) {
        $enFile = dirname(__DIR__) . '/includes/lang/en.php';
        $cache['en'] = file_exists($enFile) ? require $enFile : [];
    }
    return $cache[$lang][$key] ?? $cache['en'][$key] ?? $key;
}

function getLang(): string
{
    return $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'en';
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function jsonResponse(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function simulateEmail(string $to, string $subject, string $body): bool
{
    $logFile = LOG_PATH . '/email_simulation.log';
    $entry = date('Y-m-d H:i:s') . " | TO: $to | SUBJECT: $subject\n$body\n---\n";
    return (bool)file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}

function simulateSms(string $phone, string $message): bool
{
    $logFile = LOG_PATH . '/sms_simulation.log';
    $entry = date('Y-m-d H:i:s') . " | TO: $phone | MSG: $message\n";
    return (bool)file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}

function getVoteStats(): array
{
    $db = db();
    $totalVoters = (int)$db->query('SELECT COUNT(*) as c FROM voters WHERE registration_status = "approved"')->fetch_assoc()['c'];
    $voted = (int)$db->query('SELECT COUNT(*) as c FROM voters WHERE has_voted = 1')->fetch_assoc()['c'];
    $registered = (int)$db->query('SELECT COUNT(*) as c FROM voters')->fetch_assoc()['c'];
    return [
        'total_registered' => $registered,
        'approved_voters' => $totalVoters,
        'votes_cast' => $voted,
        'turnout_percent' => $totalVoters > 0 ? round(($voted / $totalVoters) * 100, 2) : 0,
    ];
}
