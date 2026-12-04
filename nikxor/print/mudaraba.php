<?php
/**
 * NiKXor - Business & Inventory Management System
 * Mudaraba Formal Contract & Statement Printable Sheet
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();

$contractId = (int)($_GET['id'] ?? 0);
if ($contractId <= 0) {
    die(_t('Invalid contract ID.', 'شناسه قرارداد نامعتبر است.', 'د تړون پېژند ناسم دی.'));
}

$stmt = $pdo->prepare("SELECT * FROM mudaraba_contracts WHERE id = :id");
$stmt->execute([':id' => $contractId]);
$c = $stmt->fetch();

if (!$c) {
    die(_t('Mudaraba contract not found.', 'قرارداد مضاربت یافت نشد.', 'د مضاربت تړون ونه موندل شو.'));
}

$shopName       = get_shop_title();
$phoneCentral   = display_seeded_text(get_setting('shop_phone_central', ''));
$phoneSecondary = display_seeded_text(get_setting('shop_phone_secondary', ''));
$addressCentral = display_seeded_text(get_setting('shop_address_central', ''));

$partnerShare = ((float)$c['total_profit_amount'] * (float)$c['partner_profit_rate']) / 100;
$shopShare    = ((float)$c['total_profit_amount'] * (float)$c['shop_profit_rate']) / 100;
$remPartnerProfit = max(0, $partnerShare - (float)$c['paid_profit_to_partner']);
$remCapital = max(0, (float)$c['capital_amount'] - (float)$c['returned_capital']);

// Fetch payment receipts recorded in capital for this contract
$payoutRecords = [];
try {
    $pStmt = $pdo->prepare("SELECT * FROM capital 
        WHERE transaction_type = 'برداشت' 
          AND (source_description LIKE :pat1 OR (source_description LIKE :pat2 AND source_description LIKE '%مضاربت%'))
        ORDER BY COALESCE(transaction_date, created_at) DESC, id DESC");
    $pStmt->execute([
        ':pat1' => "%#{$contractId}%",
        ':pat2' => "%{$c['partner_name']}%"
    ]);
    $payoutRecords = $pStmt->fetchAll();
} catch (Exception $pEx) {}

// Fetch stock products tied to this contract
$stockStmt = $pdo->prepare("SELECT s.*, c.name as category_name 
                            FROM stock s 
                            LEFT JOIN categories c ON s.category_id = c.id 
                            WHERE s.mudaraba_id = :mid 
                            ORDER BY s.id ASC");
$stockStmt->execute([':mid' => $contractId]);
$cItems = $stockStmt->fetchAll();

$lang = get_current_lang();
$dir  = get_current_dir();
$align = ($dir === 'rtl') ? 'right' : 'left';
$dispPartner = display_seeded_text($c['partner_name']);
$dispTitle   = display_seeded_text($c['project_title']);
$dispCountry = display_country($c['country_source'] ?: 'واردات خارجی');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= htmlspecialchars($dir) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= _t('Mudaraba Contract', 'سند رسمی قرارداد مضاربت', 'د مضاربت تړون رسمي سند') ?> #<?= $c['id'] ?> - <?= sanitize($dispPartner) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <?php if ($dir === 'rtl'): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <?php else: ?>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
    <?php endif; ?>
    <style>
        * { box-sizing: border-box; font-family: <?= $dir === 'rtl' ? "'Vazirmatn', Tahoma, sans-serif" : "'Plus Jakarta Sans', -apple-system, sans-serif" ?>; }
        body { background: #f8fafc; margin: 0; padding: 20px; color: #0f172a; direction: <?= $dir ?>; text-align: <?= $align ?>; }
        .sheet {
            background: #ffffff;
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 20mm;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 8px;
            position: relative;
        }
        @media print {
            body { background: transparent; padding: 0; }
            .sheet { box-shadow: none; border-radius: 0; margin: 0; padding: 15mm; width: 100%; }
            .no-print { display: none !important; }
        }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 20px; }
        .tbl { width: 100%; border-collapse: collapse; margin: 16px 0; }
        .tbl th, .tbl td { border: 1px solid #cbd5e1; padding: 10px; font-size: 13.5px; }
        .tbl th { background: #f1f5f9; text-align: <?= $align ?>; width: 35%; color: #334155; }
        .tbl td { font-weight: 700; color: #0f172a; }
        .highlight { background: #f0fdf4; color: #166534; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; border: none; }
        .btn-primary { background: #0284c7; color: white; }
        .btn-secondary { background: #e2e8f0; color: #1e293b; }
    </style>
</head>
<body>

<div class="no-print" style="max-width: 210mm; margin: 0 auto 16px auto; display: flex; justify-content: space-between; align-items: center;">
    <a href="<?= BASE_URL ?>modules/mudaraba.php" class="btn btn-secondary">
        <i class="fa-solid fa-arrow-<?= $dir === 'rtl' ? 'right' : 'left' ?>"></i> <?= _t('Back to Mudaraba Account', 'بازگشت به حساب مضاربت', 'د مضاربت حساب ته ستنېدل') ?>
    </a>
    <button onclick="window.print()" class="btn btn-primary">
        <i class="fa-solid fa-print"></i> <?= _t('Print / Save PDF', 'پرینت و ذخیره PDF رسمی', 'چاپ او PDF خوندي کول') ?>
    </button>
</div>

<div class="sheet">
    <div class="header">
        <div style="font-size: 12px; color: #64748b; margin-bottom: 4px;"><?= _t('Official Partnership Statement', 'بسم الله الرحمن الرحیم', 'بسم الله الرحمن الرحیم') ?></div>
        <h1 style="font-size: 20px; font-weight: 900; margin: 4px 0;"><?= sanitize($shopName) ?></h1>
        <h2 style="font-size: 16px; font-weight: 700; color: #0284c7; margin: 6px 0;"><?= _t('Official Mudaraba Contract & Financial Statement', 'سند و صورتحساب رسمی قرارداد شرعی مضاربت', 'د مضاربت تړون رسمي سند او مالي راپور') ?></h2>
        <div style="font-size: 12px; color: #475569;">
            <?= _t('Contract No:', 'شماره قرارداد:', 'د تړون شمېره:') ?> <strong>MDR-<?= str_pad($c['id'], 4, '0', STR_PAD_LEFT) ?></strong> | <?= _t('Date:', 'تاریخ ثبت:', 'د ثبت نېټه:') ?> <?= to_persian_num($c['start_date']) ?>
        </div>
    </div>

    <table class="tbl">
        <tr>
            <th><?= _t('First Party (Investor / Rabb-ul-Mal):', 'طرف اول (سرمایه‌گذار / رب‌المال):', 'لومړی لوری (پانګوال / رب‌المال):') ?></th>
            <td><?= sanitize($dispPartner) ?> <?= !empty($c['phone']) ? '(' . sanitize($c['phone']) . ')' : '' ?></td>
        </tr>
        <tr>
            <th><?= _t('Second Party (Operator / Mudarib):', 'طرف دوم (عامل / مضارب):', 'دوهم لوری (عامل / مضارب):') ?></th>
            <td><?= sprintf(_t('Management of %s', 'مدیریت %s', 'د %s مدیریت'), sanitize($shopName)) ?></td>
        </tr>
        <tr>
            <th><?= _t('Shipment / Merchandise Description:', 'شرح کالا و محموله خریداری شده:', 'د پېرودل شوي مال تفصیل:') ?></th>
            <td><?= sanitize($dispTitle) ?></td>
        </tr>
        <tr>
            <th><?= _t('Sourcing Country / Origin:', 'کشور مبدا خریداری:', 'د پېر مبدا هېواد:') ?></th>
            <td><?= sanitize($dispCountry) ?></td>
        </tr>
        <tr class="highlight">
            <th><?= _t('Principal Capital Invested:', 'اصل سرمایه تحویل داده شده:', 'سپارل شوې اصلي پانګه:') ?></th>
            <td style="font-size: 16px; font-weight: 800;"><?= format_money($c['capital_amount']) ?></td>
        </tr>
        <tr>
            <th><?= _t('Agreed Profit Split Ratio:', 'نسبت تقسیم مفاد شرعی:', 'د ګټې د وېش هوکړه شوی نسبت:') ?></th>
            <td><?= _t('Investor:', 'سهم سرمایه‌گذار:', 'د پانګوال برخه:') ?> <strong><?= to_persian_num((float)$c['partner_profit_rate']) ?>%</strong> | <?= _t('Operator:', 'سهم عامل (تجارت):', 'د عامل برخه:') ?> <strong><?= to_persian_num((float)$c['shop_profit_rate']) ?>%</strong></td>
        </tr>
        <tr>
            <th><?= _t('Total Sales to Date:', 'مجموع فروش کالا تا کنون:', 'تر اوسه ټول پلور:') ?></th>
            <td><?= format_money($c['total_sales_amount']) ?></td>
        </tr>
        <tr>
            <th><?= _t('Total Realized Profit:', 'مجموع مفاد حاصله از فروش کالا:', 'له پلور څخه ټوله ترلاسه شوې ګټه:') ?></th>
            <td style="color: #0284c7;"><?= format_money($c['total_profit_amount']) ?></td>
        </tr>
        <tr>
            <th><?= _t('Investor Profit Share:', 'کل سهم مفاد سرمایه‌گذار:', 'د پانګوال د ګټې ټوله برخه:') ?></th>
            <td style="color: #7e22ce;"><?= format_money($partnerShare) ?></td>
        </tr>
        <tr>
            <th><?= _t('Profit Paid to Investor:', 'سود پرداخت شده به سرمایه‌گذار (رسید سود):', 'پانګوال ته تادیه شوې ګټه:') ?></th>
            <td style="color: #166534;"><?= format_money($c['paid_profit_to_partner']) ?></td>
        </tr>
        <tr>
            <th><?= _t('Returned Principal Capital:', 'اصل سرمایه بازگردانده شده (استرداد به شریک):', 'بېرته شوې اصلي پانګه:') ?></th>
            <td style="color: #2563eb;"><?= format_money($c['returned_capital']) ?></td>
        </tr>
        <tr style="background: #f0fdf4;">
            <th><?= _t('Total Payouts to Partner:', 'مجموع کل پرداختی‌های انجام شده به شریک:', 'شریک ته شوې ټولې تادیې:') ?></th>
            <td style="color: #15803d; font-size: 15px; font-weight: 900;">
                <?= format_money((float)$c['paid_profit_to_partner'] + (float)$c['returned_capital']) ?>
            </td>
        </tr>
        <tr>
            <th><?= _t('Remaining Profit Payable:', 'باقیمانده مفاد قابل پرداخت به شریک:', 'شریک ته د ګټې پاتې برخه:') ?></th>
            <td style="color: <?= $remPartnerProfit > 0 ? '#b91c1c' : '#166534' ?>; font-weight: bold;">
                <?= $remPartnerProfit > 0 ? format_money($remPartnerProfit) : _t('Settled (0)', 'تسویه شده (۰)', 'تصفیه شوی (۰)') ?>
            </td>
        </tr>
        <tr>
            <th><?= _t('Remaining Principal Capital Held:', 'مانده اصل سرمایه نزد تجارت:', 'پاتې اصلي پانګه:') ?></th>
            <td style="color: <?= $remCapital > 0 ? '#ea580c' : '#166534' ?>; font-weight: bold;">
                <?= $remCapital > 0 ? format_money($remCapital) : _t('Fully Returned (0)', 'استرداد کامل (۰)', 'بشپړه بېرته شوې (۰)') ?>
            </td>
        </tr>
        <?php if (!empty($c['settlement_date'])): ?>
        <tr>
            <th><?= _t('Settlement Date:', 'تاریخ پرداخت / موعد تسویه:', 'د تصفیې نېټه:') ?></th>
            <td><?= to_persian_num($c['settlement_date']) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <th><?= _t('Current Contract Status:', 'وضعیت فعلی قرارداد:', 'د تړون اوسنی حالت:') ?></th>
            <td>
                <?php if ($c['status'] === 'settled'): ?>
                    <span style="color: #166534; font-weight: 800;"><?= _t('Settled & Completed', 'تسویه کامل و خاتمه یافته', 'په بشپړه توګه تصفیه شوی') ?></span>
                <?php elseif ($c['status'] === 'active'): ?>
                    <span style="color: #0284c7; font-weight: 800;"><?= _t('Active & Ongoing', 'جاری و در حال گردش', 'روان او فعال') ?></span>
                <?php else: ?>
                    <span><?= sanitize(display_status($c['status'])) ?></span>
                <?php endif; ?>
            </td>
        </tr>
        <?php if (!empty($c['notes'])): ?>
        <tr>
            <th><?= _t('Terms & Notes:', 'توضیحات و شروط خاص:', 'توضیحات او ځانګړي شرایط:') ?></th>
            <td><?= nl2br(sanitize($c['notes'])) ?></td>
        </tr>
        <?php endif; ?>
    </table>

    <?php if (!empty($cItems)): ?>
    <div style="margin-top: 24px;">
        <h3 style="font-size: 14px; font-weight: 800; color: #0f172a; margin-bottom: 8px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px;">
            <?= _t('Inventory Items Registered Under This Contract:', 'لیست اجناس و اقلام ثبت‌شده در گدام تحت پوشش این قرارداد:', 'د دې مضاربت تړون لاندې په ګودام کې ثبت شوي توکي:') ?>
        </h3>
        <table class="tbl" style="margin-top: 6px;">
            <thead>
                <tr style="background: #f1f5f9;">
                    <th style="width: 30px; text-align: center;">#</th>
                    <th style="width: 25%;"><?= _t('Item Name', 'نام جنس', 'د توکي نوم') ?></th>
                    <th style="width: 15%;"><?= _t('Category', 'دسته‌بندی', 'کټګوري') ?></th>
                    <th><?= _t('Specifications', 'مشخصات فنی', 'تخنیکي ځانګړتیاوې') ?></th>
                    <th style="text-align: center; width: 60px;"><?= _t('Qty', 'تعداد', 'شمېر') ?></th>
                    <th style="text-align: center; width: 90px;"><?= _t('Unit Cost', 'نرخ تمام‌شد', 'تمام‌شد بیه') ?></th>
                    <th style="text-align: center; width: 90px;"><?= _t('Sale Price', 'نرخ فروش', 'د پلور بیه') ?></th>
                    <th style="text-align: center; width: 100px;"><?= _t('Total Capital', 'مجموع سرمایه', 'ټوله پانګه') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $pIdx = 1;
                foreach ($cItems as $item):
                    $costTotal = ((float)$item['purchase_price'] + (float)$item['expenses']) * (int)$item['quantity'];
                ?>
                <tr>
                    <td style="text-align: center; font-weight: normal;"><?= to_persian_num($pIdx++) ?></td>
                    <td style="font-weight: bold;"><?= sanitize(display_seeded_text($item['name'])) ?></td>
                    <td style="font-weight: normal;"><?= sanitize(!empty($item['category_name']) ? display_seeded_text($item['category_name']) : _t('General', 'متفرقه', 'متفرقه')) ?></td>
                    <td style="font-size: 12px; font-weight: normal; color: #334155;"><?= sanitize(!empty($item['specifications']) ? display_seeded_text($item['specifications']) : '-') ?></td>
                    <td style="text-align: center;"><?= to_persian_num($item['quantity']) ?></td>
                    <td style="text-align: center; font-weight: normal;"><?= format_money($item['purchase_price'] + $item['expenses'], false) ?></td>
                    <td style="text-align: center; font-weight: normal; color: #0284c7;"><?= format_money($item['sale_price'], false) ?></td>
                    <td style="text-align: center; font-weight: bold; color: #166534;"><?= format_money($costTotal, false) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($payoutRecords)): ?>
    <div style="margin-top: 20px;">
        <h3 style="font-size: 13.5px; font-weight: 800; color: #166534; margin-bottom: 8px; border-bottom: 1px solid #bbf7d0; padding-bottom: 4px;">
            <i class="fa-solid fa-receipt"></i> <?= _t('Partner Payout Receipts History:', 'صورت و تاریخچه رسیدهای وجه پرداخت‌شده به شریک:', 'شریک ته د تادیه شوو پیسو تاریخچه:') ?>
        </h3>
        <table class="tbl" style="margin-top: 6px;">
            <thead>
                <tr style="background: #f0fdf4;">
                    <th style="width: 30px; text-align: center;">#</th>
                    <th style="width: 100px;"><?= _t('Date', 'تاریخ پرداخت', 'نېټه') ?></th>
                    <th><?= _t('Description', 'شرح پرداخت', 'تفصیل') ?></th>
                    <th style="width: 120px; text-align: center;"><?= _t('Receipt Amount', 'مبلغ رسید', 'د رسید مبلغ') ?></th>
                    <th style="width: 90px; text-align: center;"><?= _t('Status', 'وضعیت', 'حالت') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $rcIdx = 1;
                foreach ($payoutRecords as $rc):
                    $rcDate = !empty($rc['transaction_date']) ? $rc['transaction_date'] : date('Y-m-d', strtotime($rc['created_at']));
                ?>
                <tr>
                    <td style="text-align: center;"><?= to_persian_num($rcIdx++) ?></td>
                    <td><strong><?= to_persian_num($rcDate) ?></strong></td>
                    <td style="font-size: 11.5px;"><?= sanitize($lang === 'en' ? (_t('Mudaraba payout to ', 'پرداخت وجه مضاربت به ', 'مضاربت تادیه ') . $dispPartner) : $rc['source_description']) ?></td>
                    <td style="text-align: center; font-weight: bold; color: #15803d;"><?= format_money($rc['amount']) ?></td>
                    <td style="text-align: center; color: #166534; font-size: 11px; font-weight: bold;"><?= _t('Paid', 'تسلیم گردید', 'تادیه شوه') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div style="margin-top: 30px; font-size: 12px; line-height: 1.8; color: #475569; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
        <strong><?= _t('Mudaraba Agreement Clause:', 'ماده شرعی مضاربت:', 'د مضاربت شرعي ماده:') ?></strong>
        <?= _t('Both parties mutually agree that the above capital is allocated to purchase and trade the specified merchandise, with realized profits divided according to the agreed ratios in accordance with Mudaraba principles.', 'طرفین با رضایت کامل توافق نمودند که سرمایه فوق جهت خرید و فروش کالای متذکره به کار گرفته شده و سود حاصله طبق فیصدی‌های توافق‌شده تقسیم گردد. سود و زیان احتمالی مطابق با موازین فقهی و شریعت اسلامی تطبیق می‌گردد.', 'دواړه لوري په بشپړ رضایت سره هوکړه کوي چې یاده پانګه د نوموړو توکو په پېر او پلور کې وکارول شي او ګټه د ټاکل شوو سلنو مطابق ووېشل شي.') ?>
    </div>

    <div style="display: flex; justify-content: space-between; margin-top: 50px; padding: 0 30px;">
        <div style="text-align: center;">
            <div style="font-size: 13px; font-weight: 700; margin-bottom: 50px;"><?= _t('Investor Signature (Rabb-ul-Mal):', 'امضاء و شست سرمایه‌گذار (رب‌المال):', 'د پانګوال لاسلیک (رب‌المال):') ?></div>
            <div>................................................</div>
        </div>
        <div style="text-align: center;">
            <div style="font-size: 13px; font-weight: 700; margin-bottom: 50px;"><?= _t('Store Stamp & Signature (Mudarib):', 'مهر و امضاء مدیریت فروشگاه (مضارب):', 'د پلورنځي مهر او لاسلیک (مضارب):') ?></div>
            <div>................................................</div>
        </div>
    </div>

    <div style="position: absolute; bottom: 15mm; left: 20mm; right: 20mm; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 8px;">
        <?= _t('Address:', 'نشانی:', 'پته:') ?> <?= sanitize($addressCentral) ?> | <?= _t('Phone:', 'تلفن:', 'تلیفون:') ?> <?= sanitize($phoneCentral) ?>
    </div>
</div>

</body>
</html>
