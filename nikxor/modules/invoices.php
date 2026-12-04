<?php
/**
 * NiKXor - Business & Accounting Management System
 * Sales Bills Archive
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();
$currentUser = auth_user();

$pageTitle = _t('Invoices Archive', 'آرشیف بل ها', 'د بلونو آرشیف');

// Handle Actions (Single Delete, Bulk Delete, Edit Invoice)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash(_t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!'), 'danger');
        redirect(BASE_URL . 'modules/invoices.php');
    }

    // 1. Single Delete Invoice
    if ($_POST['action'] === 'delete_invoice') {
        $delId = (int)($_POST['invoice_id'] ?? 0);
        if ($delId > 0) {
            try {
                $pdo->beginTransaction();
                $inv = $pdo->query("SELECT invoice_no FROM sales WHERE id = " . (int)$delId)->fetch();
                $invNo = $inv ? $inv['invoice_no'] : "#{$delId}";

                $pdo->exec("DELETE FROM installments WHERE debt_id IN (SELECT id FROM debts WHERE sale_id = {$delId})");
                $pdo->exec("DELETE FROM debts WHERE sale_id = {$delId}");
                $pdo->exec("DELETE FROM sale_items WHERE sale_id = {$delId}");
                $pdo->exec("DELETE FROM sales WHERE id = {$delId}");
                $pdo->commit();

                log_activity($currentUser['id'], 'حذف بل فروش', "حذف بل {$invNo}");
                set_flash(_t("Invoice {$invNo} deleted successfully.", "بل {$invNo} با موفقیت حذف گردید.", "بل {$invNo} په بریالیتوب ړنګ شو."), 'success');
            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash(_t('Error deleting invoice: ', 'خطا در حذف بل: ', 'د بل په ړنګولو کې تېروتنه: ') . $e->getMessage(), 'danger');
            }
        }
        redirect(BASE_URL . 'modules/invoices.php');
    }

    // 2. Bulk Delete Invoices
    if ($_POST['action'] === 'bulk_delete_invoices') {
        $selectedIds = $_POST['selected_ids'] ?? [];
        if (!is_array($selectedIds) || empty($selectedIds)) {
            set_flash(_t('No invoice selected for deletion.', 'هیچ بلی برای حذف انتخاب نشده است.', 'د ړنګولو لپاره هیڅ بل نه دی ټاکل شوی.'), 'warning');
            redirect(BASE_URL . 'modules/invoices.php');
        }

        $validIds = array_values(array_filter(array_map('intval', $selectedIds), fn($id) => $id > 0));
        if (empty($validIds)) {
            set_flash(_t('Submitted IDs are invalid.', 'شناسه‌های ارسالی معتبر نمی‌باشند.', 'لېږل شوي پېژندونه باوري نه دي.'), 'danger');
            redirect(BASE_URL . 'modules/invoices.php');
        }

        $placeholders = implode(',', array_fill(0, count($validIds), '?'));
        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM installments WHERE debt_id IN (SELECT id FROM debts WHERE sale_id IN ($placeholders))")->execute($validIds);
            $pdo->prepare("DELETE FROM debts WHERE sale_id IN ($placeholders)")->execute($validIds);
            $pdo->prepare("DELETE FROM sale_items WHERE sale_id IN ($placeholders)")->execute($validIds);
            $delStmt = $pdo->prepare("DELETE FROM sales WHERE id IN ($placeholders)");
            $delStmt->execute($validIds);
            $deletedCount = $delStmt->rowCount();
            $pdo->commit();

            log_activity($currentUser['id'], 'حذف گروهی بل‌ها', "حذف {$deletedCount} بل فروش انتخاب شده");
            set_flash(_t(
                "{$deletedCount} invoice(s) deleted successfully.",
                "تعداد " . to_persian_num($deletedCount) . " بل با موفقیت حذف گردیدند.",
                "{$deletedCount} بلونه په بریالیتوب سره ړنګ شول."
            ), 'success');
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash(_t('Bulk delete error: ', 'خطا در حذف گروهی بل‌ها: ', 'د ډله‌ییز ړنګولو تېروتنه: ') . $e->getMessage(), 'danger');
        }
        redirect(BASE_URL . 'modules/invoices.php');
    }

    // 3. Edit Invoice
    if ($_POST['action'] === 'edit_invoice') {
        $editId = (int)($_POST['invoice_id'] ?? 0);
        $custName = trim($_POST['customer_name'] ?? '');
        $custPhone = trim($_POST['customer_phone'] ?? '');
        $paidAmt = (float)normalize_digits($_POST['paid_amount'] ?? '0');
        $payType = trim($_POST['payment_type'] ?? 'نقد');
        $notes = trim($_POST['notes'] ?? '');

        if ($editId <= 0 || empty($custName)) {
            set_flash(_t('Please enter the customer name.', 'لطفاً نام مشتری را وارد نمایید.', 'مهرباني وکړئ د پېرودونکي نوم ولیکئ.'), 'danger');
        } else {
            try {
                $cur = $pdo->query("SELECT * FROM sales WHERE id = " . (int)$editId)->fetch();
                if ($cur) {
                    $tot = (float)$cur['total_amount'];
                    $rem = max(0, $tot - $paidAmt);

                    $pdo->prepare("UPDATE sales SET 
                        customer_name = :cn,
                        customer_phone = :cp,
                        paid_amount = :pa,
                        remaining_amount = :ra,
                        payment_type = :pt,
                        notes = :nt
                        WHERE id = :id")->execute([
                        ':cn' => $custName,
                        ':cp' => $custPhone,
                        ':pa' => $paidAmt,
                        ':ra' => $rem,
                        ':pt' => $payType,
                        ':nt' => $notes,
                        ':id' => $editId
                    ]);

                    // Sync associated debt if exists
                    $dCheck = $pdo->query("SELECT id FROM debts WHERE sale_id = " . (int)$editId)->fetch();
                    if ($dCheck) {
                        $newStatus = ($rem <= 0) ? 'تسویه' : 'باز';
                        $pdo->prepare("UPDATE debts SET 
                            customer_name = :cn,
                            customer_phone = :cp,
                            paid_amount = :pa,
                            remaining_amount = :ra,
                            status = :st
                            WHERE id = :did")->execute([
                            ':cn' => $custName,
                            ':cp' => $custPhone,
                            ':pa' => $paidAmt,
                            ':ra' => $rem,
                            ':st' => $newStatus,
                            ':did' => $dCheck['id']
                        ]);
                    }

                    log_activity($currentUser['id'], 'ویرایش بل فروش', "ویرایش بل {$cur['invoice_no']}");
                    set_flash(_t("Invoice {$cur['invoice_no']} updated successfully.", "بل {$cur['invoice_no']} با موفقیت ویرایش گردید.", "بل {$cur['invoice_no']} په بریالیتوب سم شو."), 'success');
                }
            } catch (Exception $e) {
                set_flash(_t('Error updating invoice: ', 'خطا در ویرایش بل: ', 'د بل په سمولو کې تېروتنه: ') . $e->getMessage(), 'danger');
            }
        }
        redirect(BASE_URL . 'modules/invoices.php');
    }
}

// Filter parameters
$search    = trim($_GET['search'] ?? '');
$dateFrom  = trim($_GET['date_from'] ?? '');
$dateTo    = trim($_GET['date_to'] ?? '');
$status    = trim($_GET['status'] ?? 'all');

// Build query
$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(s.invoice_no LIKE :search OR s.customer_name LIKE :search OR s.customer_phone LIKE :search)";
    $params[':search'] = "%{$search}%";
}

if ($dateFrom !== '') {
    $where[] = "DATE(s.created_at) >= :date_from";
    $params[':date_from'] = $dateFrom;
}

if ($dateTo !== '') {
    $where[] = "DATE(s.created_at) <= :date_to";
    $params[':date_to'] = $dateTo;
}

if ($status === 'cash') {
    $where[] = "s.remaining_amount <= 0";
} elseif ($status === 'debt') {
    $where[] = "s.remaining_amount > 0";
} elseif ($status === 'installment') {
    $where[] = "(s.payment_type = 'اقساط' OR s.payment_type = 'installment')";
}

$whereSql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Summary counts
$summaryQuery = "SELECT 
    COUNT(s.id) as total_invoices,
    COALESCE(SUM(s.total_amount), 0) as grand_total_sales,
    COALESCE(SUM(s.paid_amount), 0) as total_paid,
    COALESCE(SUM(s.remaining_amount), 0) as total_remaining_debt
    FROM sales s
    {$whereSql}";

$sumStmt = $pdo->prepare($summaryQuery);
$sumStmt->execute($params);
$summary = $sumStmt->fetch() ?: [
    'total_invoices' => 0,
    'grand_total_sales' => 0,
    'total_paid' => 0,
    'total_remaining_debt' => 0
];

// Fetch Invoices
$invoicesQuery = "SELECT s.*, u.fullname as staff_name,
    (SELECT COUNT(id) FROM sale_items WHERE sale_id = s.id) as total_items_count
    FROM sales s
    LEFT JOIN users u ON s.created_by = u.id
    {$whereSql}
    ORDER BY s.id DESC
    LIMIT 250";

$invStmt = $pdo->prepare($invoicesQuery);
$invStmt->execute($params);
$invoices = $invStmt->fetchAll();

// Pre-load items safely for each invoice
$invoiceIds = array_column($invoices, 'id');
$itemsBySale = [];
if (!empty($invoiceIds)) {
    $inPlaceholders = implode(',', array_fill(0, count($invoiceIds), '?'));
    $itemsStmt = $pdo->prepare("SELECT sale_id, product_name, quantity, total_price FROM sale_items WHERE sale_id IN ($inPlaceholders)");
    $itemsStmt->execute($invoiceIds);
    while ($it = $itemsStmt->fetch()) {
        $itemsBySale[$it['sale_id']][] = display_seeded_text($it['product_name']) . ' (' . display_qty_unit((int)$it['quantity']) . ')';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 20px;">
        <div>
            <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-receipt text-primary"></i>
                <?= _t('Sales Invoices Archive', 'آرشیف بل‌های فروش', 'د پلور بلونو آرشیف') ?>
            </h1>
            <p style="color: #64748b; font-size: 13px; margin: 4px 0 0 0;">
                <?= _t('Manage, search, and reprint sales invoices by date, customer, and items.', 'مدیریت، جستجو و چاپ مجدد تمام بل‌های فروش صادر شده مطابق تاریخ، مشخصات و نام خریدار', 'د نېټې، مشخصاتو او د پېرودونکي نوم له مخې د پلورل شوو بلونو لټون او چاپ.') ?>
            </p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="<?= BASE_URL ?>modules/sales.php" class="btn btn-primary" style="padding: 8px 16px;">
                <i class="fa-solid fa-plus ml-1"></i> <?= __('btn_new_sale') ?>
            </a>
            <button onclick="window.print()" class="btn btn-secondary" style="padding: 8px 16px;">
                <i class="fa-solid fa-print ml-1"></i> <?= __('report_print_btn') ?>
            </button>
        </div>
    </div>

    <!-- SUMMARY METRICS -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; text-align: center;">
            <div style="font-size: 12px; color: #64748b; font-weight: 600; margin-bottom: 4px;"><?= _t('Total Invoices', 'تعداد کل بل‌ها', 'ټول بلونه') ?></div>
            <div style="font-size: 22px; font-weight: 800; color: #0284c7;"><?= to_persian_num(number_format((int)$summary['total_invoices'])) ?> <span style="font-size: 12px; font-weight: normal;"><?= _t('bills', 'بل', 'بله') ?></span></div>
        </div>
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 16px; text-align: center;">
            <div style="font-size: 12px; color: #166534; font-weight: 600; margin-bottom: 4px;"><?= __('report_gross_sales') ?></div>
            <div style="font-size: 20px; font-weight: 800; color: #15803d;"><?= format_money($summary['grand_total_sales']) ?></div>
        </div>
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 16px; text-align: center;">
            <div style="font-size: 12px; color: #1e40af; font-weight: 600; margin-bottom: 4px;"><?= _t('Total Cash Received', 'مجموع نقدی دریافت شده', 'ټولې ترلاسه شوې نغدې پیسې') ?></div>
            <div style="font-size: 20px; font-weight: 800; color: #1d4ed8;"><?= format_money($summary['total_paid']) ?></div>
        </div>
        <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 12px; padding: 16px; text-align: center;">
            <div style="font-size: 12px; color: #9f1239; font-weight: 600; margin-bottom: 4px;"><?= __('total_receivables_stat') ?></div>
            <div style="font-size: 20px; font-weight: 800; color: #be123c;"><?= format_money($summary['total_remaining_debt']) ?></div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <form method="GET" action="" style="background: #f1f5f9; padding: 16px; border-radius: 10px; margin-bottom: 20px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; align-items: flex-end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 12px; font-weight: 700;"><?= _t('Invoice # or Customer Name/Phone:', 'شماره بل یا نام/شماره مشتری:', 'د بل شمېره یا د پېرودونکي نوم/تلیفون:') ?></label>
                <input type="text" name="search" class="form-control" placeholder="<?= _t('e.g. INV-101 or Ahmad...', 'مثلاً: INV یا احمد...', 'لکه: INV یا احمد...') ?>" value="<?= sanitize($search) ?>">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 12px; font-weight: 700;"><?= __('report_start_date') ?></label>
                <input type="date" name="date_from" class="form-control" value="<?= sanitize($dateFrom) ?>">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 12px; font-weight: 700;"><?= __('report_end_date') ?></label>
                <input type="date" name="date_to" class="form-control" value="<?= sanitize($dateTo) ?>">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 12px; font-weight: 700;"><?= __('invoice_filter_payment') ?></label>
                <select name="status" class="form-control">
                    <option value="all" <?= ($status === 'all') ? 'selected' : '' ?>><?= _t('All Payment Types', 'همه وضعیت‌ها', 'ټول حالتونه') ?></option>
                    <option value="cash" <?= ($status === 'cash') ? 'selected' : '' ?>><?= _t('Cash Only', 'فقط نقدی', 'یوازې نغد') ?></option>
                    <option value="debt" <?= ($status === 'debt') ? 'selected' : '' ?>><?= _t('With Loan / Credit', 'دارای قرضه', 'له پور سره') ?></option>
                    <option value="installment" <?= ($status === 'installment') ? 'selected' : '' ?>><?= _t('Installments', 'اقساطی', 'په قسطونو') ?></option>
                </select>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary" style="flex: 1; padding: 9px;">
                    <i class="fa-solid fa-filter ml-1"></i> <?= __('filter') ?>
                </button>
                <a href="<?= BASE_URL ?>modules/invoices.php" class="btn btn-secondary" style="padding: 9px;" title="<?= _t('Reset', 'بازنشانی', 'بیا تنظیمول') ?>">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            </div>
        </div>
    </form>

    <!-- BULK SELECTION ACTION BAR -->
    <div id="invBulkActionBar" class="card" style="display: none; background: #eff6ff; border: 1.5px solid #3b82f6; margin-bottom: 16px; padding: 12px 18px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.12);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <span style="font-weight: 800; color: #1e3a8a; font-size: 14px;">
                    <i class="fa-solid fa-square-check text-blue-600 ml-1"></i> <span id="invSelectedCountText"><?= to_persian_num(0) ?></span> <?= $currentLang === 'en' ? 'Invoices Selected' : ($currentLang === 'ps' ? 'بلونه وټاکل شول' : 'بل انتخاب گردید') ?>
                </span>
                <button type="button" onclick="selectAllInvRows(true)" class="btn btn-sm btn-secondary" style="background: #ffffff;">
                    <i class="fa-solid fa-list-check ml-1"></i> <?= $currentLang === 'en' ? 'Select All' : ($currentLang === 'ps' ? 'ټول ټاکل' : 'انتخاب همه') ?>
                </button>
                <button type="button" onclick="selectAllInvRows(false)" class="btn btn-sm btn-secondary" style="background: #ffffff;">
                    <i class="fa-solid fa-xmark ml-1"></i> <?= $currentLang === 'en' ? 'Deselect All' : ($currentLang === 'ps' ? 'ټول ناټاکل' : 'لغو انتخاب‌ها') ?>
                </button>
            </div>
            <div>
                <button type="button" onclick="confirmBulkDeleteInvoices()" class="btn btn-danger btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
                    <i class="fa-solid fa-trash-can"></i> <?= $currentLang === 'en' ? 'Delete Selected Invoices' : ($currentLang === 'ps' ? 'ټاکل شوي بلونه ړنګول' : 'حذف بل‌های انتخاب شده') ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Hidden Form for Bulk Deletion of Invoices -->
    <form id="invBulkDeleteForm" method="POST" action="" style="display: none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="bulk_delete_invoices">
        <div id="invBulkDeleteInputsContainer"></div>
    </form>

    <!-- INVOICES TABLE -->
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 38px; text-align: center;">
                        <input type="checkbox" id="selectAllInvoicesHeader" onchange="toggleAllInvoices(this)" title="<?= _t('Select All', 'انتخاب همه', 'ټول ټاکل') ?>">
                    </th>
                    <th style="width: 45px; text-align: center;">#</th>
                    <th><?= __('invoice_number_col') ?></th>
                    <th><?= __('invoice_date_col') ?></th>
                    <th><?= __('invoice_customer_col') ?></th>
                    <th><?= __('invoice_items_label') ?></th>
                    <th style="text-align: center;"><?= __('invoice_total_col') ?></th>
                    <th style="text-align: center;"><?= __('debt_paid_amount') ?></th>
                    <th style="text-align: center;"><?= __('debt_remaining_amount') ?></th>
                    <th style="text-align: center;"><?= __('invoice_filter_payment') ?></th>
                    <th style="text-align: center; min-width: 220px;"><?= __('actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr>
                        <td colspan="11" style="text-align: center; padding: 36px 12px; color: #94a3b8;">
                            <i class="fa-solid fa-folder-open" style="font-size: 32px; display: block; margin-bottom: 8px; color: #cbd5e1;"></i>
                            <?= $currentLang === 'en' ? 'No invoices found matching your filters.' : ($currentLang === 'ps' ? 'له فلټر سره سم بل ونه موندل شو.' : 'هیچ بلی مطابق فیلترهای وارد شده یافت نشد.') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($invoices as $idx => $inv): 
                        $hasDebt = ((float)$inv['remaining_amount'] > 0);
                        $itemsText = !empty($itemsBySale[$inv['id']]) ? implode('، ', $itemsBySale[$inv['id']]) : ($currentLang === 'en' ? 'No items' : ($currentLang === 'ps' ? 'بې جنسه' : 'بدون اقلام'));
                    ?>
                        <tr>
                            <td style="text-align: center;">
                                <input type="checkbox" class="inv-chk" value="<?= $inv['id'] ?>" onchange="updateInvBulkBar()">
                            </td>
                            <td style="text-align: center; font-weight: 700; color: #64748b;"><?= to_persian_num($idx + 1) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>print/invoice.php?id=<?= $inv['id'] ?>" target="_blank" style="font-weight: 800; color: #0284c7; text-decoration: none; display: flex; align-items: center; gap: 4px;">
                                    <i class="fa-solid fa-file-lines"></i>
                                    <span><?= sanitize($inv['invoice_no']) ?></span>
                                </a>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #1e293b; font-size: 13px;">
                                    <?= to_persian_num(date('Y/m/d', strtotime($inv['created_at']))) ?>
                                </div>
                                <div style="font-size: 11px; color: #64748b;">
                                    <?= to_persian_num(date('H:i:s', strtotime($inv['created_at']))) ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a; font-size: 13.5px;">
                                    <?= sanitize(display_seeded_text($inv['customer_name'])) ?>
                                </div>
                                <?php if (!empty($inv['customer_phone'])): ?>
                                    <div style="font-size: 11.5px; color: #475569; direction: ltr; text-align: right;">
                                        <i class="fa-solid fa-phone" style="font-size: 10px;"></i> <?= sanitize($inv['customer_phone']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-size: 12.5px; color: #334155; max-width: 320px; line-height: 1.5;">
                                    <?= sanitize($itemsText) ?>
                                </div>
                                <span class="badge badge-secondary" style="font-size: 10px; margin-top: 4px;">
                                    <?= display_item_count((int)$inv['total_items_count']) ?>
                                </span>
                            </td>
                            <td style="text-align: center; font-weight: 800; color: #0f172a; font-size: 13.5px;">
                                <?= format_money($inv['total_amount'], false) ?>
                            </td>
                            <td style="text-align: center; font-weight: 700; color: #16a34a; font-size: 13px;">
                                <?= format_money($inv['paid_amount'], false) ?>
                            </td>
                            <td style="text-align: center; font-weight: 700; color: <?= $hasDebt ? '#e11d48' : '#64748b' ?>; font-size: 13px;">
                                <?= $hasDebt ? format_money($inv['remaining_amount'], false) : ($currentLang === 'en' ? '0' : '۰') ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($inv['payment_type'] === 'اقساط' || $inv['payment_type'] === 'installment' || $inv['payment_type'] === 'قسط وار'): ?>
                                    <span class="badge" style="background: #fef3c7; color: #b45309;"><?= display_payment_type('قسط وار') ?></span>
                                <?php elseif ($hasDebt): ?>
                                    <span class="badge badge-danger"><?= display_payment_type('قرض') ?></span>
                                <?php else: ?>
                                    <span class="badge badge-success"><?= display_payment_type('نقد') ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 4px; justify-content: center; align-items: center; flex-wrap: wrap;">
                                    <a href="<?= BASE_URL ?>print/invoice.php?id=<?= $inv['id'] ?>" target="_blank" class="btn btn-sm btn-primary" title="<?= _t('Print & Save PDF', 'پرینت و ذخیره PDF', 'چاپ او PDF خوندي کول') ?>" style="padding: 4px 8px;">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>print/invoice.php?id=<?= $inv['id'] ?>&export=doc" class="btn btn-sm btn-secondary" title="<?= _t('Download Word (.doc)', 'دانلود نسخه ورد (.doc)', 'د Word بڼه ډاونلوډ (.doc)') ?>" style="padding: 4px 8px;">
                                        <i class="fa-solid fa-file-word"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-secondary" style="padding: 4px 8px;"
                                            onclick='openEditInvoiceModal(<?= json_encode([
                                                'id' => (int)$inv['id'],
                                                'invoice_no' => $inv['invoice_no'],
                                                'customer_name' => $inv['customer_name'],
                                                'customer_phone' => $inv['customer_phone'] ?? '',
                                                'total_amount' => (float)$inv['total_amount'],
                                                'paid_amount' => (float)$inv['paid_amount'],
                                                'payment_type' => $inv['payment_type'],
                                                'notes' => $inv['notes'] ?? ''
                                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>);'
                                            title="<?= _t('Edit Invoice', 'ویرایش مشخصات بل', 'د بل مشخصات سمول') ?>">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form method="POST" action="" onsubmit="return confirm(<?= json_encode(_t('Are you sure you want to delete this invoice? Linked items and debts will also be removed.', 'آیا از حذف این بل فروش اطمینان کامل دارید؟ اقلام و حساب قرضه متصل به آن نیز حذف خواهد شد.', 'ایا تاسو د دې بل په ړنګولو ډاډه یاست؟ تړلي توکي او پورونه به هم ړنګ شي.')) ?>);" style="display: inline; margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_invoice">
                                        <input type="hidden" name="invoice_id" value="<?= $inv['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" style="padding: 4px 8px;" title="<?= __('delete') ?>">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Edit Invoice (ویرایش بل فروش) -->
<div id="editInvoiceModal" class="feature-modal-backdrop" onclick="if(event.target === this) closeEditInvoiceModal();">
    <div class="feature-modal-box" style="max-width: 500px; text-align: <?= $currentDir === 'rtl' ? 'right' : 'left' ?>; direction: <?= $currentDir ?>;">
        <button type="button" class="feature-modal-close" onclick="closeEditInvoiceModal();">&times;</button>
        <h3 style="font-size: 16px; font-weight: 800; margin-bottom: 16px; color: #0f172a;">
            <i class="fa-solid fa-pen-to-square ml-1" style="color: #0284c7;"></i> <?= _t('Edit Invoice', 'ویرایش مشخصات بل', 'د بل سمول') ?> <span id="editInvNumber" style="color: #0284c7;"></span>
        </h3>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit_invoice">
            <input type="hidden" name="invoice_id" id="editInvId" value="0">

            <div style="background: #f8fafc; padding: 10px 14px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 12px; font-size: 13px;">
                <?= __('invoice_total_col') ?>: <strong id="editInvTotalText" style="color: #0f172a;">0</strong> <?= get_currency_label() ?>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div class="form-group">
                    <label class="form-label"><?= __('invoice_customer_col') ?>:</label>
                    <input type="text" name="customer_name" id="editInvCustomerName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= __('customer_phone_label') ?>:</label>
                    <input type="text" name="customer_phone" id="editInvCustomerPhone" class="form-control numeric-input">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div class="form-group">
                    <label class="form-label"><?= __('debt_paid_amount') ?> (<?= get_currency_label() ?>):</label>
                    <input type="number" step="any" name="paid_amount" id="editInvPaidAmount" class="form-control numeric-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= __('invoice_filter_payment') ?>:</label>
                    <select name="payment_type" id="editInvPaymentType" class="form-control">
                        <option value="نقد"><?= display_payment_type('نقد') ?></option>
                        <option value="قرض"><?= display_payment_type('قرض') ?></option>
                        <option value="قسط وار"><?= display_payment_type('قسط وار') ?></option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 16px;">
                <label class="form-label"><?= _t('Invoice Notes:', 'یادداشت بل:', 'د بل یادښت:') ?></label>
                <input type="text" name="notes" id="editInvNotes" class="form-control">
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary" style="flex: 1; justify-content: center; padding: 10px;">
                    <i class="fa-solid fa-check ml-1"></i> <?= __('save') ?>
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeEditInvoiceModal();">
                    <?= __('cancel') ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const INV_LANG = <?= json_encode($currentLang) ?>;
const INV_MSG_SELECT_ONE = <?= json_encode(_t('Please select at least one invoice to delete.', 'لطفاً حداقل یک بل را برای حذف انتخاب نمایید.', 'مهرباني وکړئ د ړنګولو لپاره لږ تر لږه یو بل وټاکئ.')) ?>;
const INV_MSG_BULK_CONFIRM = <?= json_encode(_t('Are you sure you want to delete the selected invoices? Linked items and debts will also be deleted.', 'آیا از حذف گروهی بل‌های انتخاب شده اطمینان کامل دارید؟ اقلام و حسابات قرضه متصل به این بل‌ها نیز حذف خواهند شد.', 'ایا تاسو د ټاکل شوو بلونو په ډله‌ییز ړنګولو ډاډه یاست؟ تړلي توکي او پورونه به هم ړنګ شي.')) ?>;

// Bulk Selection Logic for Invoices
function toggleAllInvoices(headerMaster) {
    const checkboxes = document.querySelectorAll('.inv-chk');
    checkboxes.forEach(cb => cb.checked = headerMaster.checked);
    updateInvBulkBar();
}

function selectAllInvRows(checkAll) {
    const checkboxes = document.querySelectorAll('.inv-chk');
    checkboxes.forEach(cb => cb.checked = checkAll);
    const master = document.getElementById('selectAllInvoicesHeader');
    if (master) master.checked = checkAll;
    updateInvBulkBar();
}

function updateInvBulkBar() {
    const checkboxes = document.querySelectorAll('.inv-chk:checked');
    const bar = document.getElementById('invBulkActionBar');
    const countText = document.getElementById('invSelectedCountText');
    const count = checkboxes.length;

    if (count > 0) {
        bar.style.display = 'block';
        countText.textContent = INV_LANG === 'en' ? count.toLocaleString('en-US') : count.toLocaleString('fa-IR');
    } else {
        bar.style.display = 'none';
    }
}

function confirmBulkDeleteInvoices() {
    const checkboxes = document.querySelectorAll('.inv-chk:checked');
    if (checkboxes.length === 0) {
        alert(INV_MSG_SELECT_ONE);
        return;
    }

    if (!confirm(INV_MSG_BULK_CONFIRM)) {
        return;
    }

    const container = document.getElementById('invBulkDeleteInputsContainer');
    container.innerHTML = '';
    checkboxes.forEach(cb => {
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'selected_ids[]';
        hidden.value = cb.value;
        container.appendChild(hidden);
    });

    document.getElementById('invBulkDeleteForm').submit();
}

// Edit Modal
function openEditInvoiceModal(data) {
    document.getElementById('editInvId').value = data.id;
    document.getElementById('editInvNumber').textContent = '(' + (data.invoice_no || '') + ')';
    document.getElementById('editInvTotalText').textContent = Number(data.total_amount || 0).toLocaleString('en-US');
    document.getElementById('editInvCustomerName').value = data.customer_name || '';
    document.getElementById('editInvCustomerPhone').value = data.customer_phone || '';
    document.getElementById('editInvPaidAmount').value = data.paid_amount || 0;
    document.getElementById('editInvPaymentType').value = data.payment_type || 'نقد';
    document.getElementById('editInvNotes').value = data.notes || '';
    document.getElementById('editInvoiceModal').style.display = 'flex';
}

function closeEditInvoiceModal() {
    document.getElementById('editInvoiceModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
