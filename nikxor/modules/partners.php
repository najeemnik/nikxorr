<?php
/**
 * NiKXor - Business & Accounting Management System
 * Partners and Profit Sharing Module
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();
$currentUser = auth_user();

$error = '';
$success = '';
$isRtl = (get_current_dir() === 'rtl');
$currencyLabel = get_currency_label();

// Handle Add Partner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_partner') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = _t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!');
    } else {
        $name        = trim($_POST['name'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $share       = (float)normalize_digits($_POST['share_percentage'] ?? '0');
        $investment  = (float)normalize_digits($_POST['investment_amount'] ?? '0');
        $joinDate    = !empty($_POST['join_date']) ? $_POST['join_date'] : date('Y-m-d');
        $notes       = trim($_POST['notes'] ?? '');

        if (empty($name)) {
            $error = _t('Please enter partner name.', 'لطفاً نام شریک را وارد نمایید.', 'مهرباني وکړئ د شریک نوم ولیکئ.');
        } elseif ($share < 0 || $share > 100) {
            $error = _t('Share percentage must be between 0 and 100.', 'فیصدی سهم باید عددی بین ۰ تا ۱۰۰ باشد.', 'د ونډې سلنه باید د ۰ او ۱۰۰ ترمنځ وي.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO partners (name, phone, share_percentage, investment_amount, join_date, status, notes) 
                                   VALUES (:name, :phone, :share, :inv, :jdate, 'active', :notes)");
            $stmt->execute([
                ':name'  => $name,
                ':phone' => $phone,
                ':share' => $share,
                ':inv'   => $investment,
                ':jdate' => $joinDate,
                ':notes' => $notes
            ]);

            log_activity($currentUser['id'], 'ثبت شریک جدید', "ثبت شریک جدید «{$name}» با سهم {$share}٪");
            set_flash(_t(
                "Partner \"{$name}\" added successfully.",
                "شریک جدید «{$name}» با موفقیت اضافه شد.",
                "نوی شریک «{$name}» په بریالیتوب زیات شو."
            ), 'success');
            redirect(BASE_URL . 'modules/partners.php');
        }
    }
}

// Handle Edit Partner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_partner') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = _t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!');
    } else {
        $partnerId   = (int)($_POST['partner_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $share       = (float)normalize_digits($_POST['share_percentage'] ?? '0');
        $investment  = (float)normalize_digits($_POST['investment_amount'] ?? '0');
        $status      = trim($_POST['status'] ?? 'active');
        $notes       = trim($_POST['notes'] ?? '');

        if ($partnerId <= 0 || empty($name)) {
            $error = _t('Invalid partner information submitted.', 'اطلاعات ارسالی معتبر نیست.', 'لېږل شوي معلومات باوري نه دي.');
        } elseif ($share < 0 || $share > 100) {
            $error = _t('Share percentage must be between 0 and 100.', 'فیصدی سهم باید عددی بین ۰ تا ۱۰۰ باشد.', 'د ونډې سلنه باید د ۰ او ۱۰۰ ترمنځ وي.');
        } else {
            $stmt = $pdo->prepare("UPDATE partners SET 
                name = :name, phone = :phone, share_percentage = :share, 
                investment_amount = :inv, status = :status, notes = :notes 
                WHERE id = :id");
            $stmt->execute([
                ':name'   => $name,
                ':phone'  => $phone,
                ':share'  => $share,
                ':inv'    => $investment,
                ':status' => $status,
                ':notes'  => $notes,
                ':id'     => $partnerId
            ]);

            log_activity($currentUser['id'], 'ویرایش سهم شریک', "ویرایش مشخصات و سهم شریک «{$name}» به {$share}٪");
            set_flash(_t(
                "Partner \"{$name}\" updated successfully.",
                "مشخصات و سهم شریک «{$name}» با موفقیت بروزرسانی شد.",
                "د شریک «{$name}» معلومات او ونډه په بریالیتوب نوي شول."
            ), 'success');
            redirect(BASE_URL . 'modules/partners.php');
        }
    }
}

// Handle Delete Partner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_partner') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        set_flash(_t('Session security error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!'), 'danger');
    } else {
        $delId = (int)($_POST['partner_id'] ?? 0);
        if ($delId > 0) {
            $pStmt = $pdo->prepare("SELECT name FROM partners WHERE id = :id");
            $pStmt->execute([':id' => $delId]);
            $pName = $pStmt->fetchColumn() ?: "ID {$delId}";
            $stmt = $pdo->prepare("DELETE FROM partners WHERE id = :id");
            $stmt->execute([':id' => $delId]);
            log_activity($currentUser['id'], 'حذف شریک', "حذف شریک «{$pName}» با شناسه {$delId}");
            set_flash(_t(
                "Partner \"{$pName}\" removed successfully.",
                "شریک «{$pName}» با موفقیت حذف گردید.",
                "شریک «{$pName}» په بریالیتوب ړنګ شو."
            ), 'success');
        }
    }
    redirect(BASE_URL . 'modules/partners.php');
}

// Fetch partners
$partners = $pdo->query("SELECT * FROM partners ORDER BY id ASC")->fetchAll();

// Calculate total net profit to date (preserved untouched)
$metrics = get_dashboard_metrics();
$totalNetProfit = $metrics['overall_net_profit'];

// Total capital
$totalCapitalStmt = $pdo->query("SELECT SUM(amount) AS total FROM capital WHERE transaction_type = 'سرمایه'");
$totalCapital = (float)($totalCapitalStmt->fetch()['total'] ?? 0);

$pageTitle = _t('Partners & Profit Sharing', 'مدیریت شریک ها و سهم سرمایه', 'د شریکانو او پانګې ونډې مدیریت');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="margin-bottom: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <h3 class="card-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-users-gear"></i> <?= _t('Partners Ledger & Profit Distribution', 'حساب شرکا و تسهیم مفاد', 'د شریکانو حساب او د ګټې وېش') ?>
            </h3>
            <p style="font-size: 12.5px; color: #64748b;">
                <?= _t('Total Distributable Net Profit:', 'مجموع مفاد خالص قابل تقسیم:', 'د وېش وړ ټوله خالصه ګټه:') ?> <strong style="color: #15803d; font-size: 15px;"><?= format_money($totalNetProfit) ?></strong> | 
                <?= _t('General Capital:', 'سرمایه عمومی:', 'عمومي پانګه:') ?> <strong><?= format_money($totalCapital) ?></strong>
            </p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= BASE_URL ?>modules/mudaraba.php" class="btn btn-primary btn-sm" style="background: #10b981; border-color: #10b981;">
                <i class="fa-solid fa-handshake-angle"></i> <?= _t('Mudaraba Contracts', 'حساب اختصاصی مضاربت (تأمین خارجی)', 'د مضاربت ځانګړی حساب') ?>
            </a>
            <?php if (is_feature_locked('capital_turnover')): ?>
                <button type="button" onclick="showLockModal('capital_turnover', 'Capital Turnover', 'مدیریت گردش سرمایه');" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-vault"></i> <?= _t('Capital Turnover', 'مدیریت گردش سرمایه', 'د پانګې دوران') ?>
                    <span class="badge-lock-tag" style="padding: 1px 6px; font-size: 10px;"><i class="fa-solid fa-lock"></i> <?= _t('Locked', 'قفل', 'قفل') ?></span>
                </button>
            <?php else: ?>
                <a href="<?= BASE_URL ?>modules/capital.php" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-vault"></i> <?= _t('Capital Turnover', 'مدیریت گردش سرمایه', 'د پانګې دوران') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; align-items: start;">
    <!-- Add Partner Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-user-plus"></i> <?= _t('Register New Partner', 'ثبت شریک جدید', 'نوی شریک ثبتول') ?>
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
            <input type="hidden" name="action" value="add_partner">

            <div class="form-group">
                <label class="form-label" for="name">
                    <?= _t('Partner Name:', 'نام شریک:', 'د شریک نوم:') ?> <span style="color: #ef4444;">*</span>
                </label>
                <input type="text" id="name" name="name" class="form-control" required placeholder="<?= sanitize(_t('Full Partner Name', 'نام کامل شریک', 'د شریک بشپړ نوم')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="phone"><?= _t('Phone Number:', 'شماره تماس:', 'د اړیکې شمېره:') ?></label>
                <input type="text" id="phone" name="phone" class="form-control numeric-input" placeholder="07xxxxxxxx">
            </div>

            <div class="form-group">
                <label class="form-label" for="share_percentage">
                    <?= _t('Profit Share Percentage (%):', 'فیصدی سهم از مفاد (٪):', 'د ګټې د ونډې سلنه (%):') ?> <span style="color: #ef4444;">*</span>
                </label>
                <input type="number" step="any" id="share_percentage" name="share_percentage" class="form-control numeric-input" min="0" max="100" required placeholder="<?= sanitize(_t('e.g. 50', 'مثلاً ۵۰', 'لکه 50')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="investment_amount"><?= _t('Initial Investment Amount', 'مبلغ سرمایه‌گذاری اولیه', 'لومړنۍ پانګونه') ?> (<?= $currencyLabel ?>):</label>
                <input type="number" step="any" id="investment_amount" name="investment_amount" class="form-control numeric-input" value="0" placeholder="0">
            </div>

            <div class="form-group">
                <label class="form-label" for="join_date"><?= _t('Partnership Start Date:', 'تاریخ آغاز همکاری:', 'د همکارۍ د پیل نېټه:') ?></label>
                <input type="date" id="join_date" name="join_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="notes"><?= _t('Terms & Notes:', 'توضیحات و شرایط شراکت:', 'یادداښت او د شراکت شرایط:') ?></label>
                <textarea id="notes" name="notes" class="form-control" rows="2" placeholder="<?= sanitize(_t('Notes on partnership agreement', 'توضیحات درباره قرارداد شراکت', 'د شراکت تړون اړوند یادداښت')) ?>"></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px; justify-content: center;">
                <i class="fa-solid fa-check"></i> <?= _t('Save Partner Record', 'ثبت مشخصات شریک', 'د شریک معلومات ثبتول') ?>
            </button>
        </form>
    </div>

    <!-- Partners Table & Profit Share Breakdown -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-chart-pie"></i> <?= _t('Partner Shares & Profit Status', 'وضعیت سهم و مفاد شرکا', 'د شریکانو ونډې او ګټه') ?>
            </h3>
            <span class="badge badge-secondary"><?= to_persian_num(count($partners)) ?> <?= _t('Partners', 'شریک ثبت شده', 'ثبت شوي شریکان') ?></span>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= _t('Partner Name', 'نام شریک', 'د شریک نوم') ?></th>
                        <th><?= _t('Phone', 'تماس', 'اړیکه') ?></th>
                        <th><?= _t('Share %', 'درصد سهم', 'د ونډې سلنه') ?></th>
                        <th><?= _t('Initial Investment', 'آورده اولیه', 'لومړنۍ پانګه') ?></th>
                        <th><?= _t('Current Profit Share', 'سهم از مفاد فعلی', 'د اوسنۍ ګټې ونډه') ?></th>
                        <th><?= _t('Actions', 'عملیات', 'عملیات') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($partners)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #64748b; padding: 20px;">
                                <?= _t('No partners registered yet.', 'هیچ شریکی ثبت نشده است.', 'تر اوسه هېڅ شریک نه دی ثبت شوی.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($partners as $part): 
                            $sharePct = (float)$part['share_percentage'];
                            $partnerProfitShare = ($totalNetProfit > 0) ? ($totalNetProfit * ($sharePct / 100)) : 0;
                            $partNameDisp = display_seeded_text($part['name']);
                            $partNoteDisp = display_seeded_text($part['notes'] ?? '');
                        ?>
                            <tr>
                                <td>
                                    <strong><?= sanitize($partNameDisp) ?></strong>
                                    <?php if (!empty($partNoteDisp)): ?>
                                        <div style="font-size: 11px; color: #64748b;"><?= sanitize($partNoteDisp) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= sanitize($part['phone'] ?: '-') ?></td>
                                <td>
                                    <span class="badge badge-primary" style="font-size: 12px;"><?= to_persian_num($sharePct) ?>%</span>
                                </td>
                                <td><?= format_money($part['investment_amount']) ?></td>
                                <td>
                                    <strong style="color: <?= $partnerProfitShare >= 0 ? '#15803d' : '#b91c1c' ?>;">
                                        <?= format_money($partnerProfitShare) ?>
                                    </strong>
                                </td>
                                <td style="white-space: nowrap;">
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="openEditPartnerModal(<?= htmlspecialchars(json_encode($part), ENT_QUOTES, 'UTF-8') ?>)">
                                        <i class="fa-solid fa-pen-to-square"></i> <?= _t('Edit Share', 'ویرایش سهم', 'ونډه سمول') ?>
                                    </button>
                                    <form method="POST" action="" style="display: inline-block;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_partner">
                                        <input type="hidden" name="partner_id" value="<?= $part['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm(<?= htmlspecialchars(json_encode(_t("Are you sure you want to delete partner \"{$partNameDisp}\"?", "آیا از حذف شریک «{$partNameDisp}» اطمینان کامل دارید؟", "ایا تاسو ډاډه یاست چې شریک «{$partNameDisp}» ړنګ کړئ؟")), ENT_QUOTES, 'UTF-8') ?>)" title="<?= sanitize(_t('Delete Partner', 'حذف شریک', 'شریک ړنګول')) ?>">
                                            <i class="fa-solid fa-trash"></i>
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

<!-- Edit Partner Modal -->
<div id="editPartnerModal" class="feature-modal-backdrop" onclick="if(event.target === this) closeEditPartnerModal();">
    <div class="feature-modal-box" style="max-width: 460px; text-align: <?= $isRtl ? 'right' : 'left' ?>;">
        <button type="button" class="feature-modal-close" onclick="closeEditPartnerModal();">&times;</button>
        <h3 style="font-size: 16px; font-weight: 800; margin-bottom: 14px; color: #0f172a;">
            <i class="fa-solid fa-pen-to-square" style="color: #0284c7;"></i> <?= _t('Edit Partner & Profit Share', 'ویرایش مشخصات و درصد سهم شریک', 'د شریک معلومات او ونډه سمول') ?>
        </h3>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit_partner">
            <input type="hidden" id="editPartnerId" name="partner_id" value="0">

            <div class="form-group" style="margin-bottom: 12px;">
                <label class="form-label"><?= _t('Partner Name:', 'نام شریک:', 'د شریک نوم:') ?></label>
                <input type="text" id="editPartnerName" name="name" class="form-control" required>
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label class="form-label"><?= _t('Phone Number:', 'شماره تماس:', 'د اړیکې شمېره:') ?></label>
                <input type="text" id="editPartnerPhone" name="phone" class="form-control numeric-input">
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label class="form-label"><?= _t('Share Percentage (%):', 'درصد سهم از مفاد (٪):', 'د ګټې سلنه (%):') ?></label>
                <input type="number" step="any" id="editPartnerShare" name="share_percentage" class="form-control numeric-input" min="0" max="100" required>
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label class="form-label"><?= _t('Capital Investment', 'مبلغ آورده / سرمایه‌گذاری', 'پانګونه') ?> (<?= $currencyLabel ?>):</label>
                <input type="number" step="any" id="editPartnerInv" name="investment_amount" class="form-control numeric-input">
            </div>

            <div class="form-group" style="margin-bottom: 16px;">
                <label class="form-label"><?= _t('Notes & Terms:', 'یادداشت و توافقات:', 'یادداښت او هوکړې:') ?></label>
                <textarea id="editPartnerNotes" name="notes" class="form-control" rows="2"></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 10px;">
                <i class="fa-solid fa-floppy-disk"></i> <?= _t('Save Changes', 'ذخیره تغییرات سهم', 'بدلونونه خوندي کول') ?>
            </button>
        </form>
    </div>
</div>

<script>
function openEditPartnerModal(part) {
    document.getElementById('editPartnerId').value = part.id;
    document.getElementById('editPartnerName').value = part.name;
    document.getElementById('editPartnerPhone').value = part.phone || '';
    document.getElementById('editPartnerShare').value = part.share_percentage;
    document.getElementById('editPartnerInv').value = part.investment_amount || 0;
    document.getElementById('editPartnerNotes').value = part.notes || '';
    document.getElementById('editPartnerModal').style.display = 'flex';
}
function closeEditPartnerModal() {
    document.getElementById('editPartnerModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
