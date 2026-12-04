<?php
/**
 * NSC - Multi-Language Localization System (i18n)
 * Supports: English (en - Default), Dari / Afghan Persian (da), Pashto (ps)
 */

if (!defined('APP_DEFAULT_LANG')) {
    define('APP_DEFAULT_LANG', 'en');
}

// Supported languages definition
function get_supported_languages() {
    return [
        'en' => [
            'code'      => 'en',
            'name'      => 'English',
            'native'    => 'English',
            'dir'       => 'ltr',
            'flag'      => '🇬🇧',
            'currency'  => 'AFN',
            'locale'    => 'en_US'
        ],
        'da' => [
            'code'      => 'da',
            'name'      => 'Dari (Afghanistan)',
            'native'    => 'دری (افغانستان)',
            'dir'       => 'rtl',
            'flag'      => '🇦🇫',
            'currency'  => 'افغانی',
            'locale'    => 'fa_AF'
        ],
        'ps' => [
            'code'      => 'ps',
            'name'      => 'Pashto',
            'native'    => 'پښتو',
            'dir'       => 'rtl',
            'flag'      => '🇦🇫',
            'currency'  => 'افغانۍ',
            'locale'    => 'ps_AF'
        ]
    ];
}

// Language resolver and switcher
function init_app_language() {
    $supported = get_supported_languages();

    // 1. Check if user explicitly changed language via GET
    if (isset($_GET['lang'])) {
        $requested = strtolower(trim($_GET['lang']));
        if ($requested === 'fa') {
            $requested = 'da'; // Map fa to Dari
        }
        if (isset($supported[$requested])) {
            $_SESSION['app_lang'] = $requested;
            if (!headers_sent()) {
                setcookie('app_lang', $requested, time() + (86400 * 365), '/');
            }
            // Strip lang parameter and redirect cleanly on GET requests only
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' && !empty($_SERVER['REQUEST_URI'])) {
                $url = $_SERVER['REQUEST_URI'];
                $cleanUrl = preg_replace('/([?&])lang=[^&]*(&|$)/', '$1', $url);
                $cleanUrl = rtrim($cleanUrl, '?&');
                if ($cleanUrl !== $url) {
                    header("Location: " . $cleanUrl);
                    exit;
                }
            }
        }
    }

    // 2. Read from session or cookie
    if (empty($_SESSION['app_lang'])) {
        if (!empty($_COOKIE['app_lang']) && isset($supported[$_COOKIE['app_lang']])) {
            $_SESSION['app_lang'] = $_COOKIE['app_lang'];
        } else {
            // Default is strictly English as requested by user
            $_SESSION['app_lang'] = APP_DEFAULT_LANG;
        }
    }

    return $_SESSION['app_lang'];
}

function get_current_lang() {
    if (empty($_SESSION['app_lang'])) {
        return init_app_language();
    }
    return $_SESSION['app_lang'];
}

function get_current_dir() {
    $lang = get_current_lang();
    $supported = get_supported_languages();
    return $supported[$lang]['dir'] ?? 'ltr';
}

function get_currency_label() {
    $lang = get_current_lang();
    $supported = get_supported_languages();
    $configured = function_exists('get_setting') ? trim((string)get_setting('currency_title', '')) : '';
    if ($configured !== '') {
        $norm = strtolower($configured);
        $currencyMap = [
            'afn'     => ['en' => 'AFN', 'da' => 'افغانی', 'ps' => 'افغانۍ'],
            'افغانی'  => ['en' => 'AFN', 'da' => 'افغانی', 'ps' => 'افغانۍ'],
            'افغانۍ'  => ['en' => 'AFN', 'da' => 'افغانی', 'ps' => 'افغانۍ'],
            'usd'     => ['en' => 'USD ($)', 'da' => 'دالر', 'ps' => 'ډالر ($)'],
            '$'       => ['en' => '$', 'da' => '$', 'ps' => '$'],
            'دالر'    => ['en' => 'USD ($)', 'da' => 'دالر', 'ps' => 'ډالر ($)'],
            'pkr'     => ['en' => 'PKR', 'da' => 'کلدار', 'ps' => 'کلدارې (PKR)'],
            'کلدار'   => ['en' => 'PKR', 'da' => 'کلدار', 'ps' => 'کلدارې'],
            'eur'     => ['en' => 'EUR (€)', 'da' => 'یورو (€)', 'ps' => 'یورو (€)'],
            '€'       => ['en' => '€', 'da' => '€', 'ps' => '€'],
            'یورو'    => ['en' => 'EUR (€)', 'da' => 'یورو (€)', 'ps' => 'یورو (€)'],
            'aed'     => ['en' => 'AED', 'da' => 'درهم امارات', 'ps' => 'اماراتي درهم (AED)'],
            'درهم'    => ['en' => 'AED', 'da' => 'درهم', 'ps' => 'درهم'],
            'irr'     => ['en' => 'IRR', 'da' => 'تومان / ریال', 'ps' => 'تومان / ریال'],
            'تومان'   => ['en' => 'Toman', 'da' => 'تومان', 'ps' => 'تومان'],
        ];
        if (isset($currencyMap[$norm][$lang])) {
            return $currencyMap[$norm][$lang];
        }
        if (isset($currencyMap[$configured][$lang])) {
            return $currencyMap[$configured][$lang];
        }
        if ($lang === 'en' && preg_match('/[\x{0600}-\x{06FF}]/u', $configured)) {
            return 'AFN';
        }
        return $configured;
    }
    return $supported[$lang]['currency'] ?? 'AFN';
}

/**
 * Universal Translation Dictionary
 */
function get_translation_dictionary() {
    static $dict = null;
    if ($dict !== null) {
        return $dict;
    }

    $dict = [
        // Brand & System
        'app_name' => [
            'en' => 'NiK Smart Count',
            'da' => 'حسابی هوشمند نیک',
            'ps' => 'د نیک ځیرک حساب'
        ],
        'system_subname' => [
            'en' => 'Store Management',
            'da' => 'اداره فروشگاه',
            'ps' => 'د پلورنځي مدیریت'
        ],
        // Navigation
        'nav_dashboard' => [
            'en' => 'Dashboard',
            'da' => 'صفحه اصلی',
            'ps' => 'اصلي پاڼه'
        ],
        'nav_sales' => [
            'en' => 'New Sale / POS',
            'da' => 'فروش جنس (بل جدید)',
            'ps' => 'نوی پلور (بل)'
        ],
        'nav_invoices' => [
            'en' => 'Invoices Archive',
            'da' => 'آرشیف بل‌ها',
            'ps' => 'د بلونو آرشیف'
        ],
        'nav_stock' => [
            'en' => 'Warehouse & Stock',
            'da' => 'گدام و اجناس',
            'ps' => 'ګودام او اجناس'
        ],
        'nav_debts' => [
            'en' => 'Debts & Installments',
            'da' => 'قرضه‌ها و حسابات',
            'ps' => 'پورونه او قسطونه'
        ],
        'nav_customers' => [
            'en' => 'Customers Ledger',
            'da' => 'مشتریان و حسابات',
            'ps' => 'پېرودونکي او حسابونه'
        ],
        'nav_expenses' => [
            'en' => 'Expenses',
            'da' => 'مصارف دکان',
            'ps' => 'لګښتونه'
        ],
        'nav_losses' => [
            'en' => 'Damages & Losses',
            'da' => 'ضرر و خسارات اجناس',
            'ps' => 'زیان او تاوانونه'
        ],
        'nav_partners' => [
            'en' => 'Partners & Capital',
            'da' => 'شرکاء و سرمایه',
            'ps' => 'شریکان او پانګه'
        ],
        'nav_mudaraba' => [
            'en' => 'Mudaraba Contracts',
            'da' => 'حساب مضاربت (خارجی)',
            'ps' => 'د مضاربت حساب'
        ],
        'nav_reports' => [
            'en' => 'Financial Reports',
            'da' => 'گزارشات مالی',
            'ps' => 'مالي راپورونه'
        ],
        'nav_ai_advisor' => [
            'en' => 'AI Business Advisor',
            'da' => 'هوش مصنوعی حسابدار',
            'ps' => 'ځیرک مالي مشاور'
        ],
        'nav_backup' => [
            'en' => 'Database Backup',
            'da' => 'پشتیبان‌گیری (بک‌آپ)',
            'ps' => 'د ډیټابیس شاتړ'
        ],
        'nav_settings' => [
            'en' => 'Appearance & Settings',
            'da' => 'تنظیمات و طراحی سیستم',
            'ps' => 'تنظیمات او ډیزاین'
        ],
        'nav_about' => [
            'en' => 'About & Support',
            'da' => 'درباره برنامه و سازنده',
            'ps' => 'د سیسټم په اړه'
        ],
        'nav_super_admin' => [
            'en' => 'Office 3 (Admin)',
            'da' => 'دفتر سه',
            'ps' => 'دریم دفتر (Office 3)'
        ],

        // Header & Actions
        'lock_shop_screen' => [
            'en' => 'Lock Screen',
            'da' => 'قفل فوری صفحه',
            'ps' => 'سکرین قفلول'
        ],
        'set_pin' => [
            'en' => 'Security PIN',
            'da' => 'تنظیم پین‌کد قفل',
            'ps' => 'د قفل پین‌کوډ'
        ],
        'close_menu' => [
            'en' => 'Close Menu',
            'da' => 'بستن منو',
            'ps' => 'د مینو تړل'
        ],
        'select_language' => [
            'en' => 'Select Language',
            'da' => 'انتخاب زبان',
            'ps' => 'ژبه غوره کړئ'
        ],

        // Dashboard Cards
        'card_stock_value' => [
            'en' => 'Total Warehouse Value',
            'da' => 'ارزش مجموعی گدام',
            'ps' => 'د ګودام ټول ارزښت'
        ],
        'card_shop_capital' => [
            'en' => 'Total Shop Capital',
            'da' => 'سرمایه عمومی دکان',
            'ps' => 'د هټۍ عمومي سرمایه'
        ],
        'card_shop_capital_desc' => [
            'en' => 'Registered shop capital & equity',
            'da' => 'سرمایه ثبت شده دکان',
            'ps' => 'د هټۍ ثبت شوې سرمایه'
        ],
        'card_today_sales' => [
            'en' => "Today's Sales (Invoices)",
            'da' => 'فروشات امروز (بل‌ها)',
            'ps' => 'د نن ورځې پلور (بلونه)'
        ],
        'card_today_sales_profit' => [
            'en' => 'Gross profit from sales:',
            'da' => 'مفاد ناخالص فروش:',
            'ps' => 'د پلور ناخالصه ګټه:'
        ],
        'card_damages' => [
            'en' => 'Damaged Goods & Losses',
            'da' => 'ضرر و خسارات اجناس',
            'ps' => 'د اجناسو زیان او تاوان'
        ],
        'card_overall_profit' => [
            'en' => 'Overall Shop Net Profit',
            'da' => 'مجموع مفاد عمومی دکان',
            'ps' => 'د هټۍ عمومي خالص ګټه'
        ],
        'card_overall_loss' => [
            'en' => 'Overall Shop Net Loss',
            'da' => 'مجموع ضرر عمومی دکان',
            'ps' => 'د هټۍ عمومي خالص تاوان'
        ],
        'card_debts' => [
            'en' => 'Outstanding Receivables',
            'da' => 'قرضه های باقی مانده',
            'ps' => 'پاتې پورونه او طلبونه'
        ],
        // Quick Shortcuts & Dashboard Sections
        'btn_new_sale' => [
            'en' => 'Sell New Product (New Invoice)',
            'da' => 'فروختن جنس جدید (صدور بل)',
            'ps' => 'د نوي توکي پلورل (بل صادرول)'
        ],
        'btn_add_stock' => [
            'en' => 'Register New Item in Stock',
            'da' => 'ثبت جنس جدید در گدام',
            'ps' => 'په ګودام کې د نوي توکي ثبتول'
        ],
        // Dashboard Live Status
        'collectible_in_market' => [
            'en' => 'Collectible from market',
            'da' => 'قابل وصول در بازار',
            'ps' => 'په بازار کې د ترلاسه کولو وړ'
        ],
        'low_stock_warning' => [
            'en' => 'Low Stock Warning',
            'da' => 'هشدار کمبود موجودی',
            'ps' => 'د موجودي د کمښت خبرداری'
        ],
        'no_low_stock' => [
            'en' => 'All items in stock have sufficient inventory.',
            'da' => 'تمام اجناس گدام دارای موجودی کافی می‌باشند.',
            'ps' => 'د ګودام ټول توکي کافي موجودي لري.'
        ],

        // General Financial Terms
        'total' => [
            'en' => 'Total',
            'da' => 'مجموع',
            'ps' => 'ټول'
        ],
        'profit' => [
            'en' => 'Profit',
            'da' => 'مفاد',
            'ps' => 'ګټه'
        ],
        'expenses' => [
            'en' => 'Expenses',
            'da' => 'مصارف',
            'ps' => 'لګښتونه'
        ],
        'quantity' => [
            'en' => 'Quantity',
            'da' => 'تعداد',
            'ps' => 'شمېر'
        ],
        'purchase_price' => [
            'en' => 'Purchase Price',
            'da' => 'نرخ خرید',
            'ps' => 'د پیرودلو نرخ'
        ],
        'sale_price' => [
            'en' => 'Sale Price',
            'da' => 'نرخ فروش',
            'ps' => 'د پلور نرخ'
        ],
        'unit_cost' => [
            'en' => 'Unit Cost (Total)',
            'da' => 'تمام شد فی واحد',
            'ps' => 'د هر یوه تمام شد'
        ],
        'actions' => [
            'en' => 'Actions',
            'da' => 'عملیات',
            'ps' => 'عملیات'
        ],
        'manage' => [
            'en' => 'Manage',
            'da' => 'مدیریت',
            'ps' => 'مدیریت'
        ],
        'items' => [
            'en' => 'items',
            'da' => 'قلم جنس',
            'ps' => 'قلمه جنس'
        ],
        'pieces' => [
            'en' => 'pcs',
            'da' => 'عدد',
            'ps' => 'دانې'
        ],

        // Common Buttons & Dialogs
        'save' => [
            'en' => 'Save',
            'da' => 'ذخیره',
            'ps' => 'خوندي کول'
        ],
        'cancel' => [
            'en' => 'Cancel',
            'da' => 'انصراف',
            'ps' => 'لغوه'
        ],
        'delete' => [
            'en' => 'Delete',
            'da' => 'حذف',
            'ps' => 'ړنګول'
        ],
        'edit' => [
            'en' => 'Edit',
            'da' => 'ویرایش',
            'ps' => 'سمول'
        ],
        'search' => [
            'en' => 'Search',
            'da' => 'جستجو',
            'ps' => 'پلټنه'
        ],
        'filter' => [
            'en' => 'Filter',
            'da' => 'فیلتر',
            'ps' => 'فلټر'
        ],
        'confirm' => [
            'en' => 'Confirm',
            'da' => 'تایید',
            'ps' => 'تایید'
        ],
        'status' => [
            'en' => 'Status',
            'da' => 'وضعیت',
            'ps' => 'حالت'
        ],
        'date' => [
            'en' => 'Date',
            'da' => 'تاریخ',
            'ps' => 'نېټه'
        ],
        'date_time' => [
            'en' => 'Date & Time',
            'da' => 'تاریخ و ساعت',
            'ps' => 'نېټه او وخت'
        ],
        'description' => [
            'en' => 'Description',
            'da' => 'توضیحات',
            'ps' => 'تفصیل'
        ],
        'product_name' => [
            'en' => 'Product Name',
            'da' => 'اسم جنس',
            'ps' => 'د جنس نوم'
        ],
        'category' => [
            'en' => 'Category',
            'da' => 'دسته بندی',
            'ps' => 'ډلبندي'
        ],
        'specifications' => [
            'en' => 'Specifications',
            'da' => 'مشخصات',
            'ps' => 'ځانګړنې'
        ],
        'customer' => [
            'en' => 'Customer',
            'da' => 'مشتری',
            'ps' => 'پیرودونکی'
        ],
        'phone' => [
            'en' => 'Phone Number',
            'da' => 'شماره تماس',
            'ps' => 'د اړیکې شمېره'
        ],
        'barcode' => [
            'en' => 'Barcode / SKU / Serial',
            'da' => 'بارکد یا کد / سریال',
            'ps' => 'بارکوډ یا کوډ / سریال'
        ],
        'location' => [
            'en' => 'Warehouse Location',
            'da' => 'موقعیت در گدام',
            'ps' => 'په ګودام کې ځای'
        ],
        'locked' => [
            'en' => 'Locked',
            'da' => 'قفل',
            'ps' => 'قفل'
        ],
        'feature_locked_title' => [
            'en' => 'This Feature is Locked',
            'da' => 'این گزینه قفل می‌باشد',
            'ps' => 'دا برخه قلف ده'
        ],
        'feature_locked_desc' => [
            'en' => 'To request access and unlock this feature, please contact Ahmad Najeem Nik.',
            'da' => 'جهت درخواست این گزینه با احمد نجیم نیک تماس بگیرید',
            'ps' => 'د دې برخې د فعالولو لپاره له احمد نجیم نیک سره اړیکه ونیسئ.'
        ],
        'whatsapp_btn' => [
            'en' => 'WhatsApp Ahmad Najeem Nik',
            'da' => 'واتس‌اپ احمد نجیم نیک',
            'ps' => 'د احمد نجیم نیک واټساپ'
        ],
        // Stock & Inventory Module
        'stock_inventory' => [
            'en' => 'Stock & Inventory',
            'da' => 'موجودی و گدام',
            'ps' => 'موجودي او ګودام'
        ],
        'stock_items_list' => [
            'en' => 'Stock Items & Warehouse Inventory',
            'da' => 'لست اجناس و موجودی گدام',
            'ps' => 'د توکو لست او د ګودام موجودي'
        ],
        'stock_total_summary' => [
            'en' => 'Total: %s items | In-Stock: %s pcs | Total Warehouse Value: %s',
            'da' => 'مجموع: %s قلم جنس | موجودی سالم: %s عدد | مجموع ارزش گدام: %s',
            'ps' => 'ټول: %s قلمه توکي | روغه موجودي: %s دانې | د ګودام ټول ارزښت: %s'
        ],
        'damaged_deduction_stat' => [
            'en' => '| Damaged & Losses Deduction: %s pcs (Deducted Value: %s)',
            'da' => '| کسر ضرر و خسارات: %s عدد (ارزش منفی شده: %s)',
            'ps' => '| د زیان او تاوان کسر: %s دانې (منفي شوی ارزښت: %s)'
        ],
        'btn_add_stock_top' => [
            'en' => 'Add New Item',
            'da' => 'ثبت جنس جدید',
            'ps' => 'نوی جنس ثبتول'
        ],
        'btn_clear_stock_all' => [
            'en' => 'Clear Warehouse (Delete All)',
            'da' => 'پاکسازی کامل گدام (حذف همه)',
            'ps' => 'د ګودام بشپړ پاکول (ټول ړنګول)'
        ],
        'shelf_view_btn' => [
            'en' => 'Shelf / Cupboard View',
            'da' => 'نمای قفسه ها (الماری)',
            'ps' => 'د المارۍ / قفسو بڼه'
        ],
        'search_item_label' => [
            'en' => 'Search Item / Specs:',
            'da' => 'جستجوی جنس / مشخصات:',
            'ps' => 'د جنس / ځانګړنو پلټنه:'
        ],
        'search_item_placeholder' => [
            'en' => 'Search by product name, SKU, or category...',
            'da' => 'نام کالا، کد محصول یا دسته‌بندی...',
            'ps' => 'د توکي نوم، کوډ یا ډلبندي...'
        ],
        'all_categories' => [
            'en' => 'All Categories',
            'da' => 'همه دسته ها',
            'ps' => 'ټولې ډلبندۍ'
        ],
        'filter_stock_type' => [
            'en' => 'Stock Status & Capital Type:',
            'da' => 'وضعیت موجودی و نوعیت سرمایه:',
            'ps' => 'د موجودۍ حالت او د پانګې ډول:'
        ],
        'filter_all_stock' => [
            'en' => 'All Warehouse Stock',
            'da' => 'همه اجناس گدام',
            'ps' => 'د ګودام ټول توکي'
        ],
        'filter_shop_only' => [
            'en' => 'Shop Stock Only',
            'da' => 'فقط اجناس عادی دکان',
            'ps' => 'یوازې د هټۍ عادي توکي'
        ],
        'filter_mudaraba_only' => [
            'en' => 'Mudaraba (Foreign) Stock Only',
            'da' => 'فقط اجناس حساب مضاربت (خارجی)',
            'ps' => 'یوازې د مضاربت (بهرني) توکي'
        ],
        'filter_low_only' => [
            'en' => 'Low Stock (Less than 3)',
            'da' => 'اجناس رو به اتمام (کمتر از ۳)',
            'ps' => 'کم پاتې توکي (له ۳ کم)'
        ],
        'filter_damaged_only' => [
            'en' => 'Damaged / Defective Items',
            'da' => 'اجناس خسارت‌دیده و نقص‌دار',
            'ps' => 'زیانمن او عیب لرونکي توکي'
        ],
        'select_all_page' => [
            'en' => 'Select All on Page',
            'da' => 'انتخاب تمام صفحه',
            'ps' => 'ټوله پاڼه ټاکل'
        ],
        'deselect_all' => [
            'en' => 'Deselect All',
            'da' => 'لغو انتخاب‌ها',
            'ps' => 'ټاکنه لغوه کول'
        ],
        'delete_selected' => [
            'en' => 'Delete Selected',
            'da' => 'حذف موارد انتخاب شده',
            'ps' => 'ټاکل شوي ړنګول'
        ],
        'no_items_found' => [
            'en' => 'No items found matching the specified criteria.',
            'da' => 'هیچ جنسی با مشخصات وارد شده یافت نشد.',
            'ps' => 'د ورکړل شویو ځانګړنو سره کوم جنس ونه موندل شو.'
        ],
        'total_value' => [
            'en' => 'Total Value',
            'da' => 'ارزش کل',
            'ps' => 'ټول ارزښت'
        ],
        'sale_price_and_profit' => [
            'en' => 'Sale Price & Profit',
            'da' => 'نرخ فروش و مفاد',
            'ps' => 'د پلور بیه او ګټه'
        ],
        // Add Stock Form & Calculations
        'register_new_stock_title' => [
            'en' => 'Register New Item in Warehouse',
            'da' => 'ثبت جنس جدید در گدام',
            'ps' => 'په ګودام کې د نوي جنس ثبتول'
        ],
        'product_name_label' => [
            'en' => 'Product Name / Model:',
            'da' => 'نام و مدل جنس:',
            'ps' => 'د جنس نوم او ماډل:'
        ],
        'category_label' => [
            'en' => 'Category:',
            'da' => 'دسته بندی:',
            'ps' => 'ډلبندي:'
        ],
        'warehouse_loc_label' => [
            'en' => 'Warehouse / Shelf Location:',
            'da' => 'موقعیت در گدام یا دکان:',
            'ps' => 'په ګودام یا هټۍ کې ځای:'
        ],
        'specs_label' => [
            'en' => 'Specifications (Model, Size, Color, Grade, Packaging, etc.):',
            'da' => 'مشخصات جنس (مدل، سایز، رنگ، کیفیت، بسته‌بندی و...):',
            'ps' => 'د جنس ځانګړنې (ماډل، اندازه، رنګ، کیفیت، بسته بندي او نور):'
        ],
        'quantity_label' => [
            'en' => 'Quantity (Pieces):',
            'da' => 'تعداد موجودی (عدد):',
            'ps' => 'د موجودۍ شمېر (دانې):'
        ],
        'purchase_price_label' => [
            'en' => 'Purchase Price Per Unit (%s):',
            'da' => 'نرخ خریداری فی دانه (%s):',
            'ps' => 'د هر یوه د پیرودلو بیه (%s):'
        ],
        'sale_price_label' => [
            'en' => 'Suggested Sale Price Per Unit (%s):',
            'da' => 'نرخ پیشنهادی فروش فی دانه (%s):',
            'ps' => 'د هر یوه د پلور وړاندیز شوې بیه (%s):'
        ],
        'expenses_label' => [
            'en' => 'Additional Expenses Per Unit (Shipping, Customs, Parts):',
            'da' => 'مصارف اضافی فی دانه (کرایه، گمرک، پرزه):',
            'ps' => 'د هر یوه اضافي لګښتونه (کرایه، ګمرک، پرزې):'
        ],
        'live_cost_calc_title' => [
            'en' => 'Live Preview of Unit Cost & Estimated Profit:',
            'da' => 'پیش‌نمایش و محاسبه زنده نرخ تمام‌شد و مفاد تخمینی:',
            'ps' => 'د تمام شد بیې او تخمیني ګټې ژوندی حساب:'
        ],
        'waiting_for_price' => [
            'en' => 'Awaiting Price Input',
            'da' => 'در انتظار ورود نرخ',
            'ps' => 'د بیې داخلولو ته په تمه'
        ],
        'unit_cost_label' => [
            'en' => 'Total Cost Per Unit:',
            'da' => 'نرخ تمام‌شد فی دانه:',
            'ps' => 'د هر یوه تمام شد بیه:'
        ],
        'unit_cost_formula' => [
            'en' => '(Purchase + Extra Expenses)',
            'da' => '(خرید + مصارف اضافی)',
            'ps' => '(پیرودل + اضافي لګښتونه)'
        ],
        'est_profit_label' => [
            'en' => 'Estimated Profit Per Unit:',
            'da' => 'فایده تخمینی فی دانه:',
            'ps' => 'د هر یوه تخمیني ګټه:'
        ],
        'est_profit_formula' => [
            'en' => '(Sale minus Total Cost)',
            'da' => '(فروش منهای تمام‌شد)',
            'ps' => '(پلور منفي تمام شد)'
        ],
        'total_capital_label' => [
            'en' => 'Total Stock Capital in Warehouse:',
            'da' => 'مجموع سرمایه خرید در گدام:',
            'ps' => 'په ګودام کې ټوله پانګه:'
        ],
        'total_capital_formula' => [
            'en' => '(Total Cost × Quantity)',
            'da' => '(تمام‌شد × تعداد)',
            'ps' => '(تمام شد × شمېر)'
        ],
        'total_batch_profit' => [
            'en' => 'Total Expected Batch Profit:',
            'da' => 'مجموع فایده کل این بار:',
            'ps' => 'د دې ټول بار ټوله ګټه:'
        ],
        'total_batch_profit_formula' => [
            'en' => '(Unit Profit × Quantity)',
            'da' => '(فایده فی دانه × تعداد)',
            'ps' => '(د هر یوه ګټه × شمېر)'
        ],
        'barcode_label' => [
            'en' => 'Barcode / Serial / SKU:',
            'da' => 'بارکد یا سریال / کد کالا:',
            'ps' => 'بارکوډ یا سریال / کوډ:'
        ],
        'country_origin_label' => [
            'en' => 'Country of Origin (Dubai, China, etc.):',
            'da' => 'کشور سازنده / مبدا (دوبی، چین، ایران...):',
            'ps' => 'جوړونکی / مبدا هېواد:'
        ],
        'supplier_label' => [
            'en' => 'Company / Supplier Name:',
            'da' => 'نام شرکت / تامین کننده:',
            'ps' => 'د شرکت / برابرونکي نوم:'
        ],
        'mudaraba_question' => [
            'en' => 'Was this item purchased with Mudaraba partner capital?',
            'da' => 'آیا این جنس از پول حساب مضاربت با شخص خاصی خریداری شده است؟',
            'ps' => 'ایا دا جنس د مضاربت له پانګې څخه اخیستل شوی دی؟'
        ],
        'mudaraba_default_opt' => [
            'en' => '-- No, purchased from regular shop capital --',
            'da' => '-- خیر، از سرمایه عمومی دکان خریداری شده --',
            'ps' => '-- نه، د هټۍ له عمومي پانګې اخیستل شوی --'
        ],
        'save_item_btn' => [
            'en' => 'Save Item to Warehouse',
            'da' => 'ثبت و ذخیره جنس در گدام',
            'ps' => 'په ګودام کې د جنس ثبت او خوندي کول'
        ],
        'edit_stock_title' => [
            'en' => 'Edit Stock Item',
            'da' => 'ویرایش اطلاعات جنس در گدام',
            'ps' => 'په ګودام کې د جنس سمول'
        ],

        // Sales & POS Module
        'new_multiproduct_sale' => [
            'en' => 'Store Multi-Item Invoice',
            'da' => 'صدور بل چند جنسی فروشگاه',
            'ps' => 'د پلورنځي څو جنسیز بل صادرول'
        ],
        'invoice_badge' => [
            'en' => 'Invoice #%s',
            'da' => 'بل: %s',
            'ps' => 'بل: %s'
        ],
        'buyer_name_label' => [
            'en' => 'Customer Name:',
            'da' => 'نام و تخلص خریدار:',
            'ps' => 'د پیرودونکي نوم:'
        ],
        'buyer_phone_label' => [
            'en' => 'Customer Phone:',
            'da' => 'شماره تماس مشتری:',
            'ps' => 'د پیرودونکي د اړیکې شمېره:'
        ],
        'fast_search_label' => [
            'en' => 'Fast Item Search to Add to Invoice:',
            'da' => 'سرچ سریع جنس جهت اضافه به بل:',
            'ps' => 'بل ته د ورزیاتولو لپاره د توکو چټکه پلټنه:'
        ],
        'fast_search_sub' => [
            'en' => 'Type product name, model, barcode, or category',
            'da' => 'نام، مدل، بارکد یا کتگوری جنس را بنویسید',
            'ps' => 'د جنس نوم، ماډل، بارکوډ یا ډلبندي ولیکئ'
        ],
        'pos_search_placeholder' => [
            'en' => 'Quick search... (Product name, SKU, barcode, or category)',
            'da' => 'جستجوی سریع کالا... (نام کالا، بارکد، کد یا دسته‌بندی)',
            'ps' => 'چټکه پلټنه... (د جنس نوم، بارکوډ، کوډ یا ډلبندي)'
        ],
        'pos_item_name' => [
            'en' => 'Item Name & Specs',
            'da' => 'نام جنس و مشخصات',
            'ps' => 'د توکي نوم او ځانګړنې'
        ],
        'pos_in_stock' => [
            'en' => 'In Stock',
            'da' => 'موجودی',
            'ps' => 'موجودي'
        ],
        'pos_unit_price' => [
            'en' => 'Unit Price (%s)',
            'da' => 'نرخ فی واحد (%s)',
            'ps' => 'د هر یوه بیه (%s)'
        ],
        'pos_total_price' => [
            'en' => 'Total Amount',
            'da' => 'قیمت مجموع',
            'ps' => 'ټوله بیه'
        ],
        'empty_pos_notice' => [
            'en' => 'No items added to invoice yet. Search above to add items easily.',
            'da' => 'هنوز جنسی به بل اضافه نشده است. با نوشتن نام جنس در فیلد سرچ بالا آن را به راحتی اضافه نمایید.',
            'ps' => 'لا تر اوسه بل ته جنس نه دی ورزیات شوی. د پورته پلټنې له لارې توکي اضافه کړئ.'
        ],
        'invoice_notes_label' => [
            'en' => 'Additional Invoice Notes & Terms:',
            'da' => 'شرح و توضیحات اضافی بل:',
            'ps' => 'د بل اضافي توضیحات او یادښتونه:'
        ],
        'checkout_card_title' => [
            'en' => 'Financial Settlement & Checkout',
            'da' => 'محاسبات مالی و تسویه',
            'ps' => 'مالي حساب او تادیه'
        ],
        'total_invoice_items' => [
            'en' => 'Total Invoice Items:',
            'da' => 'تعداد کل اقلام بل:',
            'ps' => 'د بل د توکو ټول شمېر:'
        ],
        'invoice_grand_total' => [
            'en' => 'Invoice Grand Total:',
            'da' => 'مجموع کل بل:',
            'ps' => 'د بل ټولټال:'
        ],
        'payment_type_label' => [
            'en' => 'Payment Method:',
            'da' => 'نوع پرداخت:',
            'ps' => 'د تادیې ډول:'
        ],
        'pay_cash' => [
            'en' => 'Cash (Full Settlement)',
            'da' => 'نقد (تسویه کامل نقدی)',
            'ps' => 'نغد (بشپړه نغدي تادیه)'
        ],
        'pay_credit' => [
            'en' => 'Credit / Debt (Customer Ledger)',
            'da' => 'قرض (ثبت در دفتر حسابات)',
            'ps' => 'پور (په حسابونو کې ثبتول)'
        ],
        'pay_installment' => [
            'en' => 'Installment (Down payment + Installments)',
            'da' => 'قسط وار (پیش‌پرداخت + اقساط)',
            'ps' => 'قسط واره (مخکې تادیه + قسطونه)'
        ],
        'paid_cash_amount' => [
            'en' => 'Amount Received in Cash (%s):',
            'da' => 'مبلغ وصول شده نقداً (%s):',
            'ps' => 'نغدې ترلاسه شوې پیسې (%s):'
        ],
        'customer_balance_due' => [
            'en' => 'Customer Balance Due:',
            'da' => 'مانده بدهکاری مشتری:',
            'ps' => 'د پیرودونکي پاتې پور:'
        ],
        'balance_auto_debt_note' => [
            'en' => 'This amount will automatically be recorded in customer debts ledger.',
            'da' => 'این مبلغ به طور خودکار به حساب بدهی های مشتری اضافه می گردد.',
            'ps' => 'دا پیسې به په اوتومات ډول د پیرودونکي د پورونو په حساب کې ثبت شي.'
        ],
        'complete_and_print_btn' => [
            'en' => 'Complete Sale & Print A5 Invoice',
            'da' => 'ثبت نهایی و چاپ بل A5',
            'ps' => 'وروستی ثبت او د A5 بل چاپول'
        ],

        // Invoices Archive
        // Losses & Damages
        'today_recorded_loss' => [
            'en' => 'Loss Recorded Today',
            'da' => 'ضرر ثبت شده امروز',
            'ps' => 'نن ثبت شوی زیان'
        ],
        'monthly_loss' => [
            'en' => 'Total Loss This Month',
            'da' => 'مجموع ضرر در ماه جاری',
            'ps' => 'په روانه میاشت کې ټول زیان'
        ],
        'all_time_loss' => [
            'en' => 'Overall All-Time Losses',
            'da' => 'مجموع کل ضرر و خسارات',
            'ps' => 'د ټولو وختونو ټول تاوان'
        ],
        'add_loss_title' => [
            'en' => 'Record New Loss / Damage',
            'da' => 'ثبت ضرر و خسارت جدید',
            'ps' => 'د نوي تاوان او زیان ثبتول'
        ],
        'loss_reason' => [
            'en' => 'Loss Reason / Cause:',
            'da' => 'نوعیت و علت خسارت:',
            'ps' => 'د زیان او تاوان ډول او لامل:'
        ],
        'select_stock_for_loss' => [
            'en' => 'Select Item from Warehouse to Deduct:',
            'da' => 'انتخاب جنس از گدام جهت کسر موجودی:',
            'ps' => 'له ګودام څخه د کسر لپاره د توکي ټاکل:'
        ],
        'no_specific_item' => [
            'en' => '-- General shop loss (no specific item) --',
            'da' => '-- بدون جنس مشخص (خسارت عمومی دکان) --',
            'ps' => '-- بې له مشخص جنسه (د هټۍ عمومي تاوان) --'
        ],
        'total_loss_amount' => [
            'en' => 'Total Loss Amount (%s):',
            'da' => 'مبلغ کل ضرر (%s):',
            'ps' => 'د تاوان ټوله بیه (%s):'
        ],
        'lost_quantity' => [
            'en' => 'Damaged Quantity (Deducted from stock):',
            'da' => 'تعداد ضایع شده (کسر از گدام):',
            'ps' => 'ضایع شوی شمېر (له ګودام څخه کسر):'
        ],
        // Reports
        'period_sales' => [
            'en' => 'Total Period Sales',
            'da' => 'مجموع فروشات دوره',
            'ps' => 'په ټاکلې موده کې ټول پلور'
        ],
        'period_gross_profit' => [
            'en' => 'Gross Sales Profit',
            'da' => 'مفاد ناخالص فروشات',
            'ps' => 'د پلور ناخالصه ګټه'
        ],
        'period_expenses' => [
            'en' => 'Operating Expenses',
            'da' => 'مصارف جاری دکان',
            'ps' => 'د هټۍ روان لګښتونه'
        ],
        'period_losses' => [
            'en' => 'Goods Damages & Losses',
            'da' => 'ضرر و خسارات اجناس',
            'ps' => 'د توکو زیان او تاوان'
        ],
        'period_net_profit' => [
            'en' => 'Final Net Profit',
            'da' => 'مفاد خالص نهایی',
            'ps' => 'وروستۍ خالصه ګټه'
        ],
        'period_net_loss' => [
            'en' => 'Final Net Loss',
            'da' => 'ضرر خالص نهایی دوره',
            'ps' => 'د ټاکلې مودې خالص زیان'
        ],
        'date_from' => [
            'en' => 'From Date:',
            'da' => 'از تاریخ:',
            'ps' => 'له نېټې:'
        ],
        'date_to' => [
            'en' => 'To Date:',
            'da' => 'تا تاریخ:',
            'ps' => 'تر نېټې:'
        ],

        // Debts & Customers
        'customer_name' => [
            'en' => 'Customer Name',
            'da' => 'نام مشتری',
            'ps' => 'د پیرودونکي نوم'
        ],
        'total_debt' => [
            'en' => 'Total Debt',
            'da' => 'مجموع بدهکاری',
            'ps' => 'ټول پور'
        ],
        // Mudaraba
        'partner_name' => [
            'en' => 'Partner Name',
            'da' => 'نام شریک مضاربت',
            'ps' => 'د مضاربت د شریک نوم'
        ],
        'active' => [
            'en' => 'Active',
            'da' => 'فعال',
            'ps' => 'فعال'
        ],
        'settled' => [
            'en' => 'Settled',
            'da' => 'تسویه شده',
            'ps' => 'تسویه شوی'
        ],
        // Screen Lock
        'screen_locked_desc_pin' => [
            'en' => 'The shop system is locked.<br>Enter your PIN code to unlock.',
            'da' => 'سیستم دکان قفل گردیده است.<br>جهت بازگشایی، پین‌کد خود را وارد نمایید.',
            'ps' => 'د هټۍ سیسټم قفل شوی دی.<br>د خلاصولو لپاره خپل پین کوډ دننه کړئ.'
        ],
        'screen_locked_desc_nopin' => [
            'en' => 'The shop system is temporarily locked.<br>Click unlock button to proceed.',
            'da' => 'سیستم دکان به صورت موقت قفل گردیده است.<br>روی دکمه بازگشایی کلیک نمایید.',
            'ps' => 'د هټۍ سیسټم د لنډ وخت لپاره قفل دی.<br>د خلاصولو لپاره تڼۍ کېکاږئ.'
        ],
        'instant_unlock_btn' => [
            'en' => 'Instantly Unlock Shop Screen',
            'da' => 'باز کردن فوری صفحه دکان',
            'ps' => 'د هټۍ د سکرین سمدستي خلاصول'
        ],
        'lock_settings_link' => [
            'en' => 'Set or Change Lock PIN (Shopkeeper Custom PIN)',
            'da' => 'تنظیم یا تغییر پین‌کد قفل (دلخواه دکاندار)',
            'ps' => 'د قفل پین کوډ تنظیم یا بدلول'
        ]
,
        'lock_settings_title' => [
            'en' => 'Screen Lock PIN Settings (Shopkeeper Custom PIN)',
            'da' => 'تنظیم پین‌کد قفل صفحه (دلخواه دکاندار)',
            'ps' => 'د سکرین قفل پین کوډ تنظیم (د هټۍ وال خوښه)'
        ],
        'lock_settings_help_text' => [
            'en' => 'Screen lock can be enabled to protect your database whenever you leave your shop desk. You can customize your security PIN here.',
            'da' => 'سیستم قفل صفحه جهت محافظت از دیتابیس هنگام ترک میز دکان تعبیه شده است. می‌توانید پین‌کد دلخواه خود را تعیین نمایید.',
            'ps' => 'د هټۍ د میز پرېښودلو پر مهال د معلوماتو ساتنې لپاره سکرین قفل کړئ. دلته خپل پین کوډ وټاکئ.'
        ],
        'lock_settings_enable_label' => [
            'en' => 'Enable Screen Lock with PIN Code (Screen Protection)',
            'da' => 'فعال بودن قفل صفحه با پین‌کد (محافظت از صفحه)',
            'ps' => 'د پین کوډ سره د سکرین قفل فعالول (د سکرین ساتنه)'
        ],
        'lock_settings_new_pin' => [
            'en' => 'New Custom PIN Code (e.g. 1234):',
            'da' => 'پین‌کد جدید دلخواه (مثلاً ۱۲۳۴):',
            'ps' => 'نوی د خوښې پین کوډ (د بېلګې په توګه ۱۲۳۴):'
        ],
        'lock_settings_new_pin_placeholder' => [
            'en' => 'Enter your custom PIN code',
            'da' => 'پین‌کد دلخواه خود را وارد کنید',
            'ps' => 'خپل د خوښې پین کوډ دننه کړئ'
        ],
        'lock_settings_repeat_pin' => [
            'en' => 'Repeat New PIN Code:',
            'da' => 'تکرار پین‌کد جدید:',
            'ps' => 'د نوي پین کوډ تکرار:'
        ],
        'lock_settings_repeat_pin_placeholder' => [
            'en' => 'Repeat PIN code again',
            'da' => 'تکرار مجدد پین‌کد',
            'ps' => 'پین کوډ بیا تکرار کړئ'
        ],
        'cancel' => [
            'en' => 'Cancel',
            'da' => 'انصراف',
            'ps' => 'لغوه کول'
        ],
        'save_settings' => [
            'en' => 'Save PIN Settings',
            'da' => 'ذخیره تنظیمات پین',
            'ps' => 'د پین تنظیمات خوندي کول'
        ],
        'msg_invalid_pin' => [
            'en' => 'Entered PIN is incorrect!',
            'da' => 'پین‌کد وارد شده نادرست است!',
            'ps' => 'دننه شوی پین کوډ غلط دی!'
        ],
        'msg_enter_pin' => [
            'en' => 'Please enter your PIN code.',
            'da' => 'لطفاً پین‌کد را وارد نمایید.',
            'ps' => 'مهرباني وکړئ پین کوډ دننه کړئ.'
        ],
        'msg_server_error' => [
            'en' => 'Server connection error. Please enter PIN again.',
            'da' => 'خطا در ارتباط با سرور. پین را مجدداً وارد نمایید.',
            'ps' => 'له سرور سره په اړیکه کې ستونزه. بیا هڅه وکړئ.'
        ],
        'live_profit_specs_title' => [
            'en' => 'Live Profit & Specifications Preview',
            'da' => 'پیش‌نمایش مشخصات و مفاد',
            'ps' => 'د ځانګړتیاوو او ګټې ژوندی لید'
        ],
        'live_profit_locked' => [
            'en' => 'Live Profit Preview is Locked',
            'da' => 'پیش‌نمایش مفاد قفل است',
            'ps' => 'د ګټې لید قفل دی'
        ],
        'estimated_trade_profit' => [
            'en' => 'Estimated Profit for This Transaction:',
            'da' => 'مفاد تخمینی این معامله:',
            'ps' => 'د دې معاملې اټکلي ګټه:'
        ],
        'gross_profit_margin' => [
            'en' => 'Gross Profit Margin:',
            'da' => 'حاشیه سود ناخالص:',
            'ps' => 'د ناخالصې ګټې سلنه:'
        ],
        'live_invoice_profit_label' => [
            'en' => 'Estimated Total Invoice Profit:',
            'da' => 'مفاد تخمینی فروشات بل:',
            'ps' => 'د بل د پلور اټکلي ګټه:'
        ],
        'live_profit_calc_hint' => [
            'en' => 'Live calculation based on purchase cost + item expenses vs selling price',
            'da' => 'محاسبه زنده بر اساس نرخ خرید گدام + مصارف جنسی در برابر قیمت فروش',
            'ps' => 'د پیرود نرخ + مصارفو او د پلور نرخ پر بنسټ ژوندی حساب'
        ],
        'no_items_matched_search' => [
            'en' => 'No products found matching your search.',
            'da' => 'هیچ جنسی مطابق جستجوی شما یافت نشد.',
            'ps' => 'ستاسو له پلټنې سره سم جنس ونه موندل شو.'
        ],
        'no_items_in_pos_yet' => [
            'en' => 'No items added to invoice yet. Start typing product name in the quick search box above.',
            'da' => 'هنوز جنسی به بل اضافه نشده است. با نوشتن نام جنس در فیلد سرچ بالا آن را به راحتی اضافه نمایید.',
            'ps' => 'تر اوسه په بل کې کوم جنس نه دی اضافه شوی. پورته په چټک لټون کې د جنس نوم ولیکئ.'
        ],
        'max_stock_reached_alert' => [
            'en' => 'Maximum available stock for this item has been added to invoice.',
            'da' => 'حداکثر موجودی این جنس در گدام به بل اضافه شده است.',
            'ps' => 'په بل کې د دې جنس اعظمي شته ګدام شمېر اضافه شوی دی.'
        ],
        'insufficient_stock_alert' => [
            'en' => 'Insufficient stock! Current stock: ',
            'da' => 'موجودی ناکافی است! موجودی فعلی: ',
            'ps' => 'ګدام کم دی! اوسنی شتون: '
        ],
        'add_at_least_one_item_alert' => [
            'en' => 'Please add at least one item to the invoice.',
            'da' => 'لطفاً حداقل یک قلم جنس را به بل اضافه کنید.',
            'ps' => 'مهرباني وکړئ لږ تر لږه یو جنس په بل کې ورزیات کړئ.'
        ],
        'custom_unit_price_placeholder' => [
            'en' => 'Custom price...',
            'da' => 'نرخ دلخواه...',
            'ps' => 'خوښې نرخ...'
        ],
        'mudaraba_partner_tag' => [
            'en' => 'Mudaraba: ',
            'da' => 'مضاربت: ',
            'ps' => 'مضاربت: '
        ],
        'stock_available_prefix' => [
            'en' => 'In Stock: ',
            'da' => 'موجودی: ',
            'ps' => 'شتون: '
        ],
        'confirm_bulk_delete_title' => [
            'en' => 'Confirm Bulk Deletion of Selected Items',
            'da' => 'تأیید حذف گروهی اجناس انتخاب شده',
            'ps' => 'د ټاکل شوو جنسونو د یوځای ړنګولو تایید'
        ],
        'confirm_bulk_delete_desc' => [
            'en' => 'Are you sure you want to delete these selected items from the warehouse?',
            'da' => 'آیا از حذف کامل اجناس انتخاب شده از گدام اطمینان قطعی دارید؟',
            'ps' => 'ایا تاسو باوري یاست چې دا ټاکل شوي اجناس له ګودام څخه وباسئ؟'
        ],
        'confirm_bulk_delete_safety_note' => [
            'en' => '(Previous sales invoices and financial reports will remain safely preserved).',
            'da' => '(سوابق بل‌های صادر شده و گزارشات مالی قبلی به طور ایمن حفظ خواهند شد).',
            'ps' => '(د مخکینیو پلورل شوو بلونو او مالي راپورونو ریکارډ به په خوندي توګه پاتې وي).'
        ],
        'yes_delete_selected' => [
            'en' => 'Yes, Delete Selected Items',
            'da' => 'بله، حذف شوند',
            'ps' => 'هو، ړنګ یې کړئ'
        ],
        'cancel_and_return' => [
            'en' => 'Cancel & Return',
            'da' => 'لغو و بازگشت',
            'ps' => 'لغوه کول او شاته تګ'
        ],
        'confirm_delete_all_title' => [
            'en' => 'Clear Warehouse Completely (Delete All Items)',
            'da' => 'پاکسازی کامل گدام (حذف همه اجناس)',
            'ps' => 'د ګودام بشپړ پاکول (د ټولو جنسونو ړنګول)'
        ],
        'confirm_delete_all_warning' => [
            'en' => 'Critical Warning: This operation will completely clear all warehouse stock. This action is irreversible.',
            'da' => 'هشدار بسیار مهم: با انجام این عملیات، تمام اجناس موجود در گدام به طور یکجا و کامل حذف خواهند شد و موجودی گدام صفر خواهد شد. این عملیات غیرقابل بازگشت است.',
            'ps' => 'مهم خبرداری: په دې کار سره به د ګودام ټول توکي په بشپړ ډول پاک شي او ګودام به صفر شي. دا چاره بیرته نه ګرځي.'
        ],
        'confirm_delete_all_prompt' => [
            'en' => 'To confirm, type "DELETE ALL" in the box below:',
            'da' => 'جهت تأیید، عبارت «حذف همه» را در کادر زیر تایپ نمایید:',
            'ps' => 'د تایید لپاره، لاندې بکس کې «DELETE ALL» یا «حذف همه» ولیکئ:'
        ],
        'confirm_delete_all_placeholder' => [
            'en' => 'DELETE ALL',
            'da' => 'حذف همه',
            'ps' => 'DELETE ALL'
        ],
        'btn_confirm_delete_all' => [
            'en' => 'Confirm and Clear Entire Warehouse',
            'da' => 'تأیید و پاکسازی کامل گدام',
            'ps' => 'تایید او د ټول ګودام پاکول'
        ],
        'select_at_least_one_item' => [
            'en' => 'Please select at least one item first.',
            'da' => 'لطفاً ابتدا حداقل یک جنس را انتخاب نمایید.',
            'ps' => 'مهرباني وکړئ لومړی لږ تر لږه یو جنس وټاکئ.'
        ],
        'stock_damaged_row_title' => [
            'en' => 'Damaged / Deducted Portion:',
            'da' => 'بخش کسر شده / ضایعات:',
            'ps' => 'زیانمنه شوې / تاواني شوې برخه:'
        ],
        'stock_damage_cause' => [
            'en' => 'Cause: ',
            'da' => 'علت کسر: ',
            'ps' => 'د زیان لامل: '
        ],
        'stock_view_in_losses' => [
            'en' => 'View in Losses',
            'da' => 'مشاهده در ضررها',
            'ps' => 'په تاوانونو کې کتل'
        ],
        'stock_settle_damage_btn' => [
            'en' => 'Settle Damage Row',
            'da' => 'تسویه ردیف ضایعات',
            'ps' => 'د تاوان برخه پاکول'
        ],
        'stock_out_of_stock' => [
            'en' => 'Out of Stock (0 units)',
            'da' => 'موجودی: ۰ عدد',
            'ps' => 'تمام شوی (۰ دانې)'
        ],
        'stock_low_stock_tag' => [
            'en' => 'Low Stock',
            'da' => 'رو به اتمام',
            'ps' => 'په خلاصېدو'
        ],
        'stock_in_stock_tag' => [
            'en' => 'In Stock',
            'da' => 'موجود',
            'ps' => 'موجود'
        ],
        'stock_undefined_price' => [
            'en' => 'Not Set',
            'da' => 'تعیین‌نشده',
            'ps' => 'نه دی ټاکل شوی'
        ],
        'stock_profit_suffix' => [
            'en' => 'Profit',
            'da' => 'مفاد',
            'ps' => 'ګټه'
        ],
        'total_receivables_stat' => [
            'en' => 'Total Receivables',
            'da' => 'مجموع طلبات دکان',
            'ps' => 'د هټۍ ټول طلبونه'
        ],
        'debt_paid_amount' => [
            'en' => 'Paid Amount',
            'da' => 'پرداخت شده',
            'ps' => 'تادیه شوې برخه'
        ],
        'debt_remaining_amount' => [
            'en' => 'Remaining Balance',
            'da' => 'باقی‌مانده طلب',
            'ps' => 'پاتې پور'
        ],
        'report_gross_sales' => [
            'en' => 'Gross Sales Revenue',
            'da' => 'مجموع فروشات ناخالص',
            'ps' => 'د پلور ټول عاید'
        ],
        'report_print_btn' => [
            'en' => 'Print Official Financial Report',
            'da' => 'پرینت گزارش رسمی',
            'ps' => 'د رسمي راپور چاپول'
        ],
        'mudaraba_partner_name' => [
            'en' => 'Investor / Partner Name',
            'da' => 'نام سرمایه‌گذار / شریک',
            'ps' => 'د پانګوال / شریک نوم'
        ],
        'btn_add_loss' => [
            'en' => 'Register New Damage / Loss',
            'da' => 'ثبت خسارت و ضرر جدید',
            'ps' => 'نوی زیان ثبتول'
        ],
        'customer_phone_label' => [
            'en' => 'Phone Number',
            'da' => 'شماره تماس',
            'ps' => 'د تلیفون شمېره'
        ],
        'invoice_filter_payment' => [
            'en' => 'Payment Type Filter',
            'da' => 'نوعیت پرداخت',
            'ps' => 'د پیسو ورکړې ډول'
        ],
        'invoice_customer_col' => [
            'en' => 'Customer / Buyer',
            'da' => 'خریدار / مشتری',
            'ps' => 'پېرودونکی'
        ],
        'invoice_total_col' => [
            'en' => 'Grand Total',
            'da' => 'مجموع بل',
            'ps' => 'د بل مجموعه'
        ],
        'about_title' => [
            'en' => 'About NiK Smart Count - Store Management',
            'da' => 'درباره حسابی هوشمند نیک - اداره فروشگاه',
            'ps' => 'د نیک ځیرک حساب - د پلورنځي مدیریت په اړه'
        ],
        'nav_categories' => [
            'en' => 'Categories',
            'da' => 'دسته‌بندی‌های دکان',
            'ps' => 'د هټۍ کټګورۍ'
        ],
        'nav_warehouse' => [
            'en' => 'Warehouse View',
            'da' => 'نمای گدام و موقعیت اجناس',
            'ps' => 'د ګودام لید او موقعیت'
        ],
        'nav_capital' => [
            'en' => 'Capital Movement',
            'da' => 'گردش و حساب سرمایه دکان',
            'ps' => 'د پانګې جریان او حساب'
        ],
        'edit_stock_title' => [
            'en' => 'Edit Warehouse Stock Item',
            'da' => 'ویرایش مشخصات جنس در گدام',
            'ps' => 'په ګودام کې د جنس ځانګړتیاوې بدلول'
        ],

        // Peymen Dashboard & Shell
        'hi_greeting' => [
            'en' => 'Hi %s,',
            'da' => 'سلام %s،',
            'ps' => 'سلام %s،'
        ],
        'welcome_to' => [
            'en' => 'Welcome to %s',
            'da' => 'به %s خوش آمدید',
            'ps' => '%s ته ښه راغلاست'
        ],
        'search_placeholder' => [
            'en' => 'Search products or invoices...',
            'da' => 'جستجوی کالا یا بل...',
            'ps' => 'د توکو یا بلونو پلټنه...'
        ],
        'hero_title' => [
            'en' => 'Grow your business faster',
            'da' => 'مدیریت هوشمند و رشد سریع تجارت',
            'ps' => 'خپله سوداګري په چټکۍ وده ورکړئ'
        ],
        'hero_desc' => [
            'en' => 'Track sales, inventory, Mudaraba investments, debts, and net profit in real time with complete financial accuracy.',
            'da' => 'فروشات، موجودی گدام، قراردادهای مضاربت، قرضه‌ها و مفاد خالص خود را به صورت دقیق و زنده مدیریت کنید.',
            'ps' => 'پلور، ګودام، د مضاربت تړونونه، پورونه او خالصه ګټه په دقیق او ژوندي ډول تعقیب کړئ.'
        ],
        'hero_btn_sales' => [
            'en' => 'Start New Sale',
            'da' => 'شروع فروش جدید',
            'ps' => 'نوی پلور پیل کړئ'
        ],
        'hero_btn_reports' => [
            'en' => 'View Reports',
            'da' => 'مشاهده گزارشات',
            'ps' => 'راپورونه وګورئ'
        ],
        'equity_card_label' => [
            'en' => 'Business Equity & Capital',
            'da' => 'سرمایه عمومی و دارایی',
            'ps' => 'عمومي پانګه او شتمني'
        ],
        'equity_net_profit' => [
            'en' => 'Overall Net Profit',
            'da' => 'مجموع مفاد خالص',
            'ps' => 'ټوله خالصه ګټه'
        ],
        'equity_mudaraba' => [
            'en' => 'Mudaraba Capital',
            'da' => 'سرمایه مضاربت',
            'ps' => 'د مضاربت پانګه'
        ],
        'recent_sales_title' => [
            'en' => 'Recent Sales',
            'da' => 'فروشات اخیر',
            'ps' => 'وروستي پلورونه'
        ],
        'no_sales_yet' => [
            'en' => 'No sales recorded yet.',
            'da' => 'هنوز فروشی ثبت نشده است.',
            'ps' => 'تر اوسه کوم پلور نه دی ثبت شوی.'
        ],
        'mudaraba_and_alerts_title' => [
            'en' => 'Mudaraba & Stock Alerts',
            'da' => 'مضاربت و هشدار موجودی',
            'ps' => 'مضاربت او د ګودام خبرتیاوې'
        ],
        'sales_analytics_title' => [
            'en' => 'Revenue Overview',
            'da' => 'نمای عواید و فروش',
            'ps' => 'د عوایدو او پلور لنډیز'
        ],
        'tab_day' => [
            'en' => 'Day',
            'da' => 'روز',
            'ps' => 'ورځ'
        ],
        'tab_week' => [
            'en' => 'Week',
            'da' => 'هفته',
            'ps' => 'اونۍ'
        ],
        'tab_month' => [
            'en' => 'Month',
            'da' => 'ماه',
            'ps' => 'میاشت'
        ],
        'tab_year' => [
            'en' => 'Year',
            'da' => 'سال',
            'ps' => 'کال'
        ],
        'health_card_subtitle' => [
            'en' => 'Healthy Stock Ratio',
            'da' => 'نسبت سلامت موجودی',
            'ps' => 'د روغو توکو سلنه'
        ],
        'health_card_title' => [
            'en' => 'In Stock',
            'da' => 'موجودی فعال',
            'ps' => 'فعاله موجودي'
        ],
        'quick_pos_cta_title' => [
            'en' => 'Customize Theme, Font & Invoices',
            'da' => 'تنظیم تم، فونت و دیزاین بل',
            'ps' => 'د تم، فونټ او بل ډیزاین'
        ],
        'quick_pos_cta_btn' => [
            'en' => 'Open Settings',
            'da' => 'تنظیمات سیستم',
            'ps' => 'تنظیمات پرانیزئ'
        ],
        'view_all' => [
            'en' => 'View All',
            'da' => 'مشاهده همه',
            'ps' => 'ټول وګورئ'
        ],
        'today_profit_pill' => [
            'en' => "Today's Net",
            'da' => 'خالص امروز',
            'ps' => 'د نن خالص'
        ],
        'expenses_summary_pill' => [
            'en' => 'Today Expenses',
            'da' => 'مصارف امروز',
            'ps' => 'د نن لګښتونه'
        ],
        'losses_summary_pill' => [
            'en' => 'Today Losses',
            'da' => 'خسارات امروز',
            'ps' => 'د نن زیانونه'
        ],

        // Settings & Customization Page (Feature Locks are managed exclusively in Office 3)
        'settings_page_title' => [
            'en' => 'Settings, Appearance & Design Studio',
            'da' => 'تنظیمات فونت، تم، کرنسی و دیزاین بل و راپور',
            'ps' => 'د فونټ، تم، اسعارو او بل/راپور ډیزاین تنظیمات'
        ],
        'shop_name_label' => [
            'en' => 'Business / Store Name',
            'da' => 'نام تجارت / فروشگاه',
            'ps' => 'د سوداګرۍ / هټۍ نوم'
        ],
        'shop_slogan_label' => [
            'en' => 'Business Tagline / Slogan',
            'da' => 'شعار و معرفی کوتاه تجارت',
            'ps' => 'د سوداګرۍ لنډه پېژندنه'
        ],
        'shop_phone_label' => [
            'en' => 'Primary Phone Number',
            'da' => 'شماره تماس اصلی',
            'ps' => 'د اړیکې اصلي شمېره'
        ],
        'shop_address1_label' => [
            'en' => 'Primary Business Address',
            'da' => 'آدرس مرکزی',
            'ps' => 'اصلي پته'
        ],
        'shop_address2_label' => [
            'en' => 'Secondary Branch / Warehouse Address',
            'da' => 'آدرس شعبه دوم / گدام',
            'ps' => 'دویمه څانګه / ګودام پته'
        ],
        'invoice_footer_label' => [
            'en' => 'Invoice Footer Note',
            'da' => 'متن پاورقی بل فروش',
            'ps' => 'د پلور بل لاندنی یادښت'
        ],
        'save_shop_settings_btn' => [
            'en' => 'Save Business Settings',
            'da' => 'ذخیره تنظیمات فروشگاه',
            'ps' => 'د هټۍ تنظیمات خوندي کړئ'
        ],
        'confirm_action_msg' => [
            'en' => 'Are you sure you want to proceed with this action?',
            'da' => 'آیا از انجام این عملیات اطمینان دارید؟',
            'ps' => 'ایا تاسو د دې عمل د ترسره کولو ډاډه یاست؟'
        ],
        'no_specs' => [
            'en' => 'No specifications',
            'da' => 'بدون مشخصات',
            'ps' => 'بې له ځانګړنو'
        ],
        'invoice_items_label' => [
            'en' => 'Invoice Items',
            'da' => 'اقلام بل',
            'ps' => 'د بل توکي'
        ],
        'report_start_date' => [
            'en' => 'Start Date:',
            'da' => 'از تاریخ:',
            'ps' => 'له نېټې:'
        ],
        'report_end_date' => [
            'en' => 'End Date:',
            'da' => 'تا تاریخ:',
            'ps' => 'تر نېټې:'
        ],
        'print_btn' => [
            'en' => 'Print',
            'da' => 'چاپ',
            'ps' => 'چاپول'
        ],
        'close' => [
            'en' => 'Close',
            'da' => 'بستن',
            'ps' => 'بندول'
        ],
        'invoice_number_col' => [
            'en' => 'Invoice No.',
            'da' => 'شماره بل',
            'ps' => 'د بل شمېره'
        ],
        'invoice_date_col' => [
            'en' => 'Invoice Date',
            'da' => 'تاریخ بل',
            'ps' => 'د بل نېټه'
        ]
    ];

    return $dict;
}

/**
 * Translation helper function
 *
 * @param string $key
 * @param string $fallback
 * @return string
 */
function __($key, $fallback = '') {
    $lang = get_current_lang();
    $dict = get_translation_dictionary();

    if (isset($dict[$key][$lang])) {
        return $dict[$key][$lang];
    }
    // Fallback to English
    if (isset($dict[$key]['en'])) {
        return $dict[$key]['en'];
    }
    // Fallback to Dari
    if (isset($dict[$key]['da'])) {
        return $dict[$key]['da'];
    }
    return !empty($fallback) ? $fallback : $key;
}

/**
 * Inline trilingual helper: returns exact string for active language (en / da / ps).
 */
function _t($en, $da = '', $ps = '') {
    $lang = get_current_lang();
    if ($lang === 'ps') {
        return $ps !== '' ? $ps : ($da !== '' ? $da : $en);
    }
    if ($lang === 'da') {
        return $da !== '' ? $da : $en;
    }
    return $en;
}

/**
 * Currency symbol helper
 */
function __currency() {
    return get_currency_label();
}

/**
 * Universal Display & Localization Helper Functions
 */

function get_shop_title() {
    $lang = get_current_lang();
    $raw = function_exists("get_setting") ? get_setting("shop_name", DEFAULT_SHOP_NAME) : DEFAULT_SHOP_NAME;
    // Strip any legacy mobile-shop or legacy personal words if present
    $cleaned = trim(preg_replace('/\s*(موبایل|مبایل|Mobile)\s*/iu', ' ', (string)$raw));
    if (
        empty($cleaned) ||
        strpos($cleaned, "ضیا") !== false ||
        stripos($cleaned, "Zia") !== false ||
        stripos($cleaned, "NSC") !== false ||
        stripos($cleaned, "NSC") !== false ||
        strpos($cleaned, "حسابی هوشمند نیک") !== false ||
        stripos($cleaned, "NiK Smart Count") !== false
    ) {
        if ($lang === "en") return "NiK Smart Count - Store Management";
        if ($lang === "ps") return "د نیک ځیرک حساب - د پلورنځي مدیریت";
        return "حسابی هوشمند نیک - اداره فروشگاه";
    }
    return $cleaned;
}

function display_user_fullname($name) {
    $lang = get_current_lang();
    if (empty($name) || strpos($name, "مدیر دکان") !== false || strpos($name, "مدیر سیستم") !== false || strpos($name, "Shop Manager") !== false || strpos($name, "Business Manager") !== false) {
        if ($lang === "en") return "Store Manager (Admin)";
        if ($lang === "ps") return "د پلورنځي مدیر (اډمین)";
        return "مدیر سیستم";
    }
    if (strpos($name, "سوپر ادمین") !== false || strpos($name, "مدیر کل") !== false || strpos($name, "Super Admin") !== false || strpos($name, "Office 3") !== false) {
        if ($lang === "en") return "Ahmad Najeem Nik (Office 3 Admin)";
        if ($lang === "ps") return "احمد نجیم نیک (د دفتر سه مدیر)";
        return "احمد نجیم نیک (مدیر دفتر سه)";
    }
    if ($lang === "en" && preg_match('/[\x{0600}-\x{06FF}]/u', (string)$name)) {
        return display_seeded_text($name);
    }
    return $name;
}

function display_payment_type($type) {
    $lang = get_current_lang();
    $t = trim((string)$type);
    if ($t === "نقد" || strtolower($t) === "cash") {
        if ($lang === "en") return "Cash";
        if ($lang === "ps") return "نغد";
        return "نقد";
    }
    if ($t === "قرض" || strtolower($t) === "credit" || strtolower($t) === "debt") {
        if ($lang === "en") return "Credit / Loan";
        if ($lang === "ps") return "پور";
        return "قرضه";
    }
    if ($t === "قسط وار" || strtolower($t) === "installment") {
        if ($lang === "en") return "Installment";
        if ($lang === "ps") return "په قسطونو";
        return "قسط‌وار";
    }
    return $t;
}

function display_status($status) {
    $lang = get_current_lang();
    $s = trim((string)$status);
    if ($s === "باز" || strtolower($s) === "open" || strtolower($s) === "pending") {
        if ($lang === "en") return "Pending / Open";
        if ($lang === "ps") return "خلاص (پاتې)";
        return "باز (تسویه ناشده)";
    }
    if ($s === "تسویه" || strtolower($s) === "settled" || strtolower($s) === "cleared") {
        if ($lang === "en") return "Settled";
        if ($lang === "ps") return "تصفیه شوی";
        return "تسویه شده";
    }
    if ($s === "فعال" || strtolower($s) === "active") {
        if ($lang === "en") return "Active";
        if ($lang === "ps") return "فعال";
        return "فعال";
    }
    if ($s === "فسخ" || strtolower($s) === "cancelled" || strtolower($s) === "terminated") {
        if ($lang === "en") return "Terminated";
        if ($lang === "ps") return "فسخه شوی";
        return "فسخ شده";
    }
    return $s;
}

function display_expense_category($cat) {
    $lang = get_current_lang();
    $c = trim((string)$cat);
    $map = [
        "کرایه دکان" => ["en" => "Store / Office Rent", "da" => "کرایه دکان", "ps" => "د هټۍ / دفتر کرایه"],
        "بل برق" => ["en" => "Electricity Bill", "da" => "بل برق", "ps" => "د برېښنا بل"],
        "برق و انرژی" => ["en" => "Electricity & Power", "da" => "برق و انرژی", "ps" => "برېښنا او انرژي"],
        "نان و چای و غذا" => ["en" => "Meals & Refreshments", "da" => "نان و چای و غذا", "ps" => "خواړه او چای"],
        "غذا و چای" => ["en" => "Food & Tea", "da" => "غذا و چای", "ps" => "خواړه او چای"],
        "اینترنت و مخابرات" => ["en" => "Internet & Telecom", "da" => "انترنت و مخابرات", "ps" => "انټرنیټ او اړیکې"],
        "انترنت و ارتباطات" => ["en" => "Internet & Phone", "da" => "انترنت و ارتباطات", "ps" => "انټرنیټ او اړیکې"],
        "معاش شاگرد و پرسنل" => ["en" => "Staff Salaries & Wages", "da" => "معاش کارمندان و پرسنل", "ps" => "د کارکوونکو معاشونه"],
        "مالیه و شاروالی" => ["en" => "Taxes & Municipal Fees", "da" => "مالیه و شاروالی", "ps" => "مالیه او ښاروالي"],
        "ترانسپورت و کرایه موتر" => ["en" => "Transport & Delivery", "da" => "ترانسپورت و حمل‌ونقل", "ps" => "ټرانسپورټ او لېږد"],
        "وسایل و لوازم مصرفی دکان" => ["en" => "Store Supplies & Consumables", "da" => "وسایل و لوازم مصرفی فروشگاه", "ps" => "د هټۍ مصرفي توکي"],
        "متفرقه" => ["en" => "Miscellaneous", "da" => "متفرقه", "ps" => "متفرقه"],
        "ترمیم و استهلاک" => ["en" => "Repairs & Maintenance", "da" => "ترمیم و استهلاک", "ps" => "ترمیم او ساتنه"],
        "مالیات و جواز" => ["en" => "Taxes & Licensing", "da" => "مالیات و جواز", "ps" => "مالیات او جواز"],
        "خسارت جنس" => ["en" => "Stock Damage", "da" => "خسارت جنس", "ps" => "د جنس تاوان"],
        "خسارت عمومی" => ["en" => "General Damage", "da" => "خسارت عمومی", "ps" => "عمومي تاوان"]
    ];
    if (isset($map[$c][$lang])) return $map[$c][$lang];
    return $c;
}

function display_loss_reason($reason) {
    $lang = get_current_lang();
    $r = trim((string)$reason);
    $map = [
        "آسیب فیزیکی و شکستگی" => ["en" => "Physical Damage & Breakage", "da" => "آسیب فیزیکی و شکستگی", "ps" => "فزیکي زیان او ماتېدنه"],
        "نقص فنی و کارخانه" => ["en" => "Manufacturing / Technical Defect", "da" => "نقص فنی و کارخانه", "ps" => "فني او کارخانه‌يي نیمګړتیا"],
        "آسیب حمل‌ونقل و آب‌خوردگی" => ["en" => "Shipping / Moisture Damage", "da" => "آسیب حمل‌ونقل و آب‌خوردگی", "ps" => "د لېږد او رطوبت زیان"],
        "تاریخ‌گذشته و فاسد" => ["en" => "Expired / Spoiled Goods", "da" => "تاریخ‌گذشته و فاسد", "ps" => "تېر وخت او خراب شوي توکي"],
        "مفقودی و کسری گدام" => ["en" => "Missing / Warehouse Shortage", "da" => "مفقودی و کسری گدام", "ps" => "ورک شوي او د ګودام کمښت"],
        "استهلاک و افت کیفیت" => ["en" => "Wear & Quality Depreciation", "da" => "استهلاک و افت کیفیت", "ps" => "زړښت او د کیفیت ټیټوالی"],
        "افت قیمت شدید جنس" => ["en" => "Market Price Depreciation", "da" => "افت قیمت شدید جنس در بازار", "ps" => "په بازار کې د بیې لوېدل"],
        "سرقت یا مفقودی" => ["en" => "Theft or Lost Inventory", "da" => "سرقت یا مفقودی کالا", "ps" => "غلا یا ورکېدل"],
        "سایر خسارات اجناس" => ["en" => "Other Goods Damages", "da" => "سایر خسارات اجناس", "ps" => "نور زیانونه او تاوانونه"],
        "شکستگی ال سی دی" => ["en" => "Broken / Physical Damage", "da" => "آسیب و شکستگی کالا", "ps" => "د توکي ماتېدل"],
        "خرابی باتری" => ["en" => "Component Defect", "da" => "نقص قطعه کالا", "ps" => "د توکي عیب"],
        "آب خوردگی" => ["en" => "Moisture / Water Damage", "da" => "آسیب رطوبت و آب‌خوردگی", "ps" => "د رطوبت زیان"],
        "سوختگی برد" => ["en" => "Technical Fault", "da" => "نقص فنی کالا", "ps" => "فني نیمګړتیا"],
        "استهلاک و خش" => ["en" => "Wear & Scratches", "da" => "استهلاک و فرسودگی", "ps" => "زړښت او تخریب"],
        "خسارت جنس" => ["en" => "Stock Loss", "da" => "خسارت جنس", "ps" => "د جنس تاوان"],
        "خسارت عمومی" => ["en" => "General Damage", "da" => "خسارت عمومی", "ps" => "عمومي تاوان"]
    ];
    if (isset($map[$r][$lang])) return $map[$r][$lang];
    return $r;
}

function display_country($country) {
    $lang = get_current_lang();
    $c = trim((string)$country);
    $map = [
        "دوبی (امارات)" => ["en" => "Dubai (UAE)", "da" => "دوبی (امارات)", "ps" => "دوبی (امارات)"],
        "امارات متحده عربی" => ["en" => "UAE", "da" => "امارات متحده عربی", "ps" => "متحده عربي امارات"],
        "چین" => ["en" => "China", "da" => "چین", "ps" => "چین"],
        "ایران" => ["en" => "Iran", "da" => "ایران", "ps" => "ایران"],
        "ترکیه" => ["en" => "Turkey", "da" => "ترکیه", "ps" => "ترکیه"],
        "ویتنام" => ["en" => "Vietnam", "da" => "ویتنام", "ps" => "ویتنام"],
        "پاکستان" => ["en" => "Pakistan", "da" => "پاکستان", "ps" => "پاکستان"],
        "جاپان" => ["en" => "Japan", "da" => "جاپان", "ps" => "جاپان"],
        "آلمان" => ["en" => "Germany", "da" => "آلمان", "ps" => "جرمني"],
        "هند" => ["en" => "India", "da" => "هند", "ps" => "هند"],
        "افغانستان" => ["en" => "Afghanistan", "da" => "افغانستان", "ps" => "افغانستان"],
        "سایر" => ["en" => "Other Countries", "da" => "سایر کشورها", "ps" => "نور هېوادونه"],
        "خارجی" => ["en" => "Imported", "da" => "خارجی", "ps" => "بهرني"],
        "واردات خارجی" => ["en" => "Foreign Import", "da" => "واردات خارجی", "ps" => "بهرنی واردات"]
    ];
    if (isset($map[$c][$lang])) return $map[$c][$lang];
    return $c;
}

function display_stock_location($loc) {
    $lang = get_current_lang();
    $l = trim((string)$loc);
    $map = [
        "الماری ۱" => ["en" => "Cabinet 1", "da" => "الماری ۱", "ps" => "المارۍ ۱"],
        "الماری ۲" => ["en" => "Cabinet 2", "da" => "الماری ۲", "ps" => "المارۍ ۲"],
        "الماری ویترین ۱" => ["en" => "Showcase Cabinet 1", "da" => "الماری ویترین ۱", "ps" => "د ویترین المارۍ ۱"],
        "الماری انبار و گدام مرکزی" => ["en" => "Main Warehouse Storage", "da" => "الماری انبار و گدام مرکزی", "ps" => "د مرکزي ګودام المارۍ"],
        "قفسه لوازم جانبی" => ["en" => "Accessories Shelf", "da" => "قفسه لوازم جانبی", "ps" => "د فرعي توکو المارۍ"],
        "ویترین" => ["en" => "Showcase", "da" => "ویترین", "ps" => "ویترین"],
        "ویترین مرکزی" => ["en" => "Central Showcase", "da" => "ویترین مرکزی", "ps" => "مرکزي ویترین"],
        "قفسه ۱" => ["en" => "Shelf 1", "da" => "قفسه ۱", "ps" => "المارۍ ۱"],
        "بخش اصلی - ردیف ۲" => ["en" => "Main Section - Row 2", "da" => "بخش اصلی - ردیف ۲", "ps" => "اصلي برخه - ۲ کتار"],
        "قفسه ۱ - طبقه ۲" => ["en" => "Shelf 1 - Tier 2", "da" => "قفسه ۱ - طبقه ۲", "ps" => "المارۍ ۱ - ۲ طبقه"],
        "قفسه ویژه" => ["en" => "Featured Shelf", "da" => "قفسه ویژه", "ps" => "ځانګړې المارۍ"],
        "انبار مرکزی" => ["en" => "Central Warehouse", "da" => "انبار مرکزی", "ps" => "مرکزي ګودام"],
        "نامشخص" => ["en" => "Unassigned", "da" => "نامشخص", "ps" => "ناڅرګند"],
        "تعیین نشده" => ["en" => "Unassigned", "da" => "تعیین نشده", "ps" => "نه دی ټاکل شوی"]
    ];
    if (isset($map[$l][$lang])) return $map[$l][$lang];
    return $l;
}

function display_seeded_text($text) {
    $lang = get_current_lang();
    $s = trim((string)$text);
    if ($s === '' || $lang === 'da') {
        return $s;
    }
    $map = [
        // Categories & Descriptions
        'کالاهای عمومی' => ['en' => 'General Goods', 'ps' => 'عمومي توکي'],
        'انواع اجناس و کالاهای اصلی فروشگاهی' => ['en' => 'Main commercial store products and general merchandise', 'ps' => 'د هټۍ اصلي سوداګریز توکي او مالونه'],
        'محصولات ویژه' => ['en' => 'Featured Products', 'ps' => 'ځانګړي محصولات'],
        'کالاهای منتخب و پرفروش تجاری با ضمانت اصالت' => ['en' => 'Selected high-demand commercial products with quality guarantee', 'ps' => 'غوره او ډېر پلورل کېدونکي سوداګریز توکي'],
        'لوازم و ملزومات' => ['en' => 'Supplies & Essentials', 'ps' => 'لوازم او اړتیاوې'],
        'انواع لوازم جانبی، اقلام تکمیلی و مصرفی' => ['en' => 'Various accessories, complementary items, and consumables', 'ps' => 'بېلابېل فرعي، بشپړوونکي او مصرفي توکي'],
        'تجهیزات و قطعات' => ['en' => 'Equipment & Parts', 'ps' => 'تجهیزات او پرزې'],
        'تجهیزات فنی، قطعات و ملزومات تخصصی' => ['en' => 'Technical equipment, spare parts, and specialized supplies', 'ps' => 'تخنیکي وسایل، پرزې او ځانګړي توکي'],
        'بسته‌بندی و ملزومات' => ['en' => 'Packaging & Supplies', 'ps' => 'بسته بندي او لوازم'],
        'انواع پوشش، بسته‌بندی و لوازم نگهداری' => ['en' => 'Protective covers, packaging materials, and storage supplies', 'ps' => 'بېلابېل پوښونه، بسته بندي او د ساتنې توکي'],

        // Sample Stock & Partners & Mudaraba
        'محموله تجاری درجه یک' => ['en' => 'Grade-A Trade Shipment', 'ps' => 'لومړۍ درجه سوداګریزه جوپه'],
        'بسته استاندارد صادراتی' => ['en' => 'Standard Export Package', 'ps' => 'معیاري صادراتي بسته'],
        'خرید از پول مضاربت نمونه' => ['en' => 'Purchased via Sample Mudaraba Capital', 'ps' => 'د بېلګې مضاربت له پانګې پېرودل شوی'],
        'تامین مالی مضاربت نمونه' => ['en' => 'Sample Mudaraba Financing', 'ps' => 'د مضاربت بېلګه ییزه پانګه'],
        'کالای استاندارد کد ۷' => ['en' => 'Standard Item Code 7', 'ps' => 'معیاري توکی کوډ ۷'],
        'سری کلاسیک - ۱۲۸ واحد' => ['en' => 'Classic Series - 128 Units Spec', 'ps' => 'کلاسیک سری - ۱۲۸ واحد'],
        'کالای تجاری ممتاز سری A (نمونه)' => ['en' => 'Premium Trade Item Series A (Sample)', 'ps' => 'غوره سوداګریز توکی سری A (بېلګه)'],
        'درجه یک - بسته‌بندی استاندارد' => ['en' => 'Grade A - Standard Packaging', 'ps' => 'لومړۍ درجه - معیاري بسته بندي'],
        'بازرگانی دوبی' => ['en' => 'Dubai Trading Co.', 'ps' => 'د دوبی سوداګري'],
        'کالای عمومی سری B (نمونه)' => ['en' => 'General Item Series B (Sample)', 'ps' => 'عمومي توکی سری B (بېلګه)'],
        'بسته‌بندی استاندارد تجاری' => ['en' => 'Standard Commercial Packaging', 'ps' => 'معیاري سوداګریزه بسته بندي'],
        'شرکت وارداتی' => ['en' => 'Import Trading Partner', 'ps' => 'وارداتي شرکت'],
        'محصول ویژه سری C (نمونه)' => ['en' => 'Featured Product Series C (Sample)', 'ps' => 'ځانګړی محصول سری C (بېلګه)'],
        'کیفیت عالی با ضمانت فروش' => ['en' => 'High Quality with Sales Warranty', 'ps' => 'لوړ کیفیت د پلور له تضمین سره'],
        'سرمایه‌گذار نمونه' => ['en' => 'Sample Investor', 'ps' => 'بېلګه پانګوال'],
        'محموله تجاری وارداتی (۱۰ عدد)' => ['en' => 'Imported Trade Shipment (10 Units)', 'ps' => 'وارداتي سوداګریزه جوپه (۱۰ دانې)'],
        'خرید کالای تجاری مضاربت' => ['en' => 'Mudaraba Commercial Goods Purchase', 'ps' => 'د مضاربت سوداګریزو توکو پېرود'],
        'شریک نمونه ۱' => ['en' => 'Sample Partner 1', 'ps' => 'بېلګه شریک ۱'],
        'شریک اصلی دکان' => ['en' => 'Primary Business Partner', 'ps' => 'د سوداګرۍ اصلي شریک'],
        'شریک تجاری' => ['en' => 'Business Partner', 'ps' => 'سوداګریز شریک'],

        // Default Shop Slogan & Addresses & Invoice Settings
        'مدیریت هوشمند فروش، گدام و حسابداری جامع فروشگاه' => ['en' => 'Smart Sales, Inventory & Store Accounting Management', 'ps' => 'د پلور، ګودام او هراړخیزې محاسبې ځیرک مدیریت'],
        'مرکز فروش عمده و پرچون، مدیریت گدام و حسابداری جامع تجارت' => ['en' => 'Wholesale & Retail Center, Warehouse Inventory & Complete Store Accounting', 'ps' => 'د عمده او پرچون پلور، ګودام مدیریت او هراړخیزې سوداګریزې محاسبې مرکز'],
        'مرکز عرضه و توزیع کالاهای تجاری و عمده‌فروشی' => ['en' => 'Commercial Goods Distribution & Wholesale Center', 'ps' => 'د سوداګریزو توکو د وېش او عمده پلور مرکز'],
        'اجناس فروخته شده بدون بل و فاکتور رسمی مسترد یا تعویض نمی‌گردد.' => ['en' => 'Sold goods cannot be returned or exchanged without an official invoice.', 'ps' => 'پلورل شوي توکي له رسمي بل پرته بېرته نه اخیستل کېږي او نه بدلېږي.'],
        'با تشکر از خریداری شما. اجناس فروخته‌شده مطابق شرایط بل قابل بررسی است.' => ['en' => 'Thank you for your business. Sold items are subject to invoice terms.', 'ps' => 'ستاسو د پېرلو څخه مننه. پلورل شوي توکي د بل د شرایطو مطابق بررسي کېږي.'],
        'بل رسمی فروش کالا و خدمات' => ['en' => 'Official Sales & Services Invoice', 'ps' => 'د توکو او خدمتونو رسمي پلور بل'],
        'با تشکر از خریداری و حسن اعتماد شما به این فروشگاه' => ['en' => 'Thank you for your purchase and trust in our store', 'ps' => 'زموږ له پلورنځي څخه ستاسو د پېرلو او باور څخه مننه'],
        'امضاء یا مهر فروشگاه' => ['en' => 'Store Signature / Stamp', 'ps' => 'د پلورنځي لاسلیک یا مهر'],
        'امضاء یا شست مشتری' => ['en' => 'Customer Signature', 'ps' => 'د پېرودونکي لاسلیک'],
        'افغانی' => ['en' => 'AFN', 'ps' => 'افغانۍ'],
        'مشتری آزاد' => ['en' => 'Walk-in Customer', 'ps' => 'عادي پېرودونکی'],
        'خرید کلان' => ['en' => 'Wholesale Order', 'ps' => 'لوی پېر'],
        'تاجر' => ['en' => 'Merchant', 'ps' => 'سوداګر'],
        'مشتری ویژه' => ['en' => 'VIP Customer', 'ps' => 'ځانګړی پېرودونکی']
    ];
    if (isset($map[$s][$lang])) {
        return $map[$s][$lang];
    }
    return $s;
}

function display_payment_reason($reason) {
    $lang = get_current_lang();
    $r = trim((string)$reason);
    if ($r === '') {
        return _t('Debt Payment Receipt', 'وصولی حساب قرضه', 'د پور حساب تصفیه');
    }
    $map = [
        'وصولی نسیه فروش کالا' => ['en' => 'Credit Sales Collection (Store)', 'da' => 'وصولی نسیه فروش کالا (فروشگاهی)', 'ps' => 'د پور پلور وصول (پلورنځی)'],
        'وصولی نسیه فروش موبایل' => ['en' => 'Credit Sales Collection (Store)', 'da' => 'وصولی نسیه فروش کالا (فروشگاهی)', 'ps' => 'د پور پلور وصول (پلورنځی)'],
        'وصولی نسیه لوازم جانبی' => ['en' => 'Accessories & Supplies Credit Receipt', 'da' => 'وصولی نسیه لوازم و ملزومات', 'ps' => 'د فرعي توکو د پور وصول'],
        'تسویه حساب بل دکان' => ['en' => 'Store Invoice Settlement', 'da' => 'تسویه حساب بل دکان', 'ps' => 'د هټۍ د بل تصفیه'],
        'برگشت قرض نقدی / دستی' => ['en' => 'Cash / Direct Loan Repayment', 'da' => 'برگشت قرض نقدی / دستی', 'ps' => 'د نغدي پور بېرته ورکړه'],
        'بازپرداخت بدهی دکان به عمده‌فروش' => ['en' => 'Supplier Payable Repayment (Capital)', 'da' => 'بازپرداخت بدهی دکان به عمده‌فروش (سرمایه)', 'ps' => 'عمده پلورونکي ته د پور ورکړه (پانګه)'],
        'پیش‌پرداخت نقد اولیه' => ['en' => 'Initial Cash Down Payment', 'da' => 'پیش‌پرداخت نقد اولیه', 'ps' => 'لومړنۍ نغدي مخکینۍ تادیه'],
        'وصولی حساب قرضه' => ['en' => 'Debt Account Collection', 'da' => 'وصولی حساب قرضه', 'ps' => 'د پور حساب وصول'],
        'دریافت / پرداخت قسط قرضه' => ['en' => 'Debt Installment Payment', 'da' => 'دریافت / پرداخت قسط قرضه', 'ps' => 'د پور د قسط تادیه'],
        'پیش‌پرداخت اولیه هنگام ثبت حساب' => ['en' => 'Initial down payment on registration', 'da' => 'پیش‌پرداخت اولیه هنگام ثبت حساب', 'ps' => 'د حساب ثبتولو پر مهال لومړنۍ تادیه']
    ];
    if (isset($map[$r][$lang])) return $map[$r][$lang];
    return $r;
}

function display_qty_unit($qty) {
    $lang = get_current_lang();
    $num = ($lang === "en") ? (string)$qty : to_persian_num($qty);
    if ($lang === "en") return $num . " units";
    if ($lang === "ps") return $num . " دانې";
    return $num . " عدد";
}

function display_item_count($count) {
    $lang = get_current_lang();
    $num = ($lang === "en") ? (string)$count : to_persian_num($count);
    if ($lang === "en") return $num . " items";
    if ($lang === "ps") return $num . " قلمه";
    return $num . " قلم";
}
