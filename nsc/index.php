<?php
/**
 * NSC - Business & Inventory Management System
 * Main Executive Dashboard (Peymen Bento Layout)
 */

$pageTitle = 'داشبورد عمومی دکان';
require_once __DIR__ . '/includes/header.php';

// Real accounting metrics (unchanged business logic)
$metrics = get_dashboard_metrics();

// Fetch low stock items (quantity <= 3)
$lowStockStmt = $pdo->query("SELECT s.*, c.name as category_name
                             FROM stock s
                             LEFT JOIN categories c ON s.category_id = c.id
                             WHERE s.quantity <= 3
                             ORDER BY s.quantity ASC LIMIT 4");
$lowStockItems = $lowStockStmt->fetchAll();

// Fetch Mudaraba contracts for dashboard display
$mudarabaContracts = $pdo->query("SELECT * FROM mudaraba_contracts ORDER BY id DESC")->fetchAll();
$totalMudarabaActiveCap = 0;
$activeMudarabaCount = 0;
foreach ($mudarabaContracts as $mc) {
    if ($mc['status'] === 'active') {
        $totalMudarabaActiveCap += (float)$mc['capital_amount'];
        $activeMudarabaCount++;
    }
}

// Fetch latest sales
$recentSalesStmt = $pdo->query("SELECT s.*, u.fullname as staff_name
                                FROM sales s
                                LEFT JOIN users u ON s.created_by = u.id
                                ORDER BY s.id DESC LIMIT 5");
$recentSales = $recentSalesStmt->fetchAll();

// Healthy stock percentage for bottom dark navy card ring
$totalUnitsAll = $metrics['total_items_count'] + $metrics['damaged_items_count'];
$healthyStockPct = ($totalUnitsAll > 0)
    ? (int)round(($metrics['total_items_count'] / $totalUnitsAll) * 100)
    : 100;

// Real SQLite Chart Series for Day / Week / Month / Year
$chartData = [
    'day'   => ['labels' => [], 'values' => [], 'total' => 0],
    'week'  => ['labels' => [], 'values' => [], 'total' => 0],
    'month' => ['labels' => [], 'values' => [], 'total' => 0],
    'year'  => ['labels' => [], 'values' => [], 'total' => 0],
];

// 1) Day: 6 4-hour intervals for today
$todayYmd = date('Y-m-d');
for ($b = 0; $b < 6; $b++) {
    $hStart = sprintf('%02d:00:00', $b * 4);
    $hEnd   = sprintf('%02d:59:59', $b * 4 + 3);
    $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as amt FROM sales WHERE created_at BETWEEN :s AND :e");
    $st->execute([':s' => $todayYmd . ' ' . $hStart, ':e' => $todayYmd . ' ' . $hEnd]);
    $val = (float)($st->fetch()['amt'] ?? 0);
    $chartData['day']['labels'][] = sprintf('%02dh', $b * 4);
    $chartData['day']['values'][] = $val;
    $chartData['day']['total'] += $val;
}

// 2) Week: last 6 days
for ($d = 5; $d >= 0; $d--) {
    $dayDate = date('Y-m-d', strtotime("-{$d} days"));
    $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as amt FROM sales WHERE created_at BETWEEN :s AND :e");
    $st->execute([':s' => $dayDate . ' 00:00:00', ':e' => $dayDate . ' 23:59:59']);
    $val = (float)($st->fetch()['amt'] ?? 0);
    $chartData['week']['labels'][] = date('D', strtotime($dayDate));
    $chartData['week']['values'][] = $val;
    $chartData['week']['total'] += $val;
}

// 3) Month: last 6 months
for ($m = 5; $m >= 0; $m--) {
    $ym = date('Y-m', strtotime("-{$m} months"));
    $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as amt FROM sales WHERE strftime('%Y-%m', created_at) = :ym");
    $st->execute([':ym' => $ym]);
    $val = (float)($st->fetch()['amt'] ?? 0);
    $chartData['month']['labels'][] = date('M', strtotime($ym . '-01'));
    $chartData['month']['values'][] = $val;
    $chartData['month']['total'] += $val;
}

// 4) Year: last 5 years
$curYear = (int)date('Y');
for ($y = $curYear - 4; $y <= $curYear; $y++) {
    $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as amt FROM sales WHERE strftime('%Y', created_at) = :yr");
    $st->execute([':yr' => (string)$y]);
    $val = (float)($st->fetch()['amt'] ?? 0);
    $chartData['year']['labels'][] = (string)$y;
    $chartData['year']['values'][] = $val;
    $chartData['year']['total'] += $val;
}

// Pre-format labels for JS display
$chartFormatted = [];
foreach ($chartData as $period => $pd) {
    $chartFormatted[$period] = [
        'labels' => array_map(fn($l) => $currentLang === 'en' ? $l : to_persian_num($l), $pd['labels']),
        'values' => $pd['values'],
        'total_formatted' => format_money($pd['total'])
    ];
}
?>

<!-- Peymen 2-Column Executive Bento Grid -->
<div class="peymen-bento">
    <!-- LEFT COLUMN -->
    <div class="peymen-left-col">

        <!-- 1. Top 3 KPI Summary Cards -->
        <div class="peymen-kpi-row">
            <a href="<?= BASE_URL ?>modules/stock.php" class="peymen-kpi-card">
                <div class="peymen-kpi-icon">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                <div class="peymen-kpi-label"><?= __('card_stock_value') ?></div>
                <div class="peymen-kpi-value tabular-nums"><?= format_money($metrics['stock_value']) ?></div>
                <div class="peymen-kpi-sub"><?= display_qty_unit($metrics['total_items_count']) ?></div>
            </a>

            <a href="<?= BASE_URL ?>modules/invoices.php" class="peymen-kpi-card">
                <div class="peymen-kpi-icon">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <div class="peymen-kpi-label"><?= __('card_today_sales') ?></div>
                <div class="peymen-kpi-value tabular-nums"><?= format_money($metrics['today_sales']) ?></div>
                <div class="peymen-kpi-sub">
                    <?= __('profit') ?>: <?= format_money($metrics['today_sales_profit']) ?>
                </div>
            </a>

            <a href="<?= BASE_URL ?>modules/debts.php" class="peymen-kpi-card">
                <div class="peymen-kpi-icon">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                </div>
                <div class="peymen-kpi-label"><?= __('card_debts') ?></div>
                <div class="peymen-kpi-value tabular-nums"><?= format_money($metrics['total_outstanding_debts']) ?></div>
                <div class="peymen-kpi-sub"><?= __('collectible_in_market') ?></div>
            </a>
        </div>

        <!-- 2. Middle Split Hero Card (Business Action + Gradient Equity Card) -->
        <div class="peymen-hero-card">
            <div>
                <h3 class="peymen-hero-title"><?= __('hero_title') ?></h3>
                <p class="peymen-hero-desc"><?= __('hero_desc') ?></p>

                <div class="peymen-hero-pills">
                    <span class="peymen-mini-pill">
                        <i class="fa-solid fa-circle-dot" style="color: <?= $metrics['today_net_profit'] >= 0 ? '#16a34a' : '#dc2626' ?>; font-size: 9px;"></i>
                        <span><?= __('today_profit_pill') ?>:</span>
                        <strong class="tabular-nums"><?= format_money($metrics['today_net_profit']) ?></strong>
                    </span>
                    <span class="peymen-mini-pill">
                        <span><?= __('expenses_summary_pill') ?>:</span>
                        <strong class="tabular-nums"><?= format_money($metrics['today_expenses']) ?></strong>
                    </span>
                    <span class="peymen-mini-pill">
                        <span><?= __('losses_summary_pill') ?>:</span>
                        <strong class="tabular-nums"><?= format_money($metrics['today_losses']) ?></strong>
                    </span>
                </div>

                <div class="peymen-hero-actions">
                    <a href="<?= BASE_URL ?>modules/sales.php" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i>
                        <span><?= __('hero_btn_sales') ?></span>
                    </a>
                    <a href="<?= BASE_URL ?>modules/reports.php" class="btn btn-secondary">
                        <span><?= __('hero_btn_reports') ?></span>
                    </a>
                </div>
            </div>

            <div class="peymen-equity-card">
                <div class="peymen-equity-top">
                    <span><?= __('equity_card_label') ?></span>
                </div>
                <div class="peymen-equity-balance tabular-nums">
                    <?= format_money($metrics['total_capital']) ?>
                </div>
                <div class="peymen-equity-footer">
                    <div>
                        <span><?= __('equity_net_profit') ?></span>
                        <strong class="tabular-nums"><?= format_money($metrics['overall_net_profit']) ?></strong>
                    </div>
                    <div style="text-align: <?= $currentDir === 'rtl' ? 'left' : 'right' ?>;">
                        <span><?= __('equity_mudaraba') ?></span>
                        <strong class="tabular-nums"><?= format_money($totalMudarabaActiveCap) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Bottom Two List Cards: Recent Sales + Mudaraba & Stock Alerts -->
        <div class="peymen-lists-row">
            <!-- Recent Sales -->
            <div class="peymen-list-card">
                <div class="peymen-list-header">
                    <h3><?= __('recent_sales_title') ?></h3>
                    <a href="<?= BASE_URL ?>modules/invoices.php" class="peymen-list-link"><?= __('view_all') ?></a>
                </div>
                <div class="peymen-list-items">
                    <?php if (empty($recentSales)): ?>
                        <div style="text-align: center; padding: 18px 8px; color: var(--text-muted); font-size: 12.5px;">
                            <?= __('no_sales_yet') ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentSales as $rs):
                            $isPaidFull = ((float)$rs['remaining_amount'] <= 0);
                            $custDisplay = trim((string)($rs['customer_name'] ?? ''));
                            if ($custDisplay === '' || $custDisplay === 'مشتری عمومی') {
                                $custDisplay = __('customer') . ' #' . sanitize($rs['invoice_no']);
                            } else {
                                $custDisplay = display_seeded_text($custDisplay);
                            }
                        ?>
                            <a href="<?= BASE_URL ?>print/invoice.php?id=<?= (int)$rs['id'] ?>" target="_blank" class="peymen-list-row">
                                <div class="peymen-row-left">
                                    <div class="peymen-row-avatar">
                                        <i class="fa-solid fa-receipt"></i>
                                    </div>
                                    <div class="peymen-row-info">
                                        <div class="peymen-row-title"><?= sanitize($custDisplay) ?></div>
                                        <div class="peymen-row-sub"><?= format_date($rs['created_at']) ?></div>
                                    </div>
                                </div>
                                <span class="peymen-amount-pill tabular-nums <?= $isPaidFull ? 'positive' : 'negative' ?>">
                                    +<?= format_money($rs['total_amount'], false) ?> <?= __currency() ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Mudaraba & Low Stock Alerts -->
            <div class="peymen-list-card">
                <div class="peymen-list-header">
                    <h3><?= __('mudaraba_and_alerts_title') ?></h3>
                    <a href="<?= BASE_URL ?>modules/mudaraba.php" class="peymen-list-link"><?= __('manage') ?></a>
                </div>

                <?php if (is_feature_locked('low_stock_alert')): ?>
                    <div class="locked-blur-wrapper">
                        <div class="locked-blur-content" style="padding: 12px;">
                            <div class="peymen-list-row">
                                <div class="peymen-row-left">
                                    <div class="peymen-row-avatar"><i class="fa-solid fa-box"></i></div>
                                    <div class="peymen-row-info">
                                        <div class="peymen-row-title"><?= __('low_stock_warning') ?></div>
                                        <div class="peymen-row-sub"><?= __('warehouse_loc_label') ?></div>
                                    </div>
                                </div>
                                <span class="peymen-amount-pill negative">1</span>
                            </div>
                        </div>
                        <div class="locked-overlay-card">
                            <h4><i class="fa-solid fa-lock"></i> <?= __('feature_locked_title') ?></h4>
                            <p class="en-notice"><?= _t('Controlled exclusively via Office 3 Admin Panel.', 'کنترول شده از طریق پنل دفتر سه.', 'د دفتر سه لخوا کنترول شوی.') ?></p>
                            <button type="button" onclick="showLockModal('low_stock_alert', 'Low Stock Alerts', 'هشدار کمبود موجودی');" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-shield-halved"></i> <?= _t('Protected by Office 3', 'مدیریت در دفتر سه', 'دفتر سه کنترول') ?>
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="peymen-list-items">
                        <?php foreach (array_slice($mudarabaContracts, 0, 2) as $mc): ?>
                            <a href="<?= BASE_URL ?>modules/mudaraba.php" class="peymen-list-row">
                                <div class="peymen-row-left">
                                    <div class="peymen-row-avatar" style="background: #eef2ff; color: #5271ff;">
                                        <i class="fa-solid fa-handshake"></i>
                                    </div>
                                    <div class="peymen-row-info">
                                        <div class="peymen-row-title"><?= sanitize(display_seeded_text($mc['partner_name'])) ?></div>
                                        <div class="peymen-row-sub"><?= sanitize(display_seeded_text($mc['project_title'])) ?></div>
                                    </div>
                                </div>
                                <span class="peymen-amount-pill positive tabular-nums">
                                    <?= format_money($mc['capital_amount'], false) ?>
                                </span>
                            </a>
                        <?php endforeach; ?>

                        <?php if (!empty($lowStockItems)): ?>
                            <?php foreach (array_slice($lowStockItems, 0, 3) as $lItem): ?>
                                <a href="<?= BASE_URL ?>modules/stock.php?filter=low" class="peymen-list-row">
                                    <div class="peymen-row-left">
                                        <div class="peymen-row-avatar" style="background: #ffe8e8; color: #dc2626;">
                                            <i class="fa-solid fa-box-open"></i>
                                        </div>
                                        <div class="peymen-row-info">
                                            <div class="peymen-row-title"><?= sanitize(display_seeded_text($lItem['name'])) ?></div>
                                            <div class="peymen-row-sub"><?= sanitize(display_stock_location($lItem['warehouse_location'] ?? '')) ?></div>
                                        </div>
                                    </div>
                                    <span class="peymen-amount-pill negative tabular-nums">
                                        <?= display_qty_unit($lItem['quantity']) ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        <?php elseif (empty($mudarabaContracts)): ?>
                            <div style="text-align: center; padding: 18px 8px; color: #15803d; font-size: 12.5px;">
                                <i class="fa-solid fa-circle-check ml-1"></i> <?= __('no_low_stock') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- RIGHT COLUMN -->
    <div class="peymen-right-col">
        <!-- 0. Customer Demo Link (share with a customer / shop owner) -->
        <?php
        $demoProto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $demoHost  = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $demoShareUrl = $demoProto . '://' . $demoHost . BASE_URL . 'demo.php';
        $demoIsOn  = get_setting('demo_enabled', '1') === '1';
        ?>
        <div class="card" style="margin-bottom: 14px; padding: 14px 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 8px;">
                <div style="display: flex; align-items: center; gap: 9px;">
                    <span style="width: 30px; height: 30px; border-radius: 9px; background: #eef2ff; color: #5271ff; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-share-nodes"></i>
                    </span>
                    <div>
                        <div style="font-size: 13px; font-weight: 800; color: var(--navy-deep, #0e2172);"><?= _t('Customer Demo Link', 'لینک نمایشی برای مشتری', 'د پیرودونکي ډیمو لینک') ?></div>
                        <div style="font-size: 11.5px; color: var(--text-muted);"><?= _t('Share the demo with a shop owner; services & prices are set in Office 3.', 'این لینک را برای مالک دکان بفرستید؛ خدمات و قیمت‌ها از دفتر سه تعیین می‌شود.', 'دا لینک د پلورنځي مالک ته ولېږئ؛ خدمتونه او بیې له دریم دفتر ټاکل کېږي.') ?></div>
                    </div>
                </div>
                <?php if (!$demoIsOn): ?>
                    <span class="badge badge-warning"><?= _t('Disabled', 'غیرفعال', 'بنده') ?></span>
                <?php endif; ?>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <input type="text" id="homeDemoUrl" class="form-control" readonly value="<?= sanitize($demoShareUrl) ?>"
                       style="flex: 1; min-width: 200px; direction: ltr; font-size: 12px;">
                <button type="button" class="btn btn-sm btn-primary" onclick="copyHomeDemoUrl(this)">
                    <i class="fa-solid fa-copy"></i> <?= _t('Copy', 'کاپی', 'کاپي') ?>
                </button>
                <a href="<?= BASE_URL ?>demo.php" target="_blank" class="btn btn-sm btn-secondary">
                    <i class="fa-solid fa-up-right-from-square"></i> <?= _t('Preview', 'نمایش', 'ښودل') ?>
                </a>
            </div>
        </div>

        <!-- 1. Tall Revenue Analytics Wave Card -->
        <div class="peymen-chart-card">
            <div class="peymen-chart-label"><?= __('sales_analytics_title') ?></div>
            <div id="peymenChartTotal" class="peymen-chart-total tabular-nums"><?= sanitize($chartFormatted['month']['total_formatted']) ?></div>

            <div class="peymen-chart-tabs" id="peymenChartTabs">
                <button type="button" class="peymen-chart-tab" data-period="day"><?= __('tab_day') ?></button>
                <button type="button" class="peymen-chart-tab" data-period="week"><?= __('tab_week') ?></button>
                <button type="button" class="peymen-chart-tab active" data-period="month"><?= __('tab_month') ?></button>
                <button type="button" class="peymen-chart-tab" data-period="year"><?= __('tab_year') ?></button>
            </div>

            <div class="peymen-svg-wrap">
                <svg id="peymenWaveSvg" viewBox="0 0 320 148" width="100%" height="148" style="overflow: visible;">
                    <defs>
                        <linearGradient id="peymenWaveGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#5271ff" stop-opacity="0.18"/>
                            <stop offset="100%" stop-color="#5271ff" stop-opacity="0.0"/>
                        </linearGradient>
                    </defs>
                    <path id="peymenWaveArea" d="" fill="url(#peymenWaveGrad)"/>
                    <path id="peymenWaveLine" d="" fill="none" stroke="#0e2172" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <line id="peymenDropLine" x1="0" y1="0" x2="0" y2="136" stroke="#9fb3ff" stroke-width="1.5"/>
                    <circle id="peymenActiveHalo" cx="0" cy="0" r="8" fill="#5271ff" fill-opacity="0.22"/>
                    <circle id="peymenActiveDot" cx="0" cy="0" r="4.5" fill="#0e2172" stroke="#ffffff" stroke-width="2"/>
                </svg>
                <div id="peymenXLabels" class="peymen-x-labels"></div>
            </div>
        </div>

        <!-- 2. Bottom Stacked Deep Royal-Navy Card -->
        <div class="peymen-navy-stack">
            <div class="peymen-navy-layer-2"></div>
            <div class="peymen-navy-layer-1"></div>
            <div class="peymen-navy-card">
                <div>
                    <div class="peymen-navy-sub"><?= __('health_card_subtitle') ?></div>
                    <div class="peymen-navy-title"><?= __('health_card_title') ?></div>
                    <div class="peymen-navy-meta tabular-nums">
                        <?= display_qty_unit($metrics['total_items_count']) ?>
                    </div>
                </div>
                <?php
                    $circR = 34;
                    $circC = 2 * M_PI * $circR;
                    $circDash = $circC * ($healthyStockPct / 100);
                ?>
                <div class="peymen-ring-box">
                    <svg width="88" height="88" viewBox="0 0 88 88" style="transform: rotate(-90deg);">
                        <circle cx="44" cy="44" r="<?= $circR ?>" fill="none" stroke="rgba(255,255,255,0.16)" stroke-width="9"/>
                        <circle cx="44" cy="44" r="<?= $circR ?>" fill="none" stroke="url(#navyRingGrad)" stroke-width="9"
                                stroke-linecap="round"
                                stroke-dasharray="<?= number_format($circDash, 2, '.', '') ?> <?= number_format($circC, 2, '.', '') ?>"/>
                        <defs>
                            <linearGradient id="navyRingGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#9fb3ff"/>
                                <stop offset="100%" stop-color="#5271ff"/>
                            </linearGradient>
                        </defs>
                    </svg>
                    <span class="peymen-ring-val tabular-nums"><?= to_persian_num($healthyStockPct) ?>%</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var chartSeries = <?= json_encode($chartFormatted) ?>;
    var activePeriod = 'month';
    var activeIdx = null;

    function buildSmoothPath(pts) {
        if (!pts.length) return '';
        var d = 'M ' + pts[0].x.toFixed(1) + ' ' + pts[0].y.toFixed(1);
        for (var i = 0; i < pts.length - 1; i++) {
            var p0 = pts[i];
            var p1 = pts[i + 1];
            var cx = (p0.x + p1.x) / 2;
            d += ' C ' + cx.toFixed(1) + ' ' + p0.y.toFixed(1) + ', ' + cx.toFixed(1) + ' ' + p1.y.toFixed(1) + ', ' + p1.x.toFixed(1) + ' ' + p1.y.toFixed(1);
        }
        return d;
    }

    function renderChart(period, selectedIndex) {
        var data = chartSeries[period] || chartSeries.month;
        var vals = data.values || [];
        var labels = data.labels || [];
        var n = vals.length;
        if (!n) return;

        var maxVal = Math.max.apply(null, vals);
        var minVal = Math.min.apply(null, vals);
        var span = (maxVal - minVal);

        var W = 320, padX = 16, topY = 22, botY = 114;
        var pts = [];
        for (var i = 0; i < n; i++) {
            var x = padX + (n > 1 ? (i * (W - 2 * padX) / (n - 1)) : (W - 2 * padX) / 2);
            var y;
            if (span === 0) {
                // Gentle wave baseline if all period values are zero
                y = (botY + topY) / 2 + Math.sin(i * 1.4) * 14;
            } else {
                var norm = (vals[i] - minVal) / span;
                y = botY - norm * (botY - topY);
            }
            pts.push({ x: x, y: y });
        }

        if (selectedIndex === null || selectedIndex >= n || selectedIndex < 0) {
            selectedIndex = Math.max(0, n - 1);
        }
        activeIdx = selectedIndex;

        var lineD = buildSmoothPath(pts);
        var areaD = lineD + ' L ' + pts[n - 1].x.toFixed(1) + ' 136 L ' + pts[0].x.toFixed(1) + ' 136 Z';

        document.getElementById('peymenWaveLine').setAttribute('d', lineD);
        document.getElementById('peymenWaveArea').setAttribute('d', areaD);

        var ap = pts[selectedIndex];
        var drop = document.getElementById('peymenDropLine');
        var halo = document.getElementById('peymenActiveHalo');
        var dot  = document.getElementById('peymenActiveDot');
        drop.setAttribute('x1', ap.x.toFixed(1));
        drop.setAttribute('x2', ap.x.toFixed(1));
        drop.setAttribute('y1', ap.y.toFixed(1));
        halo.setAttribute('cx', ap.x.toFixed(1));
        halo.setAttribute('cy', ap.y.toFixed(1));
        dot.setAttribute('cx', ap.x.toFixed(1));
        dot.setAttribute('cy', ap.y.toFixed(1));

        document.getElementById('peymenChartTotal').textContent = data.total_formatted;

        var xBox = document.getElementById('peymenXLabels');
        xBox.innerHTML = '';
        labels.forEach(function(lbl, idx) {
            var spanEl = document.createElement('span');
            spanEl.className = 'peymen-x-label' + (idx === selectedIndex ? ' active' : '');
            spanEl.textContent = lbl;
            spanEl.onclick = function() { renderChart(activePeriod, idx); };
            xBox.appendChild(spanEl);
        });
    }

    document.querySelectorAll('#peymenChartTabs .peymen-chart-tab').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#peymenChartTabs .peymen-chart-tab').forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
            activePeriod = this.getAttribute('data-period');
            renderChart(activePeriod, null);
        });
    });

    renderChart('month', null);
})();
</script>


<script>
function copyHomeDemoUrl(btn) {
    var input = document.getElementById('homeDemoUrl');
    if (!input) return;
    var done = function () {
        var old = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-check"></i>';
        setTimeout(function () { btn.innerHTML = old; }, 1500);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(input.value).then(done, function () { input.select(); document.execCommand('copy'); done(); });
    } else {
        input.select();
        document.execCommand('copy');
        done();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
