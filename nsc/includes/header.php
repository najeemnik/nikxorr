<?php
/**
 * NiK Smart Count - Store Management
 * Standard Header Layout (Peymen Light Design System)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

auth_require();

$currentUser = auth_user();
$currentLang = get_current_lang();
$currentDir = get_current_dir();
$supportedLangs = get_supported_languages();
$currentLangInfo = $supportedLangs[$currentLang] ?? $supportedLangs['en'];

$shopName = function_exists('get_shop_title') ? get_shop_title() : get_setting('shop_name', DEFAULT_SHOP_NAME);
$shopLogo = get_setting('shop_logo', '');
$activeTheme = get_setting('active_theme', $_SESSION['active_theme'] ?? 'peymen');
if (!in_array($activeTheme, ['peymen', 'classic', 'dark_gold', 'emerald', 'glass'])) {
    $activeTheme = 'peymen';
}
$_SESSION['active_theme'] = $activeTheme;

$appFontKey  = get_setting('app_font_family', 'default');
$appFontSize = get_setting('app_font_size', '13.5px');
if (!in_array($appFontSize, ['12.5px', '13.5px', '14.5px', '15.5px', '16.5px'])) {
    $appFontSize = '13.5px';
}
$fontStacks = function_exists('get_font_stack_css') ? get_font_stack_css($appFontKey) : [
    'ltr' => "'Plus Jakarta Sans', 'DM Sans', 'Vazirmatn', sans-serif",
    'rtl' => "'Vazirmatn', Tahoma, sans-serif",
];

$pageTitleKeys = [
    'سیستم مدیریت دکان' => 'system_subname',
    'داشبورد عمومی دکان' => 'nav_dashboard',
    'فروختن جنس (بل جدید)' => 'nav_sales',
    'فروختن جنس (بل چند جنسی جدید)' => 'nav_sales',
    'آرشیف بل ها' => 'nav_invoices',
    'آرشیف بل‌ها' => 'nav_invoices',
    'مدیریت گدام و لست اجناس' => 'nav_stock',
    'ثبت جنس جدید در گدام' => 'btn_add_stock',
    'ویرایش مشخصات جنس در گدام' => 'edit_stock_title',
    'مدیریت قرضه ها و حسابات' => 'nav_debts',
    'مدیریت قرضه ها، طلبات و تفکیک سرمایه و مفاد' => 'nav_debts',
    'مشتریان و حسابات' => 'nav_customers',
    'مدیریت مشتریان و حسابات ویژه' => 'nav_customers',
    'مصارف دکان' => 'nav_expenses',
    'مدیریت مصارف دکان' => 'nav_expenses',
    'ضرر و خسارات اجناس' => 'nav_losses',
    'مدیریت ضرر و خسارات اجناس' => 'nav_losses',
    'مدیریت ضرر و خسارات اجناس (تفکیک شده از مصارف)' => 'nav_losses',
    'شرکاء و سرمایه دکان' => 'nav_partners',
    'مدیریت شریک ها و سهم سرمایه' => 'nav_partners',
    'سرمایه و مضاربت (خارجی)' => 'nav_mudaraba',
    'حساب اختصاصی مضاربت و سرمایه‌گذاری خارجی' => 'nav_mudaraba',
    'گزارشات مالی و حسابداری دکان' => 'nav_reports',
    'هوش مصنوعی دکان' => 'nav_ai_advisor',
    'هوش مصنوعی حسابدار و مشاور مالی دکان' => 'nav_ai_advisor',
    'پشتیبان‌گیری (بک‌آپ)' => 'nav_backup',
    'پشتیبان‌گیری دیتابیس و امنیت اطلاعات' => 'nav_backup',
    'درباره حسابی هوشمند نیک - اداره فروشگاه' => 'about_title',
    'کنترل پنل سوپر ادمین' => 'nav_super_admin',
    'مدیریت دسته بندی های دکان' => 'nav_categories',
    'نمای گدام و موقعیت اجناس' => 'nav_warehouse',
    'گردش و حساب سرمایه دکان' => 'nav_capital',
    'تنظیمات و قفل خدمات' => 'settings_page_title',
    'تنظیمات سیستم' => 'settings_page_title'
];
$displayTitle = isset($pageTitle) && isset($pageTitleKeys[$pageTitle]) ? __($pageTitleKeys[$pageTitle]) : (isset($pageTitle) ? __($pageTitle, $pageTitle) : __('system_subname'));
$currentScript = basename($_SERVER['SCRIPT_NAME']);
$displayUserName = function_exists('display_user_fullname') ? display_user_fullname($currentUser['fullname']) : $currentUser['fullname'];
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLang) ?>" dir="<?= sanitize($currentDir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($displayTitle) ?> - <?= sanitize($shopName) ?></title>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Fonts: Plus Jakarta Sans, DM Sans, Inter, Poppins, Roboto, Amiri & Vazirmatn -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=DM+Sans:wght@400;500;700&family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <!-- Core Application CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= APP_VERSION ?>.3">
    <style>
        :root {
            --app-font-ltr: <?= $fontStacks['ltr'] ?>;
            --app-font-rtl: <?= $fontStacks['rtl'] ?>;
            --app-font-size: <?= sanitize($appFontSize) ?>;
        }
        html {
            font-size: <?= sanitize($appFontSize) ?>;
        }
    </style>
</head>
<body class="theme-<?= sanitize($activeTheme) ?> font-<?= sanitize($appFontKey) ?> dir-<?= sanitize($currentDir) ?>">

<div class="app-wrapper">
    <!-- Sidebar Navigation -->
    <aside class="app-sidebar">
        <div class="sidebar-brand">
            <div class="brand-mark">
                <?php if (!empty($shopLogo) && file_exists(__DIR__ . '/../uploads/' . $shopLogo)): ?>
                    <img src="<?= BASE_URL ?>uploads/<?= sanitize($shopLogo) ?>" alt="<?= sanitize($shopName) ?>" style="width: 34px; height: 34px; object-fit: cover; border-radius: 10px;">
                <?php else: ?>
                    <span>N</span>
                <?php endif; ?>
            </div>
            <div class="brand-info">
                <h1><?= __('app_name') ?></h1>
                <span><?= sanitize($shopName) ?></span>
            </div>
            <button type="button" id="sidebarCloseBtn" class="sidebar-close-btn" aria-label="<?= __('close_menu') ?>" title="<?= __('close_menu') ?>">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <a href="<?= BASE_URL ?>index.php" class="nav-link <?= ($currentScript === 'index.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-border-all"></i>
                    <span><?= __('nav_dashboard') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/sales.php" class="nav-link <?= ($currentScript === 'sales.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-cash-register"></i>
                    <span><?= __('nav_sales') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/invoices.php" class="nav-link <?= ($currentScript === 'invoices.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-receipt"></i>
                    <span><?= __('nav_invoices') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/stock.php" class="nav-link <?= (in_array($currentScript, ['stock.php', 'stock_add.php', 'stock_edit.php', 'warehouse.php', 'categories.php'])) ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    <span><?= __('nav_stock') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/debts.php" class="nav-link <?= ($currentScript === 'debts.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                    <span><?= __('nav_debts') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/customers.php" class="nav-link <?= ($currentScript === 'customers.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-user-group"></i>
                    <span><?= __('nav_customers') ?></span>
                </span>
                <?php if (is_feature_locked('customers_module')): ?>
                    <span class="badge-lock-tag"><i class="fa-solid fa-lock"></i> <?= __('locked') ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>modules/expenses.php" class="nav-link <?= ($currentScript === 'expenses.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-wallet"></i>
                    <span><?= __('nav_expenses') ?></span>
                </span>
                <?php if (is_feature_locked('expenses_module')): ?>
                    <span class="badge-lock-tag"><i class="fa-solid fa-lock"></i> <?= __('locked') ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>modules/losses.php" class="nav-link <?= ($currentScript === 'losses.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span><?= __('nav_losses') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/partners.php" class="nav-link <?= (in_array($currentScript, ['partners.php', 'capital.php'])) ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-briefcase"></i>
                    <span><?= __('nav_partners') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/mudaraba.php" class="nav-link <?= ($currentScript === 'mudaraba.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-handshake"></i>
                    <span><?= __('nav_mudaraba') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/reports.php" class="nav-link <?= ($currentScript === 'reports.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span><?= __('nav_reports') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/ai_advisor.php" class="nav-link <?= ($currentScript === 'ai_advisor.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-sparkles"></i>
                    <span><?= __('nav_ai_advisor') ?></span>
                </span>
                <?php if (is_feature_locked('ai_advisor')): ?>
                    <span class="badge-lock-tag"><i class="fa-solid fa-lock"></i> <?= __('locked') ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>modules/backup.php" class="nav-link <?= ($currentScript === 'backup.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-database"></i>
                    <span><?= __('nav_backup') ?></span>
                </span>
                <?php if (is_feature_locked('backup_module')): ?>
                    <span class="badge-lock-tag"><i class="fa-solid fa-lock"></i> <?= __('locked') ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= BASE_URL ?>modules/settings.php" class="nav-link <?= ($currentScript === 'settings.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-gear"></i>
                    <span><?= __('nav_settings') ?></span>
                </span>
            </a>

            <a href="<?= BASE_URL ?>modules/about.php" class="nav-link <?= ($currentScript === 'about.php') ? 'active' : '' ?>">
                <span class="nav-link-inner">
                    <i class="fa-solid fa-circle-question"></i>
                    <span><?= __('nav_about') ?></span>
                </span>
            </a>

            <?php if (!empty($_SESSION['super_admin_verified']) || ($currentUser['username'] ?? '') === 'nikadmin'): ?>
                <a href="<?= BASE_URL ?>admin/secret_panel_786.php" class="nav-link">
                    <span class="nav-link-inner">
                        <i class="fa-solid fa-shield-halved" style="color: #5271ff;"></i>
                        <span><?= __('nav_super_admin') ?></span>
                    </span>
                </a>
            <?php endif; ?>
        </nav>

        <!-- Bottom Action Gradient Card matching reference -->
        <div class="sidebar-cta-wrap">
            <div class="sidebar-cta-card">
                <div class="sidebar-cta-title"><?= __('quick_pos_cta_title') ?></div>
                <a href="<?= BASE_URL ?>modules/settings.php" class="sidebar-cta-btn">
                    <i class="fa-solid fa-sliders"></i>
                    <span><?= __('quick_pos_cta_btn') ?></span>
                </a>
            </div>
        </div>
    </aside>

    <!-- Mobile Drawer Overlay -->
    <div id="mobileNavOverlay" class="mobile-overlay"></div>

    <!-- Main Content Area -->
    <main class="app-main">
        <header class="app-topbar">
            <div class="page-title-block">
                <button type="button" id="mobileMenuToggle" class="mobile-menu-toggle" aria-label="<?= __('nav_dashboard') ?>" title="<?= __('nav_dashboard') ?>">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <div class="page-greeting"><?= sprintf(__('hi_greeting'), sanitize($displayUserName)) ?></div>
                    <h2 class="page-headline">
                        <?= ($currentScript === 'index.php') ? sprintf(__('welcome_to'), sanitize($shopName)) : sanitize($displayTitle) ?>
                    </h2>
                </div>
            </div>

            <div class="topbar-actions">
                <!-- Language Switcher Dropdown -->
                <div class="lang-selector-wrapper" style="position: relative; display: inline-block;">
                    <button type="button" id="langDropdownBtn" onclick="toggleLangDropdown(event)" class="btn-lang-pill" title="<?= __('select_language') ?>">
                        <span><?= $currentLangInfo['flag'] ?></span>
                        <span><?= $currentLangInfo['native'] ?></span>
                        <i class="fa-solid fa-chevron-down" style="font-size: 10px; color: #7c86a2;"></i>
                    </button>
                    <div id="langDropdownMenu" class="lang-dropdown-menu" style="display: none; position: absolute; top: calc(100% + 8px); <?= $currentDir === 'rtl' ? 'left: 0;' : 'right: 0;' ?> background: #ffffff; border: 1px solid #e6eaf6; border-radius: 14px; box-shadow: 0 14px 32px rgba(15, 29, 86, 0.14); min-width: 185px; z-index: 1100; padding: 6px;">
                        <div style="font-size: 11px; font-weight: 700; color: #9ca5be; padding: 6px 10px; border-bottom: 1px solid #f0f3fa; margin-bottom: 4px;">
                            <i class="fa-solid fa-globe ml-1"></i> <?= __('select_language') ?>
                        </div>
                        <?php foreach ($supportedLangs as $lCode => $lInfo): ?>
                            <a href="?lang=<?= $lCode ?>" class="lang-dropdown-item" style="display: flex; align-items: center; justify-content: space-between; padding: 8px 10px; border-radius: 10px; text-decoration: none; font-size: 12.5px; font-weight: <?= $lCode === $currentLang ? '800' : '600' ?>; color: <?= $lCode === $currentLang ? '#5271ff' : '#0f163a' ?>; background: <?= $lCode === $currentLang ? '#eef2ff' : 'transparent' ?>; margin-bottom: 2px;">
                                <span style="display: flex; align-items: center; gap: 8px;">
                                    <span><?= $lInfo['flag'] ?></span>
                                    <span><?= ($currentLang === 'en' ? $lInfo['name'] : $lInfo['native']) ?></span>
                                </span>
                                <?php if ($lCode === $currentLang): ?>
                                    <i class="fa-solid fa-check" style="font-size: 11px; color: #5271ff;"></i>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Screen Lock & PIN Settings -->
                <button type="button" onclick="lockShopScreen();" class="topbar-icon-btn" title="<?= __('lock_shop_screen') ?>">
                    <i class="fa-regular fa-bell"></i>
                </button>
                <button type="button" onclick="openScreenLockSettingsModal();" class="topbar-icon-btn" title="<?= __('set_pin') ?>">
                    <i class="fa-solid fa-key"></i>
                </button>

                <!-- User Profile Avatar -->
                <a href="<?= BASE_URL ?>modules/settings.php" class="topbar-avatar" title="<?= sanitize($displayUserName) ?>">
                    <i class="fa-solid fa-user"></i>
                </a>

                <!-- Topbar Global Search -->
                <form action="<?= BASE_URL ?>modules/stock.php" method="GET" class="topbar-search-form">
                    <i class="fa-solid fa-magnifying-glass topbar-search-icon"></i>
                    <input type="text" name="search" class="topbar-search-input" placeholder="<?= __('search_placeholder') ?>" value="<?= sanitize($_GET['search'] ?? '') ?>">
                </form>
            </div>
        </header>

        <script>
        function toggleLangDropdown(e) {
            if (e) e.stopPropagation();
            var menu = document.getElementById('langDropdownMenu');
            if (menu) {
                menu.style.display = (menu.style.display === 'none' || menu.style.display === '') ? 'block' : 'none';
            }
        }
        document.addEventListener('click', function(e) {
            var menu = document.getElementById('langDropdownMenu');
            var btn = document.getElementById('langDropdownBtn');
            if (menu && btn && !btn.contains(e.target) && !menu.contains(e.target)) {
                menu.style.display = 'none';
            }
        });
        </script>

        <div class="app-content">
            <?php
            $flash = get_flash();
            if ($flash):
            ?>
                <div class="alert alert-<?= sanitize($flash['type']) ?>">
                    <i class="fa-solid fa-circle-info"></i>
                    <span><?= sanitize($flash['text']) ?></span>
                </div>
            <?php endif; ?>
