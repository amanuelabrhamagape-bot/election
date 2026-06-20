<?php
/**
 * Core security module - CSRF, XSS, rate limiting, IP blocking
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';

class Security
{
    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', '0'); // Set 1 with HTTPS
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_samesite', 'Strict');
            session_name(SESSION_NAME);
            session_start();
        }

        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } elseif (time() - $_SESSION['created'] > SESSION_LIFETIME) {
            self::destroySession();
            session_start();
            $_SESSION['created'] = time();
        }

        $_SESSION['last_activity'] = time();

        if (empty($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
    }

    public static function destroySession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function csrfToken(): string
    {
        return $_SESSION[CSRF_TOKEN_NAME] ?? '';
    }

    public static function csrfField(): string
    {
        $token = htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
    }

    public static function validateCsrf(?string $token): bool
    {
        if (empty($token) || empty($_SESSION[CSRF_TOKEN_NAME])) {
            return false;
        }
        return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }

    public static function sanitize(string $input): string
    {
        return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public static function sanitizeArray(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $clean[$key] = is_array($value) ? self::sanitizeArray($value) : self::sanitize((string)$value);
        }
        return $clean;
    }

    public static function getClientIp(): string
    {
        $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = explode(',', $_SERVER[$header])[0];
                return filter_var(trim($ip), FILTER_VALIDATE_IP) ?: '0.0.0.0';
            }
        }
        return '0.0.0.0';
    }

    public static function getDeviceFingerprint(): string
    {
        $components = [
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
            $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '',
        ];
        return hash('sha256', implode('|', $components));
    }

    public static function isIpBlocked(string $ip): bool
    {
        $db = db();
        $stmt = $db->prepare('SELECT id FROM blocked_ips WHERE ip_address = ? AND (blocked_until IS NULL OR blocked_until > NOW())');
        $stmt->bind_param('s', $ip);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    public static function checkRateLimit(string $identifier, string $action, int $maxAttempts = 10): bool
    {
        $db = db();
        $windowStart = date('Y-m-d H:i:s', time() - RATE_LIMIT_WINDOW);

        $stmt = $db->prepare('SELECT attempt_count, window_start FROM rate_limits WHERE identifier = ? AND action_type = ?');
        $stmt->bind_param('ss', $identifier, $action);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row) {
            $ins = $db->prepare('INSERT INTO rate_limits (identifier, action_type, attempt_count, window_start) VALUES (?, ?, 1, NOW()) ON DUPLICATE KEY UPDATE attempt_count = 1, window_start = NOW()');
            $ins->bind_param('ss', $identifier, $action);
            $ins->execute();
            return true;
        }

        if (strtotime($row['window_start']) < strtotime($windowStart)) {
            $upd = $db->prepare('UPDATE rate_limits SET attempt_count = 1, window_start = NOW() WHERE identifier = ? AND action_type = ?');
            $upd->bind_param('ss', $identifier, $action);
            $upd->execute();
            return true;
        }

        if ((int)$row['attempt_count'] >= $maxAttempts) {
            self::logSecurityEvent('rate_limit_exceeded', ['identifier' => $identifier, 'action' => $action]);
            return false;
        }

        $upd = $db->prepare('UPDATE rate_limits SET attempt_count = attempt_count + 1 WHERE identifier = ? AND action_type = ?');
        $upd->bind_param('ss', $identifier, $action);
        $upd->execute();
        return true;
    }

    public static function logSecurityEvent(string $eventType, array $details = [], ?int $userId = null, string $userType = 'system'): void
    {
        $db = db();
        $ip = self::getClientIp();
        $json = json_encode($details);
        $stmt = $db->prepare('INSERT INTO security_logs (event_type, ip_address, user_id, user_type, details) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('ssiss', $eventType, $ip, $userId, $userType, $json);
        $stmt->execute();
    }

    public static function logAudit(string $action, string $userType = 'system', ?int $userId = null, ?string $entityType = null, ?int $entityId = null, array $details = [], string $severity = 'info'): void
    {
        $db = db();
        $ip = self::getClientIp();
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $json = json_encode($details);
        $stmt = $db->prepare('INSERT INTO audit_logs (user_type, user_id, action, entity_type, entity_id, details, ip_address, user_agent, severity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sississss', $userType, $userId, $action, $entityType, $entityId, $json, $ip, $ua, $severity);
        $stmt->execute();
    }

    public static function validateUpload(array $file, array $allowedTypes = ALLOWED_UPLOAD_TYPES): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Upload failed'];
        }
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return ['success' => false, 'error' => 'File too large'];
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, $allowedTypes, true)) {
            return ['success' => false, 'error' => 'Invalid file type'];
        }
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            default => 'bin',
        };
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        return ['success' => true, 'filename' => $filename, 'mime' => $mime];
    }

    public static function encryptVoteData(string $data): string
    {
        $key = hash('sha256', VOTE_ENCRYPTION_KEY, true);
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $encrypted);
    }

    public static function generateTransactionHash(string $data, ?string $previousHash = null): string
    {
        return hash('sha256', $data . ($previousHash ?? 'genesis') . microtime(true));
    }

    public static function generateCaptcha(): array
    {
        $a = random_int(1, 10);
        $b = random_int(1, 10);
        $_SESSION['captcha_answer'] = $a + $b;
        return ['question' => "$a + $b = ?", 'hash' => hash('sha256', (string)($_SESSION['captcha_answer']))];
    }

    public static function validateCaptcha(int $answer): bool
    {
        if (!isset($_SESSION['captcha_answer'])) {
            return false;
        }
        $valid = (int)$_SESSION['captcha_answer'] === $answer;
        unset($_SESSION['captcha_answer']);
        return $valid;
    }
}
