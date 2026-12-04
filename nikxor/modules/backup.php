<?php
/**
 * NiK Smart Count - Store Management - Database Backup & Recovery Module
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();
$currentUser = auth_user();

$pageTitle = _t('Database Backup & Data Security', 'پشتیبان‌گیری دیتابیس و امنیت اطلاعات', 'د ډیټابیس بیک‌اپ او معلوماتو خوندیتوب');
$isLocked = is_feature_locked('backup_module');

// Directory for local backups
$backupDir = __DIR__ . '/../backups';
if (!is_dir($backupDir)) {
    @mkdir($backupDir, 0777, true);
}

// Handle Direct Download of SQLite file
if (isset($_GET['download']) && $_GET['download'] === 'sqlite') {
    if ($isLocked) {
        set_flash(_t('Backup downloads are currently locked. You can unlock this feature in Settings.', 'امکان دانلود دیتابیس در حال حاضر قفل است. از بخش تنظیمات می‌توانید آن را باز کنید.', 'د ډیټابیس ډاونلوډ اوس بند دی. له ترتیباتو یې خلاص کولی شئ.'), 'warning');
        redirect(BASE_URL . 'modules/backup.php');
    }
    $sqlitePath = __DIR__ . '/../nikxor_db.sqlite';
    if (file_exists($sqlitePath)) {
        header('Content-Type: application/x-sqlite3');
        header('Content-Disposition: attachment; filename="nikxor_db_' . date('Y-m-d_H-i') . '.sqlite"');
        header('Content-Length: ' . filesize($sqlitePath));
        readfile($sqlitePath);
        exit;
    }
}

// Handle Export Full SQL Dump
if (isset($_GET['download']) && $_GET['download'] === 'sql') {
    if ($isLocked) {
        set_flash(_t('SQL dump export is currently locked. You can unlock this feature in Settings.', 'امکان استخراج اسکریپت SQL در حال حاضر قفل است. از بخش تنظیمات می‌توانید آن را باز کنید.', 'د SQL فایل ایستل اوس بند دي. له ترتیباتو یې خلاص کولی شئ.'), 'warning');
        redirect(BASE_URL . 'modules/backup.php');
    }
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="nikxor_backup_' . date('Y-m-d_H-i') . '.sql"');

    echo "-- NiK Smart Count - Store Management - Full SQL Dump\n";
    echo "-- Generated at: " . date('Y-m-d H:i:s') . "\n\n";

    $tables = ['users', 'categories', 'partners', 'stock', 'customers', 'sales', 'sale_items', 'debts', 'installments', 'partnership_transactions', 'capital', 'expenses', 'settings', 'custom_features'];
    foreach ($tables as $tbl) {
        try {
            $rows = $pdo->query("SELECT * FROM {$tbl}")->fetchAll(PDO::FETCH_ASSOC);
            echo "-- Table: {$tbl} (" . count($rows) . " rows)\n";
            foreach ($rows as $r) {
                $cols = array_keys($r);
                $escapedVals = array_map(function($v) use ($pdo) {
                    return $v === null ? 'NULL' : $pdo->quote($v);
                }, array_values($r));
                echo "INSERT INTO {$tbl} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $escapedVals) . ");\n";
            }
            echo "\n";
        } catch (Exception $e) {}
    }
    exit;
}

// Handle Create Snapshot
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_snapshot') {
    if ($isLocked) {
        set_flash(_t('Backup snapshot creation is currently locked. You can unlock it in Settings.', 'امکان ایجاد نسخه پشتیبان در حال حاضر قفل می‌باشد. از بخش تنظیمات آن را باز کنید.', 'د بیک‌اپ جوړول اوس بند دي. له ترتیباتو یې خلاص کولی شئ.'), 'warning');
        redirect(BASE_URL . 'modules/backup.php');
    }
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash(_t('Security session error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!'), 'danger');
    } else {
        $sqlitePath = __DIR__ . '/../nikxor_db.sqlite';
        if (file_exists($sqlitePath)) {
            $dest = $backupDir . '/backup_' . date('Ymd_His') . '.sqlite';
            if (@copy($sqlitePath, $dest)) {
                log_activity($currentUser['id'], 'ایجاد بک‌آپ', 'ایجاد نسخه پشتیبان محلی دیتابیس');
                set_flash(_t('Database snapshot created and saved successfully.', 'نسخه پشتیبان با موفقیت تهیه و ذخیره گردید.', 'د ډیټابیس بیک‌اپ په بریالیتوب جوړ او خوندي شو.'), 'success');
            } else {
                set_flash(_t('Failed to copy backup file!', 'خطا در کپی فایل پشتیبان!', 'د بیک‌اپ فایل په کاپي کې تېروتنه!'), 'danger');
            }
        }
    }
    redirect(BASE_URL . 'modules/backup.php');
}

// Fetch existing backup files
$existingBackups = [];
if (is_dir($backupDir)) {
    $files = scandir($backupDir);
    foreach ($files as $f) {
        if ($f !== '.' && $f !== '..' && substr($f, -7) === '.sqlite') {
            $filePath = $backupDir . '/' . $f;
            $existingBackups[] = [
                'name' => $f,
                'size' => to_persian_num(round(filesize($filePath) / 1024, 2)) . ' KB',
                'time' => date('Y/m/d H:i:s', filemtime($filePath))
            ];
        }
    }
}

// Database stats
$dbSize = '0 KB';
$sqliteMain = __DIR__ . '/../nikxor_db.sqlite';
if (file_exists($sqliteMain)) {
    $dbSize = to_persian_num(round(filesize($sqliteMain) / 1024, 2)) . ' KB';
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="backup-module-page" style="position: relative;">

    <!-- Top Action Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
        <div>
            <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-cloud-arrow-down" style="color: #0284c7;"></i>
                <?= _t('Database Backup & Data Recovery', 'پشتیبان‌گیری دیتابیس و امنیت اطلاعات', 'د ډیټابیس بیک‌اپ او معلوماتو خوندیتوب') ?>
                <?php if ($isLocked): ?>
                    <?= render_lock_badge('backup_module', _t('Locked', 'این گزینه قفل است', 'دا برخه بنده ده')) ?>
                <?php endif; ?>
            </h3>
            <span style="font-size: 12px; color: #64748b;"><?= _t('Create snapshots, download database files, and protect against accidental loss', 'تهیه نسخه پشتیبان، دانلود فایل پایگاه داده و محافظت در برابر حذف ناخواسته', 'بیک‌اپ اخیستل، د ډیټابیس فایل ډاونلوډ او د معلوماتو خوندیتوب') ?></span>
        </div>

        <div style="display: flex; gap: 10px; align-items: center;">
            <?php if ($isLocked): ?>
                <button type="button" onclick="showLockModal('backup_module', 'Database Backup', 'پشتیبان‌گیری دیتابیس');" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-lock ml-1 text-amber-500"></i> <?= _t('Locked via Office 3', 'قفل شده از دفتر سه', 'د دفتر سه لخوا بند') ?>
                </button>
            <?php else: ?>
                <form method="POST" action="" style="display: inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_snapshot">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-camera ml-1"></i> <?= _t('Create New Snapshot', 'ایجاد اسنپ‌شات جدید', 'نوی سنیپ‌شاټ جوړول') ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Overview Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 20px;">
        <div class="card" style="padding: 16px; border-left: 4px solid #0284c7;">
            <div style="font-size: 12px; color: #64748b; margin-bottom: 4px;"><?= _t('Current Database Size', 'حجم فعلی دیتابیس', 'د ډیټابیس اوسنی حجم') ?></div>
            <div style="font-size: 20px; font-weight: 800; color: #0f172a;"><?= sanitize($dbSize) ?></div>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;"><?= _t('SQLite 3 / MySQL Ready', 'آماده برای SQLite 3 / MySQL', 'د SQLite 3 / MySQL لپاره چمتو') ?></div>
        </div>

        <div class="card" style="padding: 16px; border-left: 4px solid #10b981;">
            <div style="font-size: 12px; color: #64748b; margin-bottom: 4px;"><?= _t('Available Snapshots', 'تعداد نسخه‌های پشتیبان موجود', 'موجود بیک‌اپ نسخې') ?></div>
            <div style="font-size: 20px; font-weight: 800; color: #10b981;"><?= to_persian_num(count($existingBackups)) ?> <span style="font-size: 12px; font-weight: normal; color: #94a3b8;"><?= _t('files', 'نسخه', 'فایلونه') ?></span></div>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;"><?= _t('Stored in backups/ directory', 'ذخیره شده در پوشه backups', 'په backups پوښۍ کې خوندي شوي') ?></div>
        </div>

        <div class="card" style="padding: 16px; border-left: 4px solid #f59e0b;">
            <div style="font-size: 12px; color: #64748b; margin-bottom: 4px;"><?= _t('Archive & Portability Status', 'وضعیت همگام‌سازی و امنیت', 'د خوندیتوب حالت') ?></div>
            <div style="font-size: 16px; font-weight: 800; color: #d97706;"><?= _t('Ready for Download', 'آماده دانلود و بایگانی', 'ډاونلوډ او خوندي کولو ته چمتو') ?></div>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;"><?= _t('Portable to USB drive or another PC', 'قابل انتقال به فلش یا کامپیوتر دیگر', 'فلش یا بل کمپیوټر ته د لېږد وړ') ?></div>
        </div>
    </div>

    <?php if ($isLocked): ?>
        <div style="background: #fffbeb; border: 1px solid #fef3c7; border-right: 4px solid #f59e0b; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-lock" style="color: #d97706; font-size: 16px;"></i>
                <span style="font-size: 12.5px; font-weight: 700; color: #92400e;">
                    <?= _t('Backup downloads and snapshots are currently locked. Service activation is managed exclusively in Office 3.', 'سیستم بک‌آپ در حال حاضر قفل است. فعال‌سازی آن فقط از طریق دفتر سه انجام می‌شود.', 'د بیک‌اپ برخه اوس بنده ده. فعالول یې یوازې د دفتر سه له لارې کیږي.') ?>
                </span>
            </div>
            <button type="button" onclick="showLockModal('backup_module', 'Database Backup', 'پشتیبان‌گیری دیتابیس');" class="btn btn-sm btn-secondary" style="font-size: 11.5px; color: #b45309; border-color: #fcd34d;">
                <i class="fa-solid fa-shield-halved ml-1"></i> <?= _t('Contact Admin', 'اطلاعات بازگشایی', 'د خلاصولو معلومات') ?>
            </button>
        </div>
    <?php endif; ?>

    <!-- Container -->
    <div style="position: relative;">
        <div class="card" style="margin-bottom: 20px; padding: 20px;">
            <h4 style="font-size: 14.5px; font-weight: 800; color: #0f172a; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-download" style="color: #0284c7;"></i>
                <?= _t('Direct Export & Download Files', 'خروجی گرفتن و دانلود مستقیم فایل‌ها', 'مستقیم ډاونلوډ او فایل ایستل') ?>
            </h4>

            <div style="display: flex; gap: 14px; flex-wrap: wrap;">
                <a href="<?= BASE_URL ?>modules/backup.php?download=sqlite" class="btn btn-primary" style="padding: 10px 18px; font-size: 13px;">
                    <i class="fa-solid fa-database ml-1"></i> <?= _t('Download SQLite Database (.sqlite)', 'دانلود فایل دیتابیس SQLite (.sqlite)', 'د SQLite ډیټابیس ډاونلوډ (.sqlite)') ?>
                </a>
                <a href="<?= BASE_URL ?>modules/backup.php?download=sql" class="btn btn-secondary" style="padding: 10px 18px; font-size: 13px; background: #0f172a; color: #ffffff; border-color: #334155;">
                    <i class="fa-solid fa-file-code ml-1 text-amber-400"></i> <?= _t('Download Full SQL Script (.sql)', 'دانلود اسکریپت کامل SQL (.sql)', 'د بشپړ SQL سکریپټ ډاونلوډ (.sql)') ?>
                </a>
            </div>
            <p style="font-size: 11.5px; color: #64748b; margin-top: 10px; margin-bottom: 0;">
                <?= _t('We recommend downloading a backup at least once a week and keeping a copy on external or cloud storage.', 'توصیه می‌شود حداقل هفته‌ای یک بار فایل پشتیبان را دانلود نموده و در حافظه جانبی یا فضای ابری نگهداری فرمایید.', 'سپارښتنه کېږي لږ تر لږه په اوونۍ کې یو ځل بیک‌اپ ډاونلوډ او په خوندي ځای کې وساتئ.') ?>
            </p>
        </div>

        <!-- Previous Backups Table -->
        <div class="card">
            <div class="card-header" style="padding: 14px 18px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <h4 style="font-size: 14px; font-weight: 700; margin: 0; color: #0f172a;">
                    <i class="fa-solid fa-clock-rotate-left ml-1" style="color: #64748b;"></i>
                    <?= _t('Local Backup Snapshots Archive', 'آرشیو نسخه‌های پشتیبان محلی', 'د محلي بیک‌اپ نسخو آرشیف') ?>
                </h4>
                <span style="font-size: 12px; color: #94a3b8;"><?= _t('Folder:', 'پوشه سرور:', 'پوښۍ:') ?> nikxor/backups/</span>
            </div>
            <div class="table-responsive">
                <table class="table" style="font-size: 13px;">
                    <thead>
                        <tr style="background: #f8fafc;">
                            <th style="width: 50px; text-align: center;">#</th>
                            <th><?= _t('Backup File Name', 'نام فایل پشتیبان', 'د بیک‌اپ فایل نوم') ?></th>
                            <th><?= _t('File Size', 'حجم فایل', 'د فایل حجم') ?></th>
                            <th><?= _t('Created Date & Time', 'تاریخ و ساعت ایجاد', 'د جوړېدو نېټه او وخت') ?></th>
                            <th style="text-align: center; width: 120px;"><?= _t('Action', 'عملیات', 'عملیه') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($existingBackups)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 25px; color: #94a3b8;">
                                    <?= _t('No snapshots created yet. Click "Create New Snapshot" above to create your first backup.', 'هنوز نسخه پشتیبان اسنپ‌شات ثبت نشده است. با زدن دکمه ایجاد اسنپ‌شات، اولین بک‌آپ را بسازید.', 'تر اوسه هېڅ سنیپ‌شاټ نه دی جوړ شوی. د لومړي بیک‌اپ لپاره پورتنۍ تڼۍ کېکاږئ.') ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $bIdx = 1; foreach ($existingBackups as $bk): ?>
                                <tr>
                                    <td style="text-align: center; color: #64748b;"><?= to_persian_num($bIdx++) ?></td>
                                    <td>
                                        <code style="font-size: 12px; background: #f1f5f9; padding: 2px 8px; border-radius: 4px;"><?= sanitize($bk['name']) ?></code>
                                    </td>
                                    <td><?= sanitize($bk['size']) ?></td>
                                    <td><?= to_persian_num($bk['time']) ?></td>
                                    <td style="text-align: center;">
                                        <a href="<?= BASE_URL ?>modules/backup.php?download=sqlite" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 3px 8px;">
                                            <i class="fa-solid fa-download ml-1"></i> <?= _t('Download', 'دریافت', 'ډاونلوډ') ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
