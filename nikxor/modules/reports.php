<?php
/**
 * NiKXor - Business & Accounting Management System
 * Comprehensive Financial & Sales Reports
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();

$pageTitle = _t('Financial & Accounting Reports', 'گزارشات مالی و حسابداری تجارت', 'مالي او محاسبوي راپورونه');
require_once __DIR__ . '/../includes/header.php';

$currencyLabel = get_currency_label();

// Date range filters
$quick = $_GET['quick'] ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

if ($quick === 'today') {
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d');
} elseif ($quick === 'this_week') {
    $startDate = date('Y-m-d', strtotime('-6 days'));
    $endDate = date('Y-m-d');
} elseif ($quick === 'this_month') {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
} elseif (empty($startDate) && empty($endDate)) {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
}

// Queries with date filters (100% preserved)
$saleParams = [':s' => $startDate . ' 00:00:00', ':e' => $endDate . ' 23:59:59'];

// Sales stats in period
$salesStmt = $pdo->prepare("SELECT 
    COUNT(*) AS total_invoices,
    SUM(total_amount) AS total_sales_amount,
    SUM(paid_amount) AS total_paid_amount,
    SUM(remaining_amount) AS total_remaining_amount,
    SUM(profit) AS total_gross_profit
    FROM sales 
    WHERE created_at BETWEEN :s AND :e");
$salesStmt->execute($saleParams);
$salesStats = $salesStmt->fetch();

$totalInvoices        = (int)($salesStats['total_invoices'] ?? 0);
$totalSalesAmount     = (float)($salesStats['total_sales_amount'] ?? 0);
$totalPaidAmount      = (float)($salesStats['total_paid_amount'] ?? 0);
$totalRemainingAmount = (float)($salesStats['total_remaining_amount'] ?? 0);
$totalGrossProfit     = (float)($salesStats['total_gross_profit'] ?? 0);

// Expenses and losses in period
$expStmt = $pdo->prepare("SELECT 
    COALESCE(SUM(CASE WHEN expense_type = 'ضرر' THEN amount ELSE 0 END), 0) AS total_losses,
    COALESCE(SUM(CASE WHEN expense_type != 'ضرر' OR expense_type IS NULL THEN amount ELSE 0 END), 0) AS total_expenses
    FROM expenses 
    WHERE (expense_date BETWEEN :s AND :e) OR (expense_date IS NULL AND created_at BETWEEN :s_full AND :e_full)");
$expStmt->execute([
    ':s' => $startDate, 
    ':e' => $endDate,
    ':s_full' => $startDate . ' 00:00:00',
    ':e_full' => $endDate . ' 23:59:59'
]);
$expStats = $expStmt->fetch();

$totalExpenses = (float)($expStats['total_expenses'] ?? 0);
$totalLosses   = (float)($expStats['total_losses'] ?? 0);
$totalDeductions = $totalExpenses + $totalLosses;

// Net Profit in period
$netProfit = $totalGrossProfit - $totalDeductions;

// Top sold items in period
$topItemsStmt = $pdo->prepare("SELECT 
    product_name,
    SUM(quantity) AS sold_qty,
    SUM(total_price) AS total_revenue,
    SUM(profit) AS total_item_profit
    FROM sale_items 
    WHERE created_at BETWEEN :s AND :e
    GROUP BY product_name 
    ORDER BY sold_qty DESC LIMIT 10");
$topItemsStmt->execute($saleParams);
$topItems = $topItemsStmt->fetchAll();

// Installments collected in period
$instStmt = $pdo->prepare("SELECT SUM(amount) AS total FROM installments WHERE payment_date BETWEEN :s AND :e");
$instStmt->execute([':s' => $startDate, ':e' => $endDate]);
$installmentsCollected = (float)($instStmt->fetch()['total'] ?? 0);

// Mudaraba Payouts in period
$mudPayoutRecords = [];
$mudarabaPayoutInPeriod = 0;
try {
    $recStmt = $pdo->prepare("SELECT * FROM capital 
        WHERE transaction_type = 'برداشت' 
          AND (source_description LIKE '%مضاربت%' OR source_description LIKE '%شریک%')
          AND (
              (transaction_date IS NOT NULL AND transaction_date BETWEEN :s AND :e)
              OR (transaction_date IS NULL AND created_at BETWEEN :s_full AND :e_full)
          )
        ORDER BY COALESCE(transaction_date, created_at) DESC, id DESC");
    $recStmt->execute([
        ':s'      => $startDate, 
        ':e'      => $endDate,
        ':s_full' => $startDate . ' 00:00:00',
        ':e_full' => $endDate . ' 23:59:59'
    ]);
    $mudPayoutRecords = $recStmt->fetchAll();
    foreach ($mudPayoutRecords as $mpr) {
        $mudarabaPayoutInPeriod += (float)$mpr['amount'];
    }
} catch (Exception $e) {
    try {
        $mudPayoutStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total_mud_payout FROM capital WHERE transaction_type = 'برداشت' AND (source_description LIKE '%مضاربت%' OR source_description LIKE '%شریک%')");
        $mudPayoutStmt->execute();
        $mudarabaPayoutInPeriod = (float)$mudPayoutStmt->fetchColumn();
    } catch (Exception $e2) {}
}

// Detailed list of Mudaraba contracts
$mudContracts = [];
$totalMudActiveCap = 0;
$totalMudPaidProfit = 0;
$totalMudReturnedCap = 0;
$totalMudSales = 0;
$totalMudProfit = 0;
try {
    $mudContracts = $pdo->query("SELECT * FROM mudaraba_contracts ORDER BY id DESC")->fetchAll();
    foreach ($mudContracts as $mc) {
        if ($mc['status'] === 'active') {
            $totalMudActiveCap += (float)$mc['capital_amount'];
        }
        $totalMudSales       += (float)$mc['total_sales_amount'];
        $totalMudProfit      += (float)$mc['total_profit_amount'];
        $totalMudPaidProfit  += (float)($mc['paid_profit_to_partner'] ?? 0);
        $totalMudReturnedCap += (float)($mc['returned_capital'] ?? 0);
    }
} catch (Exception $mEx) {}
$repHeaderTitle = trim((string)get_setting('report_header_title', ''));
if ($repHeaderTitle === '') {
    $repHeaderTitle = _t('Financial & Accounting Report', 'گزارش رسمی مالی و حسابداری', 'رسمي مالي او محاسبوي راپور');
} else {
    $repHeaderTitle = display_seeded_text($repHeaderTitle);
}
$repSubtitle    = display_seeded_text(get_setting('report_subtitle', ''));
$repAccent      = get_setting('report_accent_color', '#0e2172');
$repPaperSize   = get_setting('report_paper_size', 'a4');
$repDensity     = get_setting('report_density', 'standard');
$repShowSummary = get_setting('report_show_summary_cards', '1') === '1';
$repShowSigs    = get_setting('report_show_signatures', '1') === '1';
$repFooterNote  = display_seeded_text(get_setting('report_footer_note', ''));
?>
<style>
@media print {
    @page { size: <?= sanitize($repPaperSize) ?> portrait; margin: 10mm; }
}
</style>
<div class="report-design-wrapper report-density-<?= sanitize($repDensity) ?>">

<div class="card no-print" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <h3 class="card-title" style="margin-bottom: 4px; color: <?= sanitize($repAccent) ?>;">
                <i class="fa-solid fa-chart-line"></i> <?= sanitize($repHeaderTitle) ?>
            </h3>
            <?php if ($repSubtitle !== ''): ?>
                <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 3px;"><?= sanitize($repSubtitle) ?></div>
            <?php endif; ?>
            <span style="font-size: 12px; color: #64748b;">
                <?= _t('Date Range:', 'بازه زمانی:', 'وخت موده:') ?> <?= _t('From', 'از', 'له') ?> <?= to_persian_num($startDate) ?> <?= _t('To', 'تا', 'تر') ?> <?= to_persian_num($endDate) ?>
            </span>
        </div>

        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
            <a href="<?= BASE_URL ?>modules/reports.php?quick=today" class="btn btn-sm <?= $quick === 'today' ? 'btn-primary' : 'btn-secondary' ?>"><?= _t('Today', 'امروز', 'نن') ?></a>
            <a href="<?= BASE_URL ?>modules/reports.php?quick=this_week" class="btn btn-sm <?= $quick === 'this_week' ? 'btn-primary' : 'btn-secondary' ?>"><?= _t('Last 7 Days', '۷ روز اخیر', 'وروستۍ ۷ ورځې') ?></a>
            <a href="<?= BASE_URL ?>modules/reports.php?quick=this_month" class="btn btn-sm <?= ($quick === 'this_month' || empty($quick)) ? 'btn-primary' : 'btn-secondary' ?>"><?= _t('This Month', 'این ماه', 'دا میاشت') ?></a>
            <a href="<?= BASE_URL ?>modules/settings.php#report-design" class="btn btn-sm btn-secondary">
                <i class="fa-solid fa-palette"></i> <?= _t('Report Design', 'دیزاین راپور', 'د راپور ډیزاین') ?>
            </a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-primary" style="background: <?= sanitize($repAccent) ?>; border-color: <?= sanitize($repAccent) ?>;">
                <i class="fa-solid fa-print"></i> <?= _t('Print Report', 'چاپ گزارش', 'راپور چاپول') ?>
            </button>
        </div>
    </div>

    <!-- Custom date filter -->
    <form method="GET" action="" style="margin-top: 14px; display: flex; gap: 10px; align-items: end; flex-wrap: wrap;">
        <div>
            <label class="form-label" style="font-size: 11.5px;"><?= _t('Start Date:', 'از تاریخ:', 'له نېټې:') ?></label>
            <input type="date" name="start_date" class="form-control" value="<?= sanitize($startDate) ?>" required>
        </div>
        <div>
            <label class="form-label" style="font-size: 11.5px;"><?= _t('End Date:', 'تا تاریخ:', 'تر نېټې:') ?></label>
            <input type="date" name="end_date" class="form-control" value="<?= sanitize($endDate) ?>" required>
        </div>
        <div>
            <button type="submit" class="btn btn-secondary" style="height: 38px;">
                <i class="fa-solid fa-magnifying-glass"></i> <?= _t('Apply Filter', 'اعمال تاریخ', 'تطبیقول') ?>
            </button>
        </div>
    </form>
</div>

<!-- Official Report Print Header -->
<div class="card" style="border-top: 4px solid <?= sanitize($repAccent) ?>; margin-bottom: 18px; padding: 14px 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
        <div>
            <div style="font-size: 16px; font-weight: 800; color: <?= sanitize($repAccent) ?>;"><?= sanitize(get_shop_title()) ?> — <?= sanitize($repHeaderTitle) ?></div>
            <?php if ($repSubtitle !== ''): ?>
                <div style="font-size: 12px; color: var(--text-muted);"><?= sanitize($repSubtitle) ?></div>
            <?php endif; ?>
        </div>
        <div style="font-size: 12px; color: var(--text-muted); font-weight: 600;">
            <?= _t('Period:', 'دوره:', 'موده:') ?> <?= to_persian_num($startDate) ?> → <?= to_persian_num($endDate) ?>
        </div>
    </div>
</div>

<!-- Report Summary Cards Grid -->
<?php if ($repShowSummary): ?>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= __('period_sales') ?></span>
            <div class="stat-icon icon-sales"><i class="fa-solid fa-cart-shopping"></i></div>
        </div>
        <div class="stat-value"><?= format_money($totalSalesAmount) ?></div>
        <div class="stat-desc"><?= to_persian_num($totalInvoices) ?> <?= __('nav_invoices') ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= __('period_gross_profit') ?></span>
            <div class="stat-icon icon-profit"><i class="fa-solid fa-arrow-trend-up"></i></div>
        </div>
        <div class="stat-value" style="color: #15803d;"><?= format_money($totalGrossProfit) ?></div>
        <div class="stat-desc"><?= __('card_today_sales_profit') ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= __('period_expenses') ?></span>
            <div class="stat-icon icon-debt" style="background: rgba(245, 158, 11, 0.15); color: #d97706;"><i class="fa-solid fa-receipt"></i></div>
        </div>
        <div class="stat-value" style="color: #d97706;"><?= format_money($totalExpenses) ?></div>
        <div class="stat-desc"><?= __('nav_expenses') ?></div>
    </div>

    <div class="stat-card" style="border-inline-start: 4px solid #ef4444;">
        <div class="stat-header">
            <span class="stat-title"><?= __('period_losses') ?></span>
            <div class="stat-icon" style="background: rgba(239, 68, 68, 0.15); color: #dc2626;"><i class="fa-solid fa-triangle-exclamation"></i></div>
        </div>
        <div class="stat-value" style="color: #dc2626;"><?= format_money($totalLosses) ?></div>
        <div class="stat-desc"><?= __('card_damages') ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= $netProfit >= 0 ? __('period_net_profit') : __('period_net_loss') ?></span>
            <div class="stat-icon" style="background: <?= $netProfit >= 0 ? 'rgba(22, 163, 74, 0.15)' : 'rgba(239, 68, 68, 0.15)' ?>; color: <?= $netProfit >= 0 ? '#15803d' : '#dc2626' ?>;"><i class="fa-solid <?= $netProfit >= 0 ? 'fa-sack-dollar' : 'fa-arrow-trend-down' ?>"></i></div>
        </div>
        <div class="stat-value" style="color: <?= $netProfit >= 0 ? '#15803d' : '#dc2626' ?>; font-size: 24px;">
            <?= $netProfit >= 0 ? '+' : '-' ?><?= format_money(abs($netProfit)) ?>
        </div>
        <div class="stat-desc">
            <?= $netProfit >= 0 ? __('card_overall_profit') : __('card_overall_loss') ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 20px; margin-top: 20px;">
    <!-- Cash Flow in Period -->
    <div class="card" style="position: relative;">
        <div class="card-header">
            <h3 class="card-title" style="display: flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-money-bill-transfer"></i> <?= _t('Cash Flow & Debts in Period', 'وضعیت نقدینگی و قرضه ها در این بازه', 'په دې موده کې نغدي پیسې او پورونه') ?>
                <?php if (is_feature_locked('cash_debt_period_report')): ?>
                    <?= render_lock_badge('cash_debt_period_report', _t('Locked', 'قفل', 'قفل')) ?>
                <?php endif; ?>
            </h3>
        </div>
        <?php if (is_feature_locked('cash_debt_period_report')): ?>
            <div class="locked-blur-wrapper" style="min-height: 220px;">
                <div class="locked-blur-content">
                    <table class="table">
                        <tbody>
                            <tr><td><?= _t('Cash Received from Sales:', 'مجموع نقدینگی دریافت شده از فروشات:', 'له پلور څخه ترلاسه شوې نغدې:') ?></td><td><strong>120,000 <?= $currencyLabel ?></strong></td></tr>
                            <tr><td><?= _t('Installments Collected:', 'اقساط و وصولی های دریافتی از قرضه ها:', 'راټول شوي قسطونه:') ?></td><td><strong>45,000 <?= $currencyLabel ?></strong></td></tr>
                            <tr><td><?= _t('Total Cash Inflow:', 'مجموع کل پول نقد وارد شده به صندوق:', 'صندوق ته داخلې شوې ټولې نغدې:') ?></td><td><strong>165,000 <?= $currencyLabel ?></strong></td></tr>
                            <tr><td><?= _t('Unpaid Customer Debts:', 'قرضه های پرداخت نشده مشتریان:', 'د پېرودونکو نه تادیه شوي پورونه:') ?></td><td><strong>30,000 <?= $currencyLabel ?></strong></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="locked-overlay-card" style="padding: 16px;">
                    <h4 style="font-size: 13.5px; margin-bottom: 6px;"><i class="fa-solid fa-lock"></i> <?= __('feature_locked_title') ?></h4>
                    <p style="font-size: 12px; margin-bottom: 10px;"><?= _t('Managed exclusively via Office 3 Administrator Panel.', 'این قابلیت از طریق پنل مدیریت دفتر سه (Office 3) کنترل می‌شود.', 'دا برخه د دریم دفتر (Office 3) له پینل څخه کنټرولېږي.') ?></p>
                    <button type="button" onclick="showLockModal('cash_debt_period_report', 'Liquidity & Outstanding Debts', 'وضعیت نقدینگی و قرضه ها')" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-shield-halved"></i> <?= _t('Access Info', 'اطلاعات دسترسی', 'لاسرسي معلومات') ?>
                    </button>
                </div>
            </div>
        <?php else: ?>
            <table class="table">
                <tbody>
                    <tr>
                        <td><?= _t('Cash Received from Sales:', 'مجموع نقدینگی دریافت شده از فروشات:', 'له پلور څخه ترلاسه شوې نغدې پیسې:') ?></td>
                        <td><strong style="color: #15803d;"><?= format_money($totalPaidAmount) ?></strong></td>
                    </tr>
                    <tr>
                        <td><?= _t('Debt Installments Collected:', 'اقساط و وصولی های دریافتی از قرضه ها:', 'له پورونو څخه راټول شوي قسطونه:') ?></td>
                        <td><strong style="color: #15803d;"><?= format_money($installmentsCollected) ?></strong></td>
                    </tr>
                    <tr>
                        <td><?= _t('Total Cash Inflow to Drawer:', 'مجموع کل پول نقد وارد شده به صندوق:', 'صندوق ته داخلې شوې ټولې نغدې:') ?></td>
                        <td><strong style="color: #0f172a; font-size: 14px;"><?= format_money($totalPaidAmount + $installmentsCollected) ?></strong></td>
                    </tr>
                    <tr>
                        <td><?= _t('Operating Cash Expenses:', 'مصارف نقدی جاری (پرداخت‌شده از دخل):', 'روان نغدي لګښتونه:') ?></td>
                        <td><strong style="color: #ea580c;"><?= format_money($totalExpenses) ?></strong></td>
                    </tr>
                    <tr>
                        <td><?= _t('Stock Losses & Damages:', 'ارزش ضرر و خسارات اجناس گدام:', 'د ګودام د توکو زیان او تاوان:') ?></td>
                        <td><strong style="color: #dc2626;"><?= format_money($totalLosses) ?></strong></td>
                    </tr>
                    <tr>
                        <td><?= _t('Mudaraba Partner Payouts:', 'پرداختی‌ها و تسویه با شرکای مضاربت در این بازه:', 'د مضاربت شریکانو ته تادیات:') ?></td>
                        <td><strong style="color: #dc2626;"><?= format_money($mudarabaPayoutInPeriod) ?></strong></td>
                    </tr>
                    <tr style="background: #f8fafc;">
                        <td><strong><?= _t('Net Cash Flow Balance:', 'خالص نقدینگی نهایی صندوق:', 'د صندوق وروستی خالص نغدي توازن:') ?></strong></td>
                        <?php $netCash = ($totalPaidAmount + $installmentsCollected) - $totalExpenses - $mudarabaPayoutInPeriod; ?>
                        <td><strong style="color: <?= $netCash >= 0 ? '#15803d' : '#b91c1c' ?>; font-size: 15px;"><?= format_money($netCash) ?></strong></td>
                    </tr>
                    <tr>
                        <td><?= _t('Unpaid Credit Sales in Period:', 'قرضه های ثبت شده و پرداخت نشده مشتریان در این بازه:', 'په دې موده کې د پېرودونکو نه تادیه شوي پورونه:') ?></td>
                        <td><strong style="color: #b91c1c;"><?= format_money($totalRemainingAmount) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Top Sold Products -->
    <div class="card" style="position: relative;">
        <div class="card-header">
            <h3 class="card-title" style="display: flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-fire"></i> <?= _t('Top Selling Products in Period', 'پرفروش ترین اجناس در این دوره', 'په دې موده کې تر ټولو ډېر پلورل شوي توکي') ?>
                <?php if (is_feature_locked('top_selling_report')): ?>
                    <?= render_lock_badge('top_selling_report', _t('Locked', 'قفل', 'قفل')) ?>
                <?php endif; ?>
            </h3>
        </div>
        <?php if (is_feature_locked('top_selling_report')): ?>
            <div class="locked-blur-wrapper" style="min-height: 220px;">
                <div class="locked-blur-content">
                    <table class="table">
                        <thead><tr><th><?= _t('Product Name', 'اسم جنس', 'د توکي نوم') ?></th><th><?= _t('Qty', 'تعداد', 'شمېر') ?></th><th><?= _t('Revenue', 'مجموع فروش', 'ټول پلور') ?></th><th><?= _t('Profit', 'مفاد', 'ګټه') ?></th></tr></thead>
                        <tbody>
                            <tr><td><?= _t('Premium Trade Item Series A', 'کالای تجاری ممتاز سری A', 'غوره سوداګریز توکی سری A') ?></td><td>12</td><td>240,000</td><td>18,000</td></tr>
                            <tr><td><?= _t('Standard Export Package', 'بسته استاندارد صادراتی', 'معیاري صادراتي بسته') ?></td><td>35</td><td>17,500</td><td>5,250</td></tr>
                            <tr><td><?= _t('Featured Product Series C', 'محصول ویژه سری C', 'ځانګړی محصول سری C') ?></td><td>4</td><td>180,000</td><td>12,000</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="locked-overlay-card" style="padding: 16px;">
                    <h4 style="font-size: 13.5px; margin-bottom: 6px;"><i class="fa-solid fa-lock"></i> <?= __('feature_locked_title') ?></h4>
                    <p style="font-size: 12px; margin-bottom: 10px;"><?= _t('Managed exclusively via Office 3 Administrator Panel.', 'این قابلیت از طریق پنل مدیریت دفتر سه (Office 3) کنترل می‌شود.', 'دا برخه د دریم دفتر (Office 3) له پینل څخه کنټرولېږي.') ?></p>
                    <button type="button" onclick="showLockModal('top_selling_report', 'Top Selling Products Analytics', 'پرفروش‌ترین اجناس')" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-shield-halved"></i> <?= _t('Access Info', 'اطلاعات دسترسی', 'لاسرسي معلومات') ?>
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th><?= _t('Product Name', 'اسم جنس', 'د توکي نوم') ?></th>
                            <th style="width: 70px; text-align: center;"><?= _t('Qty', 'تعداد', 'شمېر') ?></th>
                            <th style="width: 90px;"><?= _t('Revenue', 'مجموع فروش', 'ټول پلور') ?></th>
                            <th style="width: 80px;"><?= _t('Profit Earned', 'مفاد حاصله', 'ترلاسه شوې ګټه') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topItems)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #64748b; padding: 16px;">
                                    <?= _t('No sales recorded in this date range.', 'در این بازه زمانی فروشی ثبت نگردیده است.', 'په دې وخت موده کې هېڅ پلور نه دی ثبت شوی.') ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topItems as $top): ?>
                                <tr>
                                    <td><strong><?= sanitize(display_seeded_text($top['product_name'])) ?></strong></td>
                                    <td style="text-align: center;"><span class="badge badge-secondary"><?= to_persian_num($top['sold_qty']) ?></span></td>
                                    <td><?= format_money($top['total_revenue']) ?></td>
                                    <td><strong style="color: #15803d;"><?= format_money($top['total_item_profit']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Mudaraba Investment & Partnership Report Section -->
<div class="card" style="margin-top: 24px;">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <h3 class="card-title" style="display: flex; align-items: center; gap: 8px; color: #047857; margin: 0;">
            <i class="fa-solid fa-handshake-angle"></i>
            <?= _t('Mudaraba & Partner Investment Financial Statement', 'صورتحساب و راپور مالی مضاربت و سرمایه‌گذاری', 'د مضاربت او پانګونې مالي راپور او صورت حساب') ?>
        </h3>
        <span class="badge" style="background: #ecfdf5; color: #047857; font-size: 12px; font-weight: 700;">
            <?= to_persian_num(count($mudContracts)) ?> <?= _t('Contracts', 'شریک و پروژه مضاربت', 'د مضاربت تړونونه') ?>
        </span>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 18px; margin-top: 10px;">
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 12px; text-align: center;">
            <div style="font-size: 11.5px; color: #166534; font-weight: 700;"><?= _t('Active Mudaraba Capital', 'سرمایه فعال مضاربت', 'د مضاربت فعاله پانګه') ?></div>
            <div style="font-size: 18px; font-weight: 800; color: #15803d; margin-top: 2px;"><?= format_money($totalMudActiveCap) ?></div>
        </div>
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 12px; text-align: center;">
            <div style="font-size: 11.5px; color: #1e40af; font-weight: 700;"><?= _t('Total Mudaraba Sales', 'مجموع فروش کالای مضاربت', 'د مضاربت توکو ټول پلور') ?></div>
            <div style="font-size: 18px; font-weight: 800; color: #2563eb; margin-top: 2px;"><?= format_money($totalMudSales) ?></div>
        </div>
        <div style="background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 10px; padding: 12px; text-align: center;">
            <div style="font-size: 11.5px; color: #6b21a8; font-weight: 700;"><?= _t('Total Profit Generated', 'مجموع سود حاصله', 'ترلاسه شوې ټوله ګټه') ?></div>
            <div style="font-size: 18px; font-weight: 800; color: #7e22ce; margin-top: 2px;"><?= format_money($totalMudProfit) ?></div>
        </div>
        <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 10px; padding: 12px; text-align: center;">
            <div style="font-size: 11.5px; color: #9a3412; font-weight: 700;"><?= _t('Total Profit Paid to Partners', 'کل سود پرداخت‌شده به شرکا', 'شریکانو ته تادیه شوې ګټه') ?></div>
            <div style="font-size: 18px; font-weight: 800; color: #ea580c; margin-top: 2px;"><?= format_money($totalMudPaidProfit) ?></div>
        </div>
        <div style="background: #fdf2f8; border: 1px solid #fbcfe8; border-radius: 10px; padding: 12px; text-align: center;">
            <div style="font-size: 11.5px; color: #9d174d; font-weight: 700;"><?= _t('Returned Principal Capital', 'اصل سرمایه مسترد شده', 'بېرته شوې اصلي پانګه') ?></div>
            <div style="font-size: 18px; font-weight: 800; color: #db2777; margin-top: 2px;"><?= format_money($totalMudReturnedCap) ?></div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 35px;">#</th>
                    <th><?= _t('Partner Name', 'نام شریک مضاربت', 'د شریک نوم') ?></th>
                    <th><?= _t('Project / Goods', 'پروژه / کالای تجاری', 'پروژه / سوداګریز توکي') ?></th>
                    <th><?= _t('Initial Capital', 'سرمایه اولیه', 'لومړنۍ پانګه') ?></th>
                    <th><?= _t('Share Ratio', 'نسبت سود', 'د ګټې سلنه') ?></th>
                    <th><?= _t('Sales', 'فروشات', 'پلور') ?></th>
                    <th><?= _t('Total Profit', 'سود کل', 'ټوله ګټه') ?></th>
                    <th><?= _t('Partner Share', 'سهم سود شریک', 'د شریک برخه') ?></th>
                    <th><?= _t('Profit Paid', 'سود پرداخت شده', 'تادیه شوې ګټه') ?></th>
                    <th><?= _t('Returned Capital', 'سرمایه مسترد شده', 'بېرته شوې پانګه') ?></th>
                    <th><?= _t('Remaining Due', 'مانده طلب شریک', 'د شریک پاتې حساب') ?></th>
                    <th><?= _t('Status', 'وضعیت', 'حالت') ?></th>
                    <th><?= _t('Print', 'سند بل', 'چاپ') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mudContracts)): ?>
                    <tr>
                        <td colspan="13" style="text-align: center; color: #64748b; padding: 16px;">
                            <?= _t('No Mudaraba contracts recorded yet.', 'هیچ قرارداد مضاربتی ثبت نگردیده است.', 'هېڅ د مضاربت تړون نه دی ثبت شوی.') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php 
                    $mIdx = 1;
                    foreach ($mudContracts as $mc): 
                        $pShare = ((float)$mc['total_profit_amount'] * (float)$mc['partner_profit_rate']) / 100;
                        $remProfit = max(0, $pShare - (float)($mc['paid_profit_to_partner'] ?? 0));
                        $remCap = max(0, (float)$mc['capital_amount'] - (float)($mc['returned_capital'] ?? 0));
                        $totalRem = $remProfit + $remCap;
                    ?>
                    <tr>
                        <td><?= to_persian_num($mIdx++) ?></td>
                        <td><strong><?= sanitize(display_seeded_text($mc['partner_name'])) ?></strong></td>
                        <td><?= sanitize(display_seeded_text($mc['project_title'])) ?></td>
                        <td><strong><?= format_money($mc['capital_amount'], false) ?></strong></td>
                        <td><?= (float)$mc['partner_profit_rate'] ?>%</td>
                        <td><?= format_money($mc['total_sales_amount'], false) ?></td>
                        <td style="color: #0284c7; font-weight: 700;"><?= format_money($mc['total_profit_amount'], false) ?></td>
                        <td style="color: #7e22ce; font-weight: 700;"><?= format_money($pShare, false) ?></td>
                        <td style="color: #166534; font-weight: 700;"><?= format_money($mc['paid_profit_to_partner'], false) ?></td>
                        <td style="color: #2563eb; font-weight: 700;"><?= format_money($mc['returned_capital'], false) ?></td>
                        <td style="color: <?= $totalRem > 0 ? '#b91c1c' : '#166534' ?>; font-weight: 800;">
                            <?= $totalRem > 0 ? format_money($totalRem, false) : _t('Fully Settled', 'تسویه کامل', 'بشپړ تصفیه') ?>
                        </td>
                        <td>
                            <?php if ($mc['status'] === 'settled'): ?>
                                <span class="badge badge-secondary"><?= _t('Settled', 'تسویه شده', 'تصفیه شوی') ?></span>
                            <?php else: ?>
                                <span class="badge badge-success"><?= _t('Active', 'جاری', 'فعال') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= BASE_URL ?>print/mudaraba.php?id=<?= $mc['id'] ?>" target="_blank" class="btn btn-sm btn-secondary" style="padding: 2px 7px; font-size: 11px;" title="<?= sanitize(_t('Print Mudaraba Statement', 'چاپ سند رسمی قرارداد مضاربت', 'د مضاربت سند چاپول')) ?>">
                                <i class="fa-solid fa-print"></i> <?= _t('Print', 'بل', 'بل') ?>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Payout Receipts Log in Period -->
    <div style="margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 8px;">
            <h4 style="font-size: 14px; font-weight: 800; color: #166534; margin: 0; display: flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-receipt"></i>
                <?= _t('Mudaraba Partner Payout Receipts in Period', 'تاریخچه پرداختی‌ها و اسناد تسویه با شرکای مضاربت در این بازه', 'په دې موده کې د مضاربت شریکانو ته د تادیاتو تاریخچه') ?>
            </h4>
            <span style="font-size: 12px; color: #64748b;">
                <?= _t('Total Period Payouts:', 'مجموع پرداختی دوره:', 'د دورې ټول تادیات:') ?> <strong style="color: #dc2626;"><?= format_money($mudarabaPayoutInPeriod) ?></strong> (<?= _t('Deducted from capital', 'کسر شده از سرمایه', 'له پانګې کم شوی') ?>)
            </span>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr style="background: #f8fafc;">
                        <th style="width: 35px;">#</th>
                        <th><?= _t('Receipt Date', 'تاریخ رسید', 'د رسېد نېټه') ?></th>
                        <th><?= _t('Payment Details', 'شرح و تفصیلات پرداخت', 'د تادیې تفصیل') ?></th>
                        <th><?= _t('Accounting Entry', 'نوعیت حسابداری', 'محاسبوي ډول') ?></th>
                        <th><?= _t('Amount Paid', 'مبلغ پرداختی (کسر از سرمایه)', 'تادیه شوی مبلغ') ?></th>
                        <th><?= _t('Status', 'وضعیت سند', 'د سند حالت') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mudPayoutRecords)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #64748b; padding: 14px; font-size: 12.5px;">
                                <?= _t('No Mudaraba partner payouts recorded in this period.', 'در این بازه زمانی هیچ پرداختی برای شرکای مضاربت ثبت نشده است.', 'په دې موده کې د مضاربت شریکانو ته هېڅ تادیه نه ده ثبت شوې.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $rIdx = 1;
                        foreach ($mudPayoutRecords as $mRec): 
                            $rDate = !empty($mRec['transaction_date']) ? $mRec['transaction_date'] : date('Y-m-d', strtotime($mRec['created_at']));
                        ?>
                        <tr>
                            <td><?= to_persian_num($rIdx++) ?></td>
                            <td><strong><?= to_persian_num($rDate) ?></strong></td>
                            <td style="font-size: 12.5px; color: #1e293b;"><?= sanitize(display_seeded_text($mRec['source_description'])) ?></td>
                            <td><span class="badge badge-danger"><?= _t('Capital Withdrawal', 'برداشت از سرمایه', 'له پانګې ایستل') ?></span></td>
                            <td style="color: #dc2626; font-weight: 800; font-size: 13.5px;">
                                -<?= format_money($mRec['amount']) ?>
                            </td>
                            <td>
                                <span class="badge badge-success" style="font-size: 11px;">
                                    <i class="fa-solid fa-circle-check"></i> <?= _t('Confirmed', 'تایید و تسلیم شده', 'تایید او سپارل شوی') ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($repShowSigs || $repFooterNote !== ''): ?>
<div class="card" style="margin-top: 20px; border-top: 2px solid <?= sanitize($repAccent) ?>;">
    <?php if ($repFooterNote !== ''): ?>
        <p style="font-size: 12.5px; color: var(--text-muted); margin-bottom: <?= $repShowSigs ? '16px' : '0' ?>; text-align: center;">
            <?= sanitize($repFooterNote) ?>
        </p>
    <?php endif; ?>
    <?php if ($repShowSigs): ?>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; text-align: center; padding-top: 8px;">
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-main); margin-bottom: 22px;"><?= _t('Prepared By / Accountant', 'تهیه و تنظیم / حسابدار', 'چمتو کوونکی / محاسب') ?></div>
                <div style="border-top: 1px dashed var(--border-dark); width: 70%; margin: 0 auto;"></div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-main); margin-bottom: 22px;"><?= _t('Approved By / Business Manager Stamp', 'تایید و مهر مدیریت تجارت', 'د سوداګرۍ مدیر تایید او مهر') ?></div>
                <div style="border-top: 1px dashed var(--border-dark); width: 70%; margin: 0 auto;"></div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
