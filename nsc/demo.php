<?php
/**
 * NSC - Customer Demo Page (public, read-only, sample data only)
 *
 * Share this link with a customer / shop owner so they can see the system
 * without touching real business data. Services & prices are set in Office 3
 * (admin/secret_panel_786.php -> Customer Demo Page).
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$lang          = get_current_lang();
$dir           = get_current_dir();
$supportedLangs = get_supported_languages();
$shopName      = get_shop_title();
$shopLogo      = trim((string)get_setting('shop_logo', ''));
$logoExists    = $shopLogo !== '' && file_exists(__DIR__ . '/uploads/' . $shopLogo);
$currency      = __currency();

/* ---------- Demo availability ---------- */
$demoEnabled = get_setting('demo_enabled', '1') === '1';

/* ---------- Contact ---------- */
$demoPhone    = trim((string)get_setting('demo_phone', '93783788278'));
$demoWhatsapp = preg_replace('/[^0-9]/', '', (string)get_setting('demo_whatsapp', $demoPhone));
$demoTitle    = trim((string)get_setting('demo_title', ''));

/* ---------- Services: "fa | ps | en | price | note" per line ---------- */
$rawServices = (string)get_setting('demo_services', '');
$defaultServices = implode("\n", [
    'حسابی هوشمند نیک — نسخه کامل | د نیک ځیرک حساب — بشپړه نسخه | NiK Smart Count — Full Version | 15000 | گدام، فروش، بل، قرضه، مصارف و گزارش‌های کامل',
    'نسخه دوکاندار (سالانه) | د پلورنځي نسخه (کلنی) | Shop Edition (Annual) | 8000 | مدیریت گدام، فروش و قرضه‌ها',
    'نسخه آزمایشی ۷ روزه | ۷ ورځنې آزمایښتي نسخه | 7-Day Trial | رایگان | تجربه کامل سیستم بدون هزینه',
]);
$serviceLines = trim($rawServices) !== '' ? preg_split('/\r\n|\r|\n/', $rawServices) : preg_split('/\r\n|\r|\n/', $defaultServices);

$services = [];
foreach ($serviceLines as $line) {
    $line = trim($line);
    if ($line === '' || strpos($line, '#') === 0) {
        continue;
    }
    $parts = array_map('trim', explode('|', $line));
    $nameFa = $parts[0] ?? '';
    $namePs = $parts[1] ?? '';
    $nameEn = $parts[2] ?? '';
    $price  = $parts[3] ?? '';
    $note   = $parts[4] ?? '';
    $name = ($lang === 'ps' && $namePs !== '') ? $namePs : (($lang === 'en' && $nameEn !== '') ? $nameEn : $nameFa);
    if ($name === '' && $price === '' && $note === '') {
        continue;
    }
    $priceIsNumber = preg_match('/^[0-9][0-9,\s]*$/', $price) === 1;
    $services[] = [
        'name'      => $name !== '' ? $name : $nameEn,
        'price'     => $priceIsNumber ? format_money((float)str_replace([' ', ','], '', $price), false) : $price,
        'priceCurr' => $priceIsNumber,
        'note'      => $note,
    ];
}

/* ---------- Sample (fake) dashboard numbers for the demo ---------- */
$sampleKpis = [
    ['icon' => 'fa-sack-dollar',   'label' => _t('Today Sales', 'فروشات امروز', 'نن ګټه'),            'value' => format_money(18450, false), 'tone' => '#e6f8ee', 'color' => '#15803d'],
    ['icon' => 'fa-boxes-stacked', 'label' => _t('Warehouse Value', 'ارزش گدام', 'د ګودام ارزښت'),    'value' => format_money(767600, false), 'tone' => '#eef2ff', 'color' => '#5271ff'],
    ['icon' => 'fa-hand-holding-dollar', 'label' => _t('Outstanding Debts', 'قرضه‌های باقی', 'پاتې پورونه'), 'value' => format_money(32000, false), 'tone' => '#ffe8e8', 'color' => '#dc2626'],
    ['icon' => 'fa-chart-line',    'label' => _t('Today Net Profit', 'مفاد خالص امروز', 'نن خالصه ګټه'), 'value' => format_money(4300, false), 'tone' => '#fef3c7', 'color' => '#d97706'],
];

$sampleItems = [
    ['name' => _t('Samsung Galaxy A15', 'سامسونگ گلکسی A15', 'سامسنګ ګلکسي A15'), 'qty' => 12, 'price' => 16500],
    ['name' => _t('USB-C Fast Cable', 'کیبل شارژ سریع USB-C', 'د USB-C چټک کیبل'), 'qty' => 48, 'price' => 250],
    ['name' => _t('Power Bank 20,000mAh', 'پاور بانک ۲۰۰۰۰', 'پاور بانک ۲۰۰۰۰'), 'qty' => 9, 'price' => 1200],
];
?>
<!DOCTYPE html>
<html lang="<?= sanitize($lang) ?>" dir="<?= sanitize($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($demoTitle !== '' ? $demoTitle : $shopName) ?> — <?= _t('Demo', 'نسخه نمایشی', 'ډیمو') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&family=Vazirmatn:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= APP_VERSION ?>.3">
    <meta name="robots" content="noindex, nofollow">
    <style>
        body { background: #eef1fa; margin: 0; font-family: <?= $dir === 'rtl' ? "'Vazirmatn', sans-serif" : "'Plus Jakarta Sans', sans-serif" ?>; }
        .demo-wrap { max-width: 1040px; margin: 0 auto; padding: 18px 16px 40px; }
        .demo-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; background: #fff; border: 1px solid #e2e6f3; border-radius: 18px; padding: 12px 16px; margin-bottom: 16px; }
        .demo-brand { display: flex; align-items: center; gap: 10px; }
        .demo-brand img { width: 40px; height: 40px; object-fit: contain; border-radius: 10px; background: #f5f7ff; }
        .demo-brand h1 { margin: 0; font-size: 15px; color: #0e2172; font-weight: 800; }
        .demo-brand p { margin: 2px 0 0; font-size: 11.5px; color: #7c84a3; }
        .demo-badge { background: #fff3cd; color: #92400e; border: 1px solid #fcd34d; font-size: 11px; font-weight: 800; padding: 4px 10px; border-radius: 999px; }
        .lang-pills { display: flex; gap: 6px; }
        .lang-pills a { text-decoration: none; font-size: 11.5px; font-weight: 700; padding: 5px 10px; border-radius: 999px; border: 1px solid #e2e6f3; color: #0f163a; background: #fff; }
        .lang-pills a.active { background: #5271ff; border-color: #5271ff; color: #fff; }
        .demo-hero { background: linear-gradient(135deg, #0e2172, #2c3ea8); color: #fff; border-radius: 20px; padding: 20px 20px 22px; margin-bottom: 16px; }
        .demo-hero h2 { margin: 0 0 6px; font-size: 19px; }
        .demo-hero p { margin: 0; font-size: 12.5px; opacity: .85; line-height: 1.8; }
        .kpi-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 16px; }
        .kpi { background: #fff; border: 1px solid #e2e6f3; border-radius: 16px; padding: 13px 14px; }
        .kpi i { font-size: 14px; }
        .kpi .k-label { font-size: 11.5px; color: #7c84a3; font-weight: 700; margin: 6px 0 2px; }
        .kpi .k-value { font-size: 17px; font-weight: 800; color: #0e2172; }
        .demo-card { background: #fff; border: 1px solid #e2e6f3; border-radius: 18px; padding: 16px 18px; margin-bottom: 16px; }
        .demo-card h3 { margin: 0 0 10px; font-size: 14px; color: #0e2172; }
        .demo-card h3 i { color: #5271ff; margin-inline-end: 6px; }
        .demo-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        .demo-table th { text-align: start; color: #7c84a3; font-size: 11.5px; padding: 8px 6px; border-bottom: 1px solid #eef1f8; }
        .demo-table td { padding: 9px 6px; border-bottom: 1px solid #f4f6fb; color: #0f163a; }
        .demo-table tr:last-child td { border-bottom: none; }
        .price-tag { font-weight: 800; color: #15803d; white-space: nowrap; }
        .demo-cta { display: flex; gap: 10px; flex-wrap: wrap; }
        .demo-btn { display: inline-flex; align-items: center; gap: 8px; text-decoration: none; font-size: 13px; font-weight: 800; padding: 11px 18px; border-radius: 12px; }
        .demo-btn.wa { background: #25d366; color: #fff; }
        .demo-btn.call { background: #5271ff; color: #fff; }
        .demo-note { font-size: 11px; color: #7c84a3; text-align: center; margin-top: 18px; line-height: 1.9; }
        .demo-off { background: #fff; border: 1px solid #f3c1c1; color: #b91c1c; border-radius: 16px; padding: 28px 20px; text-align: center; font-size: 13px; }
    </style>
</head>
<body class="dir-<?= sanitize($dir) ?>">
<div class="demo-wrap">

    <div class="demo-top">
        <div class="demo-brand">
            <img src="<?= $logoExists ? BASE_URL . 'uploads/' . sanitize($shopLogo) : BASE_URL . 'assets/img/nik-logo.png' ?>" alt="Logo">
            <div>
                <h1><?= sanitize($shopName) ?></h1>
                <p><?= _t('Business & Inventory Management', 'مدیریت فروشگاه و حساب‌داری', 'د پلورنځي او حسابونو مدیریت') ?></p>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span class="demo-badge"><i class="fa-solid fa-eye"></i> <?= _t('Demo / Sample Data', 'نسخه نمایشی', 'ډیمو بڼه') ?></span>
            <div class="lang-pills">
                <?php foreach ($supportedLangs as $code => $info): ?>
                    <a href="?lang=<?= sanitize($code) ?>" class="<?= $code === $lang ? 'active' : '' ?>"><?= sanitize(strtoupper($code)) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if (!$demoEnabled): ?>
        <div class="demo-off">
            <i class="fa-solid fa-lock" style="font-size:22px; display:block; margin-bottom:10px;"></i>
            <?= _t('The demo page is currently disabled.', 'صفحه نمایشی در حال حاضر غیرفعال است.', 'ډیمو پاڼه اوس بنده ده.') ?>
        </div>
    <?php else: ?>

        <div class="demo-hero">
            <h2><?= sanitize($demoTitle !== '' ? $demoTitle : _t('See how NiK Smart Count runs your shop', 'ببینید سیستم حسابی هوشمند نیک چگونه فروشگاه شما را اداره می‌کند', 'وګورئ چې نیک ځیرک حساب ستاسو پلورنځی څنګه اداره کوي')) ?></h2>
            <p><?= _t('This is a live preview of the dashboard with sample data. Your real shop data stays private.', 'این یک نمایش زنده از داشبورد با معلومات نمونه است؛ معلومات واقعی فروشگاه شما محفوظ می‌ماند.', 'دا د ډشبورډ ژوندی ښودنه ده چې نمونې معلومات لري؛ ستاسو ریښتیني معلومات خوندي دي.') ?></p>
        </div>

        <div class="kpi-row">
            <?php foreach ($sampleKpis as $k): ?>
                <div class="kpi">
                    <span style="background: <?= $k['tone'] ?>; color: <?= $k['color'] ?>; width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9px;">
                        <i class="fa-solid <?= $k['icon'] ?>"></i>
                    </span>
                    <div class="k-label"><?= sanitize($k['label']) ?></div>
                    <div class="k-value"><?= sanitize($k['value']) ?> <span style="font-size:11px; color:#7c84a3; font-weight:700;"><?= sanitize($currency) ?></span></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="demo-card">
            <h3><i class="fa-solid fa-boxes-stacked"></i> <?= _t('Warehouse (sample)', 'گدام (نمونه)', 'ګودام (نمونه)') ?></h3>
            <table class="demo-table">
                <thead>
                    <tr>
                        <th><?= _t('Item', 'جنس', 'جنس') ?></th>
                        <th style="text-align:center;"><?= _t('Qty', 'تعداد', 'شمېر') ?></th>
                        <th style="text-align:end;"><?= _t('Sale Price', 'قیمت فروش', 'د پلور بیه') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sampleItems as $it): ?>
                        <tr>
                            <td><strong><?= sanitize($it['name']) ?></strong></td>
                            <td style="text-align:center;" class="tabular-nums"><?= sanitize(to_persian_num((string)$it['qty'])) ?></td>
                            <td style="text-align:end;" class="tabular-nums"><?= sanitize(format_money($it['price'], false)) ?> <span style="font-size:11px; color:#7c84a3;"><?= sanitize($currency) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="demo-card">
            <h3><i class="fa-solid fa-tags"></i> <?= _t('Services & Prices', 'خدمات و قیمت‌ها', 'خدمتونه او بیې') ?></h3>
            <?php if (empty($services)): ?>
                <p style="font-size:12.5px; color:#7c84a3; margin:0;">
                    <?= _t('No services defined yet. Add them in Office 3.', 'هنوز خدمتی تعریف نشده است؛ از دفتر سه اضافه کنید.', 'لا تر اوسه خدمت نه دی ټاکل شوی؛ له دریم دفتر یې اضافه کړئ.') ?>
                </p>
            <?php else: ?>
                <table class="demo-table">
                    <thead>
                        <tr>
                            <th><?= _t('Service', 'خدمت', 'خدمت') ?></th>
                            <th><?= _t('Details', 'توضیحات', 'تفصیلات') ?></th>
                            <th style="text-align:end;"><?= _t('Price', 'قیمت', 'بیه') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $s): ?>
                            <tr>
                                <td><strong><?= sanitize($s['name']) ?></strong></td>
                                <td style="color:#7c84a3;"><?= sanitize($s['note']) ?></td>
                                <td style="text-align:end;" class="price-tag tabular-nums">
                                    <?= sanitize($s['price']) ?><?= $s['priceCurr'] ? ' <span style="font-size:11px; color:#7c84a3; font-weight:700;">' . sanitize($currency) . '</span>' : '' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="demo-card">
            <h3><i class="fa-solid fa-headset"></i> <?= _t('Order / Questions', 'سفارش و پرسش', 'سفارش او پوښتنې') ?></h3>
            <div class="demo-cta">
                <?php if ($demoWhatsapp !== ''): ?>
                    <a class="demo-btn wa" href="https://wa.me/<?= sanitize($demoWhatsapp) ?>?text=<?= rawurlencode(_t('Hello, I saw the NiK Smart Count demo and I want more information.', 'سلام، دموی حسابی هوشمند نیک را دیدم و می‌خواهم معلومات بیشتر بگیرم.', 'سلام، د نیک ځیرک حساب ډیمو مې وکتل او نور معلومات غواړم.')) ?>" target="_blank" rel="noopener">
                        <i class="fa-brands fa-whatsapp"></i> <?= _t('WhatsApp', 'واتساپ', 'واټساپ') ?>
                    </a>
                <?php endif; ?>
                <?php if ($demoPhone !== ''): ?>
                    <a class="demo-btn call" href="tel:<?= sanitize($demoPhone) ?>">
                        <i class="fa-solid fa-phone"></i> <?= sanitize($demoPhone) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <p class="demo-note">
            <i class="fa-solid fa-circle-info"></i>
            <?= _t('This page shows sample data only — no real shop information is displayed.', 'این صفحه فقط معلومات نمونه نشان می‌دهد؛ هیچ معلومات واقعی فروشگاه نمایش داده نمی‌شود.', 'دا پاڼه یوازې نمونې معلومات ښیي؛ د پلورنځي ریښتیني معلومات نه ښکاري.') ?>
            <br>
            <?= sanitize($shopName) ?> — <?= _t('Powered by NiK Smart Count', 'ساخته شده با حسابی هوشمند نیک', 'د نیک ځیرک حساب په مرسته') ?>
        </p>

    <?php endif; ?>
</div>
</body>
</html>
