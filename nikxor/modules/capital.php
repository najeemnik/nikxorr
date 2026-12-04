<?php
/**
 * NiKXor - Business & Accounting Management System
 * General Capital Management Module
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();
$currentUser = auth_user();

$error = '';
$success = '';
$currencyLabel = get_currency_label();
$isRtl = (get_current_dir() === 'rtl');

// Handle Capital Entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_capital') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = _t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!');
    } else {
        $amount = (float)normalize_digits($_POST['amount'] ?? '0');
        $transType = trim($_POST['transaction_type'] ?? 'سرمایه');
        $sourceDesc = trim($_POST['source_description'] ?? '');
        $transDate = !empty($_POST['transaction_date']) ? $_POST['transaction_date'] : date('Y-m-d');

        if ($amount <= 0) {
            $error = _t('Please enter a valid amount.', 'مبلغ وارد شده معتبر نیست.', 'داخل شوی مبلغ باوري نه دی.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO capital (amount, transaction_type, source_description, transaction_date) 
                                   VALUES (:amt, :ttype, :sdesc, :tdate)");
            $stmt->execute([
                ':amt'   => $amount,
                ':ttype' => $transType,
                ':sdesc' => $sourceDesc,
                ':tdate' => $transDate
            ]);

            log_activity($currentUser['id'], 'تغییر سرمایه', "ثبت {$transType} به مبلغ " . format_money($amount));
            set_flash(_t('Capital transaction recorded successfully.', 'عملیات حساب سرمایه با موفقیت ثبت گردید.', 'د پانګې معامله په بریالیتوب ثبت شوه.'), 'success');
            redirect(BASE_URL . 'modules/capital.php');
        }
    }
}

// Fetch all capital transactions
$transactions = $pdo->query("SELECT * FROM capital ORDER BY id DESC")->fetchAll();

// Total Capital Calculations (preserved untouched)
$totalInjected = 0;
$totalWithdrawn = 0;

foreach ($transactions as $tx) {
    if ($tx['transaction_type'] === 'برداشت') {
        $totalWithdrawn += (float)$tx['amount'];
    } else {
        $totalInjected += (float)$tx['amount'];
    }
}
$currentNetCapital = $totalInjected - $totalWithdrawn;

$pageTitle = _t('Business Capital & Turnover', 'گردش و حساب سرمایه تجارت', 'د سوداګرۍ پانګه او دوران');
require_once __DIR__ . '/../includes/header.php';

$isLocked = is_feature_locked('capital_turnover');
?>

<?php if ($isLocked): ?>
<div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h3 class="card-title" style="display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-vault"></i> <?= _t('Capital & Cash Flow Management', 'مدیریت گردش سرمایه', 'د پانګې دوران مدیریت') ?>
            <span class="badge-lock-tag"><i class="fa-solid fa-lock"></i> <?= _t('Locked', 'قفل می‌باشد', 'قفل دی') ?></span>
        </h3>
        <a href="<?= BASE_URL ?>modules/partners.php" class="btn btn-secondary btn-sm"><?= _t('Back to Partners', 'بازگشت به شرکا', 'شریکانو ته بېرته تګ') ?></a>
    </div>
</div>

<div class="locked-blur-wrapper">
    <div class="locked-blur-content" style="padding: 20px;">
        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
            <div class="card" style="padding: 20px; border: 1px solid #cbd5e1;">
                <h4><?= _t('Capital Ledger', 'گردش حساب سرمایه', 'د پانګې حساب') ?></h4>
                <p><?= _t('Initial Capital', 'سرمایه اولیه', 'لومړنۍ پانګه') ?>: 500,000 <?= $currencyLabel ?></p>
                <p><?= _t('Recent Addition', 'تزریق نقدینگی اخیر', 'وروستۍ زیاتونه') ?>: 100,000 <?= $currencyLabel ?></p>
            </div>
            <div class="card" style="padding: 20px; border: 1px solid #cbd5e1;">
                <h4><?= _t('Capital Transactions', 'تراکنش‌های صندوق', 'د صندوق معاملې') ?></h4>
                <p><?= _t('Transaction #1: Capital Injection', 'تراکنش شماره ۱: افزایش سرمایه', '۱ معامله: د پانګې زیاتوالی') ?></p>
                <p><?= _t('Transaction #2: Capital Withdrawal', 'تراکنش شماره ۲: برداشت', '۲ معامله: ایستل') ?></p>
            </div>
        </div>
    </div>
    <div class="locked-overlay-card">
        <h3><i class="fa-solid fa-lock"></i> <?= _t('This Feature is Locked', 'این گزینه قفل می‌باشد', 'دا برخه قفل ده') ?></h3>
        <p style="font-size: 14px; margin-bottom: 14px;"><?= _t('Service access is controlled exclusively by the administrator in Office 3.', 'کنترول و بازگشایی این بخش فقط از طریق دفتر سه (Office 3) توسط مدیر سیستم انجام می‌شود.', 'د دې برخې کنترول یوازې د سیسټم مدیر لخوا د دفتر سه (Office 3) له لارې کیږي.') ?></p>
        <button type="button" onclick="showLockModal('capital_turnover', 'Capital Turnover', 'گردش سرمایه');" class="btn btn-primary">
            <i class="fa-solid fa-shield-halved"></i> <?= _t('Protected by Office 3', 'مدیریت در دفتر سه', 'دفتر سه کنترول') ?>
        </button>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; exit; endif; ?>

<div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div>
            <h3 class="card-title" style="margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-vault text-primary"></i> <?= _t('Working Capital & General Fund', 'سرمایه در گردش و صندوق عمومی', 'دوران کوونکې پانګه او عمومي صندوق') ?>
            </h3>
            <p style="font-size: 13px; color: #64748b; margin-top: 4px;">
                <?= _t('Net Capital Balance:', 'موجودی خالص سرمایه:', 'خالصه پانګه:') ?> <strong style="color: #0f172a; font-size: 15px;"><?= format_money($currentNetCapital) ?></strong> 
                <span style="color: #cbd5e1; margin: 0 6px;">|</span>
                <?= _t('Total Injected:', 'مجموع تزریق‌شده:', 'ټوله زیاته شوې:') ?> <span style="color: #166534; font-weight: 700;"><?= format_money($totalInjected) ?></span> 
                <span style="color: #cbd5e1; margin: 0 6px;">|</span>
                <?= _t('Total Withdrawn:', 'مجموع برداشت‌ها:', 'ټولې ایستل شوې:') ?> <span style="color: #991b1b; font-weight: 700;"><?= format_money($totalWithdrawn) ?></span>
            </p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= BASE_URL ?>modules/partners.php" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
                <i class="fa-solid fa-users"></i>
                <span><?= _t('General Partners', 'شرکاء عمومی', 'عمومي شریکان') ?></span>
            </a>
            <a href="<?= BASE_URL ?>modules/mudaraba.php" class="btn btn-sm" style="background: #ecfdf5; color: #047857; border: 1.5px solid #a7f3d0; display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
                <i class="fa-solid fa-handshake-angle"></i>
                <span><?= _t('Mudaraba Accounts', 'حساب اختصاصی مضاربت', 'د مضاربت ځانګړی حساب') ?></span>
            </a>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 24px; align-items: start;">
    <!-- Add Capital Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-plus-circle text-primary"></i> <?= _t('Record Capital Transaction', 'ثبت گردش سرمایه جدید', 'د پانګې نوې معامله ثبتول') ?>
            </h3>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_capital">

            <div class="form-group">
                <label class="form-label" for="transaction_type" style="font-weight: 700;"><?= _t('Transaction Type:', 'نوع عملیات:', 'د معاملې ډول:') ?></label>
                <select id="transaction_type" name="transaction_type" class="form-control" style="font-weight: 600;">
                    <option value="سرمایه"><?= _t('Capital Injection / Increase', 'تزریق سرمایه جدید / افزایش سرمایه', 'نوې پانګونه / د پانګې زیاتوالی') ?></option>
                    <option value="برداشت"><?= _t('Capital Withdrawal', 'برداشت از سرمایه', 'له پانګې ایستل') ?></option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="amount" style="font-weight: 700;">
                    <?= _t('Amount', 'مبلغ', 'مبلغ') ?> (<?= $currencyLabel ?>): <span style="color: #ef4444;">*</span>
                </label>
                <input type="number" step="any" id="amount" name="amount" class="form-control numeric-input" required placeholder="<?= sanitize(_t('Enter amount', 'مبلغ را وارد کنید', 'مبلغ ولیکئ')) ?>" style="font-weight: 700; font-size: 15px;">
            </div>

            <div class="form-group">
                <label class="form-label" for="source_description" style="font-weight: 700;"><?= _t('Description & Source:', 'توضیحات و منبع سرمایه:', 'تفصیل او د پانګې سرچینه:') ?></label>
                <input type="text" id="source_description" name="source_description" class="form-control" placeholder="<?= sanitize(_t('e.g. Owner cash injection or settlement', 'مثلاً: آورده نقدی مالک یا تسویه حساب', 'لکه: د مالک نغدي پانګه یا تصفیه')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="transaction_date" style="font-weight: 700;"><?= _t('Transaction Date:', 'تاریخ تراکنش:', 'د معاملې نېټه:') ?></label>
                <input type="date" id="transaction_date" name="transaction_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px; padding: 10px; font-weight: 800; font-size: 14px; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                <i class="fa-solid fa-check"></i>
                <span><?= _t('Save Capital Entry', 'ثبت در گردش حساب سرمایه', 'په پانګه کې ثبتول') ?></span>
            </button>
        </form>
    </div>

    <!-- Capital History Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-clock-rotate-left text-primary"></i> <?= _t('Capital Ledger History', 'تاریخچه تغییرات سرمایه', 'د پانګې د بدلونونو تاریخچه') ?>
            </h3>
        </div>

        <div class="table-responsive">
            <table class="table" style="width: 100%; border-collapse: separate; border-spacing: 0;">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center; white-space: nowrap;">#</th>
                        <th style="width: 120px; text-align: center; white-space: nowrap;"><?= _t('Type', 'نوع عملیات', 'ډول') ?></th>
                        <th style="min-width: 130px; text-align: <?= $isRtl ? 'left' : 'right' ?>; white-space: nowrap;"><?= _t('Amount', 'مبلغ', 'مبلغ') ?> (<?= $currencyLabel ?>)</th>
                        <th style="min-width: 180px;"><?= _t('Description & Source', 'شرح و منبع تراکنش', 'تفصیل او سرچینه') ?></th>
                        <th style="width: 125px; text-align: center; white-space: nowrap;"><?= _t('Date', 'تاریخ تراکنش', 'نېټه') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #64748b; padding: 28px;">
                                <i class="fa-solid fa-receipt" style="font-size: 28px; display: block; margin-bottom: 8px; color: #cbd5e1;"></i>
                                <?= _t('No capital transactions recorded yet.', 'تاکنون هیچ تراکنشی در حساب سرمایه ثبت نشده است.', 'تر اوسه د پانګې هېڅ معامله نه ده ثبت شوې.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $tNum = 1;
                        foreach ($transactions as $tx): 
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight: 700; color: #64748b; white-space: nowrap;"><?= to_persian_num($tNum++) ?></td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <?php if ($tx['transaction_type'] === 'برداشت'): ?>
                                        <span class="badge badge-danger" style="font-weight: 700; padding: 3px 8px;"><?= _t('Withdrawal', 'برداشت', 'ایستل') ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-success" style="font-weight: 700; padding: 3px 8px;"><?= _t('Capital In', 'افزایش سرمایه', 'د پانګې زیاتوالی') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: <?= $isRtl ? 'left' : 'right' ?>; white-space: nowrap;">
                                    <strong style="font-size: 13.5px; <?= $tx['transaction_type'] === 'برداشت' ? 'color: #dc2626;' : 'color: #166534;' ?>">
                                        <?= $tx['transaction_type'] === 'برداشت' ? '-' : '+' ?><?= format_money($tx['amount']) ?>
                                    </strong>
                                </td>
                                <td style="font-size: 13px; line-height: 1.6; color: #334155;"><?= sanitize(display_seeded_text($tx['source_description'] ?: '-')) ?></td>
                                <td style="text-align: center; white-space: nowrap; direction: ltr; font-family: inherit; font-size: 12.5px; font-weight: 700; color: #475569;">
                                    <?= to_persian_num(date('Y/m/d', strtotime($tx['transaction_date']))) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
