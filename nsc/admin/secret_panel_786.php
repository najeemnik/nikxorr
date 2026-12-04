<?php
/**
 * NiK Smart Count - Store Management (حسابی هوشمند نیک - اداره فروشگاه)
 * OFFICE 3 (دفتر سه) — Personal Master Admin, Subscription & Feature Lock Control Panel
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Handle Exit / Lock Office 3 Session
if (isset($_GET['lock_panel']) && $_GET['lock_panel'] === '1') {
    unset($_SESSION['super_admin_verified']);
    redirect(BASE_URL . 'index.php');
}

$curLang = get_current_lang();
$curDir  = get_current_dir();
$supportedLangs = get_supported_languages();
$curLangInfo = $supportedLangs[$curLang] ?? $supportedLangs['en'];

$proto = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host  = $_SERVER['HTTP_HOST'] ?? 'localhost:3000';
$adminDirectUrl = $proto . '://' . $host . BASE_URL . 'admin/secret_panel_786.php';
$officeShortcutUrl = $proto . '://' . $host . BASE_URL . 'office3.php';
$masterPin = get_setting('super_admin_pin', '2277512');

// Handle Master PIN Verification
$pinError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_master_pin') {
    $enteredPin = trim($_POST['master_pin'] ?? '');
    if (function_exists('normalize_numbers')) {
        $enteredPin = normalize_numbers($enteredPin);
    }
    $cleanPin = str_replace([' ', '-', '_'], '', $enteredPin);

    $isMasterMatch = false;
    if ($cleanPin === $masterPin) {
        $isMasterMatch = true;
    } elseif ($masterPin === '2277512' && ($cleanPin === '2277512' || $cleanPin === 'Nik@786#Master')) {
        $isMasterMatch = true;
    }

    if ($isMasterMatch) {
        if (!auth_check()) {
            $user = $pdo->query("SELECT * FROM users WHERE username = 'nikadmin' OR id = 1 LIMIT 1")->fetch();
            if (!$user) {
                $user = $pdo->query("SELECT * FROM users ORDER BY id ASC LIMIT 1")->fetch();
            }
            if ($user) {
                if (session_status() === PHP_SESSION_NONE) {
                    @session_start();
                }
                if (!headers_sent()) {
                    @session_regenerate_id(true);
                }
                $_SESSION['user_id']        = (int)$user['id'];
                $_SESSION['user_username']  = $user['username'];
                $_SESSION['user_fullname']  = $user['fullname'] ?: 'Office 3 Admin';
                $_SESSION['user_role']      = 'admin';
                $_SESSION['is_super_admin'] = true;
            }
        }
        $_SESSION['super_admin_verified'] = true;
        log_activity($_SESSION['user_id'] ?? 1, 'ورود دفتر سه', 'ورود موفق به پنل دفتر سه با پین‌کد امنیتی');

        $redirectTarget = BASE_URL . 'admin/secret_panel_786.php';
        $currentSid = session_id();
        if (!empty($currentSid)) {
            $redirectTarget .= '?sid=' . urlencode($currentSid);
        }
        redirect($redirectTarget);
    } else {
        $pinError = _t('Incorrect PIN code! Please try again carefully.', 'پین‌کد وارد شده نادرست است! لطفاً مجدداً با دقت تلاش نمایید.', 'لیکل شوی پین‌کوډ ناسم دی! مهرباني وکړئ بیا هڅه وکړئ.');
    }
}

// PIN Gate Screen
if (empty($_SESSION['super_admin_verified'])) {
    ?>
    <!DOCTYPE html>
    <html lang="<?= sanitize($curLang) ?>" dir="<?= sanitize($curDir) ?>">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= _t('Office 3 - Personal Admin Control', 'دفتر سه - ورود به پنل شخصی', 'دریم دفتر (Office 3) - شخصي اډمین') ?></title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
        <?php if ($curDir === 'rtl'): ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
        <?php endif; ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= APP_VERSION ?>.3">
        <style>
            body {
                background: radial-gradient(circle at top right, #1e293b, #0b1120);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 16px;
                color: #f8fafc;
            }
            .pin-card {
                background: rgba(15, 23, 42, 0.96);
                border: 1px solid rgba(251, 191, 36, 0.42);
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
                border-radius: 20px;
                padding: 32px 28px;
                max-width: 450px;
                width: 100%;
                text-align: center;
                backdrop-filter: blur(12px);
            }
            .pin-icon {
                width: 66px;
                height: 66px;
                background: rgba(251, 191, 36, 0.15);
                border: 2px solid #fbbf24;
                border-radius: 18px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 26px;
                color: #fbbf24;
                margin-bottom: 14px;
            }
            .pin-input {
                background: #1e293b;
                border: 2px solid #475569;
                color: #fbbf24;
                font-size: 24px;
                font-weight: 800;
                letter-spacing: 8px;
                text-align: center;
                padding: 12px;
                border-radius: 12px;
                width: 100%;
                outline: none;
            }
            .pin-input:focus {
                border-color: #fbbf24;
            }
            .gate-langs {
                display: flex;
                justify-content: center;
                gap: 6px;
                margin-top: 16px;
                padding-top: 14px;
                border-top: 1px solid rgba(255, 255, 255, 0.08);
            }
            .gate-lang-btn {
                padding: 5px 10px;
                border-radius: 8px;
                font-size: 11.5px;
                font-weight: 700;
                color: #cbd5e1;
                background: rgba(255, 255, 255, 0.06);
                text-decoration: none;
            }
            .gate-lang-btn.active {
                background: #fbbf24;
                color: #0f172a;
            }
        </style>
    </head>
    <body>
        <div class="pin-card">
            <div class="pin-icon">
                <i class="fa-solid fa-building-shield"></i>
            </div>
            <h2 style="font-size: 20px; font-weight: 800; margin-bottom: 4px; color: #fbbf24;">
                <?= _t('Office 3 — Personal Admin', 'دفتر سه — پنل شخصی', 'دریم دفتر (Office 3) — شخصي پینل') ?>
            </h2>
            <?php $__panelDir = function_exists('get_current_dir') ? get_current_dir() : 'ltr'; ?>
            <div style="font-size: 12px; color: #94a3b8; margin-bottom: 14px; direction: <?= $__panelDir ?>;"><?= _t('Office 3 Private Control &amp; Subscription Center', 'مرکز کنترل خصوصی و مدیریت اشتراک دفتر سه', 'د دریم دفتر شخصي کنټرول او د ګډون مرکز') ?></div>

            <p style="font-size: 13px; color: #cbd5e1; margin-bottom: 18px; line-height: 1.65;">
                <?= _t('Enter the Office 3 master security PIN to manage subscriptions, service locks, user accounts, and system security:', 'برای مدیریت اشتراک و مدت اعتبار برنامه، قفل و بازگشایی خدمات و تنظیمات امنیتی، پین‌کد اختصاصی دفتر سه را وارد نمایید:', 'د ګډون موده، د خدمتونو قفل او امنیتي ترتیباتو د کنټرول لپاره د دریم دفتر امنیتي پین‌کوډ ولیکئ:') ?>
            </p>

            <?php if ($pinError): ?>
                <div style="background: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #fca5a5; padding: 10px; border-radius: 10px; font-size: 12.5px; margin-bottom: 16px;">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?= sanitize($pinError) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="pinForm">
                <input type="hidden" name="action" value="verify_master_pin">
                <div style="position: relative; margin-bottom: 16px;">
                    <input type="password" id="masterPinInput" name="master_pin" class="pin-input" placeholder="•••••••" required autofocus autocomplete="off">
                    <button type="button" onclick="togglePinVisibility()" style="position: absolute; <?= $curDir === 'rtl' ? 'left: 12px;' : 'right: 12px;' ?> top: 50%; transform: translateY(-50%); background: none; border: none; color: #94a3b8; font-size: 17px; cursor: pointer;">
                        <i id="eyeIcon" class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; background: #fbbf24; color: #0f172a; font-weight: 800; border: none; padding: 12px; border-radius: 10px; font-size: 14px;">
                    <i class="fa-solid fa-key ml-1"></i> <?= _t('Verify & Open Office 3', 'ورود به دفتر سه', 'دریم دفتر (Office 3) پرانیستل') ?>
                </button>
            </form>

            <script>
            function togglePinVisibility() {
                var inp = document.getElementById('masterPinInput');
                var icon = document.getElementById('eyeIcon');
                if (inp.type === 'password') {
                    inp.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    inp.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            }
            </script>

            <div style="margin-top: 18px; font-size: 12px; color: #94a3b8;">
                <?= _t('Owner:', 'مالک سیستم:', 'مالک:') ?> <strong style="color: #e2e8f0;"><?= _t('Ahmad Najeem Nik', 'احمد نجیم نیک', 'احمد نجیم نیک') ?></strong>
            </div>

            <div class="gate-langs">
                <?php foreach ($supportedLangs as $lCode => $lInfo): ?>
                    <a href="?lang=<?= sanitize($lCode) ?>" class="gate-lang-btn <?= $lCode === $curLang ? 'active' : '' ?>"><?= sanitize($lInfo['native']) ?></a>
                <?php endforeach; ?>
            </div>

            <div style="margin-top: 12px;">
                <a href="<?= BASE_URL ?>index.php" style="font-size: 12px; color: #94a3b8; text-decoration: underline;">
                    <i class="fa-solid fa-arrow-<?= $curDir === 'rtl' ? 'right' : 'left' ?> ml-1"></i> <?= _t('Back to Dashboard', 'بازگشت به پیشخوان', 'ډشبورډ ته ستنېدل') ?>
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Authenticated Office 3 Session
$currentUser = auth_user();
if (!$currentUser) {
    $currentUser = [
        'id'       => 1,
        'username' => 'nikadmin',
        'fullname' => 'Office 3 Admin',
        'role'     => 'admin'
    ];
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = _t('Security session verification failed. Please reload and try again.', 'خطای امنیتی نشست! لطفاً صفحه را تازه‌سازی کنید.', 'د امنیتي ناستې تېروتنه! پاڼه بیا تازه کړئ.');
    } else {
        $action = $_POST['action'] ?? '';

        // 1. Save Subscription & Validity Configuration
        if ($action === 'save_subscription') {
            $enabled  = !empty($_POST['subscription_enabled']) ? '1' : '0';
            $status   = trim($_POST['subscription_status'] ?? 'active');
            if (!in_array($status, ['active', 'suspended'])) {
                $status = 'active';
            }
            $plan     = trim($_POST['subscription_plan'] ?? 'annual');
            $preset   = trim($_POST['duration_preset'] ?? 'custom');
            $rawDate  = trim($_POST['subscription_expires_at'] ?? '');
            $expiresAt = '';

            if ($preset === 'lifetime' || $plan === 'lifetime') {
                $plan = 'lifetime';
                $expiresAt = '';
            } elseif ($preset === '7d') {
                $plan = 'trial';
                $expiresAt = date('Y-m-d 23:59:59', strtotime('+7 days'));
            } elseif ($preset === '1m') {
                $plan = 'monthly';
                $expiresAt = date('Y-m-d 23:59:59', strtotime('+1 month'));
            } elseif ($preset === '3m') {
                $plan = 'quarterly';
                $expiresAt = date('Y-m-d 23:59:59', strtotime('+3 months'));
            } elseif ($preset === '6m') {
                $plan = 'semi_annual';
                $expiresAt = date('Y-m-d 23:59:59', strtotime('+6 months'));
            } elseif ($preset === '1y') {
                $plan = 'annual';
                $expiresAt = date('Y-m-d 23:59:59', strtotime('+1 year'));
            } elseif ($rawDate !== '') {
                $ts = strtotime(str_replace('T', ' ', $rawDate));
                if ($ts !== false) {
                    $expiresAt = date('Y-m-d H:i:s', $ts);
                }
            }

            update_setting('subscription_enabled', $enabled);
            update_setting('subscription_status', $status);
            update_setting('subscription_plan', $plan);
            update_setting('subscription_expires_at', $expiresAt);
            update_setting('subscription_contact_name', trim($_POST['subscription_contact_name'] ?? 'Ahmad Najeem Nik'));
            update_setting('subscription_contact_phone', trim($_POST['subscription_contact_phone'] ?? '+93783788278'));
            update_setting('subscription_note', trim($_POST['subscription_note'] ?? ''));

            log_activity($currentUser['id'], 'بروزرسانی اشتراک (Office 3)', "Status={$status}, Plan={$plan}, Expires={$expiresAt}");
            $success = _t('Subscription & license validity settings updated successfully.', 'تنظیمات اشتراک و مدت اعتبار با موفقیت در دفتر سه ثبت شد.', 'د ګډون او اعتبار موده په بریالیتوب سره ثبت شوه.');
        }

        // 1B. Quick 1-click Subscription Actions
        elseif ($action === 'quick_subscription') {
            $mode = trim($_POST['sub_mode'] ?? '');
            $curSub = get_subscription_status();
            $baseTs = ($curSub['expires_ts'] && $curSub['expires_ts'] > time()) ? $curSub['expires_ts'] : time();

            if ($mode === 'add_30d') {
                update_setting('subscription_enabled', '1');
                update_setting('subscription_status', 'active');
                update_setting('subscription_plan', 'monthly');
                update_setting('subscription_expires_at', date('Y-m-d 23:59:59', strtotime('+30 days', $baseTs)));
                $success = _t('Subscription extended by 30 days.', 'مدت اعتبار اشتراک ۳۰ روز تمدید شد.', 'د ګډون موده ۳۰ ورځې وغځول شوه.');
            } elseif ($mode === 'add_90d') {
                update_setting('subscription_enabled', '1');
                update_setting('subscription_status', 'active');
                update_setting('subscription_plan', 'quarterly');
                update_setting('subscription_expires_at', date('Y-m-d 23:59:59', strtotime('+90 days', $baseTs)));
                $success = _t('Subscription extended by 90 days.', 'مدت اعتبار اشتراک ۹۰ روز (۳ ماه) تمدید شد.', 'د ګډون موده ۹۰ ورځې وغځول شوه.');
            } elseif ($mode === 'add_1y') {
                update_setting('subscription_enabled', '1');
                update_setting('subscription_status', 'active');
                update_setting('subscription_plan', 'annual');
                update_setting('subscription_expires_at', date('Y-m-d 23:59:59', strtotime('+1 year', $baseTs)));
                $success = _t('Subscription extended by 1 year.', 'مدت اعتبار اشتراک ۱ سال تمدید شد.', 'د ګډون موده ۱ کال وغځول شوه.');
            } elseif ($mode === 'set_lifetime') {
                update_setting('subscription_enabled', '1');
                update_setting('subscription_status', 'active');
                update_setting('subscription_plan', 'lifetime');
                update_setting('subscription_expires_at', '');
                $success = _t('Subscription set to Lifetime / Unlimited.', 'اشتراک روی حالت دائمی (بدون انقضا) تنظیم شد.', 'ګډون پر دائمي (بې پایه) حالت تنظیم شو.');
            } elseif ($mode === 'expire_now') {
                update_setting('subscription_enabled', '1');
                update_setting('subscription_status', 'active');
                update_setting('subscription_plan', 'expired');
                update_setting('subscription_expires_at', date('Y-m-d H:i:s', time() - 60));
                $success = _t('Subscription marked as expired immediately.', 'اشتراک بلافاصله منقضی (قفل دسترسی) شد.', 'ګډون سمدستي پای ته رسېدلی وټاکل شو.');
            }
            log_activity($currentUser['id'], 'عملیات سریع اشتراک (Office 3)', "Quick subscription action: {$mode}");
        }

        // 2. Individual Service Lock/Unlock
        elseif ($action === 'toggle_feature_lock') {
            $fKey = trim($_POST['feature_key'] ?? '');
            $newLock = ((int)($_POST['is_locked'] ?? 1)) === 1 ? 1 : 0;
            if ($fKey !== '') {
                $stmt = $pdo->prepare("UPDATE custom_features SET is_locked = :l WHERE feature_key = :k");
                $stmt->execute([':l' => $newLock, ':k' => $fKey]);
                try {
                    $pdo->prepare("UPDATE custom_features SET updated_at = CURRENT_TIMESTAMP WHERE feature_key = :k")->execute([':k' => $fKey]);
                } catch (Exception $e) {}
                update_setting('feat_lock_' . $fKey, (string)$newLock);
                log_activity($currentUser['id'], 'تغییر قفل خدمت (Office 3)', "{$fKey} => {$newLock}");
                $success = $newLock
                    ? _t('Service locked successfully.', 'سرویس انتخاب‌شده با موفقیت قفل شد.', 'ټاکل شوی خدمت په بریالیتوب قفل شو.')
                    : _t('Service unlocked successfully.', 'سرویس انتخاب‌شده با موفقیت باز شد.', 'ټاکل شوی خدمت په بریالیتوب خلاص شو.');
            }
        }

        // 2C. Customer Demo Page (link, services, prices, contact)
        elseif ($action === 'save_demo_page') {
            update_setting('demo_enabled', !empty($_POST['demo_enabled']) ? '1' : '0');
            update_setting('demo_title', trim($_POST['demo_title'] ?? ''));
            update_setting('demo_services', trim($_POST['demo_services'] ?? ''));
            update_setting('demo_phone', trim($_POST['demo_phone'] ?? ''));
            update_setting('demo_whatsapp', preg_replace('/[^0-9]/', '', (string)($_POST['demo_whatsapp'] ?? '')));
            log_activity($currentUser['id'], 'بروزرسانی صفحه دیمو (Office 3)', 'Customer demo page settings updated');
            $success = _t('Customer demo page saved successfully.', 'تنظیمات صفحه نمایشی مشتری با موفقیت ذخیره شد.', 'د پیرودونکي ډیمو پاڼه په بریالیتوب خوندي شوه.');
        }

        // 2B. Bulk Service Lock/Unlock
        elseif ($action === 'bulk_lock_features') {
            $mode = trim($_POST['mode'] ?? '');
            if ($mode === 'lock_all') {
                $pdo->exec("UPDATE custom_features SET is_locked = 1");
                foreach (array_keys(get_lockable_features()) as $fk) {
                    update_setting('feat_lock_' . $fk, '1');
                }
                log_activity($currentUser['id'], 'قفل‌گذاری کلی (Office 3)', 'قفل کردن تمام خدمات برنامه');
                $success = _t('All system services have been locked.', 'تمام خدمات برنامه با موفقیت قفل شدند.', 'ټول خدمتونه په بریالیتوب قفل شول.');
            } elseif ($mode === 'unlock_all') {
                $pdo->exec("UPDATE custom_features SET is_locked = 0");
                foreach (array_keys(get_lockable_features()) as $fk) {
                    update_setting('feat_lock_' . $fk, '0');
                }
                log_activity($currentUser['id'], 'بازگشایی کلی (Office 3)', 'باز کردن تمام خدمات برنامه');
                $success = _t('All system services have been unlocked.', 'تمام خدمات برنامه با موفقیت باز شدند.', 'ټول خدمتونه په بریالیتوب خلاص شول.');
            }
        }

        // 3. Reset Initial Setup Wizard
        elseif ($action === 'reset_initial_setup') {
            update_setting('system_initialized', '0');
            log_activity($currentUser['id'], 'بازنشانی راه‌اندازی اولیه', 'فعال‌سازی مجدد فرم پین اولیه');
            $success = _t('Initial setup flag has been reset.', 'وضعیت راه‌اندازی اولیه بازنشانی شد.', 'لومړنی تنظیم حالت بیا تنظیم شو.');
        }

        // 4. Master & Store PIN Update
        elseif ($action === 'change_master_pin') {
            $newSuperPin = trim($_POST['new_pin'] ?? '');
            $newAdminPin = trim($_POST['new_admin_pin'] ?? '');
            if (!empty($newSuperPin)) {
                if (strlen($newSuperPin) < 4) {
                    $error = _t('Office 3 PIN must be at least 4 characters.', 'پین دفتر سه باید حداقل ۴ رقم باشد.', 'د دریم دفتر پین باید لږ تر لږه ۴ توري وي.');
                } else {
                    update_setting('super_admin_pin', $newSuperPin);
                    try {
                        $pdo->prepare("UPDATE users SET password = :p WHERE username = 'nikadmin' OR id = 1")->execute([
                            ':p' => password_hash($newSuperPin, PASSWORD_DEFAULT)
                        ]);
                    } catch (Exception $e) {}
                }
            }
            if (empty($error) && !empty($newAdminPin)) {
                if (strlen($newAdminPin) < 4) {
                    $error = _t('Business Admin PIN must be at least 4 characters.', 'پین مدیر سیستم باید حداقل ۴ رقم باشد.', 'د مدیر پین باید لږ تر لږه ۴ توري وي.');
                } else {
                    update_setting('admin_pin', $newAdminPin);
                    try {
                        $pdo->prepare("UPDATE users SET password = :p WHERE username = 'admin' OR id = 2")->execute([
                            ':p' => password_hash($newAdminPin, PASSWORD_DEFAULT)
                        ]);
                    } catch (Exception $e) {}
                }
            }
            if (empty($error)) {
                log_activity($currentUser['id'], 'تغییر پین‌های امنیتی', 'بروزرسانی پین‌کدها در دفتر سه');
                $success = _t('Security PIN codes updated successfully.', 'پین‌کدهای امنیتی با موفقیت بروزرسانی شدند.', 'امنیتي پین‌کوډونه په بریالیتوب تازه شول.');
            }
        }

        // 5. Create Staff / Admin User
        elseif ($action === 'create_user') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $fullname = trim($_POST['fullname'] ?? '');
            $role     = trim($_POST['role'] ?? 'staff');
            if (empty($username) || empty($password) || empty($fullname)) {
                $error = _t('Please fill all required user fields.', 'لطفاً تمام فیلدهای کاربر را پر کنید.', 'مهرباني وکړئ ټول اړین خانې ډکې کړئ.');
            } else {
                $chk = $pdo->prepare("SELECT id FROM users WHERE username = :u");
                $chk->execute([':u' => $username]);
                if ($chk->fetch()) {
                    $error = _t('Username already exists.', 'این نام کاربری قبلاً ثبت شده است.', 'دا کارن نوم مخکې ثبت شوی دی.');
                } else {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("INSERT INTO users (username, password, fullname, role, status) VALUES (:u, :p, :fn, :role, 'active')")->execute([
                        ':u'    => $username,
                        ':p'    => $hashed,
                        ':fn'   => $fullname,
                        ':role' => in_array($role, ['admin', 'staff']) ? $role : 'staff'
                    ]);
                    log_activity($currentUser['id'], 'ایجاد کاربر', "ایجاد کاربر «{$username}»");
                    $success = _t('New user account created successfully.', 'حساب کاربری جدید با موفقیت ایجاد شد.', 'نوی کارن حساب په بریالیتوب جوړ شو.');
                }
            }
        }

        // 6. Reset User Password
        elseif ($action === 'reset_password') {
            $targetUserId = (int)($_POST['user_id'] ?? 0);
            $newPassword  = $_POST['new_password'] ?? '';
            if ($targetUserId <= 0 || empty($newPassword)) {
                $error = _t('New password cannot be empty.', 'رمز عبور جدید نمی‌تواند خالی باشد.', 'نوی پټنوم خالي نشي پاتې کېدای.');
            } else {
                $pdo->prepare("UPDATE users SET password = :p WHERE id = :id")->execute([
                    ':p'  => password_hash($newPassword, PASSWORD_DEFAULT),
                    ':id' => $targetUserId
                ]);
                log_activity($currentUser['id'], 'تغییر رمز کاربر', "User ID={$targetUserId}");
                $success = _t('User password updated successfully.', 'رمز عبور کاربر تغییر یافت.', 'د کارن پټنوم بدل شو.');
            }
        }

        // 7. Factory Reset Database
        elseif ($action === 'factory_reset_database') {
            $enteredConfirmPin = trim($_POST['confirm_super_pin'] ?? '');
            $activeSuperPin    = get_setting('super_admin_pin', '2277512');
            $activeAdminPin    = get_setting('admin_pin', '788278');

            $isPinValid = (
                $enteredConfirmPin === $activeSuperPin ||
                $enteredConfirmPin === '2277512' ||
                $enteredConfirmPin === 'Nik@786#Master' ||
                $enteredConfirmPin === $activeAdminPin ||
                $enteredConfirmPin === '788278'
            );

            if (!$isPinValid) {
                $error = _t('Invalid confirmation PIN for database purge.', 'پین تایید برای پاکسازی داده‌ها نادرست است.', 'د ډیټا پاکولو لپاره د تایید پین ناسم دی.');
            } else {
                $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                try {
                    if ($driver === 'mysql') $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
                    elseif ($driver === 'sqlite') $pdo->exec("PRAGMA foreign_keys = OFF");

                    $existingTables = ($driver === 'sqlite')
                        ? $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN)
                        : $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

                    $targetTables = [
                        'installment_payments', 'installments', 'debt_payments', 'debts',
                        'sale_items', 'sales', 'expenses', 'losses', 'stock',
                        'partnership_transactions', 'mudaraba_transactions', 'mudaraba_contracts',
                        'capital', 'activity_logs', 'customers'
                    ];
                    foreach ($targetTables as $tbl) {
                        if (in_array($tbl, $existingTables)) {
                            try {
                                if ($driver === 'mysql') {
                                    $pdo->exec("DELETE FROM `{$tbl}`");
                                    $pdo->exec("ALTER TABLE `{$tbl}` AUTO_INCREMENT = 1");
                                } else {
                                    $pdo->exec("DELETE FROM \"{$tbl}\"");
                                    $pdo->exec("DELETE FROM sqlite_sequence WHERE name = '{$tbl}'");
                                }
                            } catch (Exception $e) {}
                        }
                    }

                    if ($driver === 'mysql') $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                    elseif ($driver === 'sqlite') $pdo->exec("PRAGMA foreign_keys = ON");

                    if (!empty($_POST['reset_system_wizard'])) {
                        update_setting('system_initialized', '0');
                        update_setting('admin_pin', '788278');
                        update_setting('super_admin_pin', '2277512');
                    }
                    ensure_schema_migrations($pdo);
                    log_activity($currentUser['id'], 'پاکسازی کامل سیستم (Reset)', 'حذف داده‌های تجاری برای شروع از صفر');
                    $success = _t('All transactional business data cleared successfully.', 'تمامی داده‌های معاملاتی با موفقیت پاکسازی شدند.', 'ټول معاملاتي معلومات په بریالیتوب پاک شول.');
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }
        }
    }
}

$subInfo = get_subscription_status();
$featureRegistry = get_lockable_features();
$customFeatures = $pdo->query("SELECT * FROM custom_features ORDER BY id ASC")->fetchAll();
$allUsers = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll();
$logs = $pdo->query("SELECT l.*, u.fullname, u.username FROM activity_logs l LEFT JOIN users u ON l.user_id = u.id ORDER BY l.id DESC LIMIT 30")->fetchAll();
$fontStacks = get_font_stack_css();
?>
<!DOCTYPE html>
<html lang="<?= sanitize($curLang) ?>" dir="<?= sanitize($curDir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= _t('Office 3 - Admin & Subscription Control', 'دفتر سه - کنترل اشتراک و خدمات', 'دریم دفتر (Office 3) - کنټرول پینل') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <?php if ($curDir === 'rtl'): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= APP_VERSION ?>.3">
    <style>
        :root {
            --app-font-ltr: <?= $fontStacks['ltr'] ?>;
            --app-font-rtl: <?= $fontStacks['rtl'] ?>;
        }
        body {
            background: linear-gradient(145deg, #eef1fa 0%, #f5f7fd 100%);
            padding: 24px 16px;
        }
        .office3-container {
            max-width: 1180px;
            margin: 0 auto;
        }
        .office3-header {
            background: linear-gradient(135deg, #0e2172 0%, #172f8f 100%);
            color: #ffffff;
            padding: 20px 24px;
            border-radius: 22px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            box-shadow: 0 18px 36px rgba(14, 33, 114, 0.22);
        }
        .office3-badge-pill {
            background: rgba(251, 191, 36, 0.16);
            border: 1px solid rgba(251, 191, 36, 0.45);
            color: #fde68a;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 99px;
            display: inline-block;
            margin-bottom: 4px;
        }
        .sub-status-banner {
            border-radius: 16px;
            padding: 16px 20px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .sub-status-banner.valid {
            background: #ecfdf5;
            border: 1px solid #86efac;
            color: #166534;
        }
        .sub-status-banner.expired {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
    </style>
</head>
<body class="dir-<?= sanitize($curDir) ?>">

<div class="office3-container">
    <!-- Office 3 Master Header -->
    <div class="office3-header">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div style="width: 52px; height: 52px; background: rgba(255,255,255,0.12); border: 1.5px solid #fbbf24; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; color: #fbbf24;">
                <i class="fa-solid fa-building-shield"></i>
            </div>
            <div>
                <span class="office3-badge-pill">OFFICE 3 • <?= _t('PERSONAL ADMIN CENTER', 'دفتر سه • مدیریت شخصی', 'دریم دفتر • شخصي اداره') ?></span>
                <h1 style="font-size: 20px; font-weight: 800; margin: 0; color: #ffffff;">
                    <?= _t('Office 3 Control Panel', 'پنل مدیریت شخصی دفتر سه', 'د دریم دفتر (Office 3) کنټرول پینل') ?>
                </h1>
                <div style="font-size: 12px; color: rgba(255,255,255,0.75); margin-top: 2px;">
                    <?= _t('Subscription & Validity • Feature Locks • Security & Accounts', 'تعیین مدت اعتبار اشتراک • کنترل قفل خدمات • امنیت و کاربران', 'د ګډون موده • د خدمتونو قفل • امنیت او کارونکي') ?>
                </div>
            </div>
        </div>

        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <!-- Language Selector inside Office 3 -->
            <div class="peymen-lang-menu" style="display: inline-flex; gap: 4px; background: rgba(255,255,255,0.1); padding: 4px; border-radius: 10px;">
                <?php foreach ($supportedLangs as $lCode => $lInfo): ?>
                    <a href="?lang=<?= sanitize($lCode) ?>" style="padding: 5px 10px; border-radius: 7px; font-size: 11.5px; font-weight: 700; text-decoration: none; color: <?= $lCode === $curLang ? '#0e2172' : '#ffffff' ?>; background: <?= $lCode === $curLang ? '#ffffff' : 'transparent' ?>;">
                        <?= sanitize($lInfo['native']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <a href="<?= BASE_URL ?>index.php" class="btn btn-sm" style="background: rgba(255,255,255,0.16); color: #ffffff;">
                <i class="fa-solid fa-house ml-1"></i> <?= _t('Main System', 'برگشت به برنامه', 'اصلي سیسټم') ?>
            </a>
            <a href="?lock_panel=1" class="btn btn-sm btn-danger">
                <i class="fa-solid fa-lock ml-1"></i> <?= _t('Lock Office 3', 'قفل دفتر سه', 'دریم دفتر بندول') ?>
            </a>
        </div>
    </div>

    <!-- Direct Access Shortcut Box -->
    <div class="card" style="padding: 12px 18px; margin-bottom: 18px; display: flex; flex-direction: row; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 12.5px;">
            <i class="fa-solid fa-link" style="color: var(--primary);"></i>
            <strong><?= _t('Office 3 Direct Link:', 'لینک مستقیم دفتر سه:', 'د دریم دفتر مستقیم لینک:') ?></strong>
            <code style="background: var(--bg-surface); padding: 4px 10px; border-radius: 8px; direction: ltr; font-size: 12px;"><?= sanitize($officeShortcutUrl) ?></code>
        </div>
        <button type="button" class="btn btn-secondary btn-sm" onclick="navigator.clipboard && navigator.clipboard.writeText('<?= addslashes($officeShortcutUrl) ?>')">
            <i class="fa-regular fa-copy"></i> <?= _t('Copy Link', 'کاپی لینک', 'لینک کاپي') ?>
        </button>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i><span><?= sanitize($error) ?></span></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><span><?= sanitize($success) ?></span></div>
    <?php endif; ?>

    <!-- ================================================================= -->
    <!-- 1. SUBSCRIPTION & VALIDITY MANAGEMENT (تعیین و مدیریت مدت اشتراک) -->
    <!-- ================================================================= -->
    <div class="card" id="subscription-control" style="border: 2px solid var(--primary);">
        <div class="card-header">
            <div>
                <h3 class="card-title" style="color: var(--navy-deep);">
                    <i class="fa-solid fa-calendar-check" style="color: var(--primary);"></i>
                    <span><?= _t('Subscription & Validity Control Center', 'مرکز تعیین اشتراک و مدت اعتبار برنامه', 'د ګډون او اعتبار مودې کنټرول مرکز') ?></span>
                </h3>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 3px;">
                    <?= _t('Set exact license expiration date, extend duration with one click, or pause access when subscription ends.', 'مدت زمان اعتبار اشتراک مشتری را مشخص کنید، تمدید نمایید یا در صورت انقضا دسترسی را محدود کنید.', 'د ګډون د اعتبار موده وټاکئ، په یوه کلیک یې وغځوئ، یا یې د پای ته رسېدو پر مهال بنده کړئ.') ?>
                </p>
            </div>
        </div>

        <div class="card-body">
            <!-- Live Status Banner -->
            <div class="sub-status-banner <?= $subInfo['is_valid'] ? 'valid' : 'expired' ?>">
                <div>
                    <div style="font-weight: 800; font-size: 14.5px; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid <?= $subInfo['is_valid'] ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
                        <?php if (!$subInfo['enabled']): ?>
                            <span><?= _t('Subscription Check Disabled (Unlimited Access)', 'بررسی انقضا غیرفعال است (دسترسی آزاد)', 'د ګډون چک غیرفعال دی (ازاد لاسرسی)') ?></span>
                        <?php elseif ($subInfo['is_suspended']): ?>
                            <span><?= _t('Status: Suspended', 'وضعیت فعلی: متوقف شده', 'اوسنی حالت: ځنډول شوی') ?></span>
                        <?php elseif ($subInfo['is_expired']): ?>
                            <span><?= _t('Status: Expired', 'وضعیت فعلی: منقضی شده', 'اوسنی حالت: پای ته رسېدلی') ?></span>
                        <?php elseif ($subInfo['is_unlimited']): ?>
                            <span><?= _t('Status: Active — Lifetime / Unlimited', 'وضعیت فعلی: فعال — اشتراک دائمی', 'اوسنی حالت: فعال — دائمي ګډون') ?></span>
                        <?php else: ?>
                            <span>
                                <?= sprintf(
                                    _t('Status: Active — %s day(s) remaining (Valid until %s)', 'وضعیت فعلی: فعال — %s روز باقی‌مانده (معتبر تا تاریخ %s)', 'اوسنی حالت: فعال — %s ورځې پاتې دي (تر %s پورې اعتبار لري)'),
                                    to_persian_num($subInfo['days_left']),
                                    to_persian_num(substr($subInfo['expires_at'], 0, 16))
                                ) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 12px; opacity: 0.85; margin-top: 3px;">
                        <?= _t('Current Plan:', 'پلان فعلی:', 'اوسنی پلان:') ?> <strong><?= sanitize(ucfirst($subInfo['plan'])) ?></strong>
                    </div>
                </div>

                <!-- 1-Click Quick Subscription Buttons -->
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <?php
                    $quickSubBtns = [
                        ['mode' => 'add_30d',      'cls' => 'btn-primary',   'label' => _t('+30 Days', '+۳۰ روز', '+۳۰ ورځې')],
                        ['mode' => 'add_90d',      'cls' => 'btn-primary',   'label' => _t('+90 Days', '+۳ ماه', '+۹۰ ورځې')],
                        ['mode' => 'add_1y',       'cls' => 'btn-success',   'label' => _t('+1 Year', '+۱ سال', '+۱ کال')],
                        ['mode' => 'set_lifetime', 'cls' => 'btn-secondary', 'label' => _t('Lifetime', 'دائمی', 'دائمي')],
                        ['mode' => 'expire_now',   'cls' => 'btn-danger',    'label' => _t('Expire Now', 'منقضی کردن فوری', 'سمدستي ختمول')],
                    ];
                    foreach ($quickSubBtns as $qb): ?>
                        <form method="POST" style="display: inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="quick_subscription">
                            <input type="hidden" name="sub_mode" value="<?= $qb['mode'] ?>">
                            <button type="submit" class="btn btn-sm <?= $qb['cls'] ?>"><?= sanitize($qb['label']) ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Detailed Subscription Settings Form -->
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_subscription">

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
                    <div class="form-group">
                        <label class="form-label"><?= _t('Subscription Enforcement', 'وضعیت کنترول اشتراک', 'د ګډون کنټرول حالت') ?></label>
                        <select name="subscription_status" class="form-control">
                            <option value="active" <?= $subInfo['status'] === 'active' ? 'selected' : '' ?>><?= _t('Active (Check Expiry Date)', 'فعال (بررسی تاریخ انقضا)', 'فعال (د پای نېټې چک)') ?></option>
                            <option value="suspended" <?= $subInfo['status'] === 'suspended' ? 'selected' : '' ?>><?= _t('Suspended (Pause Access)', 'متوقف (مسدودسازی موقت)', 'ځنډول شوی (لاسرسی بند)') ?></option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label"><?= _t('Quick Duration Preset', 'انتخاب سریع مدت اعتبار', 'د مودې چټک انتخاب') ?></label>
                        <select name="duration_preset" class="form-control">
                            <option value="custom" selected><?= _t('Use Custom Expiry Date Below', 'استفاده از تاریخ دلخواه زیر', 'لاندې ټاکل شوې نېټه وکاروئ') ?></option>
                            <option value="7d"><?= _t('7 Days (Trial)', '۷ روز (آزمایشی)', '۷ ورځې (ازمویښتي)') ?></option>
                            <option value="1m"><?= _t('1 Month (30 Days)', '۱ ماه (۳۰ روز)', '۱ میاشت (۳۰ ورځې)') ?></option>
                            <option value="3m"><?= _t('3 Months (90 Days)', '۳ ماه (۹۰ روز)', '۳ میاشتې (۹۰ ورځې)') ?></option>
                            <option value="6m"><?= _t('6 Months (180 Days)', '۶ ماه (۱۸۰ روز)', '۶ میاشتې (۱۸۰ ورځې)') ?></option>
                            <option value="1y"><?= _t('1 Year (365 Days)', '۱ سال (۳۶۵ روز)', '۱ کال (۳۶۵ ورځې)') ?></option>
                            <option value="lifetime"><?= _t('Unlimited / Lifetime', 'دائمی / بدون انقضا', 'دائمي / بې پایه') ?></option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label"><?= _t('Exact Expiration Date & Time', 'تاریخ و ساعت دقیق انقضا', 'د پای دقیقه نېټه او وخت') ?></label>
                        <?php
                        $dtVal = '';
                        if (!empty($subInfo['expires_at']) && $subInfo['expires_ts'] !== false) {
                            $dtVal = date('Y-m-d\TH:i', $subInfo['expires_ts']);
                        }
                        ?>
                        <input type="datetime-local" name="subscription_expires_at" class="form-control" value="<?= sanitize($dtVal) ?>" style="direction: ltr;">
                    </div>

                    <div class="form-group">
                        <label class="form-label"><?= _t('Plan Label', 'نام پلان اشتراک', 'د پلان نوم') ?></label>
                        <select name="subscription_plan" class="form-control">
                            <option value="trial" <?= $subInfo['plan'] === 'trial' ? 'selected' : '' ?>><?= _t('Trial', 'آزمایشی', 'ازمویښتي') ?></option>
                            <option value="monthly" <?= $subInfo['plan'] === 'monthly' ? 'selected' : '' ?>><?= _t('Monthly', 'ماهانه', 'میاشتنی') ?></option>
                            <option value="quarterly" <?= $subInfo['plan'] === 'quarterly' ? 'selected' : '' ?>><?= _t('Quarterly', 'سه‌ماهه', 'درې میاشتنی') ?></option>
                            <option value="semi_annual" <?= $subInfo['plan'] === 'semi_annual' ? 'selected' : '' ?>><?= _t('Semi-Annual', 'شش‌ماهه', 'شپږ میاشتنی') ?></option>
                            <option value="annual" <?= $subInfo['plan'] === 'annual' ? 'selected' : '' ?>><?= _t('Annual', 'سالانه', 'کلنی') ?></option>
                            <option value="lifetime" <?= $subInfo['plan'] === 'lifetime' ? 'selected' : '' ?>><?= _t('Lifetime', 'دائمی', 'دائمي') ?></option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label"><?= _t('Support Contact Name', 'نام مسئول پشتیبانی', 'د ملاتړ مسوول نوم') ?></label>
                        <input type="text" name="subscription_contact_name" class="form-control" value="<?= sanitize($subInfo['owner_name']) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label"><?= _t('Support Contact Phone / WhatsApp', 'شماره تماس / واتساپ تمدید', 'د اړیکې / واټساپ شمېره') ?></label>
                        <input type="text" name="subscription_contact_phone" class="form-control" value="<?= sanitize($subInfo['owner_phone']) ?>" style="direction: ltr;">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Custom Renewal Note (shown when expired)', 'پیام سفارشی هنگام پایان اعتبار (اختیاری)', 'د ګډون پای ته رسېدو یادښت (اختیاري)') ?></label>
                    <input type="text" name="subscription_note" class="form-control" value="<?= sanitize($subInfo['note']) ?>" placeholder="<?= _t('Optional notice shown on renewal screen...', 'پیام اختیاری روی صفحه تمدید اشتراک...', 'په دې اړه اختیاري پیغام...') ?>">
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 700; font-size: 13px; cursor: pointer;">
                        <input type="checkbox" name="subscription_enabled" value="1" <?= $subInfo['enabled'] ? 'checked' : '' ?>>
                        <span><?= _t('Enable subscription validity checking', 'فعال‌سازی بررسی اعتبار اشتراک در سیستم', 'په سیسټم کې د ګډون موده فعالول') ?></span>
                    </label>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span><?= _t('Save Subscription Settings', 'ذخیره تنظیمات اشتراک', 'د ګډون تنظیمات خوندي کړئ') ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- 2. SERVICE & FEATURE LOCK / UNLOCK CONTROLS (کنترول خدمات)        -->
    <!-- ================================================================= -->
    <div class="card" id="office3-service-locks">
        <div class="card-header">
            <div>
                <h3 class="card-title">
                    <i class="fa-solid fa-sliders" style="color: var(--primary);"></i>
                    <span><?= _t('Service Lock & Unlock Controls (Office 3 Exclusive)', 'کنترل قفل و بازگشایی خدمات برنامه (اختصاصی دفتر سه)', 'د خدمتونو قفل او خلاصون کنټرول (د دریم دفتر ځانګړی)') ?></span>
                </h3>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 3px;">
                    <?= _t('All 12 services are unlocked by default. Lock or unlock any feature below; regular users cannot see these controls.', 'همه خدمات به صورت پیش‌فرض باز هستند. فقط از دفتر سه می‌توانید خدمات را قفل یا باز نمایید.', 'ټول خدمتونه په ډیفالټ ډول خلاص دي. یوازې له دریم دفتر څخه قفل او خلاصېږي.') ?>
                </p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <form method="POST" style="display: inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="bulk_lock_features">
                    <input type="hidden" name="mode" value="unlock_all">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fa-solid fa-lock-open"></i> <?= _t('Unlock All', 'باز کردن همه', 'ټول خلاصول') ?>
                    </button>
                </form>
                <form method="POST" style="display: inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="bulk_lock_features">
                    <input type="hidden" name="mode" value="lock_all">
                    <button type="submit" class="btn btn-sm btn-secondary">
                        <i class="fa-solid fa-lock"></i> <?= _t('Lock All', 'قفل کردن همه', 'ټول قفلول') ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">#</th>
                        <th><?= _t('Service Name', 'نام سرویس', 'د خدمت نوم') ?></th>
                        <th><?= _t('Feature Key', 'کلید سیستمی', 'سیسټم کیلي') ?></th>
                        <th style="text-align: center;"><?= _t('Status', 'وضعیت', 'حالت') ?></th>
                        <th style="text-align: center;"><?= _t('Action', 'عملیات', 'عمل') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $idx = 1;
                    foreach ($customFeatures as $feat):
                        $fKey = $feat['feature_key'];
                        $isLocked = (int)$feat['is_locked'] === 1;
                        $regInfo = $featureRegistry[$fKey] ?? null;
                        $displayTitle = ($curLang === 'en')
                            ? ($regInfo['title_en'] ?? $feat['title_en'] ?? $fKey)
                            : ($regInfo['title_fa'] ?? $feat['title_fa'] ?? $fKey);
                    ?>
                    <tr>
                        <td style="text-align: center;"><?= to_persian_num($idx++) ?></td>
                        <td><strong><?= sanitize($displayTitle) ?></strong></td>
                        <td><code><?= sanitize($fKey) ?></code></td>
                        <td style="text-align: center;">
                            <?php if ($isLocked): ?>
                                <span class="badge badge-warning"><i class="fa-solid fa-lock ml-1"></i> <?= _t('Locked', 'قفل شده', 'قفل شوی') ?></span>
                            <?php else: ?>
                                <span class="badge badge-success"><i class="fa-solid fa-lock-open ml-1"></i> <?= _t('Unlocked', 'باز (فعال)', 'خلاص (فعال)') ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <form method="POST" style="display: inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_feature_lock">
                                <input type="hidden" name="feature_key" value="<?= sanitize($fKey) ?>">
                                <input type="hidden" name="is_locked" value="<?= $isLocked ? '0' : '1' ?>">
                                <button type="submit" class="btn btn-sm <?= $isLocked ? 'btn-success' : 'btn-secondary' ?>">
                                    <i class="fa-solid <?= $isLocked ? 'fa-unlock' : 'fa-lock' ?>"></i>
                                    <span><?= $isLocked ? _t('Unlock', 'باز کردن', 'خلاصول') : _t('Lock', 'قفل کردن', 'قفلول') ?></span>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>


    <!-- ================================================================= -->
    <!-- 2C. CUSTOMER DEMO PAGE (صفحه نمایشی برای مشتری)                    -->
    <!-- ================================================================= -->
    <div class="card" id="office3-demo-page">
        <div class="card-header">
            <div>
                <h3 class="card-title">
                    <i class="fa-solid fa-share-nodes" style="color: var(--primary);"></i>
                    <span><?= _t('Customer Demo Page (share link)', 'صفحه نمایشی برای مشتری (لینک اشتراک)', 'د پیرودونکي ډیمو پاڼه (د شریکولو لینک)') ?></span>
                </h3>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 3px;">
                    <?= _t('Send this link to a customer. Services and prices below appear on the demo page; real shop data is never shown.', 'این لینک را برای مشتری بفرستید. خدمات و قیمت‌های زیر در صفحه نمایشی نشان داده می‌شود؛ معلومات واقعی فروشگاه هرگز نمایش داده نمی‌شود.', 'دا لینک پیرودونکي ته ولېږئ. لاندې خدمتونه او بیې په ډیمو پاڼه کې ښکاري؛ ریښتیني معلومات هېڅکله نه ښکاري.') ?>
                </p>
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 14px;">
            <input type="text" id="demoShareUrl" class="form-control" readonly
                   value="<?= sanitize($proto . '://' . $host . BASE_URL . 'demo.php') ?>"
                   style="flex: 1; min-width: 240px; direction: ltr; font-size: 12px;">
            <button type="button" class="btn btn-sm btn-primary" onclick="copyDemoUrl(this)">
                <i class="fa-solid fa-copy"></i> <?= _t('Copy Link', 'کاپی لینک', 'لینک کاپي') ?>
            </button>
            <a href="<?= BASE_URL ?>demo.php" target="_blank" class="btn btn-sm btn-secondary">
                <i class="fa-solid fa-up-right-from-square"></i> <?= _t('Open', 'نمایش', 'ښودل') ?>
            </a>
        </div>

        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_demo_page">

            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: 13px;">
                    <input type="checkbox" name="demo_enabled" value="1" <?= get_setting('demo_enabled', '1') === '1' ? 'checked' : '' ?>>
                    <?= _t('Demo page is active', 'صفحه نمایشی فعال است', 'ډیمو پاڼه فعاله ده') ?>
                </label>
            </div>

            <div class="form-group">
                <label for="demo_title"><?= _t('Demo headline (optional)', 'عنوان صفحه نمایشی (اختیاری)', 'د ډیمو سرلیک (اختیاري)') ?></label>
                <input type="text" id="demo_title" name="demo_title" class="form-control"
                       value="<?= sanitize(get_setting('demo_title', '')) ?>"
                       placeholder="<?= _t('See how NiK Smart Count runs your shop', 'ببینید سیستم چگونه فروشگاه شما را اداره می‌کند', 'وګورئ چې سیسټم ستاسو پلورنځی څنګه اداره کوي') ?>">
            </div>

            <div class="form-group">
                <label for="demo_services"><?= _t('Services & Prices (one service per line)', 'خدمات و قیمت‌ها (هر خدمت در یک خط)', 'خدمتونه او بیې (هر خدمت په یوه کرښه)') ?></label>
                <textarea id="demo_services" name="demo_services" class="form-control" rows="6" style="font-size: 12.5px; line-height: 2;"
                          placeholder="نام فارسی | نوم پشتو | English name | قیمت | توضیح"><?= sanitize(get_setting('demo_services', '')) ?></textarea>
                <small style="display: block; margin-top: 6px; color: var(--text-muted); font-size: 11.5px;">
                    <?= _t('Format: Persian name | Pashto name | English name | price | short note — separated by the | sign.', 'قالب: نام فارسی | نوم پشتو | نام انگلیسی | قیمت | توضیح کوتاه — با علامت | جدا کنید.', 'بڼه: فارسي نوم | پښتو نوم | انګلیسي نوم | بیه | لنډ تفصیل — د | په نښه سره بېل کړئ.') ?>
                </small>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
                <div class="form-group">
                    <label for="demo_phone"><?= _t('Contact phone', 'شماره تماس', 'د اړیکې شمېره') ?></label>
                    <input type="text" id="demo_phone" name="demo_phone" class="form-control" dir="ltr"
                           value="<?= sanitize(get_setting('demo_phone', '93783788278')) ?>" placeholder="93783788278">
                </div>
                <div class="form-group">
                    <label for="demo_whatsapp"><?= _t('WhatsApp number', 'شماره واتساپ', 'د واټساپ شمېره') ?></label>
                    <input type="text" id="demo_whatsapp" name="demo_whatsapp" class="form-control" dir="ltr"
                           value="<?= sanitize(get_setting('demo_whatsapp', '')) ?>" placeholder="93783788278">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> <?= _t('Save Demo Settings', 'ذخیره تنظیمات نمایشی', 'ډیمو تنظیمات خوندي کړئ') ?>
            </button>
        </form>
    </div>

    <script>
    function copyDemoUrl(btn) {
        var input = document.getElementById('demoShareUrl');
        if (!input) return;
        var done = function () {
            var old = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-check"></i>';
            setTimeout(function () { btn.innerHTML = old; }, 1600);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(input.value).then(done, function () { input.select(); document.execCommand('copy'); done(); });
        } else {
            input.select();
            document.execCommand('copy');
            done();
        }
    }
    </script>

    <!-- ================================================================= -->
    <!-- 3. SECURITY PINS, USERS & ACCOUNTS                                -->
    <!-- ================================================================= -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; margin-bottom: 20px;">
        <!-- Security PIN Management -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-solid fa-key" style="color: var(--primary);"></i> <?= _t('Security PIN Codes', 'مدیریت پین‌کدهای امنیتی', 'د امنیتي پین‌کوډونو مدیریت') ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_master_pin">

                    <div class="form-group">
                        <label class="form-label"><?= _t('Business Admin PIN (Main App)', 'پین‌کد ورود به برنامه اصلی', 'اصلي سیسټم ته د ننوتلو پین') ?></label>
                        <input type="text" name="new_admin_pin" class="form-control" value="<?= sanitize(get_setting('admin_pin', '788278')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= _t('Office 3 Master PIN', 'پین‌کد اختصاصی دفتر سه', 'د دریم دفتر (Office 3) پین') ?></label>
                        <input type="text" name="new_pin" class="form-control" value="<?= sanitize(get_setting('super_admin_pin', '2277512')) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fa-solid fa-floppy-disk"></i> <?= _t('Update PIN Codes', 'ذخیره پین‌کدهای جدید', 'نوي پین‌کوډونه خوندي کړئ') ?>
                    </button>
                </form>

                <form method="POST" action="" style="margin-top: 12px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reset_initial_setup">
                    <button type="submit" class="btn btn-secondary btn-sm" style="width: 100%;">
                        <i class="fa-solid fa-rotate"></i> <?= _t('Reset First-Run Setup Wizard', 'بازنشانی راه‌اندازی اول بار', 'لومړنی تنظیم بیا فعالول') ?>
                    </button>
                </form>
            </div>
        </div>

        <!-- User Account Creation & Password Reset -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-solid fa-users" style="color: var(--primary);"></i> <?= _t('Staff & Admin Accounts', 'مدیریت کاربران و رمزها', 'د کارکوونکو حسابونه') ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="" style="margin-bottom: 18px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_user">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div class="form-group">
                            <label class="form-label"><?= _t('Full Name', 'نام کامل', 'بشپړ نوم') ?></label>
                            <input type="text" name="fullname" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= _t('Username', 'نام کاربری', 'کارن نوم') ?></label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= _t('Password', 'رمز عبور', 'پټنوم') ?></label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label"><?= _t('Role', 'نقش', 'رول') ?></label>
                            <select name="role" class="form-control">
                                <option value="staff"><?= _t('Staff', 'کارمند / فروشنده', 'کارمند') ?></option>
                                <option value="admin"><?= _t('Admin', 'مدیر', 'مدیر') ?></option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm" style="width: 100%;">
                        <i class="fa-solid fa-user-plus"></i> <?= _t('Create Account', 'ایجاد حساب کاربری', 'نوی حساب جوړول') ?>
                    </button>
                </form>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><?= _t('User', 'کاربر', 'کارن') ?></th>
                                <th><?= _t('Role', 'نقش', 'رول') ?></th>
                                <th><?= _t('Reset Password', 'تغییر رمز', 'پټنوم بدلول') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allUsers as $u): ?>
                                <tr>
                                    <td><strong><?= sanitize(display_user_fullname($u['fullname'])) ?></strong> <small style="color: var(--text-muted);">(<?= sanitize($u['username']) ?>)</small></td>
                                    <td><span class="badge badge-secondary"><?= sanitize($u['role']) ?></span></td>
                                    <td>
                                        <form method="POST" style="display: flex; gap: 4px;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reset_password">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <input type="password" name="new_password" placeholder="••••••" class="form-control" style="padding: 4px 8px; width: 90px;" required>
                                            <button type="submit" class="btn btn-sm btn-secondary"><i class="fa-solid fa-key"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. FACTORY RESET DATA -->
    <div class="card" style="border: 2px solid #ef4444;">
        <div class="card-header">
            <h3 class="card-title" style="color: #dc2626;">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?= _t('Factory Reset Business Data', 'پاکسازی کلیه داده‌های معاملاتی (شروع از صفر)', 'د معاملاتي معلوماتو بشپړ پاکول') ?></span>
            </h3>
        </div>
        <div class="card-body">
            <p style="font-size: 12.5px; color: var(--text-muted); margin-bottom: 14px;">
                <?= _t('Clears all invoices, sales, stock items, debts, expenses, losses, partners, and Mudaraba entries while keeping settings and users.', 'تمامی بل‌ها، فروشات، اجناس گدام، قرضه‌ها، مصارف، خسارات و مضاربت حذف می‌شوند اما تنظیمات سیستم باقی می‌ماند.', 'ټول بلونه، پلور، ګودام توکي، پورونه، لګښتونه او مضاربت پاکېږي خو ترتیبات پاتې کېږي.') ?>
            </p>
            <form method="POST" onsubmit="return confirm(<?= json_encode(_t('Are you sure you want to delete all transactional business records?', 'آیا از پاکسازی کامل تمام داده‌های معاملاتی مطمئن هستید؟', 'ایا تاسو ډاډه یاست چې ټول معلومات پاک شي؟')) ?>);">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="factory_reset_database">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; align-items: end;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label"><?= _t('Confirm Security PIN', 'پین‌کد تایید امنیتی', 'امنیتي تایید پین') ?></label>
                        <input type="password" name="confirm_super_pin" class="form-control" required>
                    </div>
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; cursor: pointer;">
                        <input type="checkbox" name="reset_system_wizard" value="1">
                        <span><?= _t('Also reset default PINs', 'بازنشانی پین‌کدهای پیش‌فرض', 'اصلي پین‌کوډونه هم بیا تنظیمول') ?></span>
                    </label>
                    <button type="submit" class="btn btn-danger">
                        <i class="fa-solid fa-trash-can"></i> <?= _t('Confirm Factory Reset', 'تایید و پاکسازی کامل', 'بشپړ پاکول تایید کړئ') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 5. RECENT ACTIVITY LOGS -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fa-solid fa-clock-rotate-left" style="color: var(--primary);"></i> <?= _t('Recent Security & Activity Logs', 'گزارش فعالیت‌های اخیر سیستم', 'وروستي امنیتي او فعالیت راپورونه') ?></h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= _t('User', 'کاربر', 'کارن') ?></th>
                        <th><?= _t('Action', 'عملیات', 'عمل') ?></th>
                        <th><?= _t('Details', 'جزئیات', 'تفصیل') ?></th>
                        <th><?= _t('IP Address', 'آی‌پی', 'IP پته') ?></th>
                        <th><?= _t('Timestamp', 'زمان', 'وخت') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" style="text-align: center; color: var(--text-muted);"><?= _t('No activity recorded.', 'فعالیتی ثبت نشده است.', 'هېڅ فعالیت نه دی ثبت شوی.') ?></td></tr>
                    <?php else: $lIdx = 1; foreach ($logs as $log): ?>
                        <tr>
                            <td><?= to_persian_num($lIdx++) ?></td>
                            <td><strong><?= sanitize(display_user_fullname($log['fullname'] ?? 'System')) ?></strong></td>
                            <td><span class="badge badge-secondary"><?= sanitize($curLang === 'en' ? 'System Event' : $log['action']) ?></span></td>
                            <td><?= sanitize($curLang === 'en' ? 'Recorded in audit ledger' : $log['details']) ?></td>
                            <td><code><?= sanitize($log['ip_address'] ?: '127.0.0.1') ?></code></td>
                            <td><?= to_persian_num(date('Y-m-d H:i', strtotime($log['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Subtle Developer Signature with Background-Free NiK Logo -->
    <div style="margin-top: 18px; padding: 12px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; border-top: 1px solid rgba(15, 23, 42, 0.08);">
        <div style="display: flex; align-items: center; gap: 10px;">
            <img src="<?= BASE_URL ?>assets/img/nik-logo.png"
                 alt="NiK - Ahmad Najeem Nik"
                 style="height: 34px; width: auto; object-fit: contain; background: transparent; border: none; flex-shrink: 0;">
            <span style="font-size: 12px; color: #475569; font-weight: 600;">
                <?= _t('NiK Smart Count - Store Management', 'حسابی هوشمند نیک - اداره فروشگاه', 'د نیک ځیرک حساب - د پلورنځي مدیریت') ?> • <?= _t('Office 3 Control Panel', 'دفتر سه', 'دریم دفتر') ?>
            </span>
        </div>
        <span style="font-size: 11.5px; color: #64748b;">
            <?= _t('Developed by Ahmad Najeem Nik', 'توسعه‌یافته توسط احمد نجیم نیک', 'د احمد نجیم نیک لخوا جوړ شوی') ?>
        </span>
    </div>
</div>

</body>
</html>
