<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (isLoggedIn()) redirect(APP_URL . '/dashboard.php');

$pageTitle = 'Voter Login';
$errors = [];
$showMfa = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $otp = $_POST['otp'] ?? null;
        $remember = !empty($_POST['remember']);

        $result = Auth::login($email, $password, $remember, $otp);

        if ($result['success']) {
            setFlash('success', 'Login successful.');
            redirect($_GET['redirect'] ?? APP_URL . '/dashboard.php');
        }
        if (!empty($result['requires_mfa'])) {
            $showMfa = true;
        } elseif (!empty($result['needs_verification'])) {
            $found = Auth::getVoterByEmail($email);
            if ($found) {
                $_SESSION['pending_verify_id'] = $found['id'];
            }
            setFlash('warning', 'Please verify your account first.');
            redirect(APP_URL . '/verify.php');
        } elseif (!empty($result['pending_approval'])) {
            $errors[] = $result['error'] ?? 'Your registration is pending admin approval.';
        } else {
            $errors[] = $result['error'] ?? 'Login failed.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="max-w-md mx-auto px-4 py-16">
    <div class="glass-card rounded-2xl p-8">
        <h1 class="text-2xl font-bold text-center mb-6">Secure Voter Login</h1>
        <p class="text-sm text-center text-slate-500 mb-6">Multi-factor authentication enabled</p>

        <?php foreach ($errors as $e): ?>
        <div class="bg-red-100 text-red-800 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>

        <form method="POST" class="space-y-4">
            <?= Security::csrfField() ?>
            <div>
                <label class="form-label">Email</label>
                <input type="email" name="email" required class="form-input" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label">Password</label>
                <input type="password" name="password" required class="form-input" <?= $showMfa ? '' : '' ?>>
            </div>

            <?php if ($showMfa): ?>
            <div class="bg-blue-50 dark:bg-blue-900/30 p-4 rounded-lg">
                <label class="form-label">Enter OTP sent to your email</label>
                <input type="text" name="otp" required class="form-input" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code">
            </div>
            <?php endif; ?>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember"> Remember this device
            </label>

            <button type="submit" class="btn-primary w-full"><?= $showMfa ? 'Verify OTP' : 'Login' ?></button>
        </form>

        <div class="mt-6 text-center text-sm space-y-2">
            <a href="verify.php" class="text-gov-accent hover:underline">Verify Email / OTP</a>
            <br>
            <a href="#" onclick="alert('Password reset link sent to your email (simulation).'); return false;" class="text-slate-500 hover:underline">Forgot Password?</a>
            <br>
            <a href="register.php" class="text-gov-accent hover:underline">Create Account</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
