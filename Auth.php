<?php
/**
 * Voter and Admin authentication
 */

declare(strict_types=1);

class Auth
{
    public static function register(array $data, array $files = []): array
    {
        $db = db();
        $ip = Security::getClientIp();

        if (!Security::checkRateLimit($ip, 'register', 5)) {
            return ['success' => false, 'error' => 'Too many registration attempts. Please try later.'];
        }

        $fraud = FraudDetection::analyzeRegistration($data);
        if ($fraud['auto_reject']) {
            Security::logAudit('registration_blocked', 'system', null, 'voter', null, $fraud, 'critical');
            return ['success' => false, 'error' => 'Registration could not be completed. Please contact election support.'];
        }

        // Check duplicates
        $stmt = $db->prepare('SELECT id FROM voters WHERE national_id = ? OR email = ?');
        $stmt->bind_param('ss', $data['national_id'], $data['email']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'error' => 'National ID or email already registered.'];
        }

        $age = (new DateTime($data['date_of_birth']))->diff(new DateTime())->y;
        if ($age < MIN_VOTER_AGE) {
            return ['success' => false, 'error' => 'You must be at least ' . MIN_VOTER_AGE . ' years old to register.'];
        }

        $uploads = self::handleRegistrationUploads($files);
        if (!$uploads['success']) {
            return $uploads;
        }

        $uuid = generateUuid();
        $voterCard = generateVoterCardNumber();
        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpExpires = date('Y-m-d H:i:s', time() + 600);
        $fraudJson = json_encode($fraud['flags']);

        $stmt = $db->prepare('INSERT INTO voters (voter_uuid, full_name, national_id, passport_number, voter_card_number, date_of_birth, gender, nationality, region_id, address, city, state_province, phone, email, occupation, password_hash, profile_photo, national_id_doc, digital_signature, otp_code, otp_expires, fraud_score, fraud_flags, preferred_language) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

        $regionId = !empty($data['region_id']) ? (int)$data['region_id'] : 1;
        $profilePhoto = $uploads['profile_photo'] ?? '';
        $nationalIdDoc = $uploads['national_id_doc'] ?? '';
        $digitalSig = $uploads['digital_signature'] ?? '';
        $passportNumber = $data['passport_number'] ?? '';
        $fullName = $data['full_name'];
        $nationalId = $data['national_id'];
        $dateOfBirth = $data['date_of_birth'];
        $gender = $data['gender'];
        $nationality = $data['nationality'];
        $address = $data['address'];
        $city = $data['city'] ?? '';
        $stateProvince = $data['state_province'] ?? '';
        $phone = $data['phone'];
        $email = $data['email'];
        $occupation = $data['occupation'] ?? '';
        $language = $data['language'] ?? 'en';
        $fraudScore = (float)$fraud['score'];

        $stmt->bind_param(
            'ssssssssissssssssssssdss',
            $uuid,
            $fullName,
            $nationalId,
            $passportNumber,
            $voterCard,
            $dateOfBirth,
            $gender,
            $nationality,
            $regionId,
            $address,
            $city,
            $stateProvince,
            $phone,
            $email,
            $occupation,
            $passwordHash,
            $profilePhoto,
            $nationalIdDoc,
            $digitalSig,
            $otp,
            $otpExpires,
            $fraudScore,
            $fraudJson,
            $language
        );
        $stmt->execute();
        $voterId = (int)$db->insert_id;

        // Biometric simulation
        $fpHash = hash('sha256', 'fingerprint_' . $voterId . '_' . ($data['fingerprint_sim'] ?? 'sim'));
        $faceHash = hash('sha256', 'face_' . $voterId . '_' . ($data['face_sim'] ?? 'sim'));
        $deviceFp = Security::getDeviceFingerprint();
        $bioStmt = $db->prepare('INSERT INTO biometric_data (voter_id, fingerprint_hash, face_template_hash, device_fingerprint) VALUES (?, ?, ?, ?)');
        $bioStmt->bind_param('isss', $voterId, $fpHash, $faceHash, $deviceFp);
        $bioStmt->execute();

        simulateEmail($data['email'], 'Verify Your Registration - ' . APP_NAME, "Your OTP code is: $otp\nVoter Card: $voterCard");
        simulateSms($data['phone'], "Election OTP: $otp");

        Security::logAudit('voter_registration', 'voter', $voterId, 'voter', $voterId, ['fraud_score' => $fraud['score']]);

        return [
            'success' => true,
            'voter_id' => $voterId,
            'voter_card' => $voterCard,
            'otp' => $otp,
            'email' => $email,
            'message' => 'Registration successful. Please verify your email/phone with OTP.',
            'otp_sent' => true,
        ];
    }

    /** Look up voter by email for verification flow */
    public static function getVoterByEmail(string $email): ?array
    {
        $db = db();
        $stmt = $db->prepare('SELECT id, full_name, email, email_verified, registration_status, voter_card_number FROM voters WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    public static function login(string $email, string $password, bool $remember = false, ?string $otp = null): array
    {
        $db = db();
        $ip = Security::getClientIp();
        $fingerprint = Security::getDeviceFingerprint();

        if (!Security::checkRateLimit($ip, 'login', MAX_LOGIN_ATTEMPTS)) {
            return ['success' => false, 'error' => 'Too many login attempts. Please wait.'];
        }

        $stmt = $db->prepare('SELECT * FROM voters WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $voter = $stmt->get_result()->fetch_assoc();

        if (!$voter || !password_verify($password, $voter['password_hash'])) {
            self::logFailedLogin('voter', $voter['id'] ?? 0, $ip, $fingerprint);
            return ['success' => false, 'error' => 'Invalid email or password.'];
        }

        if ($voter['locked_until'] && strtotime($voter['locked_until']) > time()) {
            return ['success' => false, 'error' => 'Account temporarily locked. Try again later.'];
        }

        if (!$voter['email_verified']) {
            return ['success' => false, 'error' => 'Please verify your email first.', 'needs_verification' => true];
        }

        if ($voter['registration_status'] === 'pending') {
            return ['success' => false, 'error' => 'Your registration is pending admin approval.', 'pending_approval' => true];
        }

        if ($voter['registration_status'] === 'rejected') {
            return ['success' => false, 'error' => 'Your registration was rejected. Contact election support.'];
        }

        if ($voter['registration_status'] === 'suspended') {
            return ['success' => false, 'error' => 'Your account has been suspended.'];
        }

        $fraudCheck = FraudDetection::analyzeLogin((int)$voter['id'], $ip, $fingerprint);

        // MFA / OTP step
        if (getElectionSettings()['require_mfa'] ?? true) {
            if (empty($otp)) {
                $newOtp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $exp = date('Y-m-d H:i:s', time() + 300);
                $upd = $db->prepare('UPDATE voters SET otp_code = ?, otp_expires = ? WHERE id = ?');
                $upd->bind_param('ssi', $newOtp, $exp, $voter['id']);
                $upd->execute();
                simulateEmail($voter['email'], 'Login OTP', "Your login OTP: $newOtp");
                $_SESSION['pending_mfa_voter_id'] = $voter['id'];
                return ['success' => false, 'requires_mfa' => true, 'message' => 'OTP sent to your email.'];
            }

            if ($voter['otp_code'] !== $otp || strtotime($voter['otp_expires'] ?? '') < time()) {
                return ['success' => false, 'error' => 'Invalid or expired OTP.'];
            }
        }

        self::createVoterSession((int)$voter['id'], $remember, $fraudCheck['suspicious']);

        $upd = $db->prepare('UPDATE voters SET last_login = NOW(), last_ip = ?, last_device_fingerprint = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?');
        $upd->bind_param('ssi', $ip, $fingerprint, $voter['id']);
        $upd->execute();

        self::logSuccessfulLogin('voter', (int)$voter['id'], $ip, $fingerprint);

        return ['success' => true, 'voter' => $voter];
    }

    public static function verifyOtp(int $voterId, string $otp): array
    {
        $db = db();
        $stmt = $db->prepare('SELECT otp_code, otp_expires FROM voters WHERE id = ?');
        $stmt->bind_param('i', $voterId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row || $row['otp_code'] !== $otp || strtotime($row['otp_expires']) < time()) {
            return ['success' => false, 'error' => 'Invalid or expired OTP.'];
        }

        $upd = $db->prepare('UPDATE voters SET email_verified = 1, phone_verified = 1, otp_code = NULL WHERE id = ?');
        $upd->bind_param('i', $voterId);
        $upd->execute();

        return ['success' => true, 'message' => 'Verification successful. Awaiting admin approval.'];
    }

    public static function verifyBiometric(int $voterId): array
    {
        $db = db();
        $upd = $db->prepare('UPDATE voters SET biometric_verified = 1, face_verified = 1 WHERE id = ?');
        $upd->bind_param('i', $voterId);
        $upd->execute();
        $bio = $db->prepare('UPDATE biometric_data SET verified_at = NOW() WHERE voter_id = ?');
        $bio->bind_param('i', $voterId);
        $bio->execute();
        Security::logAudit('biometric_verified', 'voter', $voterId);
        return ['success' => true];
    }

    public static function adminLogin(string $username, string $password): array
    {
        $db = db();
        $ip = Security::getClientIp();

        $stmt = $db->prepare('SELECT a.*, r.role_name, r.permissions FROM admins a JOIN admin_roles r ON a.role_id = r.id WHERE a.username = ? AND a.is_active = 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            return ['success' => false, 'error' => 'Invalid credentials.'];
        }

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_role'] = $admin['role_name'];
        $_SESSION['admin_permissions'] = json_decode($admin['permissions'] ?? '[]', true);
        $_SESSION['admin_name'] = $admin['full_name'];

        $upd = $db->prepare('UPDATE admins SET last_login = NOW(), last_ip = ? WHERE id = ?');
        $upd->bind_param('si', $ip, $admin['id']);
        $upd->execute();

        Security::logAudit('admin_login', 'admin', (int)$admin['id']);
        return ['success' => true];
    }

    public static function logout(): void
    {
        if (!empty($_SESSION['voter_id'])) {
            Security::logAudit('voter_logout', 'voter', (int)$_SESSION['voter_id']);
        }
        Security::destroySession();
    }

    public static function canVote(int $voterId): array
    {
        $db = db();
        $stmt = $db->prepare('SELECT v.*, r.name as region_name FROM voters v LEFT JOIN regions r ON v.region_id = r.id WHERE v.id = ?');
        $stmt->bind_param('i', $voterId);
        $stmt->execute();
        $voter = $stmt->get_result()->fetch_assoc();

        if (!$voter) {
            return ['allowed' => false, 'reason' => 'Voter not found.'];
        }
        if ($voter['registration_status'] !== 'approved') {
            return ['allowed' => false, 'reason' => 'Your registration is not approved yet. Status: ' . $voter['registration_status']];
        }
        if ($voter['has_voted']) {
            return ['allowed' => false, 'reason' => 'already_voted', 'message' => 'You Have Already Voted'];
        }
        if (!$voter['biometric_verified']) {
            return ['allowed' => false, 'reason' => 'Biometric verification required before voting.'];
        }
        if (!isElectionActive()) {
            $election = getElectionSettings();
            return ['allowed' => false, 'reason' => 'Election is not currently active. Status: ' . ($election['status'] ?? 'unknown')];
        }

        $ip = Security::getClientIp();
        if (FraudDetection::checkVoteFraud($voterId, $ip, Security::getDeviceFingerprint())) {
            return ['allowed' => false, 'reason' => 'Security check failed. Please contact support.'];
        }

        return ['allowed' => true, 'voter' => $voter];
    }

    private static function createVoterSession(int $voterId, bool $remember, bool $suspicious): void
    {
        $_SESSION['voter_id'] = $voterId;
        $_SESSION['session_token'] = bin2hex(random_bytes(32));
        $_SESSION['login_time'] = time();

        if ($remember) {
            setcookie('remember_voter', hash('sha256', (string)$voterId . SESSION_NAME), time() + 86400 * 30, '/', '', false, true);
        }

        $db = db();
        $token = $_SESSION['session_token'];
        $ip = Security::getClientIp();
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $fp = Security::getDeviceFingerprint();
        $expires = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);
        $susp = $suspicious ? 1 : 0;

        $stmt = $db->prepare('INSERT INTO voter_sessions (voter_id, session_token, ip_address, user_agent, device_fingerprint, is_suspicious, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('issssis', $voterId, $token, $ip, $ua, $fp, $susp, $expires);
        $stmt->execute();
    }

    private static function handleRegistrationUploads(array $files): array
    {
        $paths = [];
        $map = [
            'profile_photo' => 'profiles',
            'national_id_doc' => 'documents',
            'digital_signature' => 'signatures',
        ];

        foreach ($map as $field => $subdir) {
            if (empty($files[$field]['tmp_name'])) {
                continue;
            }
            $validation = Security::validateUpload($files[$field]);
            if (!$validation['success']) {
                return $validation;
            }
            $dest = UPLOAD_PATH . '/' . $subdir . '/' . $validation['filename'];
            if (!move_uploaded_file($files[$field]['tmp_name'], $dest)) {
                return ['success' => false, 'error' => 'Failed to save upload.'];
            }
            $paths[$field] = 'uploads/' . $subdir . '/' . $validation['filename'];
        }

        return ['success' => true] + $paths;
    }

    private static function logFailedLogin(string $type, int $userId, string $ip, string $fp): void
    {
        $db = db();
        $status = 'failed';
        $stmt = $db->prepare('INSERT INTO login_activity (user_type, user_id, ip_address, device_fingerprint, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sisss', $type, $userId, $ip, $fp, $status);
        $stmt->execute();

        if ($userId > 0) {
            $upd = $db->prepare('UPDATE voters SET failed_login_attempts = failed_login_attempts + 1 WHERE id = ?');
            $upd->bind_param('i', $userId);
            $upd->execute();

            $stmt = $db->prepare('SELECT failed_login_attempts FROM voters WHERE id = ?');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $voter = $stmt->get_result()->fetch_assoc();

            if ($voter && (int)$voter['failed_login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
                $lock = date('Y-m-d H:i:s', time() + LOCKOUT_MINUTES * 60);
                $updLock = $db->prepare('UPDATE voters SET locked_until = ? WHERE id = ?');
                $updLock->bind_param('si', $lock, $userId);
                $updLock->execute();
            }
        }
    }

    private static function logSuccessfulLogin(string $type, int $userId, string $ip, string $fp): void
    {
        $db = db();
        $status = 'success';
        $stmt = $db->prepare('INSERT INTO login_activity (user_type, user_id, ip_address, device_fingerprint, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sisss', $type, $userId, $ip, $fp, $status);
        $stmt->execute();
    }
}
