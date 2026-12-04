<?php
/**
 * NiKXor - Business & Inventory Management System
 * Dedicated Trend A5 / Thermal / Word Invoice
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();

$saleId = (int)($_GET['id'] ?? 0);
$isDemo = (isset($_GET['demo']) && $_GET['demo'] == '1');
$sale   = null;
$items  = [];

if ($saleId > 0) {
    $stmt = $pdo->prepare("SELECT s.*, u.fullname as staff_name 
                           FROM sales s 
                           LEFT JOIN users u ON s.created_by = u.id 
                           WHERE s.id = :id");
    $stmt->execute([':id' => $saleId]);
    $sale = $stmt->fetch();

    if ($sale) {
        $itemStmt = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id = :sid ORDER BY id ASC");
        $itemStmt->execute([':sid' => $saleId]);
        $items = $itemStmt->fetchAll();
    }
}

// Fallback to demo mode for quick live preview
if (!$sale && ($isDemo || $saleId === 0)) {
    $sale = [
        'id'               => 786,
        'invoice_no'       => 'INV-' . date('Ymd') . '-001',
        'created_at'       => date('Y-m-d H:i:s'),
        'customer_name'    => _t('Ahmad Shafiq Nowrozi', 'احمد شفیق نوروزی', 'احمد شفیق نوروزي'),
        'customer_phone'   => '0788123456',
        'payment_type'     => 'نقد',
        'paid_amount'      => 38500,
        'remaining_amount' => 0,
        'total_amount'     => 38500,
        'notes'            => _t('Delivered with standard packaging and 24-hour inspection guarantee', 'تحویل همراه با بسته‌بندی استاندارد و ضمانت بررسی ۲۴ ساعته', 'له معیاري بسته بندۍ او ۲۴ ساعته چک تضمین سره تحویل شو'),
        'created_by'       => 1,
        'staff_name'       => _t('Sales Manager', 'مدیر فروش', 'د پلور مدیر')
    ];
    $items = [
        [
            'product_name'    => _t('Commercial Product Batch Series A', 'محموله کالای تجاری سری A', 'سوداګریز توکی سری A'),
            'specifications'  => _t('Grade A Standard Spec - Export Quality Pack', 'مشخصات استاندارد درجه یک - بسته‌بندی تجاری اصلی', 'لومړۍ درجه معیاري کیفیت - اصلي سوداګریزه بسته بندي'),
            'quantity'        => 1,
            'unit_sale_price' => 36500,
            'total_price'     => 36500
        ],
        [
            'product_name'    => _t('Standard Protective Packaging Pack', 'بسته استاندارد محافظ و بسته‌بندی تجاری', 'معیاري بسته بندي او محافظتي پوښ'),
            'specifications'  => _t('Heavy-Duty Full Protection Kit', 'بسته تکمیلی و محافظت کامل', 'بشپړ محافظتي کټ'),
            'quantity'        => 1,
            'unit_sale_price' => 2000,
            'total_price'     => 2000
        ]
    ];
}

if (!$sale) {
    die('<div style="font-family: sans-serif; text-align: center; margin-top: 50px; direction: ' . get_current_dir() . ';">' . _t('Invoice not found.', 'بل مورد نظر یافت نشد.', 'غوښتل شوی بل ونه موندل شو.') . ' <a href="../modules/sales.php">' . _t('Back to Sales', 'بازگشت به فروشات', 'پلور ته ستنېدل') . '</a></div>');
}

// Load Customizable Studio Settings (and apply seeded text localization)
$shopName          = get_shop_title();
$invoiceTitle      = display_seeded_text(get_setting('invoice_title', 'بل رسمی فروش کالا و خدمات'));
$shopSlogan        = display_seeded_text(get_setting('shop_slogan', 'مدیریت هوشمند فروش، گدام و حسابداری جامع فروشگاه'));
$shopLogo          = get_setting('shop_logo', '');
$phoneCentral      = display_seeded_text(get_setting('shop_phone_central', ''));
$phoneSecondary    = display_seeded_text(get_setting('shop_phone_secondary', ''));
$showPhoneSec      = (get_setting('invoice_show_phone_secondary', '0') == '1') && ($phoneSecondary !== '');
$phoneWhatsapp     = get_setting('shop_phone_whatsapp', '');
$showWhatsapp      = (get_setting('invoice_show_whatsapp', '0') == '1') && ($phoneWhatsapp !== '');
$addressCentral    = display_seeded_text(get_setting('shop_address_central', ''));
$addressSecondary  = display_seeded_text(get_setting('shop_address_secondary', ''));
$showAddressSec    = (get_setting('invoice_show_address_secondary', '0') == '1') && ($addressSecondary !== '');
$currencyTitle     = get_currency_label();
$footerNote        = display_seeded_text(get_setting('invoice_footer_note', 'اجناس فروخته شده بدون بل و فاکتور رسمی مسترد یا تعویض نمی‌گردد.'));
$showTerms         = (get_setting('invoice_show_terms', '1') == '1');
$thankYouMsg       = display_seeded_text(get_setting('invoice_thank_you', 'با تشکر از خریداری و حسن اعتماد شما به این فروشگاه'));
$showSignatures    = (get_setting('invoice_show_signatures', '1') == '1');
$sigShopText       = display_seeded_text(get_setting('invoice_signature_shop_text', 'امضاء یا مهر فروشگاه'));
$sigCustText       = display_seeded_text(get_setting('invoice_signature_cust_text', 'امضاء یا شست مشتری'));
$showBarcode       = (get_setting('invoice_show_barcode', '1') == '1');

// Visual Settings
$logoPosition      = get_setting('invoice_logo_position', 'right');
$watermarkEnabled  = (get_setting('invoice_watermark_enabled', '1') == '1');
$watermarkOpacity  = get_setting('invoice_watermark_opacity', '0.07');
$watermarkSize     = get_setting('invoice_watermark_size', 'medium');
$accentColor       = get_setting('invoice_accent_color', '#0f172a');
$borderStyle       = get_setting('invoice_border_style', 'modern');

$defaultFormat     = get_setting('invoice_format', 'a5');
$format            = $_GET['format'] ?? $defaultFormat;
$autoPrint         = (int)get_setting('auto_print_invoice', '0');

$saleDate = date('Y/m/d', strtotime($sale['created_at']));
$saleTime = date('H:i:s', strtotime($sale['created_at']));
$dir      = get_current_dir();
$lang     = get_current_lang();
$textAlign = ($dir === 'rtl') ? 'right' : 'left';

// Handle Microsoft Word / Doc export
if ((isset($_GET['export']) && $_GET['export'] === 'doc') || ($format === 'doc' && isset($_GET['download']))) {
    header("Content-Type: application/vnd.ms-word; charset=UTF-8");
    header("Content-Disposition: attachment; filename=invoice_" . preg_replace('/[^a-zA-Z0-9_-]/', '', $sale['invoice_no']) . ".doc");
    header("Cache-Control: private, max-age=0, must-revalidate");
    header("Pragma: public");
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40" lang="' . htmlspecialchars($lang) . '" dir="' . htmlspecialchars($dir) . '">';
    echo '<head><meta charset="utf-8"><title>' . htmlspecialchars(_t('Sales Invoice', 'بل فروش', 'د پلور بل')) . ' ' . htmlspecialchars($sale['invoice_no']) . '</title>';
    echo '<style>
        body { font-family: Tahoma, Arial, sans-serif; direction: ' . $dir . '; text-align: ' . $textAlign . '; margin: 20px; font-size: 11pt; color: #1e293b; }
        .tbl { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .tbl th, .tbl td { border: 1px solid #333333; padding: 6px 8px; font-size: 10pt; text-align: center; }
        .tbl th { background-color: #f1f5f9; font-weight: bold; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid ' . htmlspecialchars($accentColor) . '; padding-bottom: 10px; }
        .meta-table { width: 100%; margin-bottom: 15px; }
        .meta-table td { padding: 4px; font-size: 10pt; }
        .total-box { margin-top: 15px; border: 1px solid #333; padding: 10px; background: #f8fafc; }
    </style></head><body>';

    echo '<div class="header">';
    echo '<h1 style="margin: 0; font-size: 18pt; color: ' . htmlspecialchars($accentColor) . ';">' . htmlspecialchars($shopName) . '</h1>';
    echo '<p style="margin: 5px 0; font-size: 11pt;">' . htmlspecialchars($invoiceTitle) . '</p>';
    if (!empty($shopSlogan)) {
        echo '<p style="margin: 2px 0; font-size: 9pt; color: #666;">' . htmlspecialchars($shopSlogan) . '</p>';
    }
    echo '<p style="margin: 4px 0; font-size: 9pt; color: #555;">' . htmlspecialchars(_t('Phone:', 'شماره تماس:', 'اړیکه:')) . ' ' . htmlspecialchars($phoneCentral) . ($showPhoneSec && !empty($phoneSecondary) ? ' | ' . htmlspecialchars($phoneSecondary) : '') . ($showWhatsapp && !empty($phoneWhatsapp) ? ' | ' . htmlspecialchars(_t('WhatsApp:', 'واتساپ:', 'واټساپ:')) . ' ' . htmlspecialchars($phoneWhatsapp) : '') . '</p>';
    echo '<p style="margin: 2px 0; font-size: 9pt; color: #555;">' . htmlspecialchars(_t('Address:', 'آدرس:', 'پته:')) . ' ' . htmlspecialchars($addressCentral) . ($showAddressSec && !empty($addressSecondary) ? ' — ' . htmlspecialchars($addressSecondary) : '') . '</p>';
    echo '</div>';

    echo '<table class="meta-table">';
    echo '<tr>';
    echo '<td><strong>' . htmlspecialchars(_t('Invoice No:', 'شماره بل:', 'د بل شمېره:')) . '</strong> ' . htmlspecialchars($sale['invoice_no']) . '</td>';
    echo '<td><strong>' . htmlspecialchars(_t('Date & Time:', 'تاریخ و ساعت:', 'نېټه او وخت:')) . '</strong> ' . htmlspecialchars($saleDate) . ' ' . htmlspecialchars($saleTime) . '</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td><strong>' . htmlspecialchars(_t('Customer:', 'نام مشتری:', 'پېرودونکی:')) . '</strong> ' . htmlspecialchars(display_seeded_text($sale['customer_name'])) . '</td>';
    echo '<td><strong>' . htmlspecialchars(_t('Phone:', 'شماره تماس:', 'د اړیکې شمېره:')) . '</strong> ' . htmlspecialchars($sale['customer_phone'] ?: '-') . '</td>';
    echo '</tr>';
    echo '</table>';

    echo '<table class="tbl">';
    echo '<thead><tr>';
    echo '<th style="width: 30px;">#</th>';
    echo '<th>' . htmlspecialchars(_t('Item Description & Specs', 'شرح کالا و مشخصات', 'د توکي تفصیل او ځانګړتیاوې')) . '</th>';
    echo '<th style="width: 60px;">' . htmlspecialchars(_t('Qty', 'تعداد', 'شمېر')) . '</th>';
    echo '<th style="width: 100px;">' . htmlspecialchars(_t('Unit Price', 'قیمت فی', 'د یوې بیه')) . ' (' . htmlspecialchars($currencyTitle) . ')</th>';
    echo '<th style="width: 110px;">' . htmlspecialchars(_t('Total', 'مجموع', 'ټولټال')) . ' (' . htmlspecialchars($currencyTitle) . ')</th>';
    echo '</tr></thead><tbody>';

    $idx = 1;
    foreach ($items as $it) {
        echo '<tr>';
        echo '<td>' . $idx++ . '</td>';
        echo '<td style="text-align: ' . $textAlign . ';"><strong>' . htmlspecialchars(display_seeded_text($it['product_name'])) . '</strong>' . (!empty($it['specifications']) ? '<br><small style="color: #666;">' . htmlspecialchars(display_seeded_text($it['specifications'])) . '</small>' : '') . '</td>';
        echo '<td>' . (int)$it['quantity'] . '</td>';
        echo '<td>' . to_persian_num(number_format((float)($it['unit_sale_price'] ?? 0))) . '</td>';
        echo '<td>' . to_persian_num(number_format((float)($it['total_price'] ?? 0))) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';

    echo '<div class="total-box">';
    echo '<p style="margin: 3px 0; font-size: 13pt;"><strong>' . htmlspecialchars(_t('Grand Total Payable:', 'مبلغ کل قابل پرداخت:', 'د ورکړې وړ ټول مبلغ:')) . '</strong> ' . to_persian_num(number_format($sale['total_amount'])) . ' ' . htmlspecialchars($currencyTitle) . '</p>';
    echo '<p style="margin: 3px 0;"><strong>' . htmlspecialchars(_t('Payment Type:', 'نوع پرداخت:', 'د تادیې ډول:')) . '</strong> ' . htmlspecialchars(display_payment_type($sale['payment_type'])) . '</p>';
    echo '<p style="margin: 3px 0;"><strong>' . htmlspecialchars(_t('Paid Amount:', 'مبلغ پرداخت شده:', 'تادیه شوی مبلغ:')) . '</strong> ' . to_persian_num(number_format($sale['paid_amount'])) . ' ' . htmlspecialchars($currencyTitle) . '</p>';
    if ((float)$sale['remaining_amount'] > 0) {
        echo '<p style="margin: 3px 0; color: #b91c1c;"><strong>' . htmlspecialchars(_t('Remaining Balance:', 'باقی مانده طلب:', 'پاتې حساب:')) . '</strong> ' . to_persian_num(number_format($sale['remaining_amount'])) . ' ' . htmlspecialchars($currencyTitle) . '</p>';
    }
    echo '</div>';

    if ($showTerms && !empty($footerNote)) {
        echo '<p style="margin-top: 15px; font-size: 9pt; color: #555; text-align: center;">' . htmlspecialchars($footerNote) . '</p>';
    }
    if (!empty($thankYouMsg)) {
        echo '<p style="margin-top: 5px; font-size: 10pt; font-weight: bold; text-align: center; color: ' . htmlspecialchars($accentColor) . ';">' . htmlspecialchars($thankYouMsg) . '</p>';
    }

    echo '</body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= htmlspecialchars($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($invoiceTitle) ?> - <?= sanitize($sale['invoice_no']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <?php if ($dir === 'rtl'): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <?php else: ?>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/print.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="../assets/css/print.css?v=<?= APP_VERSION ?>">
    <style>
        :root {
            --inv-accent: <?= sanitize($accentColor) ?>;
            --inv-accent-light: <?= sanitize($accentColor) ?>15;
            --inv-border-color: #cbd5e1;
        }

        <?php
        $inlineCssPath = __DIR__ . '/../assets/css/print.css';
        if (file_exists($inlineCssPath)) {
            echo file_get_contents($inlineCssPath);
        }
        ?>

        body[dir="ltr"], html[dir="ltr"] body {
            direction: ltr;
            text-align: left;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        html[dir="ltr"] .invoice-container {
            direction: ltr;
            text-align: left;
        }
        html[dir="ltr"] .inv-table td.text-right,
        html[dir="ltr"] .inv-table th.text-right {
            text-align: left !important;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 6px 14px;
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
            transition: all 0.15s ease;
            white-space: nowrap;
            font-family: inherit;
        }
        .btn-primary {
            background-color: var(--inv-accent);
            color: #ffffff;
            border-color: var(--inv-accent);
        }
        .btn-primary:hover { opacity: 0.9; }
        .btn-secondary {
            background-color: #f8fafc;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-secondary:hover { background-color: #e2e8f0; color: #0f172a; }
        .btn-sm { padding: 5px 10px; font-size: 11.5px; }
    </style>
</head>
<body class="invoice-screen-wrapper" dir="<?= htmlspecialchars($dir) ?>">

<!-- Action Buttons Bar (Hidden on Print) -->
<div class="invoice-actions no-print" style="width: <?= ($format === 'thermal') ? '80mm' : '148mm' ?>;">
    <div style="display: flex; gap: 6px; align-items: center;">
        <a href="<?= BASE_URL ?>modules/invoices.php" class="btn btn-secondary btn-sm" title="<?= _t('All Invoices', 'مشاهده لیست تمام بل‌ها', 'د ټولو بلونو لېست') ?>">
            <i class="fa-solid fa-list ml-1"></i> <?= _t('Invoices', 'آرشیف بل‌ها', 'بلونه') ?>
        </a>
        <a href="<?= BASE_URL ?>modules/sales.php" class="btn btn-secondary btn-sm" title="<?= _t('New Sale', 'فروش کالا جدید', 'نوی پلور') ?>">
            <i class="fa-solid fa-plus ml-1"></i> <?= _t('New Bill', 'بل جدید', 'نوی بل') ?>
        </a>
        <a href="<?= BASE_URL ?>modules/settings.php#invoice-design" class="btn btn-secondary btn-sm" title="<?= _t('Invoice Design Settings', 'تنظیمات دیزاین بل', 'د بل ډیزاین تنظیمات') ?>" style="background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1;">
            <i class="fa-solid fa-sliders ml-1"></i> <?= _t('Bill Settings', 'تنظیمات بل', 'د بل ترتیبات') ?>
        </a>
    </div>
    <div style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm" style="background: var(--inv-accent); border-color: var(--inv-accent);" title="<?= _t('Print or Save PDF', 'چاپ مستقیم یا ذخیره PDF', 'مستقیم چاپ یا PDF') ?>">
            <i class="fa-solid fa-print ml-1"></i> <?= _t('Print A5', 'پرینت A5', 'چاپ A5') ?>
        </button>
        <a href="?id=<?= $saleId ?>&export=doc<?= $isDemo ? '&demo=1' : '' ?>" class="btn btn-secondary btn-sm" style="background: #1e3a8a; color: #ffffff;" title="<?= _t('Download Word Document', 'دانلود نسخه ورد', 'د Word نسخه ډاونلوډ') ?>">
            <i class="fa-solid fa-file-word ml-1"></i> <?= _t('Word', 'ورد', 'Word') ?>
        </a>
        <a href="?id=<?= $saleId ?>&format=<?= ($format === 'thermal' ? 'a5' : 'thermal') ?><?= $isDemo ? '&demo=1' : '' ?>" class="btn btn-secondary btn-sm" title="<?= _t('Switch Print Format', 'تغییر ظاهر بل', 'د بل بڼه بدلول') ?>">
            <i class="fa-solid fa-receipt ml-1"></i> <?= ($format === 'thermal' ? _t('A5 Sheet', 'بل A5', 'بل A5') : _t('80mm Thermal', 'فیش ۸۰ میلی‌متری', 'رسید ۸۰ میلی‌متری')) ?>
        </a>
    </div>
</div>

<!-- A5 Invoice Sheet -->
<div class="invoice-container border-<?= sanitize($borderStyle) ?>" style="<?= ($format === 'thermal') ? 'width: 80mm; min-height: auto; padding: 4mm;' : '' ?>">

    <?php if ($watermarkEnabled && !empty($shopLogo) && file_exists(__DIR__ . '/../uploads/' . $shopLogo)): ?>
        <div class="inv-watermark-wrapper" style="opacity: <?= (float)$watermarkOpacity ?>;">
            <img src="<?= BASE_URL ?>uploads/<?= sanitize($shopLogo) ?>" alt="Watermark" class="inv-watermark-img size-<?= sanitize($watermarkSize) ?>">
        </div>
    <?php endif; ?>

    <div class="inv-content-layer">
        <div>
            <!-- HEADER SECTION -->
            <div class="inv-header logo-<?= sanitize($logoPosition) ?>">
                <?php if ($logoPosition === 'center'): ?>
                    <div class="inv-brand">
                        <?php if (!empty($shopLogo) && file_exists(__DIR__ . '/../uploads/' . $shopLogo)): ?>
                            <div class="inv-logo-box" style="margin-bottom: 4px;">
                                <img src="<?= BASE_URL ?>uploads/<?= sanitize($shopLogo) ?>" alt="Logo">
                            </div>
                        <?php endif; ?>
                        <div class="inv-title">
                            <h1><?= sanitize($shopName) ?></h1>
                            <?php if (!empty($shopSlogan)): ?>
                                <p><?= sanitize($shopSlogan) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="inv-badge-box">
                        <div class="bill-label"><?= sanitize($invoiceTitle) ?></div>
                    </div>
                <?php elseif ($logoPosition === 'left'): ?>
                    <div class="inv-badge-box">
                        <div class="bill-label"><?= sanitize($invoiceTitle) ?></div>
                    </div>
                    <div class="inv-brand">
                        <div class="inv-title">
                            <h1><?= sanitize($shopName) ?></h1>
                            <?php if (!empty($shopSlogan)): ?>
                                <p><?= sanitize($shopSlogan) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($shopLogo) && file_exists(__DIR__ . '/../uploads/' . $shopLogo)): ?>
                            <div class="inv-logo-box">
                                <img src="<?= BASE_URL ?>uploads/<?= sanitize($shopLogo) ?>" alt="Logo">
                            </div>
                        <?php endif; ?>
                    </div>
                <?php elseif ($logoPosition === 'none'): ?>
                    <div class="inv-brand">
                        <div class="inv-title">
                            <h1><?= sanitize($shopName) ?></h1>
                            <?php if (!empty($shopSlogan)): ?>
                                <p><?= sanitize($shopSlogan) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="inv-badge-box">
                        <div class="bill-label"><?= sanitize($invoiceTitle) ?></div>
                    </div>
                <?php else: ?>
                    <div class="inv-brand">
                        <?php if (!empty($shopLogo) && file_exists(__DIR__ . '/../uploads/' . $shopLogo)): ?>
                            <div class="inv-logo-box">
                                <img src="<?= BASE_URL ?>uploads/<?= sanitize($shopLogo) ?>" alt="Logo">
                            </div>
                        <?php else: ?>
                            <div class="inv-logo-box" style="background: var(--inv-accent); color: #ffffff;">
                                <i class="fa-solid fa-store"></i>
                            </div>
                        <?php endif; ?>
                        <div class="inv-title">
                            <h1><?= sanitize($shopName) ?></h1>
                            <?php if (!empty($shopSlogan)): ?>
                                <p><?= sanitize($shopSlogan) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="inv-badge-box">
                        <div class="bill-label"><?= sanitize($invoiceTitle) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- CONTACT INFORMATION & ADDRESSES -->
            <div class="inv-meta-grid">
                <div class="inv-meta-col">
                    <p>
                        <strong><i class="fa-solid fa-phone ml-1 text-primary"></i> <?= _t('Phone Numbers:', 'شماره های تماس:', 'د اړیکې شمېرې:') ?></strong>
                        <span><?= sanitize($phoneCentral) ?></span>
                        <?php if ($showPhoneSec && !empty($phoneSecondary)): ?>
                            <span style="display: block; margin-top: 1px;"><?= sanitize($phoneSecondary) ?></span>
                        <?php endif; ?>
                    </p>
                    <?php if ($showWhatsapp && !empty($phoneWhatsapp)): ?>
                        <p style="margin-top: 2px;">
                            <strong><i class="fa-brands fa-whatsapp ml-1" style="color: #16a34a;"></i> <?= _t('WhatsApp:', 'واتساپ:', 'واټساپ:') ?></strong>
                            <span><?= sanitize($phoneWhatsapp) ?></span>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="inv-meta-col">
                    <p>
                        <strong><i class="fa-solid fa-location-dot ml-1 text-primary"></i> <?= _t('Address:', 'آدرس:', 'پته:') ?></strong>
                        <span><?= sanitize($addressCentral) ?></span>
                    </p>
                    <?php if ($showAddressSec && !empty($addressSecondary)): ?>
                        <p style="margin-top: 2px;">
                            <strong><?= _t('Branch 2:', 'شعبه دوم:', 'دوهمه څانګه:') ?></strong>
                            <span><?= sanitize($addressSecondary) ?></span>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- INVOICE DETAILS STRIP -->
            <div class="inv-details-strip">
                <div class="inv-detail-item">
                    <span><?= _t('Invoice No:', 'شماره بل:', 'د بل شمېره:') ?></span>
                    <strong><?= sanitize($sale['invoice_no']) ?></strong>
                </div>
                <div class="inv-detail-item">
                    <span><?= _t('Date & Time:', 'تاریخ و ساعت:', 'نېټه او وخت:') ?></span>
                    <strong><?= to_persian_num($saleDate) ?> - <?= to_persian_num($saleTime) ?></strong>
                </div>
                <div class="inv-detail-item">
                    <span><?= _t('Customer:', 'مشتری محترم:', 'دروند پېرودونکی:') ?></span>
                    <strong><?= sanitize(display_seeded_text($sale['customer_name'])) ?></strong>
                </div>
                <div class="inv-detail-item">
                    <span><?= _t('Phone:', 'شماره تماس:', 'د اړیکې شمېره:') ?></span>
                    <strong><?= sanitize($sale['customer_phone'] ?: '-') ?></strong>
                </div>
            </div>

            <!-- ITEMS TABLE -->
            <table class="inv-table">
                <thead>
                    <tr>
                        <th style="width: 26px;">#</th>
                        <th><?= _t('Item Description', 'شرح کالا و جنس', 'د توکي نوم او تفصیل') ?></th>
                        <th><?= _t('Specifications / Serial', 'مشخصات، رنگ و سریال', 'ځانګړتیاوې او سیریل') ?></th>
                        <th style="width: 42px;"><?= _t('Qty', 'تعداد', 'شمېر') ?></th>
                        <th style="width: 75px;"><?= _t('Unit Price', 'قیمت فی', 'د یوې بیه') ?> (<?= sanitize($currencyTitle) ?>)</th>
                        <th style="width: 80px;"><?= _t('Total', 'مجموع', 'ټولټال') ?> (<?= sanitize($currencyTitle) ?>)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $rNum = 1;
                    foreach ($items as $item):
                    ?>
                        <tr>
                            <td><?= to_persian_num($rNum++) ?></td>
                            <td class="text-right"><strong><?= sanitize(display_seeded_text($item['product_name'])) ?></strong></td>
                            <td class="text-right" style="font-size: 8.5px; color: #475569;"><?= sanitize(!empty($item['specifications']) ? display_seeded_text($item['specifications']) : '-') ?></td>
                            <td><?= to_persian_num($item['quantity']) ?></td>
                            <td><?= format_money($item['unit_sale_price'], false) ?></td>
                            <td><strong><?= format_money($item['total_price'], false) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- SUMMARY ROW -->
            <div class="inv-summary-row">
                <div class="inv-payment-status">
                    <div>
                        <span style="font-size: 10px; color: #475569;"><?= _t('Settlement Status:', 'وضعیت تسویه:', 'د تصفیې حالت:') ?> </span>
                        <?php if ($sale['payment_type'] === 'نقد'): ?>
                            <span class="payment-badge cash"><?= _t('Cash (Paid in Full)', 'نقدی (تصفیه کامل)', 'نغد (بشپړه تصفیه)') ?></span>
                        <?php elseif ($sale['payment_type'] === 'قرض'): ?>
                            <span class="payment-badge debt"><?= _t('Credit / Loan', 'قرضه', 'پور') ?></span>
                        <?php else: ?>
                            <span class="payment-badge installment"><?= _t('Installment', 'اقساط', 'په قسطونو') ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ((float)$sale['remaining_amount'] > 0): ?>
                        <div style="margin-top: 3px; font-size: 10px;">
                            <span><?= _t('Paid Amount:', 'پرداخت نقدی:', 'تادیه شوی:') ?> <strong><?= format_money($sale['paid_amount']) ?></strong></span> |
                            <span style="color: #b91c1c;"><?= _t('Balance Due:', 'باقی مانده طلب:', 'پاتې حساب:') ?> <strong><?= format_money($sale['remaining_amount']) ?></strong></span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($sale['notes'])): ?>
                        <div style="font-size: 9px; color: #475569; margin-top: 3px;">
                            <strong><?= _t('Note:', 'یادداشت:', 'یادښت:') ?></strong> <?= sanitize($sale['notes']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="inv-grand-total">
                    <div class="total-label"><?= _t('Grand Total Payable:', 'مجموع کل قابل پرداخت:', 'د ورکړې وړ ټول مبلغ:') ?></div>
                    <div class="total-amount"><?= format_money($sale['total_amount'], false) ?> <span style="font-size: 10.5px; font-weight: normal;"><?= sanitize($currencyTitle) ?></span></div>
                </div>
            </div>
        </div>

        <!-- BOTTOM SECTION -->
        <div>
            <?php if ($showTerms && !empty($footerNote)): ?>
                <div class="inv-notes">
                    <i class="fa-solid fa-circle-info ml-1 text-primary"></i> <strong><?= _t('Terms & Conditions:', 'شرایط و ضوابط:', 'شرایط او مقررات:') ?></strong> <?= sanitize($footerNote) ?>
                </div>
            <?php endif; ?>

            <?php if ($showSignatures || $showBarcode): ?>
                <div class="inv-bottom-strip">
                    <?php if ($showSignatures): ?>
                        <div class="inv-signatures">
                            <div class="inv-sig-line">
                                <span><?= sanitize($sigShopText) ?></span>
                                <div class="dots"></div>
                            </div>
                            <div class="inv-sig-line">
                                <span><?= sanitize($sigCustText) ?></span>
                                <div class="dots"></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div></div>
                    <?php endif; ?>

                    <?php if ($showBarcode): ?>
                        <div class="inv-barcode">
                            <div class="barcode-lines">
                                <i style="width: 2px;"></i><i style="width: 3px; background: transparent;"></i>
                                <i style="width: 4px;"></i><i style="width: 2px; background: transparent;"></i>
                                <i style="width: 2px;"></i><i style="width: 1px; background: transparent;"></i>
                                <i style="width: 5px;"></i><i style="width: 3px; background: transparent;"></i>
                                <i style="width: 2px;"></i><i style="width: 2px; background: transparent;"></i>
                                <i style="width: 3px;"></i><i style="width: 1px; background: transparent;"></i>
                                <i style="width: 4px;"></i><i style="width: 2px; background: transparent;"></i>
                                <i style="width: 2px;"></i><i style="width: 3px; background: transparent;"></i>
                                <i style="width: 3px;"></i><i style="width: 1px; background: transparent;"></i>
                                <i style="width: 2px;"></i><i style="width: 4px; background: transparent;"></i>
                                <i style="width: 3px;"></i>
                            </div>
                            <span style="font-size: 8px; font-family: monospace; color: #475569;"><?= sanitize($sale['invoice_no']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($thankYouMsg)): ?>
                <div class="inv-footer-msg">
                    <?= sanitize($thankYouMsg) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($autoPrint === 1): ?>
<script>
window.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        window.print();
    }, 500);
});
</script>
<?php endif; ?>

</body>
</html>
