<?php
/**
 * NiKXor - Business & Accounting Management System
 * Shop Expenses Module
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();
$currentUser = auth_user();

$pageTitle = _t('Operating Expenses', 'مدیریت مصارف دکان', 'د هټۍ د لګښتونو مدیریت');
$error = '';
$success = '';

// Self-healing: ensure expenses table has required columns
try {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $cols = $pdo->query("PRAGMA table_info(expenses)")->fetchAll(PDO::FETCH_COLUMN, 1);
        $cols = array_map('strtolower', $cols ?: []);
        if (!in_array('expense_type', $cols)) $pdo->exec("ALTER TABLE expenses ADD COLUMN expense_type VARCHAR(20) DEFAULT 'مصارف'");
    } else {
        $cols = $pdo->query("SHOW COLUMNS FROM `expenses`")->fetchAll(PDO::FETCH_COLUMN, 0);
        $cols = array_map('strtolower', $cols ?: []);
        if (!in_array('expense_type', $cols)) {
            $pdo->exec("ALTER TABLE `expenses` ADD COLUMN `expense_type` VARCHAR(20) NOT NULL DEFAULT 'مصارف'");
        }
    }
} catch (Exception $e) {}

// Handle Add Expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_expense') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = _t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!');
    } else {
        $category    = trim($_POST['category'] ?? 'متفرقه');
        $amount      = (float)clean_number($_POST['amount'] ?? '0', true);
        $expenseDate = !empty($_POST['expense_date']) ? $_POST['expense_date'] : date('Y-m-d');
        $description = trim($_POST['description'] ?? '');
        $exactNow    = date('Y-m-d H:i:s');

        if (is_feature_locked('expenses_module') || is_feature_locked('shop_expenses_entry')) {
            $error = _t(
                'Operating Expenses module is currently locked. You can unlock it anytime in Settings.',
                'بخش مصارف دکان در حال حاضر قفل می‌باشد! می‌توانید هر زمان آن را از بخش تنظیمات باز نمایید.',
                'د هټۍ لګښتونو برخه اوس قفل ده! تاسو کولی شئ په تنظیماتو کې یې خلاصه کړئ.'
            );
        } elseif ($amount <= 0) {
            $error = _t('Please enter a valid expense amount.', 'لطفاً مبلغ مصرف را به درستی وارد نمایید.', 'مهرباني وکړئ د لګښت اندازه سمه ولیکئ.');
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO expenses (expense_type, category, amount, expense_date, description, created_by, created_at) 
                                       VALUES ('مصارف', :cat, :amt, :edate, :desc, :uid, :cdate)");
                $stmt->execute([
                    ':cat'   => $category,
                    ':amt'   => $amount,
                    ':edate' => $expenseDate,
                    ':desc'  => $description,
                    ':uid'   => $currentUser['id'],
                    ':cdate' => $exactNow
                ]);
            } catch (Exception $insEx) {
                $stmt = $pdo->prepare("INSERT INTO expenses (category, amount, expense_date, description, created_by, created_at) 
                                       VALUES (:cat, :amt, :edate, :desc, :uid, :cdate)");
                $stmt->execute([
                    ':cat'   => $category,
                    ':amt'   => $amount,
                    ':edate' => $expenseDate,
                    ':desc'  => $description,
                    ':uid'   => $currentUser['id'],
                    ':cdate' => $exactNow
                ]);
            }

            log_activity($currentUser['id'], 'ثبت مصرف دکان', "ثبت مصرف در بخش {$category} به مبلغ " . format_money($amount));
            set_flash(_t('Expense recorded successfully.', 'مصرف دکان با موفقیت ثبت گردید.', 'د هټۍ لګښت په بریالیتوب ثبت شو.'), 'success');
            redirect(BASE_URL . 'modules/expenses.php');
        }
    }
}

// Handle Delete Expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_expense') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash(_t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!'), 'danger');
    } else {
        $delId = (int)($_POST['expense_id'] ?? 0);
        if ($delId > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = :id");
                $stmt->execute([':id' => $delId]);
                log_activity($currentUser['id'], 'حذف مصرف دکان', "حذف رکورد مصرف شناسه {$delId}");
                set_flash(_t('Expense record deleted successfully.', 'مورد با موفقیت حذف گردید.', 'ریکارډ په بریالیتوب ړنګ شو.'), 'success');
            } catch (Exception $e) {
                set_flash(_t('Error deleting record: ', 'خطا در حذف رکورد: ', 'د ریکارډ په ړنګولو کې تېروتنه: ') . $e->getMessage(), 'danger');
            }
        }
    }
    redirect(BASE_URL . 'modules/expenses.php');
}

// Filter parameters
$catFilter  = trim($_GET['category'] ?? '');
$dateFrom   = trim($_GET['date_from'] ?? '');
$dateTo     = trim($_GET['date_to'] ?? '');

$where = [];
$params = [];

$hasExpenseType = true;
try {
    $pdo->query("SELECT expense_type FROM expenses LIMIT 1");
    $where[] = "e.expense_type = 'مصارف'";
} catch (Exception $e) {
    $hasExpenseType = false;
    $where[] = "1=1";
}

if ($catFilter !== '') {
    $where[] = "e.category = :cat";
    $params[':cat'] = $catFilter;
}
if ($dateFrom !== '') {
    $where[] = "e.expense_date >= :dfrom";
    $params[':dfrom'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = "e.expense_date <= :dto";
    $params[':dto'] = $dateTo;
}

$whereSql = "WHERE " . implode(" AND ", $where);

// Fetch list of expenses (fail-safe)
$expenses = [];
try {
    $sql = "SELECT e.*, u.fullname as user_name FROM expenses e LEFT JOIN users u ON e.created_by = u.id {$whereSql} ORDER BY e.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $expenses = $stmt->fetchAll();
} catch (Exception $ex) {
    $expenses = [];
}

// Totals for Expenses (fail-safe)
$totExpAll   = 0.0;
$totExpMonth = 0.0;
$totExpToday = 0.0;

try {
    if ($hasExpenseType) {
        $totExpAll = (float)($pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_type = 'مصارف'")->fetchColumn());
        
        $curMonth = date('Y-m');
        $stmtM = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_type = 'مصارف' AND expense_date LIKE ?");
        $stmtM->execute([$curMonth . '%']);
        $totExpMonth = (float)$stmtM->fetchColumn();

        $curToday = date('Y-m-d');
        $stmtT = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_type = 'مصارف' AND expense_date = ?");
        $stmtT->execute([$curToday]);
        $totExpToday = (float)$stmtT->fetchColumn();
    } else {
        $totExpAll = (float)($pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses")->fetchColumn());
    }
} catch (Exception $e) {}

$isExpensesLocked = is_feature_locked('expenses_module') || is_feature_locked('shop_expenses_entry');

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($isExpensesLocked): ?>
<div class="card" style="border: 2px dashed #f59e0b; background: #fffbeb; padding: 18px 24px; margin-bottom: 20px;">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div style="width: 44px; height: 44px; background: #fef3c7; color: #b45309; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;">
                <i class="fa-solid fa-lock"></i>
            </div>
            <div>
                <div style="font-size: 15px; font-weight: 800; color: #92400e;"><?= _t('Operating Expenses Service is Locked', 'گزینه مصارف عملیاتی در حال حاضر قفل می‌باشد', 'د روانو لګښتونو برخه اوس قفل ده') ?></div>
                <div style="font-size: 12.5px; color: #b45309; margin-top: 2px;">
                    <?= _t('Service access is controlled exclusively by the administrator in Office 3.', 'کنترول و بازگشایی این بخش فقط از طریق دفتر سه توسط مدیر سیستم انجام می‌شود.', 'د دې برخې کنترول یوازې د سیسټم مدیر لخوا د دفتر سه له لارې کیږي.') ?>
                </div>
            </div>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" onclick="showLockModal('expenses_module', 'Operating Expenses', 'مصارف عملیاتی');" class="btn btn-warning btn-sm" style="font-weight: 700; background: #f59e0b; color: #0f172a; border: none;">
                <i class="fa-solid fa-shield-halved ml-1"></i> <?= _t('Locked via Office 3', 'مدیریت در دفتر سه', 'دفتر سه کنترول') ?>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-receipt text-primary"></i>
                <?= _t('Operating Expenses Management (Separated from Losses)', 'مدیریت مصارف جاری دکان (تفکیک شده از ضرر)', 'د هټۍ د روانو لګښتونو مدیریت (له زیان څخه جلا)') ?>
            </h1>
            <p style="font-size: 13px; color: #64748b; margin: 4px 0 0 0;">
                <?= _t('Record and track store rent, electricity, staff wages, transport, and daily overheads.', 'ثبت و محاسبه مصارف عملیاتی، کرایه، بل برق، نان، معاشات و ترانسپورت دکان', 'د هټۍ کرایې، برېښنا، معاشونو، خوراک او ټرانسپورټ لګښتونو ثبت او محاسبه.') ?>
            </p>
        </div>

        <div style="display: flex; gap: 8px;">
            <a href="<?= BASE_URL ?>modules/losses.php" class="btn btn-secondary" style="color: #b91c1c; border-color: #fca5a5; background: #fff5f5;">
                <i class="fa-solid fa-triangle-exclamation ml-1"></i> <?= _t('Go to Stock Losses', 'رفتن به ضرر و خسارات اجناس', 'د توکو زیانونو ته تګ') ?>
            </a>
            <button onclick="window.print()" class="btn btn-secondary">
                <i class="fa-solid fa-print ml-1"></i> <?= __('print_btn') ?>
            </button>
        </div>
    </div>
</div>

<!-- METRIC STATS -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= _t("Today's Expenses", 'مصارف امروز دکان', 'د نن ورځې لګښتونه') ?></span>
            <div class="stat-icon blue"><i class="fa-solid fa-calendar-day"></i></div>
        </div>
        <div class="stat-value" style="color: #0284c7;"><?= format_money($totExpToday) ?></div>
        <div class="stat-desc"><?= __('date') ?>: <?= to_persian_num(date('Y/m/d')) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= _t('Current Month Expenses', 'مجموع مصارف ماه جاری', 'د روانې میاشتې لګښتونه') ?></span>
            <div class="stat-icon purple"><i class="fa-solid fa-calendar-days"></i></div>
        </div>
        <div class="stat-value" style="color: #5271ff;"><?= format_money($totExpMonth) ?></div>
        <div class="stat-desc"><?= _t('This Month', 'مصارف این ماه', 'د دې میاشتې لګښت') ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= _t('Total All-Time Expenses', 'مجموع کل مصارف عمومی', 'ټول عمومي لګښتونه') ?></span>
            <div class="stat-icon amber"><i class="fa-solid fa-vault"></i></div>
        </div>
        <div class="stat-value" style="color: #b45309;"><?= format_money($totExpAll) ?></div>
        <div class="stat-desc"><?= _t('Since system start', 'از ابتدای ثبت سیستم', 'له پیل راهیسې') ?></div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    <!-- Add Expense Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-plus-circle ml-1"></i> <?= _t('Record New Expense', 'ثبت مصرف جدید', 'نوی لګښت ثبتول') ?>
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
            <input type="hidden" name="action" value="add_expense">

            <div class="form-group">
                <label class="form-label" for="category"><?= _t('Expense Category:', 'بخش / کتگوری مصرف:', 'د لګښت کټګوري:') ?> <span style="color: #ef4444;">*</span></label>
                <select name="category" id="category" class="form-control" required>
                    <option value="کرایه دکان"><?= display_expense_category('کرایه دکان') ?></option>
                    <option value="بل برق"><?= display_expense_category('بل برق') ?></option>
                    <option value="نان و چای و غذا"><?= display_expense_category('نان و چای و غذا') ?></option>
                    <option value="اینترنت و مخابرات"><?= display_expense_category('اینترنت و مخابرات') ?></option>
                    <option value="معاش شاگرد و پرسنل"><?= display_expense_category('معاش شاگرد و پرسنل') ?></option>
                    <option value="مالیه و شاروالی"><?= display_expense_category('مالیه و شاروالی') ?></option>
                    <option value="ترانسپورت و کرایه موتر"><?= display_expense_category('ترانسپورت و کرایه موتر') ?></option>
                    <option value="وسایل و لوازم مصرفی دکان"><?= display_expense_category('وسایل و لوازم مصرفی دکان') ?></option>
                    <option value="متفرقه"><?= display_expense_category('متفرقه') ?></option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="amount"><?= sprintf(_t('Amount (%s):', 'مبلغ مصرف (%s):', 'اندازه (%s):'), get_currency_label()) ?> <span style="color: #ef4444;">*</span></label>
                <input type="number" step="any" min="1" id="amount" name="amount" class="form-control" required placeholder="500" style="font-weight: bold; color: #0284c7;">
            </div>

            <div class="form-group">
                <label class="form-label" for="expense_date"><?= _t('Expense Date:', 'تاریخ مصرف:', 'د لګښت نېټه:') ?></label>
                <input type="date" id="expense_date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="description"><?= _t('Description / Notes:', 'شرح و جزئیات مصرف:', 'تشریح او جزئیات:') ?></label>
                <textarea id="description" name="description" class="form-control" rows="2" placeholder="<?= _t('Optional details about this expense...', 'توضیحات اختیاری در مورد این هزینه...', 'د دې لګښت په اړه اختیاري یادښت...') ?>"></textarea>
            </div>

            <?php if ($isExpensesLocked): ?>
                <button type="button" onclick="showLockModal('expenses_module', 'Operating Expenses', 'مصارف عملیاتی');" class="btn btn-warning" style="width: 100%; padding: 11px; font-weight: 700; background: #fef3c7; color: #92400e; border: 1px solid #fde68a; justify-content: center;">
                    <i class="fa-solid fa-lock ml-1"></i> <?= _t('Locked via Office 3', 'قفل شده از دفتر سه', 'د دفتر سه لخوا بند') ?>
                </button>
            <?php else: ?>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 10px; font-weight: 700;">
                    <i class="fa-solid fa-check ml-1"></i> <?= _t('Save Expense', 'ثبت نهایی مصرف', 'لګښت ثبتول') ?>
                </button>
            <?php endif; ?>
        </form>
    </div>

    <!-- Expenses List Table -->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <h3 class="card-title">
                <i class="fa-solid fa-list ml-1"></i> <?= _t('Recorded Expenses History', 'تاریخچه مصارف ثبت شده دکان', 'د ثبت شوو لګښتونو تاریخچه') ?>
            </h3>
            <span class="badge badge-secondary"><?= to_persian_num(count($expenses)) ?> <?= _t('records', 'رکورد مصرف', 'ریکارډونه') ?></span>
        </div>

        <!-- FILTER -->
        <form method="GET" action="" style="background: #f8fafc; padding: 10px; border-radius: 10px; margin-bottom: 14px; display: flex; gap: 8px; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 1; min-width: 130px;">
                <label style="font-size: 11px; font-weight: 700; color: #64748b;"><?= _t('Category:', 'کتگوری مصرف:', 'کټګوري:') ?></label>
                <select name="category" class="form-control" style="font-size: 12px; padding: 6px;">
                    <option value=""><?= _t('All Categories', 'همه موارد', 'ټول ډولونه') ?></option>
                    <option value="کرایه دکان" <?= $catFilter === 'کرایه دکان' ? 'selected' : '' ?>><?= display_expense_category('کرایه دکان') ?></option>
                    <option value="بل برق" <?= $catFilter === 'بل برق' ? 'selected' : '' ?>><?= display_expense_category('بل برق') ?></option>
                    <option value="نان و چای و غذا" <?= $catFilter === 'نان و چای و غذا' ? 'selected' : '' ?>><?= display_expense_category('نان و چای و غذا') ?></option>
                    <option value="اینترنت و مخابرات" <?= $catFilter === 'اینترنت و مخابرات' ? 'selected' : '' ?>><?= display_expense_category('اینترنت و مخابرات') ?></option>
                    <option value="معاش شاگرد و پرسنل" <?= $catFilter === 'معاش شاگرد و پرسنل' ? 'selected' : '' ?>><?= display_expense_category('معاش شاگرد و پرسنل') ?></option>
                    <option value="مالیه و شاروالی" <?= $catFilter === 'مالیه و شاروالی' ? 'selected' : '' ?>><?= display_expense_category('مالیه و شاروالی') ?></option>
                    <option value="ترانسپورت و کرایه موتر" <?= $catFilter === 'ترانسپورت و کرایه موتر' ? 'selected' : '' ?>><?= display_expense_category('ترانسپورت و کرایه موتر') ?></option>
                </select>
            </div>
            <div style="flex: 1; min-width: 120px;">
                <label style="font-size: 11px; font-weight: 700; color: #64748b;"><?= __('report_start_date') ?></label>
                <input type="date" name="date_from" class="form-control" style="font-size: 12px; padding: 6px;" value="<?= sanitize($dateFrom) ?>">
            </div>
            <div style="flex: 1; min-width: 120px;">
                <label style="font-size: 11px; font-weight: 700; color: #64748b;"><?= __('report_end_date') ?></label>
                <input type="date" name="date_to" class="form-control" style="font-size: 12px; padding: 6px;" value="<?= sanitize($dateTo) ?>">
            </div>
            <button type="submit" class="btn btn-sm btn-primary" style="height: 35px; padding: 0 12px;"><?= __('filter') ?></button>
            <a href="<?= BASE_URL ?>modules/expenses.php" class="btn btn-sm btn-secondary" style="height: 35px; padding: 0 10px;" title="<?= _t('Clear Filter', 'حذف فیلتر', 'فلټر پاکول') ?>"><i class="fa-solid fa-rotate-left"></i></a>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">#</th>
                        <th><?= _t('Category', 'بخش مصرف', 'بخش') ?></th>
                        <th style="text-align: center;"><?= _t('Amount', 'مبلغ', 'اندازه') ?></th>
                        <th><?= __('date') ?></th>
                        <th><?= __('description') ?></th>
                        <th><?= _t('Recorded By', 'ثبت‌کننده', 'ثبتوونکی') ?></th>
                        <th style="width: 60px; text-align: center;"><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($expenses)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px; color: #94a3b8;">
                                <i class="fa-solid fa-receipt" style="font-size: 28px; display: block; margin-bottom: 6px; color: #cbd5e1;"></i>
                                <?= _t('No expenses matched your filter.', 'هیچ مصرفی مطابق جستجو یافت نشد.', 'له لټون سره سم هیڅ لګښت ونه موندل شو.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($expenses as $idx => $ex): ?>
                            <tr>
                                <td style="text-align: center; font-weight: 700; color: #64748b;"><?= to_persian_num($idx + 1) ?></td>
                                <td>
                                    <span class="badge" style="background: #f1f5f9; color: #334155; font-weight: 700;">
                                        <?= sanitize(display_expense_category($ex['category'])) ?>
                                    </span>
                                </td>
                                <td style="text-align: center; font-weight: 800; color: #0f172a;">
                                    <?= format_money($ex['amount'], false) ?>
                                </td>
                                <td style="font-size: 12px; color: #64748b;">
                                    <?= sanitize(to_persian_num($ex['expense_date'])) ?>
                                </td>
                                <td style="font-size: 12px; color: #475569; max-width: 200px;">
                                    <?= sanitize($ex['description'] ?: '-') ?>
                                </td>
                                <td style="font-size: 12px; color: #64748b;">
                                    <?= sanitize(display_user_fullname($ex['user_name'] ?: _t('System', 'سیستم', 'سیسټم'))) ?>
                                </td>
                                <td style="text-align: center;">
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm(<?= json_encode(_t('Are you sure you want to delete this expense record?', 'آیا از حذف این مصرف مطمئن هستید؟', 'ایا تاسو د دې لګښت په ړنګولو ډاډه یاست؟')) ?>);">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_expense">
                                        <input type="hidden" name="expense_id" value="<?= $ex['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" style="padding: 3px 8px;" title="<?= __('delete') ?>">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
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
