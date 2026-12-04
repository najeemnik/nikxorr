<?php
/**
 * NiKXor - Business & Accounting Management System
 * Customers Management Module
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();
$currentUser = auth_user();

$pageTitle = _t('Customers & Accounts', 'مدیریت مشتریان و حسابات VIP', 'د پېرودونکو او حسابونو مدیریت');
$isLocked = is_feature_locked('customers_module');

// Handle Add Customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_customer') {
    if ($isLocked) {
        set_flash(_t(
            'This service is currently locked. You can unlock it anytime in Settings.',
            'این سرویس در حال حاضر قفل است. می‌توانید هر زمان آن را از بخش تنظیمات باز نمایید.',
            'دا خدمت اوس قفل دی. تاسو کولی شئ هر وخت یې په تنظیماتو کې خلاص کړئ.'
        ), 'warning');
        redirect(BASE_URL . 'modules/customers.php');
    }

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash(_t('Session security error! Please try again.', 'خطای امنیتی نشست! لطفاً مجدداً تلاش نمایید.', 'د ناستې امنیتي تېروتنه! مهرباني وکړئ بيا هڅه وکړئ.'), 'danger');
        redirect(BASE_URL . 'modules/customers.php');
    }

    $name         = trim($_POST['name'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $customerType = trim($_POST['customer_type'] ?? 'پرچون');
    $company      = trim($_POST['company'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $notes        = trim($_POST['notes'] ?? '');

    if (empty($name)) {
        set_flash(_t('Customer name is required.', 'نام مشتری الزامی است.', 'د پېرودونکي نوم اړین دی.'), 'danger');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO customers (name, phone, customer_type, company, address, notes) 
                                   VALUES (:name, :phone, :ctype, :company, :address, :notes)");
            $stmt->execute([
                ':name'    => $name,
                ':phone'   => $phone,
                ':ctype'   => $customerType,
                ':company' => $company,
                ':address' => $address,
                ':notes'   => $notes
            ]);
            log_activity($currentUser['id'], 'افزودن مشتری', "مشتری جدید «{$name}» با شماره «{$phone}» افزوده شد.");
            set_flash(_t("Customer \"{$name}\" added successfully.", "مشتری «{$name}» با موفقیت ثبت گردید.", "پېرودونکی «{$name}» په بریالیتوب ثبت شو."), 'success');
        } catch (Exception $e) {
            set_flash(_t('Error saving customer: ', 'خطا در ثبت مشتری: ', 'د پېرودونکي په ثبت کې تېروتنه: ') . $e->getMessage(), 'danger');
        }
    }
    redirect(BASE_URL . 'modules/customers.php');
}

// Handle Delete Customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLocked && isset($_POST['action']) && $_POST['action'] === 'delete_customer') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash(_t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!'), 'danger');
        redirect(BASE_URL . 'modules/customers.php');
    }
    if ($currentUser['role'] !== 'admin') {
        set_flash(_t('Only administrators can delete customers.', 'تنها مدیر سیستم دسترسی به حذف مشتری را دارد.', 'یوازې مدیر کولی شي پېرودونکی ړنګ کړي.'), 'danger');
        redirect(BASE_URL . 'modules/customers.php');
    }

    $cid = (int)($_POST['customer_id'] ?? 0);
    if ($cid > 0) {
        $cStmt = $pdo->prepare("SELECT name FROM customers WHERE id = :id");
        $cStmt->execute([':id' => $cid]);
        $cRow = $cStmt->fetch();

        if ($cRow) {
            $del = $pdo->prepare("DELETE FROM customers WHERE id = :id");
            $del->execute([':id' => $cid]);
            log_activity($currentUser['id'], 'حذف مشتری', "مشتری «{$cRow['name']}» حذف گردید.");
            set_flash(_t("Customer \"{$cRow['name']}\" deleted successfully.", "مشتری «{$cRow['name']}» با موفقیت حذف گردید.", "پېرودونکی «{$cRow['name']}» په بریالیتوب ړنګ شو."), 'success');
        }
    }
    redirect(BASE_URL . 'modules/customers.php');
}

// Filters & Search
$search = trim($_GET['search'] ?? '');
$filterType = trim($_GET['type'] ?? '');

$sql = "SELECT c.*, 
        (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE customer_name = c.name) as total_sales,
        (SELECT COALESCE(SUM(remaining_amount), 0) FROM debts WHERE customer_name = c.name AND status != 'پرداخت شده') as total_debt
        FROM customers c WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (c.name LIKE :s1 OR c.phone LIKE :s2 OR c.company LIKE :s3)";
    $params[':s1'] = "%$search%";
    $params[':s2'] = "%$search%";
    $params[':s3'] = "%$search%";
}

if (!empty($filterType)) {
    $sql .= " AND c.customer_type = :ct";
    $params[':ct'] = $filterType;
}

$sql .= " ORDER BY c.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customersList = $stmt->fetchAll();

// Statistics
$totalCustCount = count($customersList);
$wholesaleCount = 0;
$retailCount = 0;
$totalDebtsSum = 0;
foreach ($customersList as $c) {
    if (($c['customer_type'] ?? '') === 'عمده') $wholesaleCount++;
    else $retailCount++;
    $totalDebtsSum += (float)($c['total_debt'] ?? 0);
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="customers-module-page" style="position: relative;">

    <!-- Top Action Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
        <div>
            <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-users" style="color: #5271ff;"></i>
                <?= _t('Customers & Accounts', 'باشگاه مشتریان و حسابات', 'د پېرودونکو او حسابونو کلب') ?>
                <?php if ($isLocked): ?>
                    <?= render_lock_badge('customers_module', _t('Customers Module Locked', 'بخش مشتریان قفل است', 'د پېرودونکو برخه قفل ده')) ?>
                <?php endif; ?>
            </h3>
            <span style="font-size: 12px; color: #64748b;"><?= _t('Manage wholesale & retail buyers, credit balances, and purchase history.', 'مدیریت کامل خریداران عمده و پرچون، استعلام مطالبات و سابقه معاملات', 'د عمده او پرچون پېرودونکو، پورونو او راکړو ورکړو مدیریت.') ?></span>
        </div>

        <div style="display: flex; gap: 10px; align-items: center;">
            <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('addCustomerModal').style.display='flex';">
                <i class="fa-solid fa-user-plus ml-1"></i> <?= _t('Add New Customer', 'ثبت مشتری جدید', 'نوی پېرودونکی ثبتول') ?>
            </button>
            <?php if ($isLocked): ?>
                <button type="button" onclick="showLockModal('customers_module', 'Customers Module', 'بخش مشتریان');" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-lock ml-1 text-amber-500"></i> <?= _t('Locked via Office 3', 'قفل شده از دفتر سه', 'د دفتر سه لخوا بند') ?>
                </button>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>modules/debts.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-hand-holding-dollar ml-1"></i> <?= _t('View Debts', 'مشاهده قرضه‌ها', 'پورونه کتل') ?>
            </a>
        </div>
    </div>

    <?php if ($isLocked): ?>
        <div style="background: #fffbeb; border: 1px solid #fef3c7; border-inline-start: 4px solid #f59e0b; border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-lock" style="color: #d97706; font-size: 16px;"></i>
                <span style="font-size: 12.5px; font-weight: 700; color: #92400e;">
                    <?= _t('Customers module is currently locked. Access is managed exclusively by the administrator in Office 3.', 'ماژول مشتریان در حال حاضر قفل است. کنترول دسترسی فقط از طریق دفتر سه (Office 3) انجام می‌شود.', 'د پېرودونکو برخه اوس قفل ده. لاسرسی یوازې د دفتر سه (Office 3) له لارې کنترولیږي.') ?>
                </span>
            </div>
            <button type="button" onclick="showLockModal('customers_module', 'Customers Module', 'بخش مشتریان');" class="btn btn-sm btn-secondary" style="font-size: 11.5px; color: #b45309; border-color: #fcd34d;">
                <i class="fa-solid fa-shield-halved ml-1"></i> <?= _t('Access Info', 'اطلاعات دسترسی', 'د لاسرسي معلومات') ?>
            </button>
        </div>
    <?php endif; ?>

    <!-- Summary Metrics -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 20px;">
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title"><?= _t('Total Customers', 'مجموع مشتریان ثبت شده', 'ټول ثبت شوي پېرودونکي') ?></span>
                <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
            </div>
            <div class="stat-value"><?= $currentLang === 'en' ? $totalCustCount : to_persian_num($totalCustCount) ?> <span style="font-size: 12px; font-weight: 500; color: #94a3b8;"><?= _t('accounts', 'نفر', 'کسان') ?></span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title"><?= _t('Wholesale Buyers', 'مشتریان خریدار عمده', 'عمده پېرودونکي') ?></span>
                <div class="stat-icon green"><i class="fa-solid fa-building"></i></div>
            </div>
            <div class="stat-value" style="color: #16a34a;"><?= $currentLang === 'en' ? $wholesaleCount : to_persian_num($wholesaleCount) ?> <span style="font-size: 12px; font-weight: 500; color: #94a3b8;"><?= _t('accounts', 'شخص/شرکت', 'حسابه') ?></span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title"><?= _t('Retail Customers', 'مشتریان پرچون عادی', 'پرچون پېرودونکي') ?></span>
                <div class="stat-icon purple"><i class="fa-solid fa-user"></i></div>
            </div>
            <div class="stat-value" style="color: #7e22ce;"><?= $currentLang === 'en' ? $retailCount : to_persian_num($retailCount) ?> <span style="font-size: 12px; font-weight: 500; color: #94a3b8;"><?= _t('accounts', 'نفر', 'کسان') ?></span></div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title"><?= _t('Total Outstanding Credit', 'مجموع طلبات معوقه از مشتریان', 'پر پېرودونکو ټول پاتې پور') ?></span>
                <div class="stat-icon amber"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            </div>
            <div class="stat-value" style="color: #d97706;"><?= format_money($totalDebtsSum) ?></div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card" style="margin-bottom: 20px; padding: 14px 18px;">
        <form method="GET" action="" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
            <div style="flex: 1; min-width: 220px; position: relative;">
                <input type="text" name="search" value="<?= sanitize($search) ?>" class="form-control" placeholder="<?= _t('Search by name, phone, company...', 'جستجوی نام، شماره تماس، نام شرکت...', 'د نوم، شمېرې یا شرکت لټون...') ?>" style="font-size: 12.5px;">
            </div>
            <div style="width: 170px;">
                <select name="type" class="form-control" style="font-size: 12.5px;" onchange="this.form.submit();">
                    <option value=""><?= _t('All Customer Types', 'همه انواع مشتری', 'د پېرودونکو ټول ډولونه') ?></option>
                    <option value="عمده" <?= $filterType === 'عمده' ? 'selected' : '' ?>><?= _t('Wholesale Buyers', 'خریداران عمده', 'عمده پېرودونکي') ?></option>
                    <option value="پرچون" <?= $filterType === 'پرچون' ? 'selected' : '' ?>><?= _t('Retail Buyers', 'خریداران پرچون', 'پرچون پېرودونکي') ?></option>
                    <option value="همکار" <?= $filterType === 'همکار' ? 'selected' : '' ?>><?= _t('Trade Partners', 'همکاران تجارتی', 'سوداګریز همکاران') ?></option>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary btn-sm" style="font-size: 12.5px;">
                <i class="fa-solid fa-filter ml-1"></i> <?= __('filter') ?>
            </button>
            <?php if (!empty($search) || !empty($filterType)): ?>
                <a href="<?= BASE_URL ?>modules/customers.php" class="btn btn-secondary btn-sm" style="color: #ef4444; font-size: 12px;">
                    <i class="fa-solid fa-xmark ml-1"></i> <?= _t('Clear Filter', 'پاک کردن فیلتر', 'فلټر پاکول') ?>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Customers Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table" style="font-size: 13px;">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">#</th>
                        <th><?= _t('Customer Name', 'نام و تخلص مشتری', 'د پېرودونکي نوم') ?></th>
                        <th><?= _t('Phone Number', 'شماره تماس', 'د اړیکې شمېره') ?></th>
                        <th><?= _t('Type', 'نوعیت مشتری', 'ډول') ?></th>
                        <th><?= _t('Company / Location', 'شرکت / موقعیت', 'شرکت / پته') ?></th>
                        <th><?= _t('Total Purchases', 'مجموع خریدها', 'ټول پېرودونه') ?></th>
                        <th><?= _t('Remaining Balance', 'قرضه باقی‌مانده', 'پاتې پور') ?></th>
                        <th style="text-align: center; width: 140px;"><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customersList)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 30px; color: #94a3b8;">
                                <i class="fa-solid fa-users-slash" style="font-size: 32px; margin-bottom: 8px; display: block; opacity: 0.5;"></i>
                                <?= _t('No customers found in the system.', 'هیچ مشتری در سیستم یافت نشد.', 'په سیسټم کې هیڅ پېرودونکی ونه موندل شو.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $cIndex = 1; foreach ($customersList as $cust): ?>
                            <tr>
                                <td style="text-align: center; color: #64748b;"><?= $currentLang === 'en' ? ($cIndex++) : to_persian_num($cIndex++) ?></td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a;"><?= sanitize($cust['name']) ?></div>
                                    <?php if (!empty($cust['notes'])): ?>
                                        <span style="font-size: 11px; color: #64748b;"><?= sanitize($cust['notes']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($cust['phone'])): ?>
                                        <a href="tel:<?= sanitize($cust['phone']) ?>" style="color: #2563eb; font-family: monospace; font-size: 12px; direction: ltr; display: inline-block;">
                                            <i class="fa-solid fa-phone mr-1" style="font-size: 10px;"></i> <?= sanitize($cust['phone']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #94a3b8; font-size: 11px;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (($cust['customer_type'] ?? '') === 'عمده'): ?>
                                        <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc; font-size: 11px;"><?= _t('Wholesale', 'عمده', 'عمده') ?></span>
                                    <?php elseif (($cust['customer_type'] ?? '') === 'همکار'): ?>
                                        <span class="badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; font-size: 11px;"><?= _t('Trade Partner', 'همکار', 'همکار') ?></span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 11px;"><?= _t('Retail', 'پرچون', 'پرچون') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-size: 12px; color: #334155;"><?= sanitize($cust['company'] ?: $cust['address'] ?: '-') ?></div>
                                </td>
                                <td style="font-weight: 700; color: #0f172a;">
                                    <?= format_money($cust['total_sales']) ?>
                                </td>
                                <td>
                                    <?php if ((float)$cust['total_debt'] > 0): ?>
                                        <span style="color: #ef4444; font-weight: 700;"><?= format_money($cust['total_debt']) ?></span>
                                    <?php else: ?>
                                        <span style="color: #10b981; font-size: 11.5px; font-weight: 600;"><?= _t('Settled', 'تسویه کامل', 'بشپړ تصفیه') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; justify-content: center; gap: 6px;">
                                        <a href="<?= BASE_URL ?>modules/debts.php?q=<?= urlencode($cust['name']) ?>" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 11px;" title="<?= _t('Debt Ledger', 'حساب قرضه‌ها', 'د پورونو حساب') ?>">
                                            <i class="fa-solid fa-receipt"></i>
                                        </a>
                                        <?php if (!empty($cust['phone'])): ?>
                                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $cust['phone']) ?>" target="_blank" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 11px; color: #16a34a;" title="WhatsApp">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($currentUser['role'] === 'admin'): ?>
                                            <form method="POST" action="" style="display: inline;" onsubmit="return confirm(<?= json_encode(_t('Are you sure you want to delete this customer?', 'آیا از حذف این مشتری اطمینان دارید؟', 'ایا تاسو د دې پېرودونکي په ړنګولو ډاډه یاست؟')) ?>);">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_customer">
                                                <input type="hidden" name="customer_id" value="<?= $cust['id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 11px; color: #ef4444;" title="<?= __('delete') ?>">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal: Add New Customer -->
<div id="addCustomerModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 29, 86, 0.45); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 500px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); overflow: hidden;">
        <div style="padding: 16px 20px; background: #0e2172; color: #ffffff; display: flex; justify-content: space-between; align-items: center;">
            <h4 style="margin: 0; font-size: 15px; font-weight: 700; color: #ffffff;">
                <i class="fa-solid fa-user-plus ml-1" style="color: #93c5fd;"></i> <?= _t('Add New Customer', 'ثبت مشتری جدید', 'نوی پېرودونکی ثبتول') ?>
            </h4>
            <button type="button" onclick="document.getElementById('addCustomerModal').style.display='none';" style="background: none; border: none; color: #cbd5e1; font-size: 18px; cursor: pointer;">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="" style="padding: 20px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_customer">

            <div class="form-group" style="margin-bottom: 14px;">
                <label class="form-label" style="font-size: 12.5px; font-weight: 700;"><?= _t('Customer Full Name *', 'نام و تخلص مشتری *', 'د پېرودونکي بشپړ نوم *') ?></label>
                <input type="text" name="name" class="form-control" placeholder="<?= _t('e.g. Ahmadullah Ahmadi', 'مثال: حاجی حبیب الله', 'لکه: حاجي حبیب الله') ?>" required style="font-size: 13px;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div class="form-group">
                    <label class="form-label" style="font-size: 12.5px; font-weight: 700;"><?= _t('Phone Number', 'شماره تماس', 'د اړیکې شمېره') ?></label>
                    <input type="text" name="phone" class="form-control" placeholder="07xxxxxxxx" style="font-size: 13px; direction: ltr;">
                </div>
                <div class="form-group">
                    <label class="form-label" style="font-size: 12.5px; font-weight: 700;"><?= _t('Customer Type', 'نوعیت مشتری', 'د پېرودونکي ډول') ?></label>
                    <select name="customer_type" class="form-control" style="font-size: 13px;">
                        <option value="پرچون"><?= _t('Retail (Regular)', 'پرچون (عادی)', 'پرچون (عادي)') ?></option>
                        <option value="عمده"><?= _t('Wholesale (Trade)', 'عمده (تجارتی)', 'عمده (سوداګریز)') ?></option>
                        <option value="همکار"><?= _t('Trade Partner', 'همکار صنف', 'صنفي همکار') ?></option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label class="form-label" style="font-size: 12.5px; font-weight: 700;"><?= _t('Company / Store Name', 'نام شرکت / فروشگاه / برند', 'د شرکت / هټۍ نوم') ?></label>
                <input type="text" name="company" class="form-control" placeholder="<?= _t('e.g. Ariana Trading Co.', 'مثال: فروشگاه برادران افغان', 'لکه: افغان سوداګریز شرکت') ?>" style="font-size: 13px;">
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label class="form-label" style="font-size: 12.5px; font-weight: 700;"><?= _t('Address / Location', 'آدرس یا موقعیت', 'پته یا ځای') ?></label>
                <input type="text" name="address" class="form-control" placeholder="<?= _t('City, Market, Shop #...', 'کابل، سرای شهزاده یا دکان...', 'کابل، بازار یا هټۍ...') ?>" style="font-size: 13px;">
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label class="form-label" style="font-size: 12.5px; font-weight: 700;"><?= _t('Additional Notes', 'یادداشت تکمیلی', 'اضافي یادښت') ?></label>
                <textarea name="notes" class="form-control" rows="2" placeholder="<?= _t('Credit limit, payment terms, or notes...', 'یادداشت در مورد اعتبار، شرایط تسویه یا سابقه مشتری...', 'د اعتبار یا تصفیې شرایط...') ?>" style="font-size: 12.5px;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('addCustomerModal').style.display='none';">
                    <?= __('cancel') ?>
                </button>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-check ml-1"></i> <?= _t('Save Customer', 'ثبت و ذخیره مشتری', 'پېرودونکی خوندي کړئ') ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
