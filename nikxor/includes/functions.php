<?php
/**
 * NiKXor - Business & Accounting Management System
 * Core Utility & Business Logic Functions
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

/**
 * Normalizes Persian (۰-۹) and Arabic (٠-٩) digits to standard ASCII English digits (0-9).
 * Crucial for Iranian and Afghan keyboard inputs.
 *
 * @param mixed $input
 * @return string
 */
function normalize_numbers($input) {
    if ($input === null || $input === '') {
        return '';
    }
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    $output = str_replace($persian, $english, (string)$input);
    $output = str_replace($arabic, $english, $output);
    return trim($output);
}

/**
 * Alias for normalize_numbers
 *
 * @param mixed $input
 * @return string
 */
function normalize_digits($input) {
    return normalize_numbers($input);
}

/**
 * Converts ASCII English digits (0-9) to Persian/Dari digits (۰-۹).
 *
 * @param mixed $input
 * @return string
 */
function to_persian_num($input) {
    if ($input === null || $input === '') {
        return '';
    }
    $lang = function_exists('get_current_lang') ? get_current_lang() : 'en';
    if ($lang === 'en') {
        return (string)$input;
    }
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return str_replace($english, $persian, (string)$input);
}

/**
 * Cleans and converts numeric input to float or integer after normalizing Persian/Arabic digits.
 *
 * @param mixed $input
 * @param bool $isFloat
 * @return int|float
 */
function clean_number($input, $isFloat = false) {
    $normalized = normalize_numbers($input);
    // Remove commas, spaces, or currency words
    $cleaned = preg_replace('/[^\d.-]/', '', $normalized);
    if ($cleaned === '' || !is_numeric($cleaned)) {
        return 0;
    }
    return $isFloat ? (float)$cleaned : (int)$cleaned;
}

/**
 * Formats a money amount with thousands separator and optional currency.
 *
 * @param float|int $amount
 * @param bool $showCurrency
 * @return string
 */
function format_money($amount, $showCurrency = true) {
    $val = (float)$amount;
    $formatted = number_format($val, 0, '.', ',');
    $lang = function_exists('get_current_lang') ? get_current_lang() : 'en';
    if ($lang !== 'en') {
        $formatted = to_persian_num($formatted);
    }
    if ($showCurrency) {
        $curr = function_exists('get_currency_label') ? get_currency_label() : (defined('CURRENCY_NAME') ? CURRENCY_NAME : 'AFN');
        return $formatted . ' ' . $curr;
    }
    return $formatted;
}

/**
 * Format currency alias
 */
function format_currency($amount, $showCurrency = true) {
    return format_money($amount, $showCurrency);
}

/**
 * Formats quantity.
 *
 * @param int|float $qty
 * @return string
 */
function format_qty($qty) {
    $formatted = number_format((float)$qty, 0, '.', ',');
    $lang = function_exists('get_current_lang') ? get_current_lang() : 'en';
    if ($lang !== 'en') {
        return to_persian_num($formatted);
    }
    return $formatted;
}

/**
 * Formats standard date/time to language-friendly presentation.
 *
 * @param string $datetime
 * @return string
 */
function format_date($datetime) {
    if (empty($datetime)) return '-';
    $timestamp = strtotime($datetime);
    if (!$timestamp) return htmlspecialchars($datetime);
    $d = date('Y/m/d H:i', $timestamp);
    $lang = function_exists('get_current_lang') ? get_current_lang() : 'en';
    if ($lang !== 'en') {
        return to_persian_num($d);
    }
    return $d;
}

/**
 * Sanitizes output for safe HTML rendering.
 *
 * @param string $string
 * @return string
 */
function sanitize($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * CSRF Protection Token Generator.
 * Generates an HMAC-signed token containing timestamp, random nonce, and server signature.
 * Stored in session, but remains cryptographically verifiable even if the session cookie
 * is partitioned or dropped in cross-origin iframe browsers.
 *
 * @return string
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $secret = defined('APP_SECRET_KEY') ? APP_SECRET_KEY : 'nikxor_default_secret_key_88';
        $time = time();
        $nonce = bin2hex(random_bytes(16));
        $signature = hash_hmac('sha256', $time . ':' . $nonce, $secret);
        $_SESSION['csrf_token'] = $time . '.' . $nonce . '.' . $signature;
    }
    return $_SESSION['csrf_token'];
}

/**
 * Outputs hidden inputs with the CSRF token and current session ID.
 * The session ID ensures that if cookies are stripped in an iframe, the session state is seamlessly retained.
 *
 * @return string
 */
function csrf_field() {
    $token = csrf_token();
    $sid = session_id();
    return '<input type="hidden" name="csrf_token" value="' . sanitize($token) . '">' .
           '<input type="hidden" name="sid" value="' . sanitize($sid) . '">';
}

/**
 * Validates the CSRF token.
 * 1. Checks exact match against $_SESSION['csrf_token']
 * 2. Fallback: validates cryptographic HMAC signature and timestamp (valid for 4 hours)
 *    and restores it into the active session.
 *
 * @param string|null $token
 * @return bool
 */
function verify_csrf_token($token) {
    if (empty($token) || !is_string($token)) {
        return false;
    }

    // 1. Direct session match
    if (!empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
        return true;
    }

    // 2. Cryptographic HMAC validation (valid for 4 hours)
    $secret = defined('APP_SECRET_KEY') ? APP_SECRET_KEY : 'nikxor_default_secret_key_88';
    $parts = explode('.', $token);
    if (count($parts) === 3) {
        [$time, $nonce, $signature] = $parts;
        if (is_numeric($time)) {
            $age = time() - (int)$time;
            if ($age >= 0 && $age <= 14400) {
                $expectedSignature = hash_hmac('sha256', $time . ':' . $nonce, $secret);
                if (hash_equals($expectedSignature, $signature)) {
                    $_SESSION['csrf_token'] = $token;
                    return true;
                }
            }
        }
    }

    return false;
}

/**
 * Alias for verify_csrf_token
 *
 * @param string|null $token
 * @return bool
 */
function csrf_verify($token) {
    return verify_csrf_token($token);
}

/**
 * Sets a flash message to display on the next page view.
 * Supports both set_flash($message, $type) and set_flash($type, $message).
 *
 * @param string $arg1
 * @param string $arg2
 */
function set_flash($arg1, $arg2 = 'info') {
    $validTypes = ['success', 'danger', 'warning', 'info', 'primary'];
    if (in_array($arg1, $validTypes)) {
        $type = $arg1;
        $message = $arg2;
    } elseif (in_array($arg2, $validTypes)) {
        $type = $arg2;
        $message = $arg1;
    } else {
        $type = 'info';
        $message = $arg1;
    }
    $_SESSION['flash_message'] = [
        'type' => $type,
        'text' => $message
    ];
}

/**
 * Retrieves and clears the flash message.
 *
 * @return array|null
 */
function get_flash() {
    if (!empty($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $msg;
    }
    return null;
}

/**
 * Safe redirection helper.
 * Compatible with XAMPP, shared hosting (ProFreeHost), and mobile web views.
 *
 * @param string $url
 */
function redirect($url) {
    if (!preg_match('#^https?://#i', $url) && !str_starts_with($url, '/')) {
        $url = rtrim(BASE_URL, '/') . '/' . ltrim($url, '/');
    }

    // Flush and commit session data to disk before redirect to prevent race conditions on Windows/XAMPP
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }

    if (!headers_sent()) {
        header('Location: ' . $url);
    } else {
        echo "<script>window.location.href=" . json_encode($url) . ";</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($url, ENT_QUOTES) . "'></noscript>";
    }
    exit;
}

/**
 * Retrieves a setting value from the settings table.
 *
 * @param string $key
 * @param string $default
 * @return string
 */
function get_setting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1");
        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Updates or creates a setting in the settings table.
 *
 * @param string $key
 * @param string $value
 * @return bool
 */
function update_setting($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value, updated_at)
                               VALUES (:key, :val, CURRENT_TIMESTAMP)
                               ON DUPLICATE KEY UPDATE setting_value = :val2, updated_at = CURRENT_TIMESTAMP");
        return $stmt->execute([':key' => $key, ':val' => $value, ':val2' => $value]);
    } catch (Exception $e) {
        // Fallback for SQLite which uses INSERT OR REPLACE
        try {
            $stmt = $pdo->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value, updated_at)
                                   VALUES (:key, :val, CURRENT_TIMESTAMP)");
            return $stmt->execute([':key' => $key, ':val' => $value]);
        } catch (Exception $e2) {
            return false;
        }
    }
}

/**
 * Records system activity log.
 *
 * @param int|null $user_id
 * @param string $action
 * @param string $details
 */
function log_activity($user_id, $action, $details = '') {
    global $pdo;
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, created_at)
                               VALUES (:uid, :action, :details, :ip, CURRENT_TIMESTAMP)");
        $stmt->execute([
            ':uid'     => $user_id,
            ':action'  => $action,
            ':details' => $details,
            ':ip'      => $ip
        ]);
    } catch (Exception $e) {
        // Suppress errors during logging
    }
}

/**
 * Generates a unique invoice number. Format: NZ-YYYYMMDD-XXXX
 *
 * @return string
 */
function generate_invoice_number() {
    global $pdo;
    $datePrefix = date('Ymd');
    try {
        $stmt = $pdo->query("SELECT COUNT(*) AS total FROM sales WHERE invoice_no LIKE 'NZ-" . $datePrefix . "-%'");
        $count = (int)($stmt->fetch()['total'] ?? 0) + 1;
    } catch (Exception $e) {
        $count = rand(100, 999);
    }
    return sprintf('NZ-%s-%04d', $datePrefix, $count);
}

/**
 * Calculates profit for a sold stock item.
 * Formula: (Sale Price - Purchase Price - proportional expenses) * Quantity
 *
 * @param float $sell_price
 * @param float $purchase_price
 * @param float $item_expense
 * @param int $quantity
 * @return float
 */
function calculate_item_profit($sell_price, $purchase_price, $item_expense, $quantity) {
    $netUnitProfit = $sell_price - $purchase_price - $item_expense;
    return $netUnitProfit * $quantity;
}

/**
 * Retrieves all categories with their product count.
 *
 * @return array
 */
function get_all_categories() {
    global $pdo;
    try {
        $sql = "SELECT c.*, COUNT(s.id) AS product_count 
                FROM categories c 
                LEFT JOIN stock s ON s.category_id = c.id 
                GROUP BY c.id 
                ORDER BY c.name ASC";
        return $pdo->query($sql)->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Retrieves all active partners.
 *
 * @return array
 */
function get_all_partners() {
    global $pdo;
    try {
        return $pdo->query("SELECT * FROM partners ORDER BY name ASC")->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Computes core dashboard metrics required:
 * 1. stock_value (ارزش مجموعی گدام)
 * 2. total_items_count (تعداد مجموعی اجناس)
 * 3. total_capital (سرمایه عمومی)
 * 4. today_sales (فروشات امروز - تفکیک شده و منحصراً بر اساس بل‌های فروش)
 * 5. today_sales_profit (مفاد ناخالص فروشات امروز)
 * 6. today_expenses (مصارف عملیاتی دکان امروز)
 * 7. today_losses (ضرر و خسارات اجناس امروز)
 * 8. today_net_profit (مفاد خالص نهایی امروز)
 * 9. overall_net_profit (مجموع مفاد عمومی)
 * 10. total_sales_profit (مفاد ناخالص فروش)
 * 11. total_outstanding_debts (قرضه های باقی مانده)
 *
 * @return array
 */
function get_dashboard_metrics() {
    global $pdo;
    $metrics = [
        'stock_value'             => 0,
        'total_items_count'       => 0,
        'total_capital'           => 0,
        'today_sales'             => 0,
        'today_sales_profit'      => 0,
        'today_expenses'          => 0,
        'today_losses'            => 0,
        'today_net_profit'        => 0,
        'overall_net_profit'      => 0,
        'total_sales_profit'      => 0,
        'total_expenses'          => 0,
        'total_losses'            => 0,
        'total_outstanding_debts' => 0,
        'damaged_items_count'     => 0,
    ];

    try {
        // 1. Stock count and value (محاسبه انحصاری بر اساس اجناس سالم و موجود در گدام)
        $stmt = $pdo->query("SELECT 
            SUM(CASE WHEN quantity > 0 THEN quantity ELSE 0 END) as total_qty, 
            SUM(CASE WHEN quantity > 0 THEN quantity * (purchase_price + expenses) ELSE 0 END) as total_val,
            SUM(CASE WHEN damaged_qty > 0 THEN damaged_qty ELSE 0 END) as total_damaged
            FROM stock");
        $row = $stmt->fetch();
        $metrics['total_items_count']   = (int)($row['total_qty'] ?? 0);
        $metrics['stock_value']         = (float)($row['total_val'] ?? 0);
        $metrics['damaged_items_count'] = (int)($row['total_damaged'] ?? 0);

        // 2. Today's sales and gross sales profit (فقط و فقط فروشات واقعی بل‌ها - بدون تداخل با ضرر یا مصارف)
        $todayDate  = date('Y-m-d');
        $todayStart = $todayDate . ' 00:00:00';
        $todayEnd   = $todayDate . ' 23:59:59';
        
        $saleStmt = $pdo->prepare("SELECT 
            COALESCE(SUM(total_amount), 0) as today_sales, 
            COALESCE(SUM(profit), 0) as today_sales_profit 
            FROM sales 
            WHERE created_at BETWEEN :start AND :end");
        $saleStmt->execute([':start' => $todayStart, ':end' => $todayEnd]);
        $sRow = $saleStmt->fetch();
        $metrics['today_sales']        = (float)($sRow['today_sales'] ?? 0);
        $metrics['today_sales_profit'] = (float)($sRow['today_sales_profit'] ?? 0);

        // 3. Today's separate expenses and losses (تفکیک دقیق و مستقل مصارف جاری از ضرر و خسارات کالا)
        $expStmt = $pdo->prepare("SELECT 
            COALESCE(SUM(CASE WHEN expense_type = 'ضرر' THEN amount ELSE 0 END), 0) as today_losses,
            COALESCE(SUM(CASE WHEN expense_type != 'ضرر' OR expense_type IS NULL THEN amount ELSE 0 END), 0) as today_expenses
            FROM expenses 
            WHERE (expense_date = :tdate OR (expense_date IS NULL AND created_at BETWEEN :start AND :end))");
        $expStmt->execute([
            ':tdate' => $todayDate, 
            ':start' => $todayStart, 
            ':end'   => $todayEnd
        ]);
        $expRow = $expStmt->fetch();
        $metrics['today_expenses'] = (float)($expRow['today_expenses'] ?? 0);
        $metrics['today_losses']   = (float)($expRow['today_losses'] ?? 0);

        // 4. Net Profit Today = Gross Sales Profit - Operating Expenses - Damaged Goods Losses
        $metrics['today_net_profit'] = $metrics['today_sales_profit'] - $metrics['today_expenses'] - $metrics['today_losses'];

        // 5. Overall sales profit & all-time expenses/losses
        $totProfStmt = $pdo->query("SELECT COALESCE(SUM(profit), 0) as total_prof FROM sales");
        $metrics['total_sales_profit'] = (float)($totProfStmt->fetch()['total_prof'] ?? 0);

        $totExpStmt = $pdo->query("SELECT 
            COALESCE(SUM(CASE WHEN expense_type = 'ضرر' THEN amount ELSE 0 END), 0) as total_losses,
            COALESCE(SUM(CASE WHEN expense_type != 'ضرر' OR expense_type IS NULL THEN amount ELSE 0 END), 0) as total_expenses
            FROM expenses");
        $totExpRow = $totExpStmt->fetch();
        $metrics['total_losses']   = (float)($totExpRow['total_losses'] ?? 0);
        $metrics['total_expenses'] = (float)($totExpRow['total_expenses'] ?? 0);

        // Overall Net Profit = Total Gross Sales Profit - Total Expenses - Total Losses
        $metrics['overall_net_profit'] = $metrics['total_sales_profit'] - $metrics['total_expenses'] - $metrics['total_losses'];

        // 6. Outstanding debts
        $debtStmt = $pdo->query("SELECT COALESCE(SUM(remaining_amount), 0) as total_debts FROM debts WHERE status != 'پرداخت شده'");
        $metrics['total_outstanding_debts'] = (float)($debtStmt->fetch()['total_debts'] ?? 0);

        // 7. Total general capital (سرمایه عمومی دکان با کسر برداشت‌ها و پرداختی‌های مضاربت)
        $capInStmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total_in FROM capital WHERE transaction_type != 'برداشت'");
        $capOutStmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total_out FROM capital WHERE transaction_type = 'برداشت'");
        $baseCap = (float)($capInStmt->fetch()['total_in'] ?? 0) - (float)($capOutStmt->fetch()['total_out'] ?? 0);
        // نکته مهم حسابداری: ارزش اجناس در گدام ($metrics['stock_value']) پیشاپیش بر اساس اجناس سالم و موجود است
        // و جنس ضایع‌شده خودبخود از آن کسر شده است. لذا جهت جلوگیری از کسر مضاعف ضرر، سود نقدی فروشات منهای مصارف جاری منظور می‌گردد:
        $netCashFlowProfit = $metrics['total_sales_profit'] - $metrics['total_expenses'];
        $metrics['total_capital'] = $baseCap + $metrics['stock_value'] + $netCashFlowProfit;
        if ($metrics['total_capital'] < 0) {
            $metrics['total_capital'] = $metrics['stock_value'];
        }
    } catch (Exception $e) {
        // Safe fallback on uninitialized DB
    }

    return $metrics;
}

/**
 * Computes core dashboard metrics (alias for compatibility)
 *
 * @return array
 */
function get_dashboard_stats() {
    $m = get_dashboard_metrics();
    return [
        'total_stock_count'  => $m['total_items_count'],
        'total_stock_value'  => $m['stock_value'],
        'today_sales'        => $m['today_sales'],
        'today_profit'       => $m['today_net_profit'],
        'today_expenses'     => $m['today_expenses'],
        'today_losses'       => $m['today_losses'],
        'remaining_debt'     => $m['total_outstanding_debts'],
        'total_capital'      => $m['total_capital'],
    ];
}

/**
 * Standard registry of features that can be locked/unlocked from the Super Admin Panel.
 *
 * @return array
 */
function get_lockable_features() {
    global $pdo;
    $defaults = [
        'low_stock_alert' => [
            'key' => 'low_stock_alert',
            'title_fa' => 'هشدار کمبود موجودی',
            'title_en' => 'Low Stock Alert Notification',
            'desc_fa' => 'نمایش بنر و هشدارهای خودکار کسری کالا در سربرگ صفحات',
            'desc_en' => 'Automated top alerts and banners for items with critical low quantity',
            'default' => 0
        ],
        'view_low_stock' => [
            'key' => 'view_low_stock',
            'title_fa' => 'مشاهده تمام اجناس کمبود',
            'title_en' => 'View All Low Stock Items',
            'desc_fa' => 'دسترسی به جدول تحلیلی و گزارش فیلتر شده کالاهای رو به اتمام',
            'desc_en' => 'Detailed list and smart analytics of products nearing zero quantity',
            'default' => 0
        ],
        'preview_profit_specs' => [
            'key' => 'preview_profit_specs',
            'title_fa' => 'پیش‌نمایش مشخصات و مفاد',
            'title_en' => 'Live Profit & Specs Preview',
            'desc_fa' => 'محاسبه زنده حاشیه مفاد تخمینی و جزئیات کالا در هنگام فروش',
            'desc_en' => 'Real-time estimated margin, markup calculation, and product specs badge on POS',
            'default' => 0
        ],
        'shelf_view' => [
            'key' => 'shelf_view',
            'title_fa' => 'نمای قفسه‌ها / الماری',
            'title_en' => 'Shelf & Cabinet Visualizer',
            'desc_fa' => 'نمایش گرید بصری الماری‌ها، ردیف‌ها و قفسه‌های دکان و انبار',
            'desc_en' => 'Visual rack, shelf, and cabinet locator grid layout for products',
            'default' => 0
        ],
        'capital_turnover' => [
            'key' => 'capital_turnover',
            'title_fa' => 'مدیریت گردش سرمایه دکان',
            'title_en' => 'Capital Flow & Turnover Management',
            'desc_fa' => 'ارزیابی سرعت بازگشت سرمایه، نقدینگی و تزریق وجوه نقدی جدید',
            'desc_en' => 'Capital rotation cycles, cash injections, and cash velocity index',
            'default' => 0
        ],
        'top_selling_report' => [
            'key' => 'top_selling_report',
            'title_fa' => 'پرفروش‌ترین اجناس در این دوره',
            'title_en' => 'Top Selling Products Analytics',
            'desc_fa' => 'نمودار و جدول پرفروش‌ترین اجناس، کالاها و دسته‌بندی‌ها',
            'desc_en' => 'Rankings and statistics of best performing products and categories',
            'default' => 0
        ],
        'cash_debt_period_report' => [
            'key' => 'cash_debt_period_report',
            'title_fa' => 'وضعیت نقدینگی و قرضه‌ها در این بازه',
            'title_en' => 'Liquidity & Outstanding Debts in Period',
            'desc_fa' => 'گزارش تحلیلی نقدینگی موجود در برابر مطالبات و بدهی‌های معوقه',
            'desc_en' => 'Cash flow health audit comparing collected vs pending debts for selected timeframe',
            'default' => 0
        ],
        'warehouse_position' => [
            'key' => 'warehouse_position',
            'title_fa' => 'موقعیت در گدام / دکان',
            'title_en' => 'Warehouse & In-Shop Location Tracking',
            'desc_fa' => 'تفکیک دقیق ردیف انبار، کشو، الماری و بخش فروشگاهی',
            'desc_en' => 'Detailed warehouse aisle, bay, drawer, and showroom placement tracking',
            'default' => 0
        ],
        'expenses_module' => [
            'key' => 'expenses_module',
            'title_fa' => 'مدیریت مصارف عمومی دکان',
            'title_en' => 'General Business Expenses Module',
            'desc_fa' => 'ثبت هزینه‌های عمومی دکان (کرایه، برق، مصارف متفرقه) - ثبت ضرر فعال می‌ماند',
            'desc_en' => 'General overhead expenses tracking (losses logging remains active)',
            'default' => 0
        ],
        'customers_module' => [
            'key' => 'customers_module',
            'title_fa' => 'مدیریت مشتریان VIP و پیشرفته',
            'title_en' => 'Advanced Customers & VIP Club',
            'desc_fa' => 'دسته‌بندی عمده و پرچون، امتیاز مشتریان و فیلترهای تکمیلی',
            'desc_en' => 'Wholesale vs retail categorization, VIP tiering, and detailed profile filters',
            'default' => 0
        ],
        'ai_advisor' => [
            'key' => 'ai_advisor',
            'title_fa' => 'هوش مصنوعی حسابدار و تحلیلگر دکان',
            'title_en' => 'Smart AI Business Accountant & Advisor',
            'desc_fa' => 'مشاوره هوشمند، پیش‌بینی فروش و پاسخ فوری به سوالات حسابداری و سود تجارت',
            'desc_en' => 'AI powered financial advisor answering queries, forecast demands, and profit audit',
            'default' => 0
        ],
        'backup_module' => [
            'key' => 'backup_module',
            'title_fa' => 'پشتیبان‌گیری ابری و محلی (بک‌آپ)',
            'title_en' => 'Cloud & Local Database Backup Module',
            'desc_fa' => 'تهیه نسخه پشتیبان خودکار و دستی از دیتابیس دکان و بازگردانی اطلاعات',
            'desc_en' => 'Automated & manual database backup export and restoration system',
            'default' => 0
        ],
    ];

    // Load any custom features added by super admin
    try {
        if ($pdo) {
            $stmt = $pdo->query("SELECT * FROM custom_features ORDER BY id ASC");
            if ($stmt) {
                while ($cf = $stmt->fetch()) {
                    $defaults[$cf['feature_key']] = [
                        'key' => $cf['feature_key'],
                        'title_fa' => $cf['title_fa'],
                        'title_en' => $cf['title_en'] ?: $cf['feature_key'],
                        'desc_fa' => $cf['description_fa'] ?: '',
                        'desc_en' => $cf['description_en'] ?: '',
                        'default' => (int)$cf['is_locked'],
                        'is_custom' => true,
                        'formula' => $cf['formula_expression'] ?: ''
                    ];
                }
            }
        }
    } catch (Exception $e) {}

    return $defaults;
}

/**
 * Checks if a specific feature is currently locked.
 *
 * @param string $featureKey
 * @return bool
 */
function is_feature_locked($featureKey) {
    global $pdo;
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT is_locked FROM custom_features WHERE feature_key = :k LIMIT 1");
            $stmt->execute([':k' => $featureKey]);
            $row = $stmt->fetch();
            if ($row !== false && isset($row['is_locked'])) {
                return ((int)$row['is_locked']) === 1;
            }
        } catch (Exception $e) {}
    }
    $features = get_lockable_features();
    $default = isset($features[$featureKey]) ? $features[$featureKey]['default'] : 0;
    $val = get_setting('feat_lock_' . $featureKey, (string)$default);
    return ((int)$val) === 1;
}

/**
 * Renders an inline or button lock badge that opens the unlock modal.
 *
 * @param string $featureKey
 * @param string $labelFa
 * @param string $extraClass
 * @return string
 */
function render_lock_badge($featureKey, $labelFa = '', $extraClass = '') {
    if (!is_feature_locked($featureKey)) {
        return '';
    }
    $features = get_lockable_features();
    $titleEn = isset($features[$featureKey]) ? $features[$featureKey]['title_en'] : $featureKey;
    $titleFa = isset($features[$featureKey]) ? $features[$featureKey]['title_fa'] : $labelFa;
    $lockedText = function_exists('__') ? __('locked') : 'Locked';
    $lang = function_exists('get_current_lang') ? get_current_lang() : 'en';
    $displayLabel = ($lang === 'en') ? $lockedText : ($labelFa ?: $lockedText);

    return '<span class="badge-lock-tag ' . $extraClass . '" onclick="event.preventDefault(); event.stopPropagation(); showLockModal(\'' . htmlspecialchars($featureKey, ENT_QUOTES) . '\', \'' . htmlspecialchars($titleEn, ENT_QUOTES) . '\', \'' . htmlspecialchars($titleFa, ENT_QUOTES) . '\'); return false;" title="' . htmlspecialchars($lockedText, ENT_QUOTES) . '">' .
           '<i class="fa-solid fa-lock"></i> ' .
           htmlspecialchars($displayLabel) .
           '</span>';
}

/**
 * Returns normalized CSS font family stacks for configured app font key.
 */
function get_font_stack_css($fontKey = null) {
    if ($fontKey === null) {
        $fontKey = get_setting('app_font_family', 'default');
    }
    $ltr = "'Plus Jakarta Sans', 'DM Sans', 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
    $rtl = "'Vazirmatn', 'Plus Jakarta Sans', Tahoma, Arial, sans-serif";

    switch ($fontKey) {
        case 'inter':
            $ltr = "'Inter', 'Plus Jakarta Sans', 'Vazirmatn', sans-serif";
            $rtl = "'Vazirmatn', 'Inter', Tahoma, Arial, sans-serif";
            break;
        case 'poppins':
            $ltr = "'Poppins', 'Plus Jakarta Sans', 'Vazirmatn', sans-serif";
            $rtl = "'Vazirmatn', 'Poppins', Tahoma, Arial, sans-serif";
            break;
        case 'roboto':
            $ltr = "'Roboto', 'DM Sans', 'Vazirmatn', sans-serif";
            $rtl = "'Vazirmatn', 'Roboto', Tahoma, Arial, sans-serif";
            break;
        case 'amiri':
            $ltr = "'Georgia', 'Times New Roman', 'Amiri', serif";
            $rtl = "'Amiri', 'Vazirmatn', Tahoma, serif";
            break;
        case 'tahoma':
            $ltr = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
            $rtl = "Tahoma, 'Vazirmatn', Arial, sans-serif";
            break;
        case 'system':
            $ltr = "system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
            $rtl = "system-ui, -apple-system, 'Vazirmatn', Tahoma, sans-serif";
            break;
    }

    return ['ltr' => $ltr, 'rtl' => $rtl];
}

/**
 * Computes current application subscription / license validity status (managed in Office 3).
 *
 * @return array
 */
function get_subscription_status() {
    $enabled   = get_setting('subscription_enabled', '1') === '1';
    $status    = get_setting('subscription_status', 'active'); // active | suspended
    $plan      = get_setting('subscription_plan', 'annual');
    $expiresAt = trim((string)get_setting('subscription_expires_at', ''));
    $note      = trim((string)get_setting('subscription_note', ''));
    $ownerName = trim((string)get_setting('subscription_contact_name', 'Ahmad Najeem Nik'));
    $ownerPhone= trim((string)get_setting('subscription_contact_phone', '+93783788278'));

    $now = time();
    $expiresTs = ($expiresAt !== '') ? strtotime($expiresAt) : false;
    $isUnlimited = (!$enabled || $plan === 'lifetime' || $expiresAt === '');
    $isExpired = false;
    $isSuspended = ($enabled && $status === 'suspended');
    $daysLeft = null;

    if ($enabled && !$isSuspended && $expiresTs !== false) {
        $diff = $expiresTs - $now;
        if ($diff < 0) {
            $isExpired = true;
            $daysLeft = 0;
        } else {
            $daysLeft = (int)ceil($diff / 86400);
        }
    }

    $isValid = (!$enabled) || (!$isSuspended && !$isExpired);

    return [
        'enabled'      => $enabled,
        'status'       => $status,
        'plan'         => $plan,
        'expires_at'   => $expiresAt,
        'expires_ts'   => $expiresTs,
        'is_unlimited' => $isUnlimited,
        'is_expired'   => $isExpired,
        'is_suspended' => $isSuspended,
        'is_valid'     => $isValid,
        'days_left'    => $daysLeft,
        'note'         => $note,
        'owner_name'   => $ownerName ?: 'Ahmad Najeem Nik',
        'owner_phone'  => $ownerPhone ?: '+93783788278',
    ];
}

/**
 * Helper boolean check for subscription validity.
 */
function is_subscription_valid() {
    $sub = get_subscription_status();
    return !empty($sub['is_valid']);
}

/**
 * Enforces active subscription across store modules (never blocks Office 3 or logout).
 */
function enforce_subscription() {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (
        strpos($script, 'secret_panel_786.php') !== false ||
        strpos($script, 'office3.php') !== false ||
        strpos($script, 'logout.php') !== false
    ) {
        return;
    }

    $sub = get_subscription_status();
    if (!empty($sub['is_valid'])) {
        return;
    }

    $lang = function_exists('get_current_lang') ? get_current_lang() : 'en';
    $dir  = function_exists('get_current_dir') ? get_current_dir() : 'ltr';
    $supportedLangs = function_exists('get_supported_languages') ? get_supported_languages() : [];
    $shopName = function_exists('get_shop_title') ? get_shop_title() : 'NiK Smart Count - Store Management';
    $officeUrl = (defined('BASE_URL') ? BASE_URL : '/nikxor/') . 'admin/secret_panel_786.php';

    $headline = $sub['is_suspended']
        ? _t('Subscription Suspended', 'اشتراک سیستم متوقف شده است', 'د سیسټم ګډون ځنډول شوی دی')
        : _t('Subscription Expired', 'مدت اعتبار اشتراک به پایان رسیده است', 'د ګډون اعتبار موده پای ته رسېدلې ده');

    $desc = $sub['is_suspended']
        ? _t('Access to this system has been temporarily paused by the Office 3 Administrator.', 'دسترسی به سیستم به صورت موقت توسط مدیر دفتر سه متوقف شده است.', 'سیسټم ته لاسرسی د دریم دفتر (Office 3) د مدیر لخوا په لنډمهاله توګه بند شوی دی.')
        : _t('Your application license validity period has ended. Please renew the subscription from Office 3 to continue.', 'مدت اعتبار اشتراک برنامه شما به اتمام رسیده است. جهت تمدید و فعال‌سازی مجدد از طریق دفتر سه اقدام نمایید.', 'ستاسو د پروګرام د ګډون موده پای ته رسېدلې ده. مهرباني وکړئ له دریم دفتر (Office 3) څخه یې نوي کړئ.');

    if (!headers_sent()) {
        http_response_code(402);
        header('Content-Type: text/html; charset=UTF-8');
    }
    ?>
    <!DOCTYPE html>
    <html lang="<?= sanitize($lang) ?>" dir="<?= sanitize($dir) ?>">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= sanitize($headline) ?> - <?= sanitize($shopName) ?></title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
        <?php if ($dir === 'rtl'): ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
        <?php endif; ?>
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body {
                min-height: 100vh;
                background: linear-gradient(145deg, #eef1fa 0%, #f5f7fd 100%);
                font-family: <?= $dir === 'rtl' ? "'Vazirmatn', Tahoma, sans-serif" : "'Plus Jakarta Sans', system-ui, sans-serif" ?>;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
                color: #0f163a;
            }
            .sub-card {
                background: #ffffff;
                border-radius: 24px;
                padding: 36px 32px;
                max-width: 500px;
                width: 100%;
                box-shadow: 0 24px 48px rgba(14, 33, 114, 0.12);
                border: 1px solid #e6eaf6;
                text-align: center;
            }
            .sub-icon {
                width: 72px;
                height: 72px;
                border-radius: 20px;
                background: #ffe8e8;
                color: #dc2626;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 30px;
                margin-bottom: 18px;
            }
            .sub-title { font-size: 22px; font-weight: 800; color: #0e2172; margin-bottom: 10px; }
            .sub-desc { font-size: 13.5px; color: #64748b; line-height: 1.7; margin-bottom: 20px; }
            .sub-meta {
                background: #f4f6fc;
                border: 1px solid #e6eaf6;
                border-radius: 14px;
                padding: 14px 16px;
                font-size: 12.5px;
                margin-bottom: 22px;
                text-align: <?= $dir === 'rtl' ? 'right' : 'left' ?>;
                display: grid;
                gap: 8px;
            }
            .sub-meta-row { display: flex; justify-content: space-between; gap: 10px; }
            .sub-meta-row span { color: #7c86a2; }
            .sub-meta-row strong { color: #0f163a; }
            .sub-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
            .btn-office {
                background: #0e2172;
                color: #ffffff;
                padding: 11px 20px;
                border-radius: 12px;
                font-weight: 700;
                font-size: 13px;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }
            .btn-wa {
                background: #16a34a;
                color: #ffffff;
                padding: 11px 18px;
                border-radius: 12px;
                font-weight: 700;
                font-size: 13px;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }
            .lang-row {
                margin-top: 20px;
                padding-top: 14px;
                border-top: 1px solid #eef1f8;
                display: flex;
                justify-content: center;
                gap: 8px;
            }
            .lang-chip {
                font-size: 11.5px;
                font-weight: 700;
                padding: 5px 10px;
                border-radius: 8px;
                text-decoration: none;
                background: #f4f6fc;
                color: #0e2172;
            }
            .lang-chip.active { background: #5271ff; color: #ffffff; }
        </style>
    </head>
    <body>
        <div class="sub-card">
            <div class="sub-icon"><i class="fa-solid fa-calendar-xmark"></i></div>
            <h1 class="sub-title"><?= sanitize($headline) ?></h1>
            <p class="sub-desc"><?= sanitize($desc) ?></p>

            <?php if ($sub['note'] !== ''): ?>
                <div style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 10px 14px; border-radius: 10px; font-size: 12.5px; margin-bottom: 16px;">
                    <?= sanitize($sub['note']) ?>
                </div>
            <?php endif; ?>

            <div class="sub-meta">
                <div class="sub-meta-row">
                    <span><?= _t('Business:', 'نام تجارت:', 'سوداګري:') ?></span>
                    <strong><?= sanitize($shopName) ?></strong>
                </div>
                <div class="sub-meta-row">
                    <span><?= _t('Subscription Plan:', 'نوع اشتراک:', 'د ګډون پلان:') ?></span>
                    <strong><?= sanitize(ucfirst($sub['plan'])) ?></strong>
                </div>
                <?php if ($sub['expires_at'] !== ''): ?>
                <div class="sub-meta-row">
                    <span><?= _t('Expired On:', 'تاریخ انقضا:', 'د پای نېټه:') ?></span>
                    <strong style="direction: ltr;"><?= sanitize(substr($sub['expires_at'], 0, 16)) ?></strong>
                </div>
                <?php endif; ?>
                <div class="sub-meta-row">
                    <span><?= _t('Administrator:', 'مدیر سیستم:', 'د سیسټم مدیر:') ?></span>
                    <strong><?= sanitize($sub['owner_name']) ?> (<?= sanitize($sub['owner_phone']) ?>)</strong>
                </div>
            </div>

            <div class="sub-actions">
                <a href="<?= sanitize($officeUrl) ?>" class="btn-office">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span><?= _t('Renew in Office 3', 'تمدید از دفتر سه', 'په دریم دفتر (Office 3) کې نوي کول') ?></span>
                </a>
                <?php $waDigits = preg_replace('/[^0-9]/', '', $sub['owner_phone']); ?>
                <?php if ($waDigits !== ''): ?>
                <a href="https://wa.me/<?= sanitize($waDigits) ?>" target="_blank" class="btn-wa">
                    <i class="fa-brands fa-whatsapp"></i>
                    <span><?= _t('Contact Support', 'تماس با پشتیبانی', 'له ملاتړ سره اړیکه') ?></span>
                </a>
                <?php endif; ?>
            </div>

            <?php if (!empty($supportedLangs)): ?>
            <div class="lang-row">
                <?php foreach ($supportedLangs as $lCode => $lInfo): ?>
                    <a href="?lang=<?= sanitize($lCode) ?>" class="lang-chip <?= $lCode === $lang ? 'active' : '' ?>"><?= sanitize($lang === 'en' ? $lInfo['name'] : $lInfo['native']) ?></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}
