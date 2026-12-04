<?php
/**
 * NiKXor - Smart AI Business Accountant & Financial Advisor
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();
$currentUser = auth_user();

$pageTitle = _t('Smart AI Business Advisor', 'مشاور هوشمند مالی و حسابدار', 'د سوداګرۍ ځیرک مالي سلاکار');
$isLocked = is_feature_locked('ai_advisor');

// Fetch real business metrics for live intelligence analysis
$totalStockCount = 0;
$totalStockValue = 0;
$lowStockItems = [];
$todaySalesSum = 0;
$monthSalesSum = 0;
$totalDebtsReceivable = 0;
$totalDebtsPayable = 0;
$totalExpensesSum = 0;
$topSellingItems = [];

try {
    $sStmt = $pdo->query("SELECT COUNT(*) as total_items, SUM(quantity * purchase_price) as total_val FROM stock");
    $sRow = $sStmt->fetch();
    $totalStockCount = (int)($sRow['total_items'] ?? 0);
    $totalStockValue = (float)($sRow['total_val'] ?? 0);

    $lowThresh = (int)get_setting('low_stock_threshold', 3);
    try {
        $lsStmt = $pdo->prepare("SELECT name, quantity, COALESCE(min_quantity, :th) as min_quantity, purchase_price, sale_price FROM stock WHERE quantity <= COALESCE(min_quantity, :th) ORDER BY quantity ASC LIMIT 5");
        $lsStmt->execute([':th' => $lowThresh]);
        $lowStockItems = $lsStmt->fetchAll();
    } catch (Exception $e) {
        $lsStmt = $pdo->prepare("SELECT name, quantity, purchase_price, sale_price FROM stock WHERE quantity <= :th ORDER BY quantity ASC LIMIT 5");
        $lsStmt->execute([':th' => $lowThresh]);
        $lowStockItems = $lsStmt->fetchAll();
    }

    $today = date('Y-m-d');
    $firstDayMonth = date('Y-m-01');

    $tsStmt = $pdo->prepare("SELECT SUM(total_amount) as s_sum FROM sales WHERE DATE(created_at) = :td");
    $tsStmt->execute([':td' => $today]);
    $todaySalesSum = (float)($tsStmt->fetch()['s_sum'] ?? 0);

    $msStmt = $pdo->prepare("SELECT SUM(total_amount) as m_sum FROM sales WHERE DATE(created_at) >= :fm");
    $msStmt->execute([':fm' => $firstDayMonth]);
    $monthSalesSum = (float)($msStmt->fetch()['m_sum'] ?? 0);

    $drStmt = $pdo->query("SELECT SUM(remaining_amount) as r_sum FROM debts WHERE debt_type = 'receivable' AND status NOT IN ('تسویه', 'پرداخت شده')");
    $totalDebtsReceivable = (float)($drStmt->fetch()['r_sum'] ?? 0);

    $dpStmt = $pdo->query("SELECT SUM(remaining_amount) as p_sum FROM debts WHERE debt_type = 'payable' AND status NOT IN ('تسویه', 'پرداخت شده')");
    $totalDebtsPayable = (float)($dpStmt->fetch()['p_sum'] ?? 0);

    $expStmt = $pdo->query("SELECT SUM(amount) as e_sum FROM expenses WHERE expense_type = 'مصارف'");
    $totalExpensesSum = (float)($expStmt->fetch()['e_sum'] ?? 0);

    $topStmt = $pdo->query("SELECT product_name, SUM(quantity) as total_sold, SUM(total_price) as total_revenue 
                            FROM sale_items 
                            GROUP BY product_name 
                            ORDER BY total_sold DESC 
                            LIMIT 5");
    $topSellingItems = $topStmt->fetchAll();
} catch (Exception $e) {}

// Calculate Smart Health Score (0 - 100)
$healthScore = 85;
if ($totalDebtsReceivable > $totalStockValue && $totalStockValue > 0) $healthScore -= 15;
if (count($lowStockItems) > 3) $healthScore -= 10;
if ($totalDebtsPayable > $todaySalesSum * 10 && $todaySalesSum > 0) $healthScore -= 10;
if ($monthSalesSum > 50000) $healthScore = min(100, $healthScore + 10);
$healthScore = max(35, min(98, $healthScore));

// Query Answering Simulation for Advisor prompt
$aiQueryAnswer = null;
$askedQuestion = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ask_ai') {
    $askedQuestion = trim($_POST['question'] ?? '');
    if ($isLocked) {
        $aiQueryAnswer = _t(
            "This feature is currently locked. You can unlock Smart AI Business Advisor from System Settings -> Service Locks.",
            "این بخش قفل می‌باشد. برای استفاده کامل از مشاور هوشمند، قفل آن را از صفحه تنظیمات و قفل‌گذاری خدمات باز کنید.",
            "دا برخه اوس بنده ده. د کارولو لپاره یې د ترتیباتو له پاڼې څخه خلاصه کړئ."
        );
    } elseif (csrf_verify($_POST['csrf_token'] ?? '')) {
        $qLow = strtolower($askedQuestion);
        if (strpos($qLow, 'profit') !== false || strpos($qLow, 'sales') !== false || strpos($askedQuestion, 'سود') !== false || strpos($askedQuestion, 'مفاد') !== false || strpos($askedQuestion, 'ګټ') !== false) {
            $aiQueryAnswer = sprintf(
                _t(
                    "Based on your business accounting data, total sales this month reached %s. To maximize net profit, focus on high-margin products and minimize unnecessary ad-hoc invoice discounts.",
                    "بر اساس محاسبات حسابداری تجارت شما، حجم فروش این ماه بالغ بر %s بوده است. جهت بیشینه‌سازی سود خالص، پیشنهاد می‌شود روی اقلام با حاشیه سود بالا تمرکز نموده و تخفیف‌های غیرضروری بل را محدود نمایید.",
                    "ستاسو د مالي محاسبې له مخې، د دې میاشتې پلور %s دی. د خالصې ګټې د زیاتوالي لپاره پر لوړ عاید لرونکو توکو تمرکز وکړئ."
                ),
                format_currency($monthSalesSum)
            );
        } elseif (strpos($qLow, 'stock') !== false || strpos($qLow, 'low') !== false || strpos($qLow, 'warehouse') !== false || strpos($askedQuestion, 'کمبود') !== false || strpos($askedQuestion, 'گدام') !== false || strpos($askedQuestion, 'اتمام') !== false || strpos($askedQuestion, 'کمښت') !== false) {
            $aiQueryAnswer = sprintf(
                _t(
                    "Currently %s item(s) are at or below the critical minimum threshold. Prioritize restocking fast-moving items to avoid lost sales. Total warehouse inventory cost value is %s.",
                    "در حال حاضر %s قلم جنس در نقطه بحرانی موجودی قرار دارند. اولویت نخست تامین، اقلام با گردش سریع است تا توقف فروش رخ ندهد. ارزش فعلی موجودی گدام %s تخمین زده می‌شود.",
                    "دا مهال %s توکي په ګودام کې کم شوي دي. لومړیتوب چټک پلورل کېدونکو توکو ته ورکړئ. د ګودام اوسنی ارزښت %s دی."
                ),
                to_persian_num(count($lowStockItems)),
                format_currency($totalStockValue)
            );
        } elseif (strpos($qLow, 'debt') !== false || strpos($qLow, 'receivable') !== false || strpos($qLow, 'risk') !== false || strpos($askedQuestion, 'قرضه') !== false || strpos($askedQuestion, 'طلب') !== false || strpos($askedQuestion, 'پور') !== false) {
            $aiQueryAnswer = sprintf(
                _t(
                    "Total outstanding customer receivables stand at %s. Collecting a minimum 30%% cash down payment before issuing new credit invoices helps minimize cash-flow risk.",
                    "مجموع طلبات معوقه شما از مشتریان برابر با %s است. توصیه می‌شود پیش از صدور بل قرضه جدید، حداقل ۳۰٪ پیش‌پرداخت نقدی دریافت کنید تا ریسک نقدینگی به حداقل برسد.",
                    "پر پېرودونکو ستاسو ټول پاتې طلب %s دی. د نوي پور بل تر مخه لږ تر لږه ۳۰٪ نغده مخکینۍ تادیه واخلئ ترڅو د نغدینې خطر کم شي."
                ),
                format_currency($totalDebtsReceivable)
            );
        } else {
            $aiQueryAnswer = sprintf(
                _t(
                    "Your business financial health score is %s out of 100. Warehouse inventory value is %s and open customer receivables total %s. Maintaining balance between cash liquidity and timely collections is recommended.",
                    "تحلیل وضعیت کسب‌وکار شما نشان می‌دهد نمره سلامت مالی شما %s از ۱۰۰ است. موجودی کل گدام %s و مطالبات جاری %s می‌باشد. حفظ تعادل بین خرید نقد و وصول طلبات توصیه می‌شود.",
                    "ستاسو د کاروبار مالي روغتیا نمره له ۱۰۰ څخه %s ده. د ګودام ټول ارزښت %s او پاتې طلبونه %s دي."
                ),
                to_persian_num($healthScore),
                format_currency($totalStockValue),
                format_currency($totalDebtsReceivable)
            );
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="ai-advisor-page" style="position: relative;">

    <!-- Top Action Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px;">
        <div>
            <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-wand-magic-sparkles" style="color: #0284c7;"></i>
                <?= _t('Smart Business Financial Advisor', 'مشاور هوشمند مالی و حسابدار تجارت', 'د سوداګرۍ ځیرک مالي سلاکار') ?>
                <?php if ($isLocked): ?>
                    <?= render_lock_badge('ai_advisor', _t('Locked', 'قفل', 'بند')) ?>
                <?php endif; ?>
            </h3>
            <span style="font-size: 12px; color: #64748b;"><?= _t('Automated cash-flow analysis, restock alerts, profit monitoring, and instant financial Q&A', 'تحلیل خودکار نقدینگی، هشدار هوشمند سفارشات، مانیتورینگ سود و پاسخ به سوالات مالی', 'د نغدینې تحلیل، د توکو کمښت خبرداری، د ګټې څارنه او مالي پوښتنو ته ځواب') ?></span>
        </div>

        <div style="display: flex; gap: 10px; align-items: center;">
            <?php if ($isLocked): ?>
                <button type="button" onclick="showLockModal('ai_advisor', 'Smart Financial Advisor', 'مشاور هوشمند مالی');" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-lock ml-1 text-amber-500"></i> <?= _t('Locked via Office 3', 'قفل شده از دفتر سه', 'د دفتر سه لخوا بند') ?>
                </button>
            <?php else: ?>
                <span class="badge" style="background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; font-size: 11.5px; padding: 5px 10px;">
                    <i class="fa-solid fa-circle-check ml-1 text-emerald-500"></i> <?= _t('Advisor Engine Active', 'موتور تحلیلگر فعال است', 'تحلیل سیسټم فعال دی') ?>
                </span>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>modules/reports.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-chart-pie ml-1"></i> <?= _t('Detailed Reports', 'گزارشات جامع', 'راپورونه') ?>
            </a>
        </div>
    </div>

    <?php if ($isLocked): ?>
        <div style="background: #fffbeb; border: 1px solid #fef3c7; border-right: 4px solid #f59e0b; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-lock" style="color: #d97706; font-size: 16px;"></i>
                <span style="font-size: 12.5px; font-weight: 700; color: #92400e;">
                    <?= _t('This module is currently locked. Service activation is managed exclusively by the administrator in Office 3.', 'این بخش در حال حاضر قفل است. فعال‌سازی خدمات فقط از طریق دفتر سه (Office 3) انجام می‌شود.', 'دا برخه اوس بنده ده. د خدمتونو فعالول یوازې د دفتر سه (Office 3) له لارې کیږي.') ?>
                </span>
            </div>
            <button type="button" onclick="showLockModal('ai_advisor', 'Smart Financial Advisor', 'مشاور هوشمند مالی');" class="btn btn-sm btn-secondary" style="font-size: 11.5px; color: #b45309; border-color: #fcd34d;">
                <i class="fa-solid fa-shield-halved ml-1"></i> <?= _t('Contact Admin', 'اطلاعات بازگشایی', 'د خلاصولو معلومات') ?>
            </button>
        </div>
    <?php endif; ?>

    <!-- Container -->
    <div style="position: relative;">

        <!-- Health Score & Quick Indicators -->
        <div style="display: grid; grid-template-columns: 320px 1fr; gap: 20px; margin-bottom: 20px;">
            <!-- Health Score Card -->
            <div class="card" style="padding: 20px; text-align: center; background: linear-gradient(145deg, #0f172a, #1e293b); color: #ffffff;">
                <div style="font-size: 12.5px; color: #94a3b8; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.5px;">
                    <?= _t('Financial Health Score', 'شاخص سلامت و تاب‌آوری مالی', 'د مالي روغتیا شاخص') ?>
                </div>
                <div style="position: relative; width: 120px; height: 120px; margin: 0 auto 14px; border-radius: 50%; background: conic-gradient(#10b981 <?= $healthScore * 3.6 ?>deg, #334155 0deg); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 20px rgba(16, 185, 129, 0.25);">
                    <div style="width: 96px; height: 96px; border-radius: 50%; background: #0f172a; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <span style="font-size: 28px; font-weight: 800; color: #ffffff;"><?= to_persian_num($healthScore) ?></span>
                        <span style="font-size: 10px; color: #94a3b8;"><?= _t('of 100', 'از ۱۰۰', 'له ۱۰۰') ?></span>
                    </div>
                </div>
                <div style="font-size: 13.5px; font-weight: 700; color: <?= $healthScore >= 75 ? '#34d399' : '#fbbf24' ?>; margin-bottom: 4px;">
                    <?= $healthScore >= 75 ? _t('Healthy & Stable Cash Flow', 'وضعیت باثبات و پربازده', 'باثباته او ګټور مالي حالت') : _t('Needs Liquidity Optimization', 'نیازمند بهینه‌سازی جریان نقدی', 'نغدینې مدیریت ته اړتیا لري') ?>
                </div>
                <p style="font-size: 11.5px; color: #cbd5e1; line-height: 1.5; margin: 0;">
                    <?= _t('Combined score based on stock turnover, debt ratio, and daily sales pace', 'ارزیابی ترکیبی بر مبنای گردش کالا، تناسب بدهی‌ها و سرعت فروش روزانه', 'د توکو گردش، پورونو نسبت او ورځني پلور پر بنسټ ګډه ارزونه') ?>
                </p>
            </div>

            <!-- Real-Time Insights Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px;">
                <div class="card" style="padding: 16px; border-top: 3px solid #38bdf8;">
                    <div style="font-size: 11.5px; color: #64748b; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-boxes-stacked" style="color: #0284c7;"></i>
                        <?= _t('Estimated Warehouse Value', 'ارزش تخمینی سرمایه در گدام', 'په ګودام کې د توکو اټکلي ارزښت') ?>
                    </div>
                    <div style="font-size: 18px; font-weight: 800; color: #0f172a;"><?= format_currency($totalStockValue) ?></div>
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;"><?= sprintf(_t('Across %s registered items', 'در قالب %s قلم جنس ثبت شده', 'په %s ثبت شوو توکو کې'), to_persian_num($totalStockCount)) ?></div>
                </div>

                <div class="card" style="padding: 16px; border-top: 3px solid #f59e0b;">
                    <div style="font-size: 11.5px; color: #64748b; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-triangle-exclamation" style="color: #d97706;"></i>
                        <?= _t('Low Stock Alerts', 'هشدار اقلام کمبود موجودی', 'د کمو توکو خبرداری') ?>
                    </div>
                    <div style="font-size: 18px; font-weight: 800; color: #d97706;"><?= display_item_count(count($lowStockItems)) ?></div>
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;"><?= _t('At or below minimum threshold', 'رسیده به مرز حداقل تعیین شده', 'ټاکل شوي حد ته رسېدلي') ?></div>
                </div>

                <div class="card" style="padding: 16px; border-top: 3px solid #ef4444;">
                    <div style="font-size: 11.5px; color: #64748b; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-hand-holding-dollar" style="color: #dc2626;"></i>
                        <?= _t('Total Open Receivables', 'مجموع مطالبات در دست بازار', 'په بازار کې ټول پاتې طلبونه') ?>
                    </div>
                    <div style="font-size: 18px; font-weight: 800; color: #dc2626;"><?= format_currency($totalDebtsReceivable) ?></div>
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;"><?= _t('Uncollected customer credit', 'قرضه‌های وصول نشده مشتریان', 'د پېرودونکو نه راټول شوي پورونه') ?></div>
                </div>

                <div class="card" style="padding: 16px; border-top: 3px solid #10b981;">
                    <div style="font-size: 11.5px; color: #64748b; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-calendar-check" style="color: #059669;"></i>
                        <?= _t('Current Month Sales', 'فروش ثبت شده در ماه جاری', 'د دې میاشتې ثبت شوی پلور') ?>
                    </div>
                    <div style="font-size: 18px; font-weight: 800; color: #059669;"><?= format_currency($monthSalesSum) ?></div>
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;"><?= _t('Today:', 'فروش امروز:', 'ننی پلور:') ?> <?= format_currency($todaySalesSum) ?></div>
                </div>
            </div>
        </div>

        <!-- 2 Column: Strategic Recommendations & Interactive Assistant -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="card" style="padding: 20px;">
                <h4 style="font-size: 14.5px; font-weight: 800; color: #0f172a; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-lightbulb" style="color: #f59e0b;"></i>
                    <?= _t('Automated Recommendations & Analysis', 'توصیه‌ها و تحلیل‌های خودکار', 'اتومات سپارښتنې او مالي تحلیل') ?>
                </h4>

                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-right: 3px solid #0284c7; padding: 12px 14px; border-radius: 6px;">
                        <div style="font-size: 12.5px; font-weight: 700; color: #0f172a; margin-bottom: 3px;">
                            <?= _t('1. Purchasing Priority & Stock Shortage', '۱. اولویت خرید و کسری گدام', '۱. د پېر لومړیتوب او د ګودام کمښت') ?>
                        </div>
                        <p style="font-size: 12px; color: #475569; margin: 0; line-height: 1.6;">
                            <?php if (!empty($lowStockItems)): ?>
                                <?= sprintf(
                                    _t('Item "%s" (%s left) is running low and risks stockout. Restocking soon is recommended.', 'جنس «%s» با تعداد موجودی (%s) در خطر توقف فروش قرار دارد. توصیه می‌شود نسبت به شارژ گدام اقدام کنید.', 'توکی «%s» (%s پاتې) د خلاصېدو په حال کې دی. سپارښتنه کېږي ژر یې پوره کړئ.'),
                                    sanitize(display_seeded_text($lowStockItems[0]['name'])),
                                    to_persian_num($lowStockItems[0]['quantity'])
                                ) ?>
                            <?php else: ?>
                                <?= _t('All key items are currently above minimum stock thresholds. Inventory levels are balanced.', 'کلیه کالاهای کلیدی فعلاً بالای حد نصاب حداقل هستند. وضعیت گدام متعادل است.', 'ټول مهم توکي دا مهال له ټیټ حد څخه پورته دي. د ګودام حالت متعادل دی.') ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-right: 3px solid #10b981; padding: 12px 14px; border-radius: 6px;">
                        <div style="font-size: 12.5px; font-weight: 700; color: #0f172a; margin-bottom: 3px;">
                            <?= _t('2. Cash Flow & Receivables Health', '۲. سلامت گردش نقدینگی و تسویه‌حساب‌ها', '۲. د نغدینې گردش او تصفیې روغتیا') ?>
                        </div>
                        <p style="font-size: 12px; color: #475569; margin: 0; line-height: 1.6;">
                            <?php $debtRatio = $totalStockValue > 0 ? round(($totalDebtsReceivable / $totalStockValue) * 100) : 0; ?>
                            <?= sprintf(
                                _t('Customer receivables represent about %s%% of stock value. Follow up promptly on credit accounts older than 20 days.', 'نسبت طلبات در دست مشتریان به ارزش کالا حدود %s٪ است. پیشنهاد می‌شود مطالبات معوقه با موعد بیش از ۲۰ روز پیگیری شوند.', 'د پېرودونکو د پورونو نسبت د توکو ارزښت ته شاوخوا %s٪ دی. سپارښتنه کېږي له ۲۰ ورځو زاړه پورونه تعقیب شي.'),
                                to_persian_num($debtRatio)
                            ) ?>
                        </p>
                    </div>

                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-right: 3px solid #8b5cf6; padding: 12px 14px; border-radius: 6px;">
                        <div style="font-size: 12.5px; font-weight: 700; color: #0f172a; margin-bottom: 3px;">
                            <?= _t('3. Top-Performing Merchandise', '۳. کالاهای پرفروش و پرسود دوره', '۳. د دورې ډېر پلورل شوي توکي') ?>
                        </div>
                        <p style="font-size: 12px; color: #475569; margin: 0; line-height: 1.6;">
                            <?php if (!empty($topSellingItems)): ?>
                                <?= sprintf(
                                    _t('"%s" leads overall sales volume. Maintaining competitive pricing and steady stock is recommended.', 'کالا «%s» بیشترین حجم فروش را ثبت کرده است. نگهداری حاشیه سود رقابتی روی این محصول توصیه می‌شود.', '«%s» تر ټولو ډېر پلورل شوی توکی دی. پر دې توکي د سیالۍ وړ بیې ساتل سپارښتنه کېږي.'),
                                    sanitize(display_seeded_text($topSellingItems[0]['product_name']))
                                ) ?>
                            <?php else: ?>
                                <?= _t('Record all daily transactions through the POS module to build accurate product demand insights.', 'برای تحلیل دقیق‌تر رفتار فروش، تمام معاملات روزانه را از طریق بخش «فروختن جنس» وارد نمایید.', 'د کره تحلیل لپاره، ټول ورځني معاملات د پلور له برخې څخه ثبت کړئ.') ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- 2. Interactive Assistant -->
            <div class="card" style="padding: 20px;">
                <h4 style="font-size: 14.5px; font-weight: 800; color: #0f172a; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-comments" style="color: #0284c7;"></i>
                    <?= _t('Ask Financial Advisor', 'پرسش مستقیم از مشاور حسابدار', 'له مالي سلاکار څخه مستقیمه پوښتنه') ?>
                </h4>

                <form method="POST" action="" style="margin-bottom: 14px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="ask_ai">

                    <div style="display: flex; gap: 8px; margin-bottom: 12px;">
                        <input type="text" name="question" value="<?= sanitize($askedQuestion) ?>" placeholder="<?= _t('Ask a financial question (e.g. profit, low stock, debt risk)...', 'سوال حسابداری خود را بپرسید (مثلاً: وضعیت سود و کسری کالا)...', 'خپله مالي پوښتنه ولیکئ (لکه: ګټه، کم توکي، پور)...') ?>" class="form-control" style="font-size: 12.5px;" required>
                        <button type="submit" class="btn btn-primary btn-sm" style="font-size: 12.5px; white-space: nowrap;">
                            <i class="fa-solid fa-paper-plane ml-1"></i> <?= _t('Ask', 'بپرس', 'وپوښتئ') ?>
                        </button>
                    </div>
                </form>

                <!-- Quick Query Chips -->
                <?php
                    $q1 = _t('How are profit and sales performing?', 'وضعیت سود و فروش چگونه است؟', 'د ګټې او پلور حالت څنګه دی؟');
                    $q2 = _t('Which stock items are running low?', 'کدام اجناس در گدام رو به اتمام است؟', 'کوم توکي په ګودام کې د خلاصېدو په حال کې دي؟');
                    $q3 = _t('How can I control debt risk?', 'چگونه ریسک قرضه‌ها را کنترل کنم؟', 'د پورونو خطر څنګه کنټرول کړم؟');
                ?>
                <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 16px;">
                    <button type="button" class="badge" style="background: #f1f5f9; border: 1px solid #cbd5e1; color: #334155; cursor: pointer; padding: 4px 8px; font-size: 11px;" onclick="document.querySelector('[name=question]').value='<?= addslashes($q1) ?>';">
                        <?= _t('Profit & Sales Summary', 'وضعیت سود و فروش', 'د ګټې او پلور لنډیز') ?>
                    </button>
                    <button type="button" class="badge" style="background: #f1f5f9; border: 1px solid #cbd5e1; color: #334155; cursor: pointer; padding: 4px 8px; font-size: 11px;" onclick="document.querySelector('[name=question]').value='<?= addslashes($q2) ?>';">
                        <?= _t('Low Stock Items', 'اجناس رو به اتمام', 'کم شوي توکي') ?>
                    </button>
                    <button type="button" class="badge" style="background: #f1f5f9; border: 1px solid #cbd5e1; color: #334155; cursor: pointer; padding: 4px 8px; font-size: 11px;" onclick="document.querySelector('[name=question]').value='<?= addslashes($q3) ?>';">
                        <?= _t('Debt Risk Control', 'کنترل ریسک قرضه‌ها', 'د پور خطر کنټرول') ?>
                    </button>
                </div>

                <!-- Output Box -->
                <div style="background: #0f172a; color: #f8fafc; border-radius: 8px; padding: 16px; min-height: 140px; font-size: 12.5px; line-height: 1.7; border: 1px solid #1e293b;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px; color: #38bdf8; font-weight: 700; font-size: 11.5px;">
                        <i class="fa-solid fa-chart-line"></i>
                        <?= _t('Analytical Response:', 'پاسخ تحلیلی:', 'تحلیلي ځواب:') ?>
                    </div>
                    <?php if ($aiQueryAnswer): ?>
                        <div style="color: #e2e8f0;"><?= nl2br(sanitize($aiQueryAnswer)) ?></div>
                    <?php else: ?>
                        <div style="color: #94a3b8; font-style: italic;">
                            <?= _t('Select a quick prompt or type a question above to inspect your live financial metrics.', 'یک سوال انتخاب کنید یا بنویسید تا سیستم اطلاعات مالی شما را بررسی و تحلیل خود را ارائه نماید.', 'یوه پوښتنه وټاکئ یا یې ولیکئ ترڅو ستاسو ژوندي مالي شمېرې وڅېړل شي.') ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
