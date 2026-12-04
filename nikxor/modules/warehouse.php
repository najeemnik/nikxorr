<?php
/**
 * NiKXor - Business & Inventory Management System
 * Warehouse Location & Shelf View
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();

$pageTitle = _t('Warehouse & Shelf View', 'نمای گدام و موقعیت اجناس', 'د ګودام او الماریو بڼه');
require_once __DIR__ . '/../includes/header.php';

$isLocked = is_feature_locked('shelf_view');
?>

<?php if ($isLocked): ?>
<div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <h3 class="card-title" style="display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-warehouse ml-1"></i> <?= _t('Shelf & Storage Section View', 'نمای تفکیکی قفسه‌ها و الماری‌ها', 'د الماریو او زېرمو جلا بڼه') ?>
            <span class="badge-lock-tag"><i class="fa-solid fa-lock text-amber-500"></i> <?= _t('Locked', 'قفل می‌باشد', 'بند دی') ?></span>
        </h3>
        <a href="<?= BASE_URL ?>modules/stock.php" class="btn btn-secondary btn-sm"><?= _t('Back to Warehouse', 'بازگشت به گدام', 'ګودام ته ستنېدل') ?></a>
    </div>
</div>

<div class="locked-blur-wrapper">
    <div class="locked-blur-content" style="padding: 20px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
            <div class="card" style="padding: 20px; border: 1px solid #cbd5e1;">
                <h4><?= _t('Showcase Cabinet 1', 'الماری ویترین ۱', 'د ویترین المارۍ ۱') ?></h4>
                <p><?= _t('Featured Batch A - 10 units', 'کالای تجاری سری A - ۱۰ عدد', 'ځانګړی مال A - ۱۰ دانې') ?></p>
                <p><?= _t('Standard Item B - 5 units', 'کالای استاندارد سری B - ۵ عدد', 'معیاري مال B - ۵ دانې') ?></p>
            </div>
            <div class="card" style="padding: 20px; border: 1px solid #cbd5e1;">
                <h4><?= _t('Main Supplies Shelf', 'الماری لوازم و ملزومات', 'د لوازمو المارۍ') ?></h4>
                <p><?= _t('Commercial Pack C - 50 units', 'بسته ملزومات - ۵۰ عدد', 'د توکو بسته - ۵۰ دانې') ?></p>
                <p><?= _t('Packaging Unit D - 30 units', 'بسته استاندارد - ۳۰ عدد', 'معیاري بسته - ۳۰ دانې') ?></p>
            </div>
        </div>
    </div>
    <div class="locked-overlay-card">
        <h3><i class="fa-solid fa-lock mr-2"></i> <?= _t('This section is currently locked', 'این گزینه قفل می‌باشد', 'دا برخه دا مهال بنده ده') ?></h3>
        <p style="font-size: 13.5px; margin-bottom: 14px; color: #475569;">
            <?= _t('Access to this module is controlled exclusively by the administrator in Office 3.', 'کنترول و بازگشایی این بخش فقط از طریق دفتر سه توسط مدیر سیستم انجام می‌شود.', 'دې برخې ته لاسرسی یوازې د سیسټم مدیر لخوا د دفتر سه له لارې کنترولیږي.') ?>
        </p>
        <button type="button" onclick="showLockModal('warehouse_layout', 'Warehouse Layout', 'چیدمان گدام');" class="btn btn-primary">
            <i class="fa-solid fa-shield-halved"></i> <?= _t('Access Information', 'جزئیات دسترسی (دفتر سه)', 'د لاسرسي معلومات') ?>
        </button>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; exit; endif; ?>

<?php
// Fetch all stock grouped by location
$stmt = $pdo->query("SELECT s.*, c.name as category_name 
                     FROM stock s 
                     LEFT JOIN categories c ON s.category_id = c.id 
                     ORDER BY s.warehouse_location ASC, s.name ASC");
$allStock = $stmt->fetchAll();

$locations = [];
$totalAllVal = 0;
$totalAllQty = 0;

foreach ($allStock as $item) {
    $loc = trim($item['warehouse_location'] ?? 'نامشخص');
    if ($loc === '') $loc = 'تعیین نشده';

    if (!isset($locations[$loc])) {
        $locations[$loc] = [
            'items'     => [],
            'total_qty' => 0,
            'total_val' => 0.00
        ];
    }

    $unitCost = (float)$item['purchase_price'] + (float)$item['expenses'];
    $itemVal = $unitCost * (int)$item['quantity'];

    $locations[$loc]['items'][] = $item;
    $locations[$loc]['total_qty'] += (int)$item['quantity'];
    $locations[$loc]['total_val'] += $itemVal;

    $totalAllQty += (int)$item['quantity'];
    $totalAllVal += $itemVal;
}
?>

<div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <h3 class="card-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-warehouse ml-1"></i> <?= _t('Warehouse & Shelf Breakdown', 'نمای تفکیکی گدام و الماری‌ها', 'د ګودام او الماریو جلا بڼه') ?>
            </h3>
            <p style="font-size: 12.5px; color: #64748b; margin: 0;">
                <?= sprintf(
                    _t('Item placement across shelves, cabinets, and storage areas (Total: %s units worth %s)', 'تفکیک موقعیت اجناس در الماری‌ها، ویترین‌ها و قفسه‌ها (مجموع کل: %s قلم جنس به ارزش %s)', 'په الماریو، ویترینونو او قفسو کې د توکو ځایونه (ټولټال: %s توکي په ارزښت %s)'),
                    to_persian_num($totalAllQty),
                    format_money($totalAllVal)
                ) ?>
            </p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= BASE_URL ?>modules/stock_add.php" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-plus"></i> <?= _t('Add New Item', 'ثبت جنس جدید', 'نوی توکی ثبتول') ?>
            </a>
            <a href="<?= BASE_URL ?>modules/stock.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-list"></i> <?= _t('Warehouse List', 'لست جدول گدام', 'د ګودام جدول') ?>
            </a>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 20px;">
    <?php if (empty($locations)): ?>
        <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #64748b;">
            <?= _t('No items registered in warehouse yet.', 'هنوز جنسی در گدام ثبت نشده است.', 'تر اوسه په ګودام کې هېڅ توکی نه دی ثبت شوی.') ?>
        </div>
    <?php else: ?>
        <?php foreach ($locations as $locName => $locData): ?>
            <div class="card" style="border: 1px solid #cbd5e1; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                <div class="card-header" style="background-color: #f8fafc; border-bottom: 2px solid #0f172a; padding: 12px 16px;">
                    <div>
                        <h4 style="font-size: 14px; font-weight: 800; color: #0f172a; margin: 0;">
                            <i class="fa-solid fa-boxes-packing ml-1"></i> <?= sanitize(display_stock_location($locName)) ?>
                        </h4>
                        <span style="font-size: 11.5px; color: #64748b;">
                            <?= sprintf(_t('%s distinct items', '%s جنس مختلف', '%s بېلابېل توکي'), to_persian_num(count($locData['items']))) ?>
                        </span>
                    </div>
                    <div style="text-align: left;">
                        <span class="badge badge-primary"><?= display_qty_unit($locData['total_qty']) ?></span>
                    </div>
                </div>

                <div style="padding: 12px 0;" class="table-responsive">
                    <table class="table" style="font-size: 12px; margin: 0;">
                        <thead>
                            <tr>
                                <th><?= _t('Item Name', 'اسم جنس', 'د توکي نوم') ?></th>
                                <th style="width: 70px; text-align: center;"><?= _t('Qty', 'موجودی', 'شتون') ?></th>
                                <th style="width: 95px;"><?= _t('Unit Cost', 'نرخ تمام شد', 'تمام‌شد بیه') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($locData['items'] as $it):
                                $unitCost = (float)$it['purchase_price'] + (float)$it['expenses'];
                            ?>
                                <tr>
                                    <td>
                                        <a href="<?= BASE_URL ?>modules/stock_edit.php?id=<?= $it['id'] ?>" style="color: #0f172a; font-weight: 600; text-decoration: none;">
                                            <?= sanitize(display_seeded_text($it['name'])) ?>
                                        </a>
                                        <div style="font-size: 10px; color: #64748b;">
                                            <?= sanitize(!empty($it['category_name']) ? display_seeded_text($it['category_name']) : _t('Uncategorized', 'بدون دسته', 'بې کټګورۍ')) ?>
                                        </div>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php if ((int)$it['quantity'] <= 0): ?>
                                            <span class="badge badge-danger"><?= to_persian_num(0) ?></span>
                                        <?php elseif ((int)$it['quantity'] <= 3): ?>
                                            <span class="badge badge-warning"><?= to_persian_num($it['quantity']) ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-success"><?= to_persian_num($it['quantity']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= format_money($unitCost) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="background-color: #f1f5f9; padding: 8px 16px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; font-size: 11.5px; font-weight: 700; color: #0f172a;">
                    <span><?= _t('Section Inventory Value:', 'ارزش مجموعی موجودی این بخش:', 'د دې برخې ټول ارزښت:') ?></span>
                    <span><?= format_money($locData['total_val']) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
