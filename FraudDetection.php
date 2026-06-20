<?php
/**
 * AI-powered fraud detection simulation
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';
require_once __DIR__ . '/Security.php';

class FraudDetection
{
    public static function analyzeRegistration(array $data): array
    {
        $score = 0.0;
        $flags = [];

        // Duplicate patterns
        if (self::hasSuspiciousPattern($data['full_name'] ?? '')) {
            $score += 25;
            $flags[] = 'suspicious_name_pattern';
        }

        if (self::isDisposableEmail($data['email'] ?? '')) {
            $score += 40;
            $flags[] = 'disposable_email';
        }

        // Age check
        $dob = $data['date_of_birth'] ?? '';
        if ($dob) {
            $age = (new DateTime($dob))->diff(new DateTime())->y;
            if ($age < MIN_VOTER_AGE) {
                $score += 100;
                $flags[] = 'underage';
            }
            if ($age > 120) {
                $score += 50;
                $flags[] = 'invalid_age';
            }
        }

        // National ID format (basic simulation)
        $nid = $data['national_id'] ?? '';
        if (strlen($nid) < 5 || preg_match('/^(test|fake|000)/i', $nid)) {
            $score += 35;
            $flags[] = 'invalid_national_id';
        }

        // Phone validation
        $phone = preg_replace('/\D/', '', $data['phone'] ?? '');
        if (strlen($phone) < 8) {
            $score += 15;
            $flags[] = 'invalid_phone';
        }

        // IP reputation simulation
        $ip = Security::getClientIp();
        if (self::isHighRiskIp($ip)) {
            $score += 20;
            $flags[] = 'high_risk_ip';
        }

        // Velocity check - multiple registrations from same IP
        $db = db();
        $stmt = $db->prepare('SELECT COUNT(*) as cnt FROM audit_logs WHERE ip_address = ? AND action = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
        $action = 'voter_registration';
        $stmt->bind_param('ss', $ip, $action);
        $stmt->execute();
        $count = (int)$stmt->get_result()->fetch_assoc()['cnt'];
        if ($count >= 3) {
            $score += 30;
            $flags[] = 'registration_velocity';
        }

        $riskLevel = match (true) {
            $score >= 80 => 'critical',
            $score >= 50 => 'high',
            $score >= 25 => 'medium',
            default => 'low',
        };

        return [
            'score' => min(100, $score),
            'flags' => $flags,
            'risk_level' => $riskLevel,
            'auto_reject' => $score >= 80,
        ];
    }

    public static function analyzeLogin(int $voterId, string $ip, string $fingerprint): array
    {
        $flags = [];
        $suspicious = false;
        $db = db();

        $stmt = $db->prepare('SELECT last_ip, last_device_fingerprint, failed_login_attempts FROM voters WHERE id = ?');
        $stmt->bind_param('i', $voterId);
        $stmt->execute();
        $voter = $stmt->get_result()->fetch_assoc();

        if ($voter && $voter['last_ip'] && $voter['last_ip'] !== $ip) {
            $flags[] = 'ip_change';
        }

        if ($voter && $voter['last_device_fingerprint'] && $voter['last_device_fingerprint'] !== $fingerprint) {
            $flags[] = 'new_device';
            $suspicious = true;
        }

        $stmt = $db->prepare('SELECT COUNT(*) as cnt FROM login_activity WHERE user_id = ? AND user_type = ? AND status = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $type = 'voter';
        $status = 'failed';
        $stmt->bind_param('iss', $voterId, $type, $status);
        $stmt->execute();
        if ((int)$stmt->get_result()->fetch_assoc()['cnt'] >= 3) {
            $flags[] = 'brute_force_pattern';
            $suspicious = true;
        }

        return ['suspicious' => $suspicious, 'flags' => $flags];
    }

    public static function checkVoteFraud(int $voterId, string $ip, string $fingerprint): bool
    {
        $db = db();
        $stmt = $db->prepare('SELECT has_voted, vote_locked FROM voters WHERE id = ?');
        $stmt->bind_param('i', $voterId);
        $stmt->execute();
        $voter = $stmt->get_result()->fetch_assoc();
        if (!$voter || $voter['has_voted'] || $voter['vote_locked']) {
            return true;
        }

        $stmt = $db->prepare('SELECT COUNT(*) as cnt FROM votes WHERE ip_address = ? AND cast_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
        $stmt->bind_param('s', $ip);
        $stmt->execute();
        if ((int)$stmt->get_result()->fetch_assoc()['cnt'] > 5) {
            Security::logSecurityEvent('vote_flood_detected', ['ip' => $ip], $voterId, 'voter');
            return true;
        }

        return false;
    }

    private static function hasSuspiciousPattern(string $name): bool
    {
        return (bool)preg_match('/^(test|admin|null|undefined|\d+)$/i', trim($name));
    }

    private static function isDisposableEmail(string $email): bool
    {
        $domains = ['tempmail.com', 'throwaway.email', 'guerrillamail.com', 'mailinator.com'];
        $domain = strtolower(substr(strrchr($email, '@'), 1));
        return in_array($domain, $domains, true);
    }

    private static function isHighRiskIp(string $ip): bool
    {
        return $ip === '0.0.0.0' || str_starts_with($ip, '10.') === false && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}
