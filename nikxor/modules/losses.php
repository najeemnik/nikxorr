<?php
/**
 * NiKXor - Business & Accounting Management System
 * Losses and Damaged Goods Module
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();
$currentUser = auth_user();

$pageTitle = _t('Damaged Goods & Losses', 'ضرر و خسارات اجناس', 'د توکو زیانونه او تاوانونه');
$error = '';
$success = '';

// Self-healing: ensure expenses and stock tables have all required columns across SQLite & MySQL
try {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $cols = $pdo->query("PRAGMA table_info(expenses)")->fetchAll(PDO::FETCH_COLUMN, 1);
        $cols = array_map('strtolower', $cols ?: []);
        if (!in_array('expense_type', $cols)) $pdo->exec("ALTER TABLE expenses ADD COLUMN expense_type VARCHAR(20) DEFAULT 'مصارف'");
        if (!in_array('stock_id', $cols)) $pdo->exec("ALTER TABLE expenses ADD COLUMN stock_id INTEGER DEFAULT NULL");
        if (!in_array('purchase_price', $cols)) $pdo->exec("ALTER TABLE expenses ADD COLUMN purchase_price DECIMAL(15,2) DEFAULT 0.00");
        if (!in_array('sale_price', $cols)) $pdo->exec("ALTER TABLE expenses ADD COLUMN sale_price DECIMAL(15,2) DEFAULT 0.00");
        if (!in_array('loss_qty', $cols)) $pdo->exec("ALTER TABLE expenses ADD COLUMN loss_qty INTEGER DEFAULT 1");

        $sCols = $pdo->query("PRAGMA table_info(stock)")->fetchAll(PDO::FETCH_COLUMN, 1);
        $sCols = array_map('strtolower', $sCols ?: []);
        if (!in_array('damaged_qty', $sCols)) $pdo->exec("ALTER TABLE stock ADD COLUMN damaged_qty INTEGER DEFAULT 0");
        if (!in_array('is_damaged', $sCols)) $pdo->exec("ALTER TABLE stock ADD COLUMN is_damaged INTEGER DEFAULT 0");
        if (!in_array('damage_notes', $sCols)) $pdo->exec("ALTER TABLE stock ADD COLUMN damage_notes VARCHAR(255) DEFAULT ''");
    } else {
        $cols = $pdo->query("SHOW COLUMNS FROM `expenses`")->fetchAll(PDO::FETCH_COLUMN, 0);
        $cols = array_map('strtolower', $cols ?: []);
        if (!in_array('expense_type', $cols)) {
            $pdo->exec("ALTER TABLE `expenses` ADD COLUMN `expense_type` VARCHAR(20) NOT NULL DEFAULT 'مصارف'");
        }
        if (!in_array('stock_id', $cols)) {
            $pdo->exec("ALTER TABLE `expenses` ADD COLUMN `stock_id` INT NULL DEFAULT NULL");
        }
        if (!in_array('purchase_price', $cols)) {
            $pdo->exec("ALTER TABLE `expenses` ADD COLUMN `purchase_price` DECIMAL(15,2) NULL DEFAULT 0.00");
        }
        if (!in_array('sale_price', $cols)) {
            $pdo->exec("ALTER TABLE `expenses` ADD COLUMN `sale_price` DECIMAL(15,2) NULL DEFAULT 0.00");
        }
        if (!in_array('loss_qty', $cols)) {
            $pdo->exec("ALTER TABLE `expenses` ADD COLUMN `loss_qty` INT DEFAULT 1");
        }

        try {
            $sCols = $pdo->query("SHOW COLUMNS FROM `stock`")->fetchAll(PDO::FETCH_COLUMN, 0);
            $sCols = array_map('strtolower', $sCols ?: []);
            if (!in_array('damaged_qty', $sCols)) {
                $pdo->exec("ALTER TABLE `stock` ADD COLUMN `damaged_qty` INT NOT NULL DEFAULT 0");
            }
            if (!in_array('is_damaged', $sCols)) {
                $pdo->exec("ALTER TABLE `stock` ADD COLUMN `is_damaged` TINYINT(1) DEFAULT 0");
            }
            if (!in_array('damage_notes', $sCols)) {
                $pdo->exec("ALTER TABLE `stock` ADD COLUMN `damage_notes` VARCHAR(255) DEFAULT ''");
            }
        } catch (Exception $scEx) {}
    }
} catch (Exception $colEx) {}

// Auto-heal past losses sync
try {
    $unsynced = $pdo->query("
        SELECT e.stock_id, SUM(e.loss_qty) AS lost_qty, MAX(e.category) AS last_cat
        FROM expenses e
        INNER JOIN stock s ON e.stock_id = s.id
        WHERE e.expense_type = 'ضرر' AND (s.damaged_qty IS NULL OR s.damaged_qty = 0)
        GROUP BY e.stock_id
    ")->fetchAll();

    foreach ($unsynced as $un) {
        $sid = (int)$un['stock_id'];
        $lQty = (int)$un['lost_qty'];
        if ($sid > 0 && $lQty > 0) {
            $stkStmt = $pdo->prepare("SELECT quantity, purchase_price, expenses FROM stock WHERE id = :id");
            $stkStmt->execute([':id' => $sid]);
            $stk = $stkStmt->fetch();
            if ($stk) {
                $curQ = (int)$stk['quantity'];
                $newQ = max(0, $curQ - $lQty);
                $uCost = (float)$stk['purchase_price'] + (float)$stk['expenses'];
                $newCap = $uCost * $newQ;
                $catNote = $un['last_cat'] ?: 'خسارت جنس';
                try {
                    $pdo->prepare("UPDATE stock SET quantity = :nq, capital_amount = :ncap, damaged_qty = :ndmg, is_damaged = 1, damage_notes = :dnote WHERE id = :id")
                        ->execute([
                            ':nq'    => $newQ,
                            ':ncap'  => $newCap,
                            ':ndmg'  => $lQty,
                            ':dnote' => $catNote,
                            ':id'    => $sid
                        ]);
                } catch (Exception $eSync) {
                    $pdo->prepare("UPDATE stock SET quantity = :nq WHERE id = :id")
                        ->execute([':nq' => $newQ, ':id' => $sid]);
                }
            }
        }
    }
} catch (Exception $syncEx) {}

// Handle Add Loss
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_loss') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = _t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!');
    } else {
        $category    = trim($_POST['category'] ?? 'آسیب فیزیکی و شکستگی');
        $amount      = (float)clean_number($_POST['amount'] ?? '0', true);
        $lossDate    = !empty($_POST['loss_date']) ? $_POST['loss_date'] : date('Y-m-d');
        $stockId     = !empty($_POST['stock_id']) ? (int)$_POST['stock_id'] : null;
        $lossQty     = !empty($_POST['loss_qty']) ? max(1, (int)$_POST['loss_qty']) : 1;
        $description = trim($_POST['description'] ?? '');
        $exactNow    = date('Y-m-d H:i:s');

        if ($amount <= 0) {
            $error = _t('Please enter a valid loss amount.', 'لطفاً مبلغ ضرر را به درستی وارد نمایید.', 'مهرباني وکړئ د زیان اندازه سمه ولیکئ.');
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO expenses (expense_type, category, amount, expense_date, description, stock_id, loss_qty, created_by, created_at) 
                                       VALUES ('ضرر', :cat, :amt, :ldate, :desc, :sid, :lqty, :uid, :cdate)");
                $stmt->execute([
                    ':cat'   => $category,
                    ':amt'   => $amount,
                    ':ldate' => $lossDate,
                    ':desc'  => $description,
                    ':sid'   => $stockId,
                    ':lqty'  => $lossQty,
                    ':uid'   => $currentUser['id'],
                    ':cdate' => $exactNow
                ]);
            } catch (Exception $insEx) {
                $stmt = $pdo->prepare("INSERT INTO expenses (category, amount, expense_date, description, created_by, created_at) 
                                       VALUES (:cat, :amt, :ldate, :desc, :uid, :cdate)");
                $stmt->execute([
                    ':cat'   => $category,
                    ':amt'   => $amount,
                    ':ldate' => $lossDate,
                    ':desc'  => $description,
                    ':uid'   => $currentUser['id'],
                    ':cdate' => $exactNow
                ]);
            }

            if ($stockId > 0) {
                $stockLossAction = $_POST['stock_loss_action'] ?? 'strike';

                $pStmt = $pdo->prepare("SELECT * FROM stock WHERE id = :id");
                $pStmt->execute([':id' => $stockId]);
                $stk = $pStmt->fetch();

                if ($stk) {
                    $sName = $stk['name'] ?? "#{$stockId}";
                    $curQty = (int)$stk['quantity'];
                    $curDamaged = (int)($stk['damaged_qty'] ?? 0);
                    $newHealthyQty = max(0, $curQty - $lossQty);
                    $newDamagedQty = $curDamaged + $lossQty;
                    $unitCost = (float)$stk['purchase_price'] + (float)$stk['expenses'];
                    $newCapital = $unitCost * $newHealthyQty;

                    if ($stockLossAction === 'delete') {
                        try {
                            try { $pdo->prepare("UPDATE sale_items SET stock_id = NULL WHERE stock_id = :id")->execute([':id' => $stockId]); } catch (Exception $e1) {}
                            $pdo->prepare("DELETE FROM stock WHERE id = :id")->execute([':id' => $stockId]);
                            log_activity($currentUser['id'], 'حذف جنس ضایع‌شده از گدام', "حذف کامل جنس «{$sName}» بابت ثبت ضرر");
                        } catch (Exception $delEx) {}
                    } else {
                        $damageNote = $category . (!empty($description) ? (' - ' . $description) : '');
                        $deducted = false;

                        try {
                            $updStmt = $pdo->prepare("UPDATE stock 
                                           SET quantity = :new_qty,
                                               capital_amount = :new_cap,
                                               damaged_qty = :new_dmg,
                                               is_damaged = 1,
                                               damage_notes = :dnote
                                           WHERE id = :id");
                            $updStmt->execute([
                                ':new_qty' => $newHealthyQty,
                                ':new_cap' => $newCapital,
                                ':new_dmg' => $newDamagedQty,
                                ':dnote'   => $damageNote,
                                ':id'      => $stockId
                            ]);
                            $deducted = true;
                        } catch (Exception $upEx1) {
                            try {
                                $pdo->prepare("UPDATE stock SET quantity = :new_qty, capital_amount = :new_cap, is_damaged = 1 WHERE id = :id")
                                    ->execute([':new_qty' => $newHealthyQty, ':new_cap' => $newCapital, ':id' => $stockId]);
                                $deducted = true;
                            } catch (Exception $upEx2) {
                                try {
                                    $pdo->prepare("UPDATE stock SET quantity = :new_qty WHERE id = :id")
                                        ->execute([':new_qty' => $newHealthyQty, ':id' => $stockId]);
                                    $deducted = true;
                                } catch (Exception $upEx3) {}
                            }
                        }

                        if ($deducted) {
                            log_activity($currentUser['id'], 'کسر موجودی بابت خسارت', "کسر {$lossQty} عدد از جنس «{$sName}» در گدام. موجودی قبلی: {$curQty} -> موجودی فعلی: {$newHealthyQty} عدد");
                        }
                    }
                }
            }

            log_activity($currentUser['id'], 'ثبت ضرر جنس', "ثبت ضرر به مبلغ " . format_money($amount) . " بابت «{$category}»");
            set_flash(_t(
                'Stock loss recorded and deducted from healthy warehouse inventory.',
                'خسارت جنس با موفقیت در بخش «ضرر و خسارات» ثبت گردید و از تعداد موجودی گدام کسر شد.',
                'د توکي تاوان ثبت شو او د ګودام له روغې موجودۍ څخه کم شو.'
            ), 'success');
            redirect(BASE_URL . 'modules/losses.php');
        }
    }
}

// Handle Delete Loss (restore deducted stock qty)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_loss') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash(_t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!'), 'danger');
    } else {
        $delId = (int)($_POST['loss_id'] ?? 0);
        if ($delId > 0) {
            try {
                $expStmt = $pdo->prepare("SELECT stock_id, loss_qty FROM expenses WHERE id = :id");
                $expStmt->execute([':id' => $delId]);
                $expData = $expStmt->fetch();

                if ($expData && !empty($expData['stock_id']) && (int)($expData['loss_qty'] ?? 0) > 0) {
                    $stkId = (int)$expData['stock_id'];
                    $lQty  = (int)$expData['loss_qty'];

                    $stkStmt = $pdo->prepare("SELECT * FROM stock WHERE id = :id");
                    $stkStmt->execute([':id' => $stkId]);
                    $stkItem = $stkStmt->fetch();

                    if ($stkItem) {
                        $restoredQty = (int)$stkItem['quantity'] + $lQty;
                        $restoredDamaged = max(0, (int)($stkItem['damaged_qty'] ?? 0) - $lQty);
                        $isDamaged = ($restoredDamaged > 0) ? 1 : 0;
                        $unitCost = (float)$stkItem['purchase_price'] + (float)$stkItem['expenses'];
                        $restoredCap = $unitCost * $restoredQty;

                        try {
                            $pdo->prepare("UPDATE stock SET quantity = :rqty, capital_amount = :rcap, damaged_qty = :rdmg, is_damaged = :isdmg WHERE id = :id")
                                ->execute([
                                    ':rqty'  => $restoredQty,
                                    ':rcap'  => $restoredCap,
                                    ':rdmg'  => $restoredDamaged,
                                    ':isdmg' => $isDamaged,
                                    ':id'    => $stkId
                                ]);
                        } catch (Exception $rstEx) {
                            try {
                                $pdo->prepare("UPDATE stock SET quantity = :rqty WHERE id = :id")
                                    ->execute([':rqty' => $restoredQty, ':id' => $stkId]);
                            } catch (Exception $rstEx2) {}
                        }
                    }
                }

                $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = :id");
                $stmt->execute([':id' => $delId]);
                log_activity($currentUser['id'], 'حذف ضرر جنس', "حذف رکورد ضرر شناسه {$delId} و بازگرداندن تعداد به موجودی سالم گدام");
                set_flash(_t(
                    'Loss record deleted and deducted units restored to healthy stock.',
                    'رکورد ضرر حذف شد و تعداد کسر شده مجدداً به موجودی سالم گدام اضافه گردید.',
                    'د زیان ریکارډ ړنګ شو او کم شوي توکي بېرته روغې موجودۍ ته اضافه شول.'
                ), 'success');
            } catch (Exception $e) {
                set_flash(_t('Error deleting loss record: ', 'خطا در حذف رکورد ضرر: ', 'د زیان په ړنګولو کې تېروتنه: ') . $e->getMessage(), 'danger');
            }
        }
    }
    redirect(BASE_URL . 'modules/losses.php');
}

// Filter parameters
$catFilter  = trim($_GET['category'] ?? '');
$dateFrom   = trim($_GET['date_from'] ?? '');
$dateTo     = trim($_GET['date_to'] ?? '');

$where = [];
$params = [];

$hasExpenseType = true;
try {
    $pdo->query("SELECT expense_type FROM expenses LIMIT 1");
    $where[] = "e.expense_type = 'ضرر'";
} catch (Exception $e) {
    $hasExpenseType = false;
    $where[] = "1=1";
}

if ($catFilter !== '') {
    $where[] = "e.category = :cat";
    $params[':cat'] = $catFilter;
}
if ($dateFrom !== '') {
    $where[] = "e.expense_date >= :dfrom";
    $params[':dfrom'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = "e.expense_date <= :dto";
    $params[':dto'] = $dateTo;
}

$whereSql = "WHERE " . implode(" AND ", $where);

$losses = [];
try {
    $sql = "SELECT e.*, u.fullname as user_name, s.name as product_name 
            FROM expenses e 
            LEFT JOIN users u ON e.created_by = u.id 
            LEFT JOIN stock s ON e.stock_id = s.id 
            {$whereSql} 
            ORDER BY e.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $losses = $stmt->fetchAll();
} catch (Exception $queryEx) {
    try {
        $sqlFallback = "SELECT e.*, u.fullname as user_name, '' as product_name 
                        FROM expenses e 
                        LEFT JOIN users u ON e.created_by = u.id 
                        {$whereSql} 
                        ORDER BY e.id DESC";
        $stmt = $pdo->prepare($sqlFallback);
        $stmt->execute($params);
        $losses = $stmt->fetchAll();
    } catch (Exception $ex2) {
        $losses = [];
    }
}

$totalLossAll = 0.0;
$totalLossMonth = 0.0;
$totalLossToday = 0.0;

try {
    if ($hasExpenseType) {
        $totalLossAll = (float)($pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_type = 'ضرر'")->fetchColumn());
        
        $curMonth = date('Y-m');
        $stmtM = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_type = 'ضرر' AND (expense_date LIKE ? OR (expense_date IS NULL AND created_at LIKE ?))");
        $stmtM->execute([$curMonth . '%', $curMonth . '%']);
        $totalLossMonth = (float)$stmtM->fetchColumn();

        $curToday = date('Y-m-d');
        $stmtT = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_type = 'ضرر' AND (expense_date = ? OR (expense_date IS NULL AND (created_at LIKE ? OR DATE(created_at) = ?)))");
        $stmtT->execute([$curToday, $curToday . '%', $curToday]);
        $totalLossToday = (float)$stmtT->fetchColumn();
    }
} catch (Exception $metEx) {}

$stockItems = [];
$preselectedStockId = (int)($_GET['stock_id'] ?? 0);
try {
    $stockItems = $pdo->query("SELECT id, name, specifications, quantity, purchase_price, expenses FROM stock ORDER BY name ASC")->fetchAll();
} catch (Exception $stkEx) {
    try {
        $stockItems = $pdo->query("SELECT id, name, quantity, purchase_price, 0 as expenses, '' as specifications FROM stock ORDER BY name ASC")->fetchAll();
    } catch (Exception $stkEx2) {}
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="font-size: 20px; font-weight: 800; color: #991b1b; margin: 0; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-triangle-exclamation text-danger"></i>
                <?= _t('Damaged Goods & Inventory Losses', 'مدیریت ضرر و خسارات اجناس (تفکیک شده از مصارف)', 'د توکو د زیانونو او تاوانونو مدیریت (له لګښتونو جلا)') ?>
            </h1>
            <p style="font-size: 13px; color: #64748b; margin: 4px 0 0 0;">
                <?= _t('Log inventory damages caused by physical breakage, technical defects, expiration, price drops, or missing stock.', 'ثبت خسارات ناشی از آسیب فیزیکی، نقص فنی، تاریخ‌گذشتگی، افت قیمت یا مفقودی اجناس گدام', 'د فزیکي زیان، تخنیکي عیب، تاریخ تېرېدو، د بیې لوېدو او ورکېدو زیانونه ثبتول.') ?>
            </p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="<?= BASE_URL ?>modules/expenses.php" class="btn btn-secondary" style="padding: 8px 14px;">
                <i class="fa-solid fa-wallet ml-1"></i> <?= _t('Go to Expenses', 'رفتن به مصارف دکان', 'لګښتونو ته تګ') ?>
            </a>
            <button onclick="window.print()" class="btn btn-secondary" style="padding: 8px 14px;">
                <i class="fa-solid fa-print ml-1"></i> <?= __('print_btn') ?>
            </button>
        </div>
    </div>
</div>

<!-- LOSS METRICS -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= __('today_recorded_loss') ?></span>
            <div class="stat-icon rose"><i class="fa-solid fa-calendar-day"></i></div>
        </div>
        <div class="stat-value" style="color: #dc2626;"><?= format_money($totalLossToday) ?></div>
        <div class="stat-desc"><?= __('date') ?>: <?= to_persian_num(date('Y/m/d')) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= __('monthly_loss') ?></span>
            <div class="stat-icon amber"><i class="fa-solid fa-calendar-days"></i></div>
        </div>
        <div class="stat-value" style="color: #ea580c;"><?= format_money($totalLossMonth) ?></div>
        <div class="stat-desc"><?= __('monthly_loss') ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title"><?= __('all_time_loss') ?></span>
            <div class="stat-icon purple"><i class="fa-solid fa-chart-pie"></i></div>
        </div>
        <div class="stat-value" style="color: #7e22ce;"><?= format_money($totalLossAll) ?></div>
        <div class="stat-desc"><?= __('card_shop_capital_desc') ?></div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    <!-- Add Loss Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title" style="color: #991b1b;">
                <i class="fa-solid fa-circle-minus ml-1"></i> <?= __('add_loss_title') ?>
            </h3>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_loss">

            <div class="form-group">
                <label class="form-label" for="category"><?= __('loss_reason') ?> <span style="color: #ef4444;">*</span></label>
                <select name="category" id="category" class="form-control" required>
                    <option value="آسیب فیزیکی و شکستگی"><?= display_loss_reason('آسیب فیزیکی و شکستگی') ?></option>
                    <option value="نقص فنی و کارخانه"><?= display_loss_reason('نقص فنی و کارخانه') ?></option>
                    <option value="آسیب حمل‌ونقل و آب‌خوردگی"><?= display_loss_reason('آسیب حمل‌ونقل و آب‌خوردگی') ?></option>
                    <option value="تاریخ‌گذشته و فاسد"><?= display_loss_reason('تاریخ‌گذشته و فاسد') ?></option>
                    <option value="افت قیمت شدید جنس"><?= display_loss_reason('افت قیمت شدید جنس') ?></option>
                    <option value="مفقودی و کسری گدام"><?= display_loss_reason('مفقودی و کسری گدام') ?></option>
                    <option value="سایر خسارات اجناس"><?= display_loss_reason('سایر خسارات اجناس') ?></option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="stock_id">
                    <?= __('select_stock_for_loss') ?>
                </label>
                <select name="stock_id" id="stock_id" class="form-control" onchange="autoFillPrice(this)">
                    <option value=""><?= __('no_specific_item') ?></option>
                    <?php foreach ($stockItems as $si): 
                        $unitCost = (float)$si['purchase_price'] + (float)$si['expenses'];
                        $isSel = ($preselectedStockId === (int)$si['id']);
                        $dispSiName = display_seeded_text($si['name']);
                    ?>
                        <option value="<?= $si['id'] ?>" 
                                data-price="<?= (float)$si['purchase_price'] ?>"
                                data-cost="<?= $unitCost ?>"
                                data-qty="<?= (int)$si['quantity'] ?>"
                                data-name="<?= sanitize($dispSiName) ?>"
                                <?= $isSel ? 'selected' : '' ?>>
                            <?= sanitize($dispSiName) ?> (<?= __('stock_inventory') ?>: <?= $currentLang === 'en' ? $si['quantity'] : to_persian_num($si['quantity']) ?> <?= __('pieces') ?> | <?= __('purchase_price') ?>: <?= format_money($si['purchase_price'], false) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div id="stockLiveFeedback" style="display: none; margin-top: 8px; padding: 8px 12px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; font-size: 12px; color: #166534; font-weight: 700;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group">
                    <label class="form-label" for="amount"><?= sprintf(__('total_loss_amount'), get_currency_label()) ?> <span style="color: #ef4444;">*</span></label>
                    <input type="number" step="any" min="1" id="amount" name="amount" class="form-control" required placeholder="0" style="font-weight: bold; color: #dc2626;">
                </div>
                <div class="form-group">
                    <label class="form-label" for="loss_qty"><?= __('lost_quantity') ?></label>
                    <input type="number" min="1" id="loss_qty" name="loss_qty" class="form-control" value="1">
                </div>
            </div>

            <div id="stockActionBox" style="background: #fff7ed; border: 1.5px solid #fed7aa; border-radius: 10px; padding: 12px; margin-bottom: 14px;">
                <label style="font-weight: 800; font-size: 12.5px; color: #9a3412; display: block; margin-bottom: 8px;">
                    <i class="fa-solid fa-boxes-stacked ml-1"></i> <?= _t('Warehouse Stock Handling:', 'وضعیت و تکلیف جنس در گدام (استاک):', 'په ګودام کې د توکي وضعیت:') ?>
                </label>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12.5px; cursor: pointer; color: #1e293b;">
                        <input type="radio" name="stock_loss_action" value="strike" checked style="margin-top: 3px;">
                        <span>
                            <?= _t(
                                '<strong>Deduct from healthy stock & mark damaged units</strong> (Reduces active sellable quantity and warehouse asset value while flagging lost qty).',
                                '<strong>کسر از موجودی سالم و تفکیک ضایعات در گدام</strong> (تعداد ضرر از موجودی سالم و ارزش گدام کسر شده و به صورت تفکیک‌شده نمایش داده می‌شود).',
                                '<strong>له روغې موجودۍ کمول او د تاوان جلا کول</strong> (د تاواني توکو شمېر له روغې موجودۍ کمېږي او جلا ښودل کېږي).'
                            ) ?>
                        </span>
                    </label>
                    <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12.5px; cursor: pointer; color: #991b1b;">
                        <input type="radio" name="stock_loss_action" value="delete" style="margin-top: 3px;">
                        <span>
                            <?= _t(
                                '<strong>Permanently remove item from warehouse</strong> (Use only if all units are lost and zero stock remains).',
                                '<strong>حذف فوری و کامل این قلم جنس از گدام</strong> (فقط در صورتی که تمام موجودی تلف شده باشد).',
                                '<strong>له ګودام څخه د توکي بشپړ ړنګول</strong> (یوازې هغه وخت چې ټول توکي ضایع شوي وي).'
                            ) ?>
                        </span>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="loss_date"><?= _t('Loss Date:', 'تاریخ وقوع خسارت:', 'د زیان نېټه:') ?></label>
                <input type="date" id="loss_date" name="loss_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="description"><?= _t('Damage Details / Cause:', 'شرح جزئیات و علت خسارت:', 'د زیان تشریح او لامل:') ?></label>
                <textarea id="description" name="description" class="form-control" rows="2" placeholder="<?= _t('Describe what happened (e.g., damaged during transit or handling)...', 'توضیح دهید چطور خسارت وارد شد (مثلاً: آسیب در حمل‌ونقل یا انبارداری)...', 'تشریح کړئ چې زیان څنګه رامنځته شو (لکه: د لېږد پر مهال زیان)...') ?>"></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; background: #dc2626; border-color: #dc2626; padding: 10px;">
                <i class="fa-solid fa-check ml-1"></i> <?= _t('Record Loss Entry', 'ثبت نهایی ضرر جنس', 'زیان ثبتول') ?>
            </button>
        </form>
    </div>

    <!-- Losses List Table -->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <h3 class="card-title">
                <i class="fa-solid fa-list ml-1"></i> <?= _t('Recorded Losses History', 'تاریخچه ضررها و خسارات ثبت شده', 'د ثبت شوو زیانونو تاریخچه') ?>
            </h3>
            <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 12px;">
                <?= to_persian_num(count($losses)) ?> <?= _t('records', 'مورد خسارت', 'ریکارډونه') ?>
            </span>
        </div>

        <!-- FILTER -->
        <form method="GET" action="" style="background: #f8fafc; padding: 10px; border-radius: 10px; margin-bottom: 14px; display: flex; gap: 8px; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 1; min-width: 130px;">
                <label style="font-size: 11px; font-weight: 700; color: #64748b;"><?= __('loss_reason') ?>:</label>
                <select name="category" class="form-control" style="font-size: 12px; padding: 6px;">
                    <option value=""><?= _t('All Reasons', 'همه علت‌ها', 'ټول لاملونه') ?></option>
                    <option value="آسیب فیزیکی و شکستگی" <?= $catFilter === 'آسیب فیزیکی و شکستگی' ? 'selected' : '' ?>><?= display_loss_reason('آسیب فیزیکی و شکستگی') ?></option>
                    <option value="نقص فنی و کارخانه" <?= $catFilter === 'نقص فنی و کارخانه' ? 'selected' : '' ?>><?= display_loss_reason('نقص فنی و کارخانه') ?></option>
                    <option value="آسیب حمل‌ونقل و آب‌خوردگی" <?= $catFilter === 'آسیب حمل‌ونقل و آب‌خوردگی' ? 'selected' : '' ?>><?= display_loss_reason('آسیب حمل‌ونقل و آب‌خوردگی') ?></option>
                    <option value="تاریخ‌گذشته و فاسد" <?= $catFilter === 'تاریخ‌گذشته و فاسد' ? 'selected' : '' ?>><?= display_loss_reason('تاریخ‌گذشته و فاسد') ?></option>
                    <option value="افت قیمت شدید جنس" <?= $catFilter === 'افت قیمت شدید جنس' ? 'selected' : '' ?>><?= display_loss_reason('افت قیمت شدید جنس') ?></option>
                    <option value="مفقودی و کسری گدام" <?= $catFilter === 'مفقودی و کسری گدام' ? 'selected' : '' ?>><?= display_loss_reason('مفقودی و کسری گدام') ?></option>
                </select>
            </div>
            <div style="flex: 1; min-width: 120px;">
                <label style="font-size: 11px; font-weight: 700; color: #64748b;"><?= __('report_start_date') ?></label>
                <input type="date" name="date_from" class="form-control" style="font-size: 12px; padding: 6px;" value="<?= sanitize($dateFrom) ?>">
            </div>
            <div style="flex: 1; min-width: 120px;">
                <label style="font-size: 11px; font-weight: 700; color: #64748b;"><?= __('report_end_date') ?></label>
                <input type="date" name="date_to" class="form-control" style="font-size: 12px; padding: 6px;" value="<?= sanitize($dateTo) ?>">
            </div>
            <button type="submit" class="btn btn-sm btn-primary" style="height: 35px; padding: 0 12px;"><?= __('filter') ?></button>
            <a href="<?= BASE_URL ?>modules/losses.php" class="btn btn-sm btn-secondary" style="height: 35px; padding: 0 10px;" title="<?= _t('Clear Filter', 'حذف فیلتر', 'فلټر پاکول') ?>"><i class="fa-solid fa-rotate-left"></i></a>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">#</th>
                        <th><?= __('loss_reason') ?></th>
                        <th><?= __('product_name') ?></th>
                        <th style="text-align: center;"><?= __('quantity') ?></th>
                        <th style="text-align: center;"><?= _t('Loss Amount', 'مبلغ ضرر', 'د زیان اندازه') ?></th>
                        <th><?= __('date') ?></th>
                        <th><?= __('description') ?></th>
                        <th><?= _t('Recorded By', 'ثبت‌کننده', 'ثبتوونکی') ?></th>
                        <th style="width: 60px; text-align: center;"><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($losses)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 30px; color: #94a3b8;">
                                <i class="fa-solid fa-shield-halved" style="font-size: 28px; display: block; margin-bottom: 6px; color: #cbd5e1;"></i>
                                <?= _t('No loss records found.', 'هیچ موردی برای ضرر و خسارت اجناس یافت نشد.', 'د زیان هیڅ ریکارډ ونه موندل شو.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($losses as $idx => $ls): ?>
                            <tr>
                                <td style="text-align: center; font-weight: 700; color: #64748b;"><?= to_persian_num($idx + 1) ?></td>
                                <td>
                                    <span class="badge" style="background: #fee2e2; color: #991b1b; font-weight: 700;">
                                        <?= sanitize(display_loss_reason($ls['category'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= sanitize(!empty($ls['product_name']) ? display_seeded_text($ls['product_name']) : _t('General / Unlinked Item', 'جنس متفرقه / نامشخص', 'عمومي / ناڅرګند توکی')) ?>
                                </td>
                                <td style="text-align: center; font-weight: 700;">
                                    <?= display_qty_unit((int)($ls['loss_qty'] ?: 1)) ?>
                                </td>
                                <td style="text-align: center; font-weight: 800; color: #dc2626;">
                                    <?= format_money($ls['amount'], false) ?>
                                </td>
                                <td style="font-size: 12px; color: #64748b;">
                                    <?= sanitize(to_persian_num($ls['expense_date'])) ?>
                                </td>
                                <td style="font-size: 12px; color: #475569; max-width: 180px;">
                                    <?= sanitize($ls['description'] ?: '-') ?>
                                </td>
                                <td style="font-size: 12px; color: #64748b;">
                                    <?= sanitize(display_user_fullname($ls['user_name'] ?: _t('System', 'سیستم', 'سیسټم'))) ?>
                                </td>
                                <td style="text-align: center;">
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm(<?= json_encode(_t('Are you sure you want to delete this loss record?', 'آیا از حذف این رکورد ضرر مطمئن هستید؟', 'ایا تاسو د دې زیان ریکارډ په ړنګولو ډاډه یاست؟')) ?>);">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_loss">
                                        <input type="hidden" name="loss_id" value="<?= $ls['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" style="padding: 3px 8px;" title="<?= __('delete') ?>">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const LOSS_CURRENCY = <?= json_encode(get_currency_label()) ?>;
const LOSS_TXT_CURRENT = <?= json_encode(_t('Current Warehouse Stock:', 'موجودی فعلی در گدام:', 'په ګودام کې اوسنۍ موجودي:')) ?>;
const LOSS_TXT_UNITS = <?= json_encode(_t(' units', ' عدد', ' دانې')) ?>;
const LOSS_TXT_WARN = <?= json_encode(_t('Warning: Damaged qty exceeds available stock! Stock will drop to 0.', 'هشدار: تعداد ضایع شده بیشتر از موجودی گدام است! موجودی گدام به صفر کاهش می‌یابد.', 'خبرداری: تاواني شمېر له موجودۍ ډېر دی! موجودي به صفر شي.')) ?>;
const LOSS_TXT_COST = <?= json_encode(_t('Unit Cost:', 'قیمت تمام‌شد:', 'اصلي بیه:')) ?>;
const LOSS_TXT_REMAIN = <?= json_encode(_t('Remaining Healthy Stock:', 'موجودی پس از کسر خسارت:', 'پاتې روغه موجودي:')) ?>;

function autoFillPrice(sel) {
    var opt = sel.options[sel.selectedIndex];
    var fb = document.getElementById('stockLiveFeedback');
    var lossQtyInput = document.getElementById('loss_qty');
    var amountInput = document.getElementById('amount');
    
    if (!opt || !opt.value) {
        if (fb) fb.style.display = 'none';
        return;
    }

    var price = parseFloat(opt.getAttribute('data-price') || 0);
    var cost = parseFloat(opt.getAttribute('data-cost') || price);
    var currentQty = parseInt(opt.getAttribute('data-qty') || 0);
    var lossQty = parseInt(lossQtyInput.value || 1);
    if (lossQty < 1) lossQty = 1;

    if (cost > 0) {
        amountInput.value = Math.round(cost * lossQty);
    }

    var remaining = Math.max(0, currentQty - lossQty);

    if (fb) {
        fb.style.display = 'block';
        if (lossQty > currentQty) {
            fb.style.background = '#fef2f2';
            fb.style.borderColor = '#fca5a5';
            fb.style.color = '#991b1b';
            fb.innerHTML = '<i class="fa-solid fa-triangle-exclamation ml-1"></i> ' +
                LOSS_TXT_CURRENT + ' <strong>' + currentQty + LOSS_TXT_UNITS + '</strong> | ' +
                '<span style="color: #dc2626;">' + LOSS_TXT_WARN + '</span>';
        } else {
            fb.style.background = '#f0fdf4';
            fb.style.borderColor = '#bbf7d0';
            fb.style.color = '#166534';
            fb.innerHTML = '<i class="fa-solid fa-boxes-stacked ml-1"></i> ' +
                LOSS_TXT_CURRENT + ' <strong>' + currentQty + LOSS_TXT_UNITS + '</strong> | ' +
                LOSS_TXT_COST + ' <strong>' + appNum(cost,0) + ' ' + LOSS_CURRENCY + '</strong> | ' +
                LOSS_TXT_REMAIN + ' <strong style="color: #047857; font-size: 13px;">' + remaining + LOSS_TXT_UNITS + '</strong>';
        }
    }
}

document.getElementById('loss_qty')?.addEventListener('input', function() {
    var sel = document.getElementById('stock_id');
    if (sel && sel.selectedIndex > 0) autoFillPrice(sel);
});

document.addEventListener('DOMContentLoaded', function() {
    var sel = document.getElementById('stock_id');
    if (sel && sel.selectedIndex > 0) {
        autoFillPrice(sel);
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
