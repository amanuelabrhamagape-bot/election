<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Account Verification';
$lang = getLang();
$voterId = (int)($_SESSION['pending_verify_id'] ?? $_POST['voter_id'] ?? 0);
$message = '';
$messageType = 'info';
$voter = null;

// Find voter by email link
if ($voterId <= 0 && !empty($_GET['email'])) {
    $found = Auth::getVoterByEmail(trim($_GET['email']));
    if ($found) {
        $_SESSION['pending_verify_id'] = (int)$found['id'];
        redirect(APP_URL . '/verify.php');
    }
    $message = t('email_not_found', $lang) !== 'email_not_found' ? t('email_not_found', $lang) : 'No registration found for this email.';
    $messageType = 'error';
}

if ($voterId > 0) {
    $stmt = db()->prepare('SELECT id, full_name, email, email_verified, registration_status, voter_card_number FROM voters WHERE id = ?');
    $stmt->bind_param('i', $voterId);
    $stmt->execute();
    $voter = $stmt->get_result()->fetch_assoc();
}

// Resend OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'resend' && Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $id = (int)($_POST['voter_id'] ?? $voterId);
    if ($id > 0) {
        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $exp = date('Y-m-d H:i:s', time() + 600);
        $stmt = db()->prepare('UPDATE voters SET otp_code = ?, otp_expires = ? WHERE id = ?');
        $stmt->bind_param('ssi', $otp, $exp, $id);
        $stmt->execute();

        $stmt = db()->prepare('SELECT email, phone FROM voters WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            simulateEmail($row['email'], 'Registration OTP', "Your OTP: $otp");
            simulateSms($row['phone'] ?? '', "OTP: $otp");
        }
        if (DEMO_SHOW_OTP) {
            $_SESSION['demo_otp'] = $otp;
        }
        $message = t('otp_resent', $lang) !== 'otp_resent' ? t('otp_resent', $lang) : 'A new OTP has been sent to your email.';
        $messageType = 'success';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
    $id = (int)($_POST['voter_id'] ?? $voterId);
    $otp = trim($_POST['otp'] ?? '');
    $action = $_POST['action'] ?? 'otp';

    if ($action === 'biometric' && $id) {
        $result = Auth::verifyBiometric($id);
        $message = $result['success']
            ? (t('biometric_done', $lang) !== 'biometric_done' ? t('biometric_done', $lang) : 'Biometric verification complete.')
            : 'Verification failed.';
        $messageType = $result['success'] ? 'success' : 'error';
        $voterId = $id;
        $_SESSION['pending_verify_id'] = $id;
    } elseif ($action === 'otp' && $id && $otp) {
        $result = Auth::verifyOtp($id, $otp);
        if ($result['success']) {
            unset($_SESSION['demo_otp'], $_SESSION['demo_voter_card']);
            setFlash('success', t('verify_success', $lang) !== 'verify_success' ? t('verify_success', $lang) : 'Email verified! Awaiting admin approval. You can log in after approval.');
            redirect(APP_URL . '/login.php');
        }
        $message = $result['error'];
        $messageType = 'error';
    } elseif ($action === 'otp') {
        $message = t('error_otp_required', $lang) !== 'error_otp_required' ? t('error_otp_required', $lang) : 'Please enter your 6-digit OTP.';
        $messageType = 'error';
    }
}

if ($voterId > 0 && !$voter) {
    $stmt = db()->prepare('SELECT id, full_name, email, email_verified, registration_status, voter_card_number FROM voters WHERE id = ?');
    $stmt->bind_param('i', $voterId);
    $stmt->execute();
    $voter = $stmt->get_result()->fetch_assoc();
}

$demoOtp = $_SESSION['demo_otp'] ?? null;
$demoCard = $_SESSION['demo_voter_card'] ?? ($voter['voter_card_number'] ?? '');

require_once __DIR__ . '/includes/header.php';
?>

<section class="max-w-lg mx-auto px-4 py-16">
    <h1 class="text-3xl font-bold mb-2"><?= t('verify', $lang) !== 'verify' ? t('verify', $lang) : 'Account Verification' ?></h1>
    <p class="text-slate-600 dark:text-slate-400 mb-8"><?= t('verify_intro', $lang) !== 'verify_intro' ? t('verify_intro', $lang) : 'Enter the OTP sent to your email, then complete biometric verification.' ?></p>

    <?php if ($message): ?>
    <div class="p-4 rounded-lg mb-6 <?= $messageType === 'success' ? 'bg-green-100 text-green-800' : ($messageType === 'error' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') ?>">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <?php if (!$voterId): ?>
    <div class="glass-card rounded-2xl p-8">
        <p class="mb-4"><?= t('no_pending', $lang) !== 'no_pending' ? t('no_pending', $lang) : 'No pending registration found. Register first or enter your email:' ?></p>
        <form method="GET" action="verify.php" class="space-y-4">
            <div>
                <label class="form-label">Email</label>
                <input type="email" name="email" required class="form-input" placeholder="your@email.com">
            </div>
            <button type="submit" class="btn-primary w-full">Continue</button>
        </form>
        <p class="mt-4 text-center"><a href="register.php" class="text-gov-accent underline"><?= t('register', $lang) ?></a></p>
    </div>
    <?php else: ?>

    <?php if ($voter): ?>
    <div class="glass-card rounded-xl p-4 mb-6 text-sm">
        <p><strong><?= htmlspecialchars($voter['full_name']) ?></strong></p>
        <p class="text-slate-500"><?= htmlspecialchars($voter['email']) ?></p>
        <?php if ($demoCard): ?><p class="mt-1"><?= t('voter_card', $lang) !== 'voter_card' ? t('voter_card', $lang) : 'Voter Card' ?>: <code class="font-mono"><?= htmlspecialchars($demoCard) ?></code></p><?php endif; ?>
        <p class="mt-2"><?= t('status', $lang) !== 'status' ? t('status', $lang) : 'Status' ?>: <span class="font-medium"><?= ucfirst($voter['registration_status']) ?></span></p>
    </div>
    <?php endif; ?>

    <?php if (DEMO_SHOW_OTP && $demoOtp): ?>
    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-4 mb-6">
        <p class="text-sm font-medium text-amber-800 dark:text-amber-200"><?= t('demo_otp', $lang) !== 'demo_otp' ? t('demo_otp', $lang) : 'Demo mode — your OTP code:' ?></p>
        <p class="text-3xl font-mono font-bold tracking-widest mt-2 text-gov-primary"><?= htmlspecialchars($demoOtp) ?></p>
        <p class="text-xs text-amber-700 mt-2"><?= t('demo_otp_note', $lang) !== 'demo_otp_note' ? t('demo_otp_note', $lang) : 'In production this is only sent by email/SMS. Also check logs/email_simulation.log' ?></p>
    </div>
    <?php endif; ?>

    <div class="glass-card rounded-2xl p-8 mb-6">
        <h2 class="font-bold mb-4">Step 1 — <?= t('verify', $lang) !== 'verify' ? t('verify', $lang) : 'OTP Verification' ?></h2>
        <form method="POST" class="space-y-4">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="otp">
            <input type="hidden" name="voter_id" value="<?= $voterId ?>">
            <div>
                <label class="form-label"><?= t('otp_code', $lang) !== 'otp_code' ? t('otp_code', $lang) : 'OTP Code (6 digits)' ?></label>
                <input type="text" name="otp" required maxlength="6" pattern="[0-9]{6}" class="form-input text-center text-2xl tracking-widest font-mono" inputmode="numeric" autocomplete="one-time-code" placeholder="000000">
            </div>
            <button type="submit" class="btn-primary w-full"><?= t('verify_otp', $lang) !== 'verify_otp' ? t('verify_otp', $lang) : 'Verify OTP' ?></button>
        </form>
        <form method="POST" class="mt-3">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="resend">
            <input type="hidden" name="voter_id" value="<?= $voterId ?>">
            <button type="submit" class="text-sm text-gov-accent hover:underline w-full text-center"><?= t('resend_otp', $lang) !== 'resend_otp' ? t('resend_otp', $lang) : 'Resend OTP' ?></button>
        </form>
    </div>

    <div class="glass-card rounded-2xl p-8">
        <h2 class="font-bold mb-4">Step 2 — <?= t('biometric', $lang) !== 'biometric' ? t('biometric', $lang) : 'Biometric' ?></h2>
        <form method="POST">
            <?= Security::csrfField() ?>
            <input type="hidden" name="action" value="biometric">
            <input type="hidden" name="voter_id" value="<?= $voterId ?>">
            <button type="button" data-biometric-scan="fingerprint" class="btn-secondary mr-2 mb-4">Fingerprint</button>
            <button type="submit" class="btn-primary"><?= t('complete_biometric', $lang) !== 'complete_biometric' ? t('complete_biometric', $lang) : 'Complete Biometric' ?></button>
        </form>
    </div>

    <p class="text-center text-sm text-slate-500 mt-6">
        <a href="login.php" class="text-gov-accent underline"><?= t('login', $lang) ?></a>
        ·
        <a href="register.php" class="text-gov-accent underline"><?= t('register', $lang) ?></a>
    </p>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
