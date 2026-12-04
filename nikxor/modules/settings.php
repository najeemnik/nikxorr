<?php
/**
 * NiKXor - Business & Inventory Management System
 * Appearance, Typography, Currency, Invoice & Report Design Settings
 * (Feature locks & subscription validity are managed exclusively in Office 3)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
auth_require();
$currentUser = auth_user();
$pageTitle = 'تنظیمات سیستم';

$validThemes    = ['peymen', 'classic', 'dark_gold', 'emerald', 'glass'];
$validFonts     = ['default', 'inter', 'poppins', 'roboto', 'amiri', 'tahoma', 'system'];
$validFontSizes = ['12.5px', '13.5px', '14.5px', '15.5px', '16.5px'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        set_flash('danger', __('msg_server_error'));
        redirect('modules/settings.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save_appearance_currency') {
        $theme = trim($_POST['active_theme'] ?? 'peymen');
        if (!in_array($theme, $validThemes)) {
            $theme = 'peymen';
        }
        update_setting('active_theme', $theme);
        $_SESSION['active_theme'] = $theme;

        $fontFamily = trim($_POST['app_font_family'] ?? 'default');
        if (!in_array($fontFamily, $validFonts)) {
            $fontFamily = 'default';
        }
        update_setting('app_font_family', $fontFamily);

        $fontSize = trim($_POST['app_font_size'] ?? '13.5px');
        if (!in_array($fontSize, $validFontSizes)) {
            $fontSize = '13.5px';
        }
        update_setting('app_font_size', $fontSize);

        $currPreset = trim($_POST['currency_preset'] ?? 'custom');
        $currCustom = trim($_POST['currency_title'] ?? '');
        $finalCurrency = ($currPreset !== 'custom' && $currPreset !== '') ? $currPreset : ($currCustom !== '' ? $currCustom : 'AFN');
        update_setting('currency_title', $finalCurrency);

        log_activity($currentUser['id'], 'بروزرسانی ظاهر و کرنسی', "Theme={$theme}, Font={$fontFamily} ({$fontSize}), Currency={$finalCurrency}");
        set_flash('success', _t('Theme, font, font size, and currency settings saved successfully.', 'تنظیمات تم، فونت، اندازه فونت و کرنسی با موفقیت ذخیره شد.', 'د تم، فونټ، د فونټ اندازه او اسعارو تنظیمات په بریالیتوب خوندي شول.'));
        redirect('modules/settings.php');
    } elseif ($action === 'save_report_design') {
        $reportTextFields = [
            'report_header_title' => trim($_POST['report_header_title'] ?? ''),
            'report_subtitle'     => trim($_POST['report_subtitle'] ?? ''),
            'report_accent_color' => trim($_POST['report_accent_color'] ?? '#0e2172'),
            'report_paper_size'   => trim($_POST['report_paper_size'] ?? 'a4'),
            'report_density'      => trim($_POST['report_density'] ?? 'standard'),
            'report_footer_note'  => trim($_POST['report_footer_note'] ?? ''),
        ];
        if (!in_array($reportTextFields['report_paper_size'], ['a4', 'a5', 'letter'])) {
            $reportTextFields['report_paper_size'] = 'a4';
        }
        if (!in_array($reportTextFields['report_density'], ['compact', 'standard', 'spacious'])) {
            $reportTextFields['report_density'] = 'standard';
        }
        foreach ($reportTextFields as $rk => $rv) {
            update_setting($rk, $rv);
        }
        update_setting('report_show_summary_cards', !empty($_POST['report_show_summary_cards']) ? '1' : '0');
        update_setting('report_show_signatures', !empty($_POST['report_show_signatures']) ? '1' : '0');

        log_activity($currentUser['id'], 'بروزرسانی دیزاین راپور', 'بروزرسانی تنظیمات و قالب گزارشات مالی');
        set_flash('success', _t('Report design settings saved successfully.', 'تنظیمات دیزاین راپور با موفقیت ذخیره شد.', 'د راپور ډیزاین تنظیمات په بریالیتوب خوندي شول.'));
        redirect('modules/settings.php#report-design');
    } elseif ($action === 'save_invoice_profile') {
        $textFields = [
            'shop_name'                   => trim($_POST['shop_name'] ?? ''),
            'invoice_title'               => trim($_POST['invoice_title'] ?? ''),
            'shop_slogan'                 => trim($_POST['shop_slogan'] ?? ''),
            'shop_phone_central'          => trim($_POST['shop_phone_central'] ?? ''),
            'shop_phone_secondary'        => trim($_POST['shop_phone_secondary'] ?? ''),
            'shop_phone_whatsapp'         => trim($_POST['shop_phone_whatsapp'] ?? ''),
            'shop_address_central'        => trim($_POST['shop_address_central'] ?? ''),
            'shop_address_secondary'      => trim($_POST['shop_address_secondary'] ?? ''),
            'invoice_footer_note'         => trim($_POST['invoice_footer_note'] ?? ''),
            'invoice_thank_you'           => trim($_POST['invoice_thank_you'] ?? ''),
            'invoice_signature_shop_text' => trim($_POST['invoice_signature_shop_text'] ?? ''),
            'invoice_signature_cust_text' => trim($_POST['invoice_signature_cust_text'] ?? ''),
            'invoice_logo_position'       => trim($_POST['invoice_logo_position'] ?? 'right'),
            'invoice_watermark_opacity'   => trim($_POST['invoice_watermark_opacity'] ?? '0.07'),
            'invoice_watermark_size'      => trim($_POST['invoice_watermark_size'] ?? 'medium'),
            'invoice_accent_color'        => trim($_POST['invoice_accent_color'] ?? '#0f172a'),
            'invoice_border_style'        => trim($_POST['invoice_border_style'] ?? 'modern'),
            'invoice_format'              => trim($_POST['invoice_format'] ?? 'a5'),
            'auto_print_invoice'          => !empty($_POST['auto_print_invoice']) ? '1' : '0',
        ];
        if ($textFields['shop_name'] === '') {
            $textFields['shop_name'] = DEFAULT_SHOP_NAME;
        }
        foreach ($textFields as $fk => $fv) {
            update_setting($fk, $fv);
        }

        $toggles = [
            'invoice_show_phone_secondary',
            'invoice_show_whatsapp',
            'invoice_show_address_secondary',
            'invoice_show_terms',
            'invoice_show_signatures',
            'invoice_show_barcode',
            'invoice_watermark_enabled'
        ];
        foreach ($toggles as $tk) {
            update_setting($tk, !empty($_POST[$tk]) ? '1' : '0');
        }

        // Logo upload or removal
        $uploadError = '';
        if (isset($_FILES['shop_logo']) && $_FILES['shop_logo']['error'] === UPLOAD_ERR_OK) {
            $fileTmp  = $_FILES['shop_logo']['tmp_name'];
            $fileSize = $_FILES['shop_logo']['size'];
            $fileName = $_FILES['shop_logo']['name'];
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
            if (!in_array($ext, $allowed)) {
                $uploadError = _t('Invalid logo format. Allowed: PNG, JPG, JPEG, WEBP, SVG.', 'فرمت لوگو نامعتبر است.', 'د لوګو بڼه ناسمه ده.');
            } elseif ($fileSize > 4 * 1024 * 1024) {
                $uploadError = _t('Logo file must be under 4 MB.', 'حجم لوگو نباید بیشتر از ۴ مگابایت باشد.', 'د لوګو اندازه باید له ۴ مېګابایټو کمه وي.');
            } else {
                $uploadDir = __DIR__ . '/../uploads/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }
                $newLogoName = 'logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (@move_uploaded_file($fileTmp, $uploadDir . $newLogoName)) {
                    $oldLogo = get_setting('shop_logo', '');
                    if (!empty($oldLogo) && file_exists($uploadDir . $oldLogo)) {
                        @unlink($uploadDir . $oldLogo);
                    }
                    update_setting('shop_logo', $newLogoName);
                } else {
                    $uploadError = _t('Could not save uploaded logo file.', 'خطا در ذخیره فایل لوگو.', 'د لوګو فایل په خوندي کولو کې ستونزه.');
                }
            }
        } elseif (!empty($_POST['remove_logo'])) {
            $oldLogo = get_setting('shop_logo', '');
            $uploadDir = __DIR__ . '/../uploads/';
            if (!empty($oldLogo) && file_exists($uploadDir . $oldLogo)) {
                @unlink($uploadDir . $oldLogo);
            }
            update_setting('shop_logo', '');
        }

        if ($uploadError !== '') {
            set_flash('warning', $uploadError);
        } else {
            log_activity($currentUser['id'], 'بروزرسانی دیزاین بل و پروفایل', 'بروزرسانی پروفایل تجارت و تنظیمات دیزاین بل');
            set_flash('success', _t('Business profile & invoice design saved successfully.', 'مشخصات تجارت و تنظیمات دیزاین بل با موفقیت ذخیره گردید.', 'د سوداګرۍ او بل ډیزاین تنظیمات په بریالیتوب خوندي شول.'));
        }
        redirect('modules/settings.php#invoice-design');
    }
}

require_once __DIR__ . '/../includes/header.php';

$curTheme      = get_setting('active_theme', 'peymen');
$curFont       = get_setting('app_font_family', 'default');
$curFontSize   = get_setting('app_font_size', '13.5px');
$curCurrency   = get_setting('currency_title', 'AFN');
$normCurrency  = strtolower(trim($curCurrency));
$presetList    = ['afn', 'افغانی', 'افغانۍ', 'usd', 'pkr', 'eur', 'aed', 'irr'];
$matchedPreset = 'custom';
if (in_array($normCurrency, ['afn', 'افغانی', 'افغانۍ'])) $matchedPreset = 'AFN';
elseif (in_array($normCurrency, ['usd', '$', 'دالر'])) $matchedPreset = 'USD';
elseif (in_array($normCurrency, ['pkr', 'کلدار'])) $matchedPreset = 'PKR';
elseif (in_array($normCurrency, ['eur', '€', 'یورو'])) $matchedPreset = 'EUR';
elseif (in_array($normCurrency, ['aed', 'درهم'])) $matchedPreset = 'AED';
elseif (in_array($normCurrency, ['irr', 'تومان'])) $matchedPreset = 'IRR';

$repSettings = [
    'header_title'  => get_setting('report_header_title', ''),
    'subtitle'      => get_setting('report_subtitle', ''),
    'accent_color'  => get_setting('report_accent_color', '#0e2172'),
    'paper_size'    => get_setting('report_paper_size', 'a4'),
    'density'       => get_setting('report_density', 'standard'),
    'show_summary'  => get_setting('report_show_summary_cards', '1'),
    'show_sigs'     => get_setting('report_show_signatures', '1'),
    'footer_note'   => get_setting('report_footer_note', ''),
];

$invSettings = [
    'shop_name'                      => get_setting('shop_name', DEFAULT_SHOP_NAME),
    'invoice_title'                  => get_setting('invoice_title', 'بل رسمی فروش کالا و خدمات'),
    'shop_slogan'                    => get_setting('shop_slogan', ''),
    'shop_logo'                      => get_setting('shop_logo', ''),
    'invoice_format'                 => get_setting('invoice_format', 'a5'),
    'auto_print_invoice'             => get_setting('auto_print_invoice', '0'),
    'shop_phone_central'             => get_setting('shop_phone_central', ''),
    'shop_phone_secondary'           => get_setting('shop_phone_secondary', ''),
    'invoice_show_phone_secondary'   => get_setting('invoice_show_phone_secondary', '1'),
    'shop_phone_whatsapp'            => get_setting('shop_phone_whatsapp', ''),
    'invoice_show_whatsapp'          => get_setting('invoice_show_whatsapp', '1'),
    'shop_address_central'           => get_setting('shop_address_central', ''),
    'shop_address_secondary'         => get_setting('shop_address_secondary', ''),
    'invoice_show_address_secondary' => get_setting('invoice_show_address_secondary', '1'),
    'invoice_footer_note'            => get_setting('invoice_footer_note', ''),
    'invoice_show_terms'             => get_setting('invoice_show_terms', '1'),
    'invoice_thank_you'              => get_setting('invoice_thank_you', ''),
    'invoice_show_signatures'        => get_setting('invoice_show_signatures', '1'),
    'invoice_signature_shop_text'    => get_setting('invoice_signature_shop_text', ''),
    'invoice_signature_cust_text'    => get_setting('invoice_signature_cust_text', ''),
    'invoice_show_barcode'           => get_setting('invoice_show_barcode', '1'),
    'invoice_logo_position'          => get_setting('invoice_logo_position', 'right'),
    'invoice_watermark_enabled'      => get_setting('invoice_watermark_enabled', '1'),
    'invoice_watermark_opacity'      => get_setting('invoice_watermark_opacity', '0.07'),
    'invoice_watermark_size'         => get_setting('invoice_watermark_size', 'medium'),
    'invoice_accent_color'           => get_setting('invoice_accent_color', '#0f172a'),
    'invoice_border_style'           => get_setting('invoice_border_style', 'modern'),
];
?>

<!-- Section Quick Anchor Bar -->
<div class="settings-tabs-bar">
    <a href="#appearance-currency" class="settings-tab-pill active">
        <i class="fa-solid fa-palette"></i>
        <span><?= _t('Theme, Font & Currency', 'تم، فونت و کرنسی', 'تم، فونټ او اسعار') ?></span>
    </a>
    <a href="#report-design" class="settings-tab-pill">
        <i class="fa-solid fa-file-chart-column"></i>
        <span><?= _t('Report Design', 'تنظیمات دیزاین راپور', 'د راپور ډیزاین') ?></span>
    </a>
    <a href="#invoice-design" class="settings-tab-pill">
        <i class="fa-solid fa-file-invoice"></i>
        <span><?= _t('Invoice & Business Design', 'دیزاین بل و مشخصات تجارت', 'د بل ډیزاین او مشخصات') ?></span>
    </a>
    <a href="<?= BASE_URL ?>print/invoice.php?demo=1" target="_blank" class="settings-tab-pill" style="background: #eef2ff; color: #0e2172;">
        <i class="fa-solid fa-eye"></i>
        <span><?= _t('Live Invoice Preview', 'پیش‌نمایش زنده بل', 'د بل ژوندۍ بڼه') ?></span>
    </a>
</div>

<!-- 1. THEME, FONT FAMILY, FONT SIZE & CURRENCY -->
<div class="card" id="appearance-currency">
    <div class="card-header">
        <div>
            <h3 class="card-title">
                <i class="fa-solid fa-wand-magic-sparkles" style="color: var(--primary);"></i>
                <span><?= _t('System Theme, Typography & Currency Settings', 'تنظیمات تم، فونت، اندازه فونت و کرنسی سیستم', 'د تم، فونټ، د فونټ اندازه او اسعارو تنظیمات') ?></span>
            </h3>
            <p style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                <?= _t('Customize visual theme, font style, text scale, and system currency across all pages.', 'ظاهر سیستم، نوع خط، اندازه نوشته‌ها و واحد پولی کل سیستم را از این بخش تنظیم نمایید.', 'د سیسټم بڼه، د لیک ډول، د فونټ اندازه او اسعار له دې ځایه تنظیم کړئ.') ?>
            </p>
        </div>
    </div>

    <div class="card-body">
        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_appearance_currency">

            <!-- Theme Picker -->
            <div class="form-group">
                <label class="form-label" style="font-weight: 800; font-size: 13.5px; margin-bottom: 10px;">
                    <i class="fa-solid fa-swatchbook ml-1" style="color: var(--primary);"></i>
                    <?= _t('System Theme', 'تنظیم تم سیستم', 'د سیسټم تم') ?>
                </label>
                <div class="theme-picker-grid">
                    <?php
                    $themesMeta = [
                        'peymen' => [
                            'title' => _t('Peymen Periwinkle (Default)', 'پیمن مدرن (پیش‌فرض)', 'پیمن مدرن (اصلي)'),
                            'desc'  => _t('Soft lavender light surface & deep navy cards', 'روشن و مدرن با کارت‌های سرمه‌ای', 'روښانه او مدرن ډیزاین'),
                            'swatch'=> 'linear-gradient(135deg, #5271ff, #0e2172)'
                        ],
                        'classic' => [
                            'title' => _t('Classic Corporate Blue', 'کلاسیک آبی شرکتی', 'کلاسیک اسماني'),
                            'desc'  => _t('Crisp slate & royal blue styling', 'ساده و رسمی اداری', 'ساده او رسمي بڼه'),
                            'swatch'=> 'linear-gradient(135deg, #1d4ed8, #0f172a)'
                        ],
                        'emerald' => [
                            'title' => _t('Emerald Mint', 'زمردین سبز', 'شنه زمردي'),
                            'desc'  => _t('Fresh green financial styling', 'تم سبز مالی و آرام', 'شنه مالي بڼه'),
                            'swatch'=> 'linear-gradient(135deg, #10b981, #064e3b)'
                        ],
                        'dark_gold' => [
                            'title' => _t('Midnight Dark Gold', 'شبانه و طلایی (Dark Mode)', 'تیاره او زرین'),
                            'desc'  => _t('Deep slate dark mode with warm gold', 'حالت تیره با کنتراست طلایی', 'تیاره حالت د زرینو نښو سره'),
                            'swatch'=> 'linear-gradient(135deg, #d97706, #0f172a)'
                        ],
                        'glass' => [
                            'title' => _t('Glass Sky', 'شیشه‌ای آسمانی', 'ښيښه يي اسماني'),
                            'desc'  => _t('Translucent blurred cards over sky gradient', 'کارت‌های شفاف و مدرن', 'شفاف او مدرن کارډونه'),
                            'swatch'=> 'linear-gradient(135deg, #38bdf8, #818cf8)'
                        ],
                    ];
                    foreach ($themesMeta as $tKey => $tInfo): ?>
                        <label class="theme-option-card <?= $curTheme === $tKey ? 'is-selected' : '' ?>">
                            <input type="radio" name="active_theme" value="<?= $tKey ?>" <?= $curTheme === $tKey ? 'checked' : '' ?> style="accent-color: var(--primary);">
                            <span class="theme-swatch-dot" style="background: <?= $tInfo['swatch'] ?>;"></span>
                            <div style="min-width: 0;">
                                <div style="font-weight: 800; font-size: 12.5px; color: var(--text-main);"><?= sanitize($tInfo['title']) ?></div>
                                <div style="font-size: 11px; color: var(--text-muted);"><?= sanitize($tInfo['desc']) ?></div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Font Family, Font Size & Currency -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; margin-top: 18px;">
                <div class="form-group">
                    <label class="form-label" for="app_font_family">
                        <i class="fa-solid fa-font ml-1" style="color: var(--primary);"></i>
                        <?= _t('Font Family', 'تنظیم نوع فونت', 'د فونټ ډول') ?>
                    </label>
                    <select name="app_font_family" id="app_font_family" class="form-control">
                        <option value="default" <?= $curFont === 'default' ? 'selected' : '' ?>><?= _t('Default (Plus Jakarta / Vazirmatn)', 'فونت پیش‌فرض سیستم (Vazirmatn / Plus Jakarta)', 'اصلي فونټ (Vazirmatn / Plus Jakarta)') ?></option>
                        <option value="inter" <?= $curFont === 'inter' ? 'selected' : '' ?>><?= _t('Inter / Vazirmatn (Clean UI)', 'فونت Inter / وزیرمتن', 'Inter / وزیرمتن') ?></option>
                        <option value="poppins" <?= $curFont === 'poppins' ? 'selected' : '' ?>><?= _t('Poppins / Vazirmatn (Geometric)', 'فونت Poppins / وزیرمتن', 'Poppins / وزیرمتن') ?></option>
                        <option value="roboto" <?= $curFont === 'roboto' ? 'selected' : '' ?>><?= _t('Roboto / Vazirmatn (Compact)', 'فونت Roboto / وزیرمتن', 'Roboto / وزیرمتن') ?></option>
                        <option value="amiri" <?= $curFont === 'amiri' ? 'selected' : '' ?>><?= _t('Amiri / Classic Serif', 'فونت کلاسیک امیری (Amiri Serif)', 'کلاسیک امیري فونټ') ?></option>
                        <option value="tahoma" <?= $curFont === 'tahoma' ? 'selected' : '' ?>><?= _t('Tahoma Classic', 'فونت کلاسیک تاهوما (Tahoma)', 'کلاسیک تاهوما (Tahoma)') ?></option>
                        <option value="system" <?= $curFont === 'system' ? 'selected' : '' ?>><?= _t('System Default UI', 'فونت پیش‌فرض دستگاه', 'د سیسټم خپل فونټ') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="app_font_size">
                        <i class="fa-solid fa-text-height ml-1" style="color: var(--primary);"></i>
                        <?= _t('Font Size Scale', 'تنظیم اندازه فونت', 'د فونټ اندازه') ?>
                    </label>
                    <select name="app_font_size" id="app_font_size" class="form-control">
                        <option value="12.5px" <?= $curFontSize === '12.5px' ? 'selected' : '' ?>><?= _t('Small (12.5px)', 'کوچک (12.5px)', 'کوچنی (12.5px)') ?></option>
                        <option value="13.5px" <?= $curFontSize === '13.5px' ? 'selected' : '' ?>><?= _t('Standard (13.5px - Default)', 'استاندارد (13.5px - پیش‌فرض)', 'معیاري (13.5px - اصلي)') ?></option>
                        <option value="14.5px" <?= $curFontSize === '14.5px' ? 'selected' : '' ?>><?= _t('Medium (14.5px)', 'متوسط (14.5px)', 'منځنی (14.5px)') ?></option>
                        <option value="15.5px" <?= $curFontSize === '15.5px' ? 'selected' : '' ?>><?= _t('Large (15.5px)', 'بزرگ (15.5px)', 'لوی (15.5px)') ?></option>
                        <option value="16.5px" <?= $curFontSize === '16.5px' ? 'selected' : '' ?>><?= _t('Extra Large (16.5px)', 'خیلی بزرگ (16.5px)', 'ډېر لوی (16.5px)') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="currency_preset">
                        <i class="fa-solid fa-coins ml-1" style="color: var(--primary);"></i>
                        <?= _t('System Currency', 'تنظیم کرنسی (واحد پولی)', 'د اسعارو واحد') ?>
                    </label>
                    <select name="currency_preset" id="currency_preset" class="form-control" onchange="toggleCustomCurrencyInput(this.value)">
                        <option value="AFN" <?= $matchedPreset === 'AFN' ? 'selected' : '' ?>><?= _t('AFN - Afghan Afghani', 'افغانی (AFN)', 'افغانۍ (AFN)') ?></option>
                        <option value="USD" <?= $matchedPreset === 'USD' ? 'selected' : '' ?>><?= _t('USD ($) - US Dollar', 'دالر امریکایی (USD $)', 'امریکايي ډالر (USD $)') ?></option>
                        <option value="PKR" <?= $matchedPreset === 'PKR' ? 'selected' : '' ?>><?= _t('PKR - Pakistani Rupee', 'کلدار پاکستانی (PKR)', 'پاکستانۍ کلدارې (PKR)') ?></option>
                        <option value="EUR" <?= $matchedPreset === 'EUR' ? 'selected' : '' ?>><?= _t('EUR (€) - Euro', 'یورو (EUR €)', 'یورو (EUR €)') ?></option>
                        <option value="AED" <?= $matchedPreset === 'AED' ? 'selected' : '' ?>><?= _t('AED - UAE Dirham', 'درهم امارات (AED)', 'اماراتي درهم (AED)') ?></option>
                        <option value="IRR" <?= $matchedPreset === 'IRR' ? 'selected' : '' ?>><?= _t('IRR / Toman', 'تومان / ریال', 'تومان / ریال') ?></option>
                        <option value="custom" <?= $matchedPreset === 'custom' ? 'selected' : '' ?>><?= _t('Custom Currency Label...', 'نام کرنسی دلخواه...', 'خپل د خوښې واحد...') ?></option>
                    </select>
                </div>

                <div class="form-group" id="customCurrencyWrap" style="display: <?= $matchedPreset === 'custom' ? 'block' : 'none' ?>;">
                    <label class="form-label" for="currency_title">
                        <?= _t('Custom Currency Symbol / Name', 'نام یا سمبول کرنسی دلخواه', 'د خوښې اسعارو نوم یا نښه') ?>
                    </label>
                    <input type="text" name="currency_title" id="currency_title" class="form-control" value="<?= sanitize(display_seeded_text($curCurrency)) ?>" placeholder="<?= _t('e.g. GBP, TRY, SAR', 'مثلاً: لیره، ریال، پوند', 'لکه: GBP, TRY, SAR') ?>">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; margin-top: 8px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span><?= _t('Save Appearance & Currency', 'ذخیره تنظیمات ظاهر و کرنسی', 'ظاهري او اسعارو تنظیمات خوندي کړئ') ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. REPORT DESIGN SETTINGS -->
<div class="card" id="report-design">
    <div class="card-header">
        <div>
            <h3 class="card-title">
                <i class="fa-solid fa-file-lines" style="color: var(--primary);"></i>
                <span><?= _t('Financial Report Design & Print Layout', 'تنظیمات دیزاین راپور و چاپ گزارشات', 'د راپور ډیزاین او چاپ تنظیمات') ?></span>
            </h3>
            <p style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                <?= _t('Control report header branding, print paper size, table row spacing, and verification footer.', 'سربرگ اختصاصی، سایز کاغذ چاپ، فشردگی جدول‌ها و امضای پایین راپورها را تنظیم کنید.', 'د راپور سرلیک، د کاغذ اندازه، د جدول فاصله او لاندنی لاسلیک تنظیم کړئ.') ?>
            </p>
        </div>
        <a href="<?= BASE_URL ?>modules/reports.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-chart-pie"></i>
            <span><?= _t('View Reports', 'مشاهده راپورها', 'راپورونه وګورئ') ?></span>
        </a>
    </div>

    <div class="card-body">
        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_report_design">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
                <div class="form-group">
                    <label class="form-label"><?= _t('Report Header Title', 'عنوان سربرگ راپور', 'د راپور سرلیک') ?></label>
                    <input type="text" name="report_header_title" class="form-control" value="<?= sanitize(display_seeded_text($repSettings['header_title'])) ?>" placeholder="<?= _t('e.g. Official Financial & Accounting Statement', 'مثلاً: صورتحساب رسمی مالی و حسابداری', 'لکه: رسمي مالي او محاسبوي راپور') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Report Subtitle / Branch Info', 'زیرعنوان / نام بخش یا شعبه در راپور', 'د راپور فرعي سرلیک / څانګه') ?></label>
                    <input type="text" name="report_subtitle" class="form-control" value="<?= sanitize(display_seeded_text($repSettings['subtitle'])) ?>" placeholder="<?= _t('e.g. Prepared by Central Accounting Office', 'مثلاً: تهیه شده توسط بخش حسابداری مرکزی', 'لکه: د مرکزي محاسبې لخوا چمتو شوی') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Report Accent Color', 'رنگ اصلی سربرگ راپور', 'د راپور اصلي رنګ') ?></label>
                    <select name="report_accent_color" class="form-control">
                        <option value="#0e2172" <?= $repSettings['accent_color'] === '#0e2172' ? 'selected' : '' ?>><?= _t('Royal Navy (#0e2172)', 'سرمه‌ای شاهانه (#0e2172)', 'شاهي اسماني (#0e2172)') ?></option>
                        <option value="#5271ff" <?= $repSettings['accent_color'] === '#5271ff' ? 'selected' : '' ?>><?= _t('Periwinkle Blue (#5271ff)', 'آبی مدرن (#5271ff)', 'مدرن اسماني (#5271ff)') ?></option>
                        <option value="#047857" <?= $repSettings['accent_color'] === '#047857' ? 'selected' : '' ?>><?= _t('Emerald Green (#047857)', 'سبز زمردی (#047857)', 'شنه زمردي (#047857)') ?></option>
                        <option value="#0f172a" <?= $repSettings['accent_color'] === '#0f172a' ? 'selected' : '' ?>><?= _t('Charcoal Slate (#0f172a)', 'سربی تیره (#0f172a)', 'تیاره خړ (#0f172a)') ?></option>
                        <option value="#92400e" <?= $repSettings['accent_color'] === '#92400e' ? 'selected' : '' ?>><?= _t('Executive Amber (#92400e)', 'طلایی رسمی (#92400e)', 'رسمي زرین (#92400e)') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Report Print Paper Size', 'سایز کاغذ چاپ راپور', 'د راپور چاپ کاغذ اندازه') ?></label>
                    <select name="report_paper_size" class="form-control">
                        <option value="a4" <?= $repSettings['paper_size'] === 'a4' ? 'selected' : '' ?>><?= _t('A4 Standard Portrait', 'A4 استاندارد رسمی', 'A4 معیاري رسمي') ?></option>
                        <option value="a5" <?= $repSettings['paper_size'] === 'a5' ? 'selected' : '' ?>><?= _t('A5 Compact Sheet', 'A5 نیم‌ورقی', 'A5 نیمايي پاڼه') ?></option>
                        <option value="letter" <?= $repSettings['paper_size'] === 'letter' ? 'selected' : '' ?>><?= _t('US Letter', 'کاغذ Letter', 'US Letter پاڼه') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Table Row Density', 'تراکم و فاصله ردیف‌های جدول راپور', 'د راپور جدول کتارونو فاصله') ?></label>
                    <select name="report_density" class="form-control">
                        <option value="compact" <?= $repSettings['density'] === 'compact' ? 'selected' : '' ?>><?= _t('Compact (More rows per page)', 'فشرده (نمایش ردیف بیشتر)', 'نږدې (په یوه پاڼه کې ډېر کتارونه)') ?></option>
                        <option value="standard" <?= $repSettings['density'] === 'standard' ? 'selected' : '' ?>><?= _t('Standard (Balanced)', 'استاندارد (متعادل)', 'معیاري (متعادل)') ?></option>
                        <option value="spacious" <?= $repSettings['density'] === 'spacious' ? 'selected' : '' ?>><?= _t('Spacious (Extra breathing room)', 'باز و راحت (خوانایی بیشتر)', 'پراخ (اسانه لوستل)') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Report Footer Verification Note', 'یادداشت و متن پایانی چاپ راپور', 'د راپور لاندنی یادښت') ?></label>
                    <input type="text" name="report_footer_note" class="form-control" value="<?= sanitize(display_seeded_text($repSettings['footer_note'])) ?>" placeholder="<?= _t('e.g. Audited & Approved by Finance Manager', 'مثلاً: بررسی و تایید شده توسط مدیریت مالی', 'لکه: د مالي مدیر لخوا تایید شوی') ?>">
                </div>
            </div>

            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin: 10px 0 16px;">
                <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; font-size: 12.5px; cursor: pointer;">
                    <input type="checkbox" name="report_show_summary_cards" value="1" <?= $repSettings['show_summary'] === '1' ? 'checked' : '' ?>>
                    <span><?= _t('Display KPI summary cards on report', 'نمایش کارت‌های خلاصه آماری در راپور', 'په راپور کې د لنډیز کارډونه ښکاره کول') ?></span>
                </label>
                <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; font-size: 12.5px; cursor: pointer;">
                    <input type="checkbox" name="report_show_signatures" value="1" <?= $repSettings['show_sigs'] === '1' ? 'checked' : '' ?>>
                    <span><?= _t('Show stamp & signature lines on printed report', 'نمایش بخش مهر و امضا در پایین چاپ راپور', 'د راپور په چاپ کې د مهر او لاسلیک برخه') ?></span>
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end;">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span><?= _t('Save Report Design', 'ذخیره تنظیمات دیزاین راپور', 'د راپور ډیزاین خوندي کړئ') ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 3. BUSINESS PROFILE & INVOICE DESIGN STUDIO -->
<div class="card" id="invoice-design">
    <div class="card-header">
        <div>
            <h3 class="card-title">
                <i class="fa-solid fa-receipt" style="color: var(--primary);"></i>
                <span><?= _t('Business Profile & Invoice Design Studio', 'تنظیمات مشخصات تجارت و دیزاین بل فروش', 'د سوداګرۍ او بل ډیزاین تنظیمات') ?></span>
            </h3>
            <p style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                <?= _t('Configure store logo, watermark, colors, borders, print format (A5 / Thermal / Word), and invoice header/footer.', 'لوگو، واترمارک، رنگ سازمانی، نوع کادر، فرمت چاپ (A5 / حرارتی / ورد)، آدرس‌ها و شرایط بل را تنظیم کنید.', 'لوګو، واټرمارک، رنګ، د بل چوکاټ، د چاپ بڼه، پتې او شرایط تنظیم کړئ.') ?>
            </p>
        </div>
        <a href="<?= BASE_URL ?>print/invoice.php?demo=1" target="_blank" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-print"></i>
            <span><?= _t('Preview Sample Invoice', 'پیش‌نمایش نمونه بل', 'د بل نمونه کتل') ?></span>
        </a>
    </div>

    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_invoice_profile">

            <!-- Identity & Logo -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px;">
                <div class="form-group">
                    <label class="form-label"><?= __('shop_name_label') ?> <span style="color: #dc2626;">*</span></label>
                    <input type="text" name="shop_name" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['shop_name'])) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Invoice Header Title', 'عنوان اصلی بالای بل', 'د بل اصلي سرلیک') ?></label>
                    <input type="text" name="invoice_title" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['invoice_title'])) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= __('shop_slogan_label') ?></label>
                    <input type="text" name="shop_slogan" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['shop_slogan'])) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Default Print Format', 'فرمت پیش‌فرض چاپ بل', 'د بل چاپ اصلي بڼه') ?></label>
                    <select name="invoice_format" class="form-control">
                        <option value="a5" <?= $invSettings['invoice_format'] === 'a5' ? 'selected' : '' ?>><?= _t('Standard A5 Official Invoice', 'بل رسمی استاندارد A5', 'معیاري A5 رسمي بل') ?></option>
                        <option value="thermal" <?= $invSettings['invoice_format'] === 'thermal' ? 'selected' : '' ?>><?= _t('80mm Thermal POS Receipt', 'بل حرارتی باریک 80mm', '۸۰ ملي متره حرارتي رسید') ?></option>
                        <option value="doc" <?= $invSettings['invoice_format'] === 'doc' ? 'selected' : '' ?>><?= _t('Editable Word Document (.doc)', 'فایل قابل ویرایش Word (.doc)', 'د سمون وړ Word سند (.doc)') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Invoice Accent Color', 'رنگ سازمانی بل', 'د بل اصلي رنګ') ?></label>
                    <select name="invoice_accent_color" class="form-control">
                        <option value="#0f172a" <?= $invSettings['invoice_accent_color'] === '#0f172a' ? 'selected' : '' ?>><?= _t('Executive Dark Navy (#0f172a)', 'سرمه‌ای تیره (#0f172a)', 'تیاره اسماني (#0f172a)') ?></option>
                        <option value="#1d4ed8" <?= $invSettings['invoice_accent_color'] === '#1d4ed8' ? 'selected' : '' ?>><?= _t('Royal Blue (#1d4ed8)', 'آبی لاجوردی (#1d4ed8)', 'روښانه اسماني (#1d4ed8)') ?></option>
                        <option value="#047857" <?= $invSettings['invoice_accent_color'] === '#047857' ? 'selected' : '' ?>><?= _t('Emerald Green (#047857)', 'سبز زمردی (#047857)', 'شنه زمردي (#047857)') ?></option>
                        <option value="#92400e" <?= $invSettings['invoice_accent_color'] === '#92400e' ? 'selected' : '' ?>><?= _t('Royal Amber Gold (#92400e)', 'طلایی برنزی (#92400e)', 'زرین برونز (#92400e)') ?></option>
                        <option value="#6b21a8" <?= $invSettings['invoice_accent_color'] === '#6b21a8' ? 'selected' : '' ?>><?= _t('Luxury Violet (#6b21a8)', 'بنفش لوکس (#6b21a8)', 'بنفش (#6b21a8)') ?></option>
                        <option value="#18181b" <?= $invSettings['invoice_accent_color'] === '#18181b' ? 'selected' : '' ?>><?= _t('Minimal Graphite (#18181b)', 'مشکی مینیمال (#18181b)', 'ساده تور (#18181b)') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Invoice Border Style', 'استایل حاشیه و کادر بل', 'د بل چوکاټ بڼه') ?></label>
                    <select name="invoice_border_style" class="form-control">
                        <option value="modern" <?= $invSettings['invoice_border_style'] === 'modern' ? 'selected' : '' ?>><?= _t('Modern Top Accent Border', 'مدرن با لبه رنگی', 'مدرن د رنګه پورتنۍ کرښې سره') ?></option>
                        <option value="classic" <?= $invSettings['invoice_border_style'] === 'classic' ? 'selected' : '' ?>><?= _t('Classic Double Frame', 'کلاسیک دوخطه رسمی', 'کلاسیک غبرګ چوکاټ') ?></option>
                        <option value="minimal" <?= $invSettings['invoice_border_style'] === 'minimal' ? 'selected' : '' ?>><?= _t('Minimal Borderless', 'مینیمال بدون کادر', 'بې چوکاټه ساده') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Logo Placement on Invoice', 'موقعیت لوگو در سربرگ بل', 'په بل کې د لوګو ځای') ?></label>
                    <select name="invoice_logo_position" class="form-control">
                        <option value="right" <?= $invSettings['invoice_logo_position'] === 'right' ? 'selected' : '' ?>><?= _t('Header Start (Right in RTL / Left in LTR)', 'ابتدای سربرگ (استاندارد)', 'د سرلیک پیل (معیاري)') ?></option>
                        <option value="center" <?= $invSettings['invoice_logo_position'] === 'center' ? 'selected' : '' ?>><?= _t('Centered Above Title', 'وسط بالای سربرگ', 'د سرلیک په منځ کې') ?></option>
                        <option value="left" <?= $invSettings['invoice_logo_position'] === 'left' ? 'selected' : '' ?>><?= _t('Opposite Corner', 'سمت مقابل سربرگ', 'مخامخ کونج') ?></option>
                        <option value="none" <?= $invSettings['invoice_logo_position'] === 'none' ? 'selected' : '' ?>><?= _t('Hide Logo on Header', 'عدم نمایش لوگو در سربرگ', 'په سرلیک کې لوګو مه ښایاست') ?></option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Watermark Opacity & Size', 'شفافیت و اندازه واترمارک بل', 'د واټرمارک روښانتیا او اندازه') ?></label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                        <select name="invoice_watermark_opacity" class="form-control">
                            <option value="0.04" <?= $invSettings['invoice_watermark_opacity'] == '0.04' ? 'selected' : '' ?>>4%</option>
                            <option value="0.07" <?= ($invSettings['invoice_watermark_opacity'] == '0.07' || empty($invSettings['invoice_watermark_opacity'])) ? 'selected' : '' ?>>7%</option>
                            <option value="0.12" <?= $invSettings['invoice_watermark_opacity'] == '0.12' ? 'selected' : '' ?>>12%</option>
                            <option value="0.18" <?= $invSettings['invoice_watermark_opacity'] == '0.18' ? 'selected' : '' ?>>18%</option>
                        </select>
                        <select name="invoice_watermark_size" class="form-control">
                            <option value="small" <?= $invSettings['invoice_watermark_size'] === 'small' ? 'selected' : '' ?>><?= _t('Small (180px)', 'کوچک', 'کوچنی') ?></option>
                            <option value="medium" <?= ($invSettings['invoice_watermark_size'] === 'medium' || empty($invSettings['invoice_watermark_size'])) ? 'selected' : '' ?>><?= _t('Medium (260px)', 'متوسط', 'منځنی') ?></option>
                            <option value="large" <?= $invSettings['invoice_watermark_size'] === 'large' ? 'selected' : '' ?>><?= _t('Large (340px)', 'بزرگ', 'لوی') ?></option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Logo File Upload -->
            <div style="background: var(--bg-surface); border: 1px dashed var(--border-dark); border-radius: 14px; padding: 14px; margin: 12px 0 18px;">
                <label class="form-label" style="font-weight: 700;">
                    <i class="fa-solid fa-image ml-1" style="color: var(--primary);"></i>
                    <?= _t('Business Logo Image', 'تصویر لوگوی تجارت / فروشگاه', 'د سوداګرۍ لوګو انځور') ?>
                </label>
                <?php if (!empty($invSettings['shop_logo']) && file_exists(__DIR__ . '/../uploads/' . $invSettings['shop_logo'])): ?>
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px; background: var(--bg-card); padding: 8px 12px; border-radius: 10px; border: 1px solid var(--border-color);">
                        <img src="<?= BASE_URL ?>uploads/<?= sanitize($invSettings['shop_logo']) ?>" alt="Logo" style="max-height: 46px; max-width: 90px; object-fit: contain;">
                        <span style="flex: 1; font-size: 12px; color: var(--success); font-weight: 700;"><?= _t('Active Logo Loaded', 'لوگو فعال است', 'لوګو فعاله ده') ?></span>
                        <label style="font-size: 12px; color: var(--danger); cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                            <input type="checkbox" name="remove_logo" value="1">
                            <span><?= _t('Remove Logo', 'حذف لوگو', 'لوګو لیرې کول') ?></span>
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" name="shop_logo" class="form-control" accept="image/png,image/jpeg,image/webp,image/svg+xml">
            </div>

            <!-- Contact Info & Addresses -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px;">
                <div class="form-group">
                    <label class="form-label"><?= __('shop_phone_label') ?></label>
                    <input type="text" name="shop_phone_central" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['shop_phone_central'])) ?>">
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label"><?= _t('Secondary Phone', 'شماره تماس دوم', 'دویمه شمېره') ?></label>
                        <label style="font-size: 11px; cursor: pointer;"><input type="checkbox" name="invoice_show_phone_secondary" value="1" <?= $invSettings['invoice_show_phone_secondary'] === '1' ? 'checked' : '' ?>> <?= _t('Show', 'نمایش', 'ښکاره کول') ?></label>
                    </div>
                    <input type="text" name="shop_phone_secondary" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['shop_phone_secondary'])) ?>">
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label"><?= _t('WhatsApp / Hotline', 'شماره واتس‌اپ', 'واټساپ شمېره') ?></label>
                        <label style="font-size: 11px; cursor: pointer;"><input type="checkbox" name="invoice_show_whatsapp" value="1" <?= $invSettings['invoice_show_whatsapp'] === '1' ? 'checked' : '' ?>> <?= _t('Show', 'نمایش', 'ښکاره کول') ?></label>
                    </div>
                    <input type="text" name="shop_phone_whatsapp" class="form-control" value="<?= sanitize($invSettings['shop_phone_whatsapp']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= __('shop_address1_label') ?></label>
                    <input type="text" name="shop_address_central" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['shop_address_central'])) ?>">
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label"><?= __('shop_address2_label') ?></label>
                        <label style="font-size: 11px; cursor: pointer;"><input type="checkbox" name="invoice_show_address_secondary" value="1" <?= $invSettings['invoice_show_address_secondary'] === '1' ? 'checked' : '' ?>> <?= _t('Show', 'نمایش', 'ښکاره کول') ?></label>
                    </div>
                    <input type="text" name="shop_address_secondary" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['shop_address_secondary'])) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Invoice Thank-You Message', 'پیام تشکر پایین بل', 'د بل لاندنی مننه پیغام') ?></label>
                    <input type="text" name="invoice_thank_you" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['invoice_thank_you'])) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Store Signature Label', 'عنوان امضای فروشگاه', 'د پلورنځي لاسلیک سرلیک') ?></label>
                    <input type="text" name="invoice_signature_shop_text" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['invoice_signature_shop_text'])) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= _t('Customer Signature Label', 'عنوان امضای مشتری', 'د پېرودونکي لاسلیک سرلیک') ?></label>
                    <input type="text" name="invoice_signature_cust_text" class="form-control" value="<?= sanitize(display_seeded_text($invSettings['invoice_signature_cust_text'])) ?>">
                </div>
            </div>

            <div class="form-group" style="margin-top: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label class="form-label"><?= __('invoice_footer_label') ?></label>
                    <label style="font-size: 11.5px; cursor: pointer;"><input type="checkbox" name="invoice_show_terms" value="1" <?= $invSettings['invoice_show_terms'] === '1' ? 'checked' : '' ?>> <?= _t('Show terms box on invoice', 'نمایش کادر شروط در بل', 'په بل کې د شرایطو چوکاټ ښودل') ?></label>
                </div>
                <textarea name="invoice_footer_note" class="form-control" rows="2"><?= sanitize(display_seeded_text($invSettings['invoice_footer_note'])) ?></textarea>
            </div>

            <div style="display: flex; gap: 18px; flex-wrap: wrap; margin: 12px 0 18px;">
                <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                    <input type="checkbox" name="invoice_watermark_enabled" value="1" <?= $invSettings['invoice_watermark_enabled'] === '1' ? 'checked' : '' ?>>
                    <span><?= _t('Enable Background Watermark', 'فعال‌سازی واترمارک پس‌زمینه بل', 'د بل واټرمارک فعالول') ?></span>
                </label>
                <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                    <input type="checkbox" name="invoice_show_signatures" value="1" <?= $invSettings['invoice_show_signatures'] === '1' ? 'checked' : '' ?>>
                    <span><?= _t('Show Signature Lines', 'نمایش بخش امضاها در بل', 'د لاسلیک برخه ښودل') ?></span>
                </label>
                <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                    <input type="checkbox" name="invoice_show_barcode" value="1" <?= $invSettings['invoice_show_barcode'] === '1' ? 'checked' : '' ?>>
                    <span><?= _t('Show Smart Invoice Barcode', 'نمایش بارکد هوشمند روی بل', 'په بل کې بارکوډ ښودل') ?></span>
                </label>
                <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                    <input type="checkbox" name="auto_print_invoice" value="1" <?= $invSettings['auto_print_invoice'] === '1' ? 'checked' : '' ?>>
                    <span><?= _t('Auto-open print dialog on invoice view', 'باز شدن خودکار پنجره چاپ هنگام مشاهده بل', 'د بل پرانیستلو سره اتومات چاپ') ?></span>
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
                <a href="<?= BASE_URL ?>print/invoice.php?demo=1" target="_blank" class="btn btn-secondary">
                    <i class="fa-solid fa-eye"></i>
                    <span><?= _t('Preview Invoice', 'پیش‌نمایش بل', 'د بل مخکتنه') ?></span>
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span><?= __('save_shop_settings_btn') ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleCustomCurrencyInput(val) {
    var wrap = document.getElementById('customCurrencyWrap');
    var input = document.getElementById('currency_title');
    if (!wrap) return;
    if (val === 'custom') {
        wrap.style.display = 'block';
    } else {
        wrap.style.display = 'none';
        if (input) input.value = val;
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
