<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Voter Registration';
$lang = getLang();
$db = db();
$regions = $db->query('SELECT * FROM regions ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$captcha = Security::generateCaptcha();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = t('error_csrf', $lang) !== 'error_csrf' ? t('error_csrf', $lang) : 'Invalid security token. Please refresh and try again.';
    } elseif (!Security::validateCaptcha((int)($_POST['captcha'] ?? 0))) {
        $errors[] = t('error_captcha', $lang) !== 'error_captcha' ? t('error_captcha', $lang) : 'Incorrect CAPTCHA answer.';
    } elseif (empty($_POST['terms'])) {
        $errors[] = t('error_terms', $lang) !== 'error_terms' ? t('error_terms', $lang) : 'You must accept the terms and conditions.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $nationalId = trim($_POST['national_id'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = t('error_email', $lang) !== 'error_email' ? t('error_email', $lang) : 'Please enter a valid email address.';
        }

        $data = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'national_id' => $nationalId,
            'passport_number' => trim($_POST['passport_number'] ?? ''),
            'date_of_birth' => $_POST['date_of_birth'] ?? '',
            'gender' => $_POST['gender'] ?? 'male',
            'nationality' => trim($_POST['nationality'] ?? ''),
            'region_id' => $_POST['region_id'] ?? '1',
            'address' => trim($_POST['address'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'state_province' => trim($_POST['state_province'] ?? ''),
            'phone' => $phone,
            'email' => $email,
            'occupation' => trim($_POST['occupation'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'fingerprint_sim' => $_POST['fingerprint_sim'] ?? ('auto_' . time()),
            'face_sim' => $_POST['face_sim'] ?? ('auto_' . time()),
            'language' => getLang(),
        ];

        if (strlen($data['full_name']) < 3) {
            $errors[] = t('error_name', $lang) !== 'error_name' ? t('error_name', $lang) : 'Full name must be at least 3 characters.';
        }
        if (strlen($data['password']) < 8) {
            $errors[] = t('error_password', $lang) !== 'error_password' ? t('error_password', $lang) : 'Password must be at least 8 characters.';
        }
        if ($data['password'] !== ($_POST['password_confirm'] ?? '')) {
            $errors[] = t('error_password_match', $lang) !== 'error_password_match' ? t('error_password_match', $lang) : 'Passwords do not match.';
        }

        if (empty($errors)) {
            try {
                $result = Auth::register($data, $_FILES);
                if ($result['success']) {
                    $_SESSION['pending_verify_id'] = $result['voter_id'];
                    $_SESSION['pending_verify_email'] = $result['email'];
                    if (DEMO_SHOW_OTP && !empty($result['otp'])) {
                        $_SESSION['demo_otp'] = $result['otp'];
                        $_SESSION['demo_voter_card'] = $result['voter_card'] ?? '';
                    }
                    setFlash('success', $result['message']);
                    redirect(APP_URL . '/verify.php');
                }
                $errors[] = $result['error'] ?? 'Registration failed.';
            } catch (Throwable $e) {
                error_log('Registration error: ' . $e->getMessage());
                $errors[] = t('error_register', $lang) !== 'error_register' ? t('error_register', $lang) : 'Registration could not be completed. Please try again or contact support.';
            }
        }
    }
    $captcha = Security::generateCaptcha();
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="max-w-4xl mx-auto px-4 py-12">
    <div class="mb-8">
        <h1 class="text-3xl font-bold mb-2"><?= t('register', $lang) ?> — <?= t('official_portal', $lang) ?></h1>
        <p class="text-slate-600 dark:text-slate-400"><?= t('register_intro', $lang) !== 'register_intro' ? t('register_intro', $lang) : 'Complete all required fields to register as a voter. You will verify your account with OTP, then await admin approval before voting.' ?></p>
    </div>

    <!-- Registration steps -->
    <ol class="flex flex-wrap gap-2 mb-8 text-sm">
        <li class="px-3 py-1 rounded-full bg-gov-accent text-white font-medium">1. <?= t('register', $lang) ?></li>
        <li class="px-3 py-1 rounded-full bg-slate-200 dark:bg-slate-700">2. <?= t('verify', $lang) !== 'verify' ? t('verify', $lang) : 'Verify OTP' ?></li>
        <li class="px-3 py-1 rounded-full bg-slate-200 dark:bg-slate-700">3. <?= t('admin_approval', $lang) !== 'admin_approval' ? t('admin_approval', $lang) : 'Admin Approval' ?></li>
        <li class="px-3 py-1 rounded-full bg-slate-200 dark:bg-slate-700">4. <?= t('vote', $lang) ?></li>
    </ol>

    <?php foreach ($errors as $e): ?>
    <div class="bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-200 p-4 rounded-lg mb-4" role="alert"><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data" id="registration-form" class="glass-card rounded-2xl p-8 space-y-6" novalidate>
        <?= Security::csrfField() ?>

        <div class="grid md:grid-cols-2 gap-6">
            <div>
                <label class="form-label" for="full_name"><?= t('full_name', $lang) !== 'full_name' ? t('full_name', $lang) : 'Full Name' ?> *</label>
                <input type="text" id="full_name" name="full_name" required minlength="3" class="form-input" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label" for="national_id"><?= t('national_id', $lang) !== 'national_id' ? t('national_id', $lang) : 'National ID' ?> *</label>
                <input type="text" id="national_id" name="national_id" required class="form-input" pattern="[A-Za-z0-9\-]{5,20}" value="<?= htmlspecialchars($_POST['national_id'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label" for="passport_number"><?= t('passport', $lang) !== 'passport' ? t('passport', $lang) : 'Passport Number' ?></label>
                <input type="text" id="passport_number" name="passport_number" class="form-input" value="<?= htmlspecialchars($_POST['passport_number'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label" for="date_of_birth"><?= t('dob', $lang) !== 'dob' ? t('dob', $lang) : 'Date of Birth' ?> *</label>
                <input type="date" id="date_of_birth" name="date_of_birth" required class="form-input" max="<?= date('Y-m-d', strtotime('-18 years')) ?>" value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label" for="gender"><?= t('gender', $lang) !== 'gender' ? t('gender', $lang) : 'Gender' ?> *</label>
                <select id="gender" name="gender" required class="form-input">
                    <?php
                    $genders = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other', 'prefer_not_say' => 'Prefer not to say'];
                    foreach ($genders as $val => $label):
                    ?>
                    <option value="<?= $val ?>" <?= ($_POST['gender'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="nationality"><?= t('nationality', $lang) !== 'nationality' ? t('nationality', $lang) : 'Nationality' ?> *</label>
                <input type="text" id="nationality" name="nationality" required class="form-input" value="<?= htmlspecialchars($_POST['nationality'] ?? 'Ethiopian') ?>">
            </div>
            <div>
                <label class="form-label" for="region_id"><?= t('region', $lang) !== 'region' ? t('region', $lang) : 'Region' ?> *</label>
                <select id="region_id" name="region_id" required class="form-input">
                    <?php foreach ($regions as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= (int)($_POST['region_id'] ?? 1) === (int)$r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="state_province"><?= t('state', $lang) !== 'state' ? t('state', $lang) : 'State/Province' ?></label>
                <input type="text" id="state_province" name="state_province" class="form-input" value="<?= htmlspecialchars($_POST['state_province'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label" for="city"><?= t('city', $lang) !== 'city' ? t('city', $lang) : 'City' ?></label>
                <input type="text" id="city" name="city" class="form-input" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
            </div>
            <div class="md:col-span-2">
                <label class="form-label" for="address"><?= t('address', $lang) !== 'address' ? t('address', $lang) : 'Address' ?> *</label>
                <textarea id="address" name="address" required class="form-input" rows="2"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="form-label" for="phone"><?= t('phone', $lang) !== 'phone' ? t('phone', $lang) : 'Phone' ?> *</label>
                <input type="tel" id="phone" name="phone" required class="form-input" placeholder="09xxxxxxxx" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label" for="email"><?= t('email', $lang) !== 'email' ? t('email', $lang) : 'Email' ?> *</label>
                <input type="email" id="email" name="email" required class="form-input" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label" for="occupation"><?= t('occupation', $lang) !== 'occupation' ? t('occupation', $lang) : 'Occupation' ?></label>
                <input type="text" id="occupation" name="occupation" class="form-input" value="<?= htmlspecialchars($_POST['occupation'] ?? '') ?>">
            </div>
            <div>
                <label class="form-label" for="password"><?= t('password', $lang) !== 'password' ? t('password', $lang) : 'Password' ?> *</label>
                <input type="password" id="password" name="password" required minlength="8" class="form-input" autocomplete="new-password">
            </div>
            <div>
                <label class="form-label" for="password_confirm"><?= t('confirm_password', $lang) !== 'confirm_password' ? t('confirm_password', $lang) : 'Confirm Password' ?> *</label>
                <input type="password" id="password_confirm" name="password_confirm" required minlength="8" class="form-input" autocomplete="new-password">
            </div>
        </div>

        <div class="border-t dark:border-slate-700 pt-6">
            <h3 class="font-semibold mb-4"><?= t('documents', $lang) !== 'documents' ? t('documents', $lang) : 'Document Uploads (Optional)' ?></h3>
            <div class="grid md:grid-cols-3 gap-4">
                <div><label class="form-label"><?= t('profile_photo', $lang) !== 'profile_photo' ? t('profile_photo', $lang) : 'Profile Photo' ?></label><input type="file" name="profile_photo" accept="image/*" class="form-input"></div>
                <div><label class="form-label"><?= t('id_document', $lang) !== 'id_document' ? t('id_document', $lang) : 'National ID Document' ?></label><input type="file" name="national_id_doc" accept="image/*,.pdf" class="form-input"></div>
                <div><label class="form-label"><?= t('signature', $lang) !== 'signature' ? t('signature', $lang) : 'Digital Signature' ?></label><input type="file" name="digital_signature" accept="image/*" class="form-input"></div>
            </div>
        </div>

        <div class="border-t dark:border-slate-700 pt-6">
            <h3 class="font-semibold mb-4"><?= t('biometric', $lang) !== 'biometric' ? t('biometric', $lang) : 'Biometric Verification (Simulation)' ?></h3>
            <input type="hidden" name="fingerprint_sim" id="fingerprint_sim" value="">
            <input type="hidden" name="face_sim" id="face_sim" value="">
            <div class="flex flex-wrap gap-4 items-center">
                <button type="button" data-biometric-scan="fingerprint" class="btn-secondary">Scan Fingerprint</button>
                <button type="button" data-biometric-scan="face" class="btn-secondary">Face Recognition</button>
                <span id="biometric-status" class="text-sm text-slate-500"></span>
            </div>
        </div>

        <div>
            <label class="form-label">CAPTCHA: <?= htmlspecialchars($captcha['question']) ?></label>
            <input type="number" name="captcha" required class="form-input w-32" aria-label="CAPTCHA answer">
        </div>

        <label class="flex items-start gap-3 text-sm">
            <input type="checkbox" name="terms" value="1" required class="mt-1">
            <span><?= t('terms_agree', $lang) !== 'terms_agree' ? t('terms_agree', $lang) : 'I confirm that all information is accurate and I am eligible to vote. I agree to the election terms and data protection policy.' ?></span>
        </label>

        <div class="flex flex-wrap gap-4">
            <button type="submit" class="btn-primary" id="submit-registration"><?= t('submit_registration', $lang) !== 'submit_registration' ? t('submit_registration', $lang) : 'Submit Registration' ?></button>
            <a href="login.php" class="btn-secondary"><?= t('already_account', $lang) !== 'already_account' ? t('already_account', $lang) : 'Already have an account?' ?></a>
        </div>
    </form>
</section>

<script>
document.getElementById('registration-form')?.addEventListener('submit', function () {
    const fp = document.getElementById('fingerprint_sim');
    const face = document.getElementById('face_sim');
    if (!fp.value) fp.value = 'auto_fp_' + Date.now();
    if (!face.value) face.value = 'auto_face_' + Date.now();
    if (typeof showLoading === 'function') showLoading(true);
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
