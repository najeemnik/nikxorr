<?php
/**
 * NiK Smart Count - Store Management
 * Automated Database & System Installer
 *
 * URL: http://localhost/nikxor/install.php
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$message = '';
$error = '';
$isInstalled = false;

$lockFile = __DIR__ . '/config/installed.lock';
$alreadyInstalled = file_exists($lockFile);
if (!$alreadyInstalled) {
    try {
        $checkStmt = $pdo->query("SELECT COUNT(*) FROM users");
        if ($checkStmt && (int)$checkStmt->fetchColumn() > 0) {
            $alreadyInstalled = true;
            @file_put_contents($lockFile, date('Y-m-d H:i:s'));
        }
    } catch (Exception $e) {}
}

if ($alreadyInstalled && !defined('CLI_INSTALL')) {
    if (!auth_check() || auth_user()['role'] !== 'admin') {
        $dir = function_exists('get_current_dir') ? get_current_dir() : 'ltr';
        die('<div style="font-family: sans-serif; text-align: center; margin-top: 60px; direction: ' . $dir . '; max-width: 500px; margin-left: auto; margin-right: auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 8px; background: #ffffff;">' .
            '<h2 style="color: #0f172a; margin-bottom: 10px;">' . _t('System Already Installed', 'سیستم قبلاً با موفقیت نصب و فعال شده است', 'سیسټم مخکې نصب او فعال شوی دی') . '</h2>' .
            '<p style="color: #64748b; font-size: 14px; line-height: 1.6;">' . _t('For business data protection, the installer page is locked.', 'جهت حفظ امنیت و جلوگیری از دستکاری معلومات، صفحه نصب قفل گردیده است.', 'د معلوماتو د خوندیتوب لپاره د نصب پاڼه بنده ده.') . '</p>' .
            '<p style="margin-top: 20px;"><a href="index.php" style="background: #2563eb; color: #ffffff; padding: 8px 18px; border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: bold;">' . _t('Open Dashboard', 'ورود به پیشخوان', 'ډشبورډ ته ننوتل') . '</a></p>' .
            '</div>');
    }
}

$isPost = (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') || isset($_GET['auto']) || defined('CLI_INSTALL');

if ($isPost) {
    try {
        $dbDriver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $isSqlite = ($dbDriver === 'sqlite');

        $pkDef = $isSqlite ? "INTEGER PRIMARY KEY AUTOINCREMENT" : "INT AUTO_INCREMENT PRIMARY KEY";
        $tableOptions = $isSqlite ? "" : " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        // 1. Users Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id {$pkDef},
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            fullname VARCHAR(100) NOT NULL,
            role VARCHAR(20) DEFAULT 'staff',
            status VARCHAR(20) DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 2. Categories Table with INDEX on name column for faster searching
        $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
            id {$pkDef},
            name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            is_sample TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");
        
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_category_name ON categories (name)");

        // 3. Partners Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS partners (
            id {$pkDef},
            name VARCHAR(100) NOT NULL,
            phone VARCHAR(30),
            share_percentage DECIMAL(5,2) DEFAULT 0.00,
            investment_amount DECIMAL(15,2) DEFAULT 0.00,
            join_date DATE,
            status VARCHAR(20) DEFAULT 'active',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 4. Stock / گدام Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS stock (
            id {$pkDef},
            name VARCHAR(150) NOT NULL,
            category_id INT NULL,
            specifications TEXT,
            quantity INT NOT NULL DEFAULT 0,
            purchase_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            expenses DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            country_of_origin VARCHAR(100) DEFAULT 'چین',
            supplier_name VARCHAR(100) DEFAULT 'شرکت وارداتی',
            warehouse_location VARCHAR(100) DEFAULT 'الماری ۱',
            capital_amount DECIMAL(15,2) DEFAULT 0.00,
            partner_id INT NULL,
            purchase_date DATE,
            is_sample TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_stock_name ON stock (name)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_stock_cat ON stock (category_id)");

        // 5. Customers Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
            id {$pkDef},
            name VARCHAR(100) NOT NULL,
            phone VARCHAR(30),
            address TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 6. Sales Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS sales (
            id {$pkDef},
            invoice_no VARCHAR(50) NOT NULL UNIQUE,
            customer_name VARCHAR(100) NOT NULL,
            customer_phone VARCHAR(30),
            total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            paid_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            remaining_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            profit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            payment_type VARCHAR(30) NOT NULL DEFAULT 'نقد',
            notes TEXT,
            created_by INT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_invoice_no ON sales (invoice_no)");

        // 7. Sale Items Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS sale_items (
            id {$pkDef},
            sale_id INT NOT NULL,
            stock_id INT NULL,
            product_name VARCHAR(150) NOT NULL,
            specifications TEXT,
            quantity INT NOT NULL DEFAULT 1,
            unit_purchase_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            unit_expense DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            unit_sale_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            total_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            profit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 8. Debts / قرضه ها Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS debts (
            id {$pkDef},
            sale_id INT NULL,
            customer_name VARCHAR(100) NOT NULL,
            customer_phone VARCHAR(30),
            total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            paid_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            remaining_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            due_date DATE,
            status VARCHAR(30) DEFAULT 'باز',
            debt_type VARCHAR(30) DEFAULT 'receivable',
            person_type VARCHAR(30) DEFAULT 'customer',
            is_hasana TINYINT(1) DEFAULT 0,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 9. Installments / اقساط Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS installments (
            id {$pkDef},
            debt_id INT NOT NULL,
            amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            payment_date DATE,
            notes TEXT,
            created_by INT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 10. Partnership Transactions Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS partnership_transactions (
            id {$pkDef},
            partner_id INT NOT NULL,
            transaction_type VARCHAR(30) NOT NULL,
            amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            transaction_date DATE,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 11. Capital / سرمایه Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS capital (
            id {$pkDef},
            amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            transaction_type VARCHAR(50) NOT NULL DEFAULT 'سرمایه',
            source_description VARCHAR(255),
            transaction_date DATE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 12. Expenses and Losses Table (مصارف و ضرر)
        $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (
            id {$pkDef},
            expense_type VARCHAR(20) NOT NULL DEFAULT 'مصارف',
            category VARCHAR(100) NOT NULL,
            amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            expense_date DATE,
            description TEXT,
            created_by INT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 13. Settings Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 14. Activity Logs Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
            id {$pkDef},
            user_id INT NULL,
            action VARCHAR(100) NOT NULL,
            details TEXT,
            ip_address VARCHAR(50),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // 15. Custom Features Table for Service Lock Control (all unlocked by default)
        $pdo->exec("CREATE TABLE IF NOT EXISTS custom_features (
            id {$pkDef},
            feature_key VARCHAR(100) NOT NULL UNIQUE,
            title_fa VARCHAR(150),
            title_en VARCHAR(150),
            description_fa TEXT,
            description_en TEXT,
            formula_expression TEXT,
            is_locked TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ){$tableOptions}");

        // Seed 0: Default Custom Features (All Unlocked By Default = 0)
        $defaultFeaturesList = [
            ['low_stock_alert', 'هشدار کمبود موجودی', 'Low Stock Alert Notification', 'نمایش بنر و هشدارهای خودکار کسری کالا در سربرگ صفحات', 'Automated top alerts and banners for items with critical low quantity', 0],
            ['view_low_stock', 'مشاهده تمام اجناس کمبود', 'View All Low Stock Items', 'دسترسی به جدول تحلیلی و گزارش فیلتر شده کالاهای رو به اتمام', 'Detailed list and smart analytics of products nearing zero quantity', 0],
            ['preview_profit_specs', 'پیش‌نمایش مشخصات و مفاد', 'Live Profit & Specs Preview', 'محاسبه زنده حاشیه مفاد تخمینی و جزئیات کالا در هنگام فروش', 'Real-time estimated margin, markup calculation, and specs badge on POS', 0],
            ['shelf_view', 'نمای قفسه‌ها / الماری', 'Shelf & Cabinet Visualizer', 'نمایش گرید بصری الماری‌ها، ردیف‌ها و قفسه‌های دکان و انبار', 'Visual rack, shelf, and cabinet locator grid layout for products', 0],
            ['capital_turnover', 'مدیریت گردش سرمایه دکان', 'Capital Flow & Turnover Management', 'ارزیابی سرعت بازگشت سرمایه، نقدینگی و تزریق وجوه نقدی جدید', 'Capital rotation cycles, cash injections, and cash velocity index', 0],
            ['top_selling_report', 'پرفروش‌ترین اجناس در این دوره', 'Top Selling Products Analytics', 'نمودار و جدول پرفروش‌ترین اجناس، کالاها و دسته‌بندی‌ها', 'Rankings and statistics of best performing products and categories', 0],
            ['cash_debt_period_report', 'وضعیت نقدینگی و قرضه‌ها در این بازه', 'Liquidity & Outstanding Debts in Period', 'گزارش تحلیلی نقدینگی موجود در برابر مطالبات و بدهی‌های معوقه', 'Cash flow health audit comparing collected vs pending debts for selected timeframe', 0],
            ['warehouse_position', 'موقعیت در گدام / دکان', 'Warehouse & In-Shop Location Tracking', 'تفکیک دقیق ردیف انبار، کشو، الماری و بخش فروشگاهی', 'Detailed warehouse aisle, bay, drawer, and showroom placement tracking', 0],
            ['expenses_module', 'مدیریت مصارف عمومی دکان', 'General Business Expenses Module', 'ثبت هزینه‌های عمومی دکان (کرایه، برق، مصارف متفرقه) - ثبت ضرر فعال می‌ماند', 'General overhead expenses tracking (losses logging remains active)', 0],
            ['customers_module', 'مدیریت مشتریان VIP و پیشرفته', 'Advanced Customers & VIP Club', 'دسته‌بندی عمده و پرچون، امتیاز مشتریان و فیلترهای تکمیلی', 'Wholesale vs retail categorization, VIP tiering, and detailed profile filters', 0],
            ['ai_advisor', 'هوش مصنوعی حسابدار و تحلیلگر دکان', 'Smart AI Business Accountant & Advisor', 'مشاوره هوشمند، پیش‌بینی فروش و پاسخ فوری به سوالات حسابداری و سود تجارت', 'AI powered financial advisor answering queries, forecast demands, and profit audit', 0],
            ['backup_module', 'پشتیبان‌گیری ابری و محلی (بک‌آپ)', 'Cloud & Local Database Backup Module', 'تهیه نسخه پشتیبان خودکار و دستی از دیتابیس و بازگردانی اطلاعات', 'Automated & manual database backup export and restoration system', 0]
        ];

        foreach ($defaultFeaturesList as $fRow) {
            try {
                $chkFeat = $pdo->prepare("SELECT id FROM custom_features WHERE feature_key = ?");
                $chkFeat->execute([$fRow[0]]);
                if (!$chkFeat->fetch()) {
                    $insFeat = $pdo->prepare("INSERT INTO custom_features (feature_key, title_fa, title_en, description_fa, description_en, is_locked) VALUES (?, ?, ?, ?, ?, ?)");
                    $insFeat->execute($fRow);
                }
            } catch (Exception $e) {}
        }

        // Seed 1: Create Default Admin Users if not exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'nikadmin' LIMIT 1");
        $stmt->execute();
        if (!$stmt->fetch()) {
            $hashedPassword = password_hash('afghanwashere', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, fullname, role, status) VALUES (:u, :p, :fn, 'admin', 'active')");
            $stmt->execute([
                ':u'  => 'nikadmin',
                ':p'  => $hashedPassword,
                ':fn' => 'مدیر کل سیستم (Office 3)'
            ]);
        }

        $stmtAdmin = $pdo->prepare("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
        $stmtAdmin->execute();
        if (!$stmtAdmin->fetch()) {
            $hashedAdmin = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, fullname, role, status) VALUES (:u, :p, :fn, 'admin', 'active')");
            $stmt->execute([
                ':u'  => 'admin',
                ':p'  => $hashedAdmin,
                ':fn' => 'مدیر سیستم (Admin)'
            ]);
        }

        // Seed 2: Default Shop Settings (Universal Business)
        $defaultSettings = [
            'shop_name'             => 'حسابی هوشمند نیک - اداره فروشگاه',
            'shop_slogan'           => 'مدیریت هوشمند فروش، گدام و حسابداری جامع فروشگاه',
            'shop_phone_central'    => '',
            'shop_phone_secondary'  => '',
            'shop_phone_whatsapp'   => '',
            'shop_address_central'  => '',
            'shop_address_secondary'=> '',
            'currency_title'        => 'افغانی',
            'invoice_footer_note'   => 'با تشکر از خریداری شما. اجناس فروخته‌شده مطابق شرایط بل قابل بررسی است.',
            'auto_print_invoice'    => '0',
            'low_stock_threshold'   => '3',
            'active_theme'          => 'peymen',
            'system_initialized'    => '0',
            'super_admin_pin'       => '2277512',
            'admin_pin'             => '788278'
        ];

        foreach ($defaultSettings as $sKey => $sVal) {
            update_setting($sKey, $sVal);
        }

        // Seed 3: Universal Business Sample Categories
        $sampleCategories = [
            'کالاهای عمومی'      => 'محصولات و اجناس اصلی فروشگاه',
            'محصولات ویژه'       => 'اقلام پرفروش و ممتاز',
            'لوازم و ملزومات'     => 'ملزومات جانبی و اقلام مصرفی',
            'تجهیزات و قطعات'     => 'ابزارآلات، قطعات و تجهیزات تجاری',
            'بسته‌بندی و ملزومات' => 'کارتن، پوشش و لوازم بسته‌بندی'
        ];

        $categoryIds = [];
        foreach ($sampleCategories as $cName => $cDesc) {
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = :name LIMIT 1");
            $stmt->execute([':name' => $cName]);
            $row = $stmt->fetch();
            if ($row) {
                $categoryIds[$cName] = $row['id'];
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, description, is_sample) VALUES (:n, :d, 1)");
                $stmt->execute([':n' => $cName, ':d' => $cDesc]);
                $categoryIds[$cName] = $pdo->lastInsertId();
            }
        }

        // Seed 4: Partner Sample
        $partnerId = null;
        $stmt = $pdo->query("SELECT id FROM partners LIMIT 1");
        $partnerRow = $stmt->fetch();
        if ($partnerRow) {
            $partnerId = $partnerRow['id'];
        } else {
            $stmt = $pdo->prepare("INSERT INTO partners (name, phone, share_percentage, investment_amount, join_date, status, notes)
                                   VALUES ('شریک نمونه ۱', '', 50.00, 500000.00, '2026-01-01', 'active', 'شریک اصلی تجارت')");
            $stmt->execute();
            $partnerId = $pdo->lastInsertId();

            $pdo->exec("INSERT INTO capital (amount, transaction_type, source_description, transaction_date)
                        VALUES (1000000, 'سرمایه', 'سرمایه اولیه فروشگاه', '2026-01-01')");
        }

        // Seed 5: Universal Sample Products
        $stmt = $pdo->query("SELECT COUNT(*) AS total FROM stock");
        $stockCount = (int)($stmt->fetch()['total'] ?? 0);

        if ($stockCount === 0) {
            $sampleProducts = [
                ['name' => 'محصول تجاری درجه یک (نمونه)', 'cat' => 'محصولات ویژه', 'spec' => 'کیفیت ممتاز - سری جدید - بسته‌بندی اصلی', 'qty' => 10, 'buy' => 15000, 'exp' => 200, 'loc' => 'قفسه A1', 'supp' => 'تأمین‌کننده مرکزی'],
                ['name' => 'بسته کالای عمده استاندارد (نمونه)', 'cat' => 'کالاهای عمومی', 'spec' => 'کارتن ۱۲ عددی استاندارد', 'qty' => 18, 'buy' => 4500, 'exp' => 100, 'loc' => 'قفسه B2', 'supp' => 'شرکت واردات تجارت'],
                ['name' => 'مجموعه لوازم کاربردی (نمونه)', 'cat' => 'لوازم و ملزومات', 'spec' => 'پک کامل مصرفی با ضمانت کیفیت', 'qty' => 25, 'buy' => 850, 'exp' => 25, 'loc' => 'قفسه C1', 'supp' => 'بازرگانی آسیا'],
                ['name' => 'ابزار و قطعه صنعتی مدل Pro (نمونه)', 'cat' => 'تجهیزات و قطعات', 'spec' => 'مقاوم - دارای برگه اصالت و گارانتی', 'qty' => 6, 'buy' => 6800, 'exp' => 150, 'loc' => 'انبار ۱', 'supp' => 'تجهیزات کابل'],
                ['name' => 'بسته محافظ و بسته‌بندی ایمن (نمونه)', 'cat' => 'بسته‌بندی و ملزومات', 'spec' => 'بسته ۵۰ عددی استاندارد', 'qty' => 30, 'buy' => 300, 'exp' => 15, 'loc' => 'قفسه D1', 'supp' => 'تولیدی نور']
            ];

            $insertStock = $pdo->prepare("INSERT INTO stock
                (name, category_id, specifications, quantity, purchase_price, expenses, country_of_origin, supplier_name, warehouse_location, capital_amount, partner_id, purchase_date, is_sample)
                VALUES (:name, :cat_id, :spec, :qty, :buy, :exp, 'چین', :supp, :loc, :cap, :pid, :pdate, 1)");

            foreach ($sampleProducts as $sp) {
                $cId = $categoryIds[$sp['cat']] ?? null;
                $totCost = ($sp['buy'] + $sp['exp']) * $sp['qty'];
                $insertStock->execute([
                    ':name'   => $sp['name'],
                    ':cat_id' => $cId,
                    ':spec'   => $sp['spec'],
                    ':qty'    => $sp['qty'],
                    ':buy'    => $sp['buy'],
                    ':exp'    => $sp['exp'],
                    ':supp'   => $sp['supp'],
                    ':loc'    => $sp['loc'],
                    ':cap'    => $totCost,
                    ':pid'    => $partnerId,
                    ':pdate'  => date('Y-m-d')
                ]);
            }
        }

        $isInstalled = true;
        $message = "دیتابیس و تنظیمات برنامه حسابی هوشمند نیک با موفقیت نصب و پیکربندی شدند!";
    } catch (Exception $e) {
        $error = "خطا در فرآیند نصب: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="<?= get_current_lang() ?>" dir="<?= get_current_dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= _t('Database Installer', 'نصب دیتابیس', 'د ډیټابیس نصب') ?> - NiK Smart Count</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= APP_VERSION ?>">
</head>
<body class="login-body">

<div class="login-card" style="max-width: 540px;">
    <div class="login-header">
        <div class="login-logo-box">
            <i class="fa-solid fa-database"></i>
        </div>
        <h2><?= _t('NiK Smart Count Automated Setup', 'نصب خودکار حسابی هوشمند نیک', 'د نیک ځیرک حساب اتومات نصب') ?></h2>
        <p><?= _t('Configure database tables, admin accounts, and universal business defaults', 'پیکربندی جداول، حساب مدیریت و تنظیمات اولیه تجارت', 'د جدولونو، مدیریت حساب او لومړنیو ترتیباتو تنظیم') ?></p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <div><?= sanitize($error) ?></div>
        </div>
    <?php endif; ?>

    <?php if ($isInstalled): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i>
            <div>
                <strong><?= _t('NiK Smart Count database and defaults installed successfully!', sanitize($message), 'د نیک ځیرک حساب ډیټابیس او ترتیبات په بریالیتوب نصب شول!') ?></strong>
                <p style="margin-top: 6px; font-size: 12.5px;"><?= _t('All database tables, 5 sample general items, categories, and default settings were created.', 'جداول دیتابیس، ۵ قلم جنس نمونه جهت آزمایش، دسته‌بندی‌ها و حساب پیش‌فرض ایجاد گردیدند.', 'د ډیټابیس جدولونه، ۵ بېلګه توکي، کټګورۍ او اصلي حساب جوړ شول.') ?></p>
            </div>
        </div>

        <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
            <h4 style="font-size: 13.5px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">
                <i class="fa-solid fa-key ml-1"></i> <?= _t('Default Admin Credentials:', 'مشخصات حساب مدیریت:', 'د مدیریت حساب معلومات:') ?>
            </h4>
            <p style="font-size: 13px; color: #334155; margin-bottom: 4px;"><?= _t('Username:', 'نام کاربری:', 'کارن نوم:') ?> <code style="background: #e2e8f0; padding: 2px 6px; border-radius: 4px;">nikadmin</code></p>
            <p style="font-size: 13px; color: #334155;"><?= _t('Password:', 'رمز عبور:', 'پټ نوم:') ?> <code style="background: #e2e8f0; padding: 2px 6px; border-radius: 4px;">afghanwashere</code></p>
        </div>

        <a href="<?= BASE_URL ?>index.php" class="btn btn-primary" style="width: 100%;">
            <i class="fa-solid fa-arrow-right-to-bracket"></i> <?= _t('Go to Dashboard', 'ورود به سیستم', 'سیسټم ته ننوتل') ?>
        </a>
    <?php else: ?>
        <p style="color: #475569; font-size: 13px; margin-bottom: 20px; line-height: 1.6;">
            <?= _t('This installer safely verifies nikxor_db and creates all required business accounting tables without overwriting existing data.', 'این اسکریپت دیتابیس nikxor_db را بررسی و تمامی جداول مورد نیاز را به صورت امن و بدون حذف داده‌های موجود ایجاد می‌کند.', 'دا نصب کوونکی ډیټابیس ګوري او ټول اړین جدولونه پرته د شته معلوماتو له حذف څخه جوړوي.') ?>
        </p>

        <form method="POST" action="">
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                <i class="fa-solid fa-play"></i> <?= _t('Start Database Installation', 'شروع نصب و راه‌اندازی دیتابیس', 'د ډیټابیس نصب پیلول') ?>
            </button>
        </form>
    <?php endif; ?>
</div>

</body>
</html>
