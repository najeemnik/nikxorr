<?php
/**
 * NiKXor - Business & Inventory Management System
 * Category Management Module
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

auth_require();
$currentUser = auth_user();

$error = '';
$success = '';

// Handle Add Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = _t('Security session error, please submit again.', 'خطای امنیتی نشست، لطفاً مجدداً ارسال نمایید.', 'د ناستې امنیتي تېروتنه، مهرباني وکړئ بیا یې واستوئ.');
    } else {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($name)) {
            $error = _t('Category name cannot be empty.', 'نام دسته بندی نمی تواند خالی باشد.', 'د کټګورۍ نوم نشي تش کېدای.');
        } else {
            $chk = $pdo->prepare("SELECT id FROM categories WHERE name = :name");
            $chk->execute([':name' => $name]);
            if ($chk->fetch()) {
                $error = _t('A category with this name already exists.', 'دسته بندی با این نام قبلاً ایجاد شده است.', 'په دې نوم کټګوري مخکې ثبت شوې ده.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, description, is_sample) VALUES (:name, :desc, 0)");
                $stmt->execute([':name' => $name, ':desc' => $description]);
                log_activity($currentUser['id'], 'افزودن دسته', "ایجاد دسته بندی جدید «{$name}»");
                set_flash(sprintf(_t('Category "%s" added successfully.', 'دسته بندی «%s» با موفقیت افزوده شد.', 'کټګوري «%s» په بریالیتوب اضافه شوه.'), $name), 'success');
                redirect(BASE_URL . 'modules/categories.php');
            }
        }
    }
}

// Handle Edit Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = _t('Security session error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!');
    } else {
        $catId = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($name) || $catId <= 0) {
            $error = _t('Submitted data is invalid.', 'اطلاعات ارسالی نامعتبر است.', 'لېږل شوي معلومات ناسم دي.');
        } else {
            $chk = $pdo->prepare("SELECT id FROM categories WHERE name = :name AND id != :id");
            $chk->execute([':name' => $name, ':id' => $catId]);
            if ($chk->fetch()) {
                $error = _t('Another category with this name exists.', 'دسته بندی دیگری با این نام وجود دارد.', 'په دې نوم بله کټګوري شتون لري.');
            } else {
                $stmt = $pdo->prepare("UPDATE categories SET name = :name, description = :desc WHERE id = :id");
                $stmt->execute([':name' => $name, ':desc' => $description, ':id' => $catId]);
                log_activity($currentUser['id'], 'ویرایش دسته', "ویرایش دسته بندی «{$name}» با شناسه {$catId}");
                set_flash(sprintf(_t('Category "%s" updated successfully.', 'دسته بندی «%s» با موفقیت ویرایش گردید.', 'کټګوري «%s» په بریالیتوب سمه شوه.'), $name), 'success');
                redirect(BASE_URL . 'modules/categories.php');
            }
        }
    }
}

// Handle Delete Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = _t('Security session error!', 'خطای امنیتی نشست!', 'د ناستې امنیتي تېروتنه!');
    } else {
        $catId = (int)($_POST['id'] ?? 0);

        $pCountStmt = $pdo->prepare("SELECT COUNT(*) AS total FROM stock WHERE category_id = :id");
        $pCountStmt->execute([':id' => $catId]);
        $productCount = (int)($pCountStmt->fetch()['total'] ?? 0);

        if ($productCount > 0) {
            set_flash(
                sprintf(
                    _t('This category has %s item(s) in warehouse. Reassign or delete those items first.', 'این دسته بندی دارای %s قلم جنس در گدام است. برای حذف آن، ابتدا اجناس مربوطه را انتقال دهید یا حذف نمایید.', 'په دې کټګورۍ کې %s توکي موجود دي. لومړی توکي بلې کټګورۍ ته انتقال یا حذف کړئ.'),
                    to_persian_num($productCount)
                ),
                'warning'
            );
        } else {
            $delStmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
            $delStmt->execute([':id' => $catId]);
            log_activity($currentUser['id'], 'حذف دسته', "حذف دسته بندی با شناسه {$catId}");
            set_flash(_t('Category deleted successfully.', 'دسته بندی با موفقیت حذف گردید.', 'کټګوري په بریالیتوب حذف شوه.'), 'success');
        }
        redirect(BASE_URL . 'modules/categories.php');
    }
}

// Check if editing specific category
$editCat = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editCat = $stmt->fetch();
}

// Fetch all categories with product counts
$categories = $pdo->query("SELECT c.*, COUNT(s.id) AS product_count 
                           FROM categories c 
                           LEFT JOIN stock s ON c.id = s.category_id 
                           GROUP BY c.id 
                           ORDER BY c.name ASC")->fetchAll();

$pageTitle = _t('Category Management', 'مدیریت دسته‌بندی‌ها', 'د کټګوریو مدیریت');
require_once __DIR__ . '/../includes/header.php';
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    <!-- Add or Edit Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?php if ($editCat): ?>
                    <i class="fa-solid fa-pen-to-square ml-1"></i> <?= _t('Edit Category', 'ویرایش دسته‌بندی', 'کټګوري سمول') ?>
                <?php else: ?>
                    <i class="fa-solid fa-folder-plus ml-1"></i> <?= _t('Create New Category', 'ایجاد دسته‌بندی جدید', 'نوې کټګوري جوړول') ?>
                <?php endif; ?>
            </h3>
            <?php if ($editCat): ?>
                <a href="<?= BASE_URL ?>modules/categories.php" class="btn btn-sm btn-secondary"><?= _t('Cancel', 'انصراف', 'لغوه') ?></a>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editCat ? 'edit' : 'add' ?>">
            <?php if ($editCat): ?>
                <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label" for="name">
                    <?= _t('Category Name:', 'نام دسته‌بندی:', 'د کټګورۍ نوم:') ?> <span style="color: #ef4444;">*</span>
                </label>
                <input type="text" id="name" name="name" class="form-control" required
                       value="<?= sanitize($editCat ? $editCat['name'] : '') ?>"
                       placeholder="<?= _t('e.g. Featured Goods, Supplies, Equipment...', 'مثلاً: کالاهای عمومی، لوازم، تجهیزات...', 'لکه: عمومي توکي، لوازم، تجهیزات...') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="description"><?= _t('Description (Optional):', 'توضیحات (اختیاری):', 'توضیحات (اختیاري):') ?></label>
                <textarea id="description" name="description" class="form-control" rows="3"
                          placeholder="<?= _t('Short note about this category', 'توضیح کوتاه درباره این بخش', 'د دې برخې په اړه لنډ یادښت') ?>"><?= sanitize($editCat ? $editCat['description'] : '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                <i class="fa-solid fa-floppy-disk ml-1"></i> <?= $editCat ? _t('Save Changes', 'ذخیره تغییرات', 'بدلونونه خوندي کول') : _t('Add Category', 'افزودن دسته‌بندی', 'کټګوري اضافه کول') ?>
            </button>
        </form>

        <div style="margin-top: 20px; font-size: 11.5px; color: #64748b; line-height: 1.5; background: #f8fafc; padding: 10px; border-radius: 6px; border: 1px solid #e2e8f0;">
            <i class="fa-solid fa-circle-info ml-1" style="color: #0284c7;"></i>
            <?= _t('You have full control over categories and can rename, add, or remove them to match your business.', 'شما کنترل کامل روی دسته‌بندی‌ها دارید و می‌توانید آن‌ها را مطابق نیاز کسب‌وکار خود تغییر نام داده، اضافه یا حذف نمایید.', 'تاسو په کټګوریو بشپړ کنټرول لرئ او کولی شئ د خپل کاروبار مطابق یې نوم بدل، اضافه یا حذف کړئ.') ?>
        </div>
    </div>

    <!-- Categories List Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fa-solid fa-tags ml-1"></i> <?= _t('Defined Categories List', 'لست دسته‌بندی‌های تعریف شده', 'د ثبت شوو کټګوریو لېست') ?>
            </h3>
            <span class="badge badge-secondary"><?= to_persian_num(count($categories)) ?> <?= _t('categories', 'دسته', 'کټګورۍ') ?></span>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th><?= _t('Category Name', 'نام دسته‌بندی', 'د کټګورۍ نوم') ?></th>
                        <th><?= _t('Description', 'توضیحات', 'توضیحات') ?></th>
                        <th style="width: 110px; text-align: center;"><?= _t('Items Count', 'تعداد اجناس', 'د توکو شمېر') ?></th>
                        <th style="width: 90px; text-align: center;"><?= _t('Actions', 'عملیات', 'عملیات') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #64748b; padding: 20px;">
                                <?= _t('No categories registered yet.', 'هنوز هیچ دسته‌بندی ثبت نشده است.', 'تر اوسه هېڅ کټګوري نه ده ثبت شوې.') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $cNum = 1;
                        foreach ($categories as $cat):
                            $dispName = display_seeded_text($cat['name']);
                            $dispDesc = !empty($cat['description']) ? display_seeded_text($cat['description']) : '-';
                        ?>
                            <tr>
                                <td><?= to_persian_num($cNum++) ?></td>
                                <td>
                                    <strong><?= sanitize($dispName) ?></strong>
                                    <?php if (!empty($cat['is_sample'])): ?>
                                        <span class="badge badge-secondary" style="font-size: 10px; margin-right: 4px;"><?= _t('Sample', 'نمونه', 'بېلګه') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 12px; color: #475569;"><?= sanitize($dispDesc) ?></td>
                                <td style="text-align: center;">
                                    <a href="<?= BASE_URL ?>modules/stock.php?category_id=<?= $cat['id'] ?>" class="badge badge-primary" style="text-decoration: none;">
                                        <?= display_item_count($cat['product_count']) ?>
                                    </a>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <a href="<?= BASE_URL ?>modules/categories.php?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-secondary" title="<?= _t('Edit', 'ویرایش', 'سمون') ?>">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <form method="POST" action="" style="display: inline-block;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?= sanitize(sprintf(_t('Are you sure you want to delete category "%s"?', 'آیا از حذف دسته‌بندی «%s» اطمینان دارید؟', 'ایا ډاډه یاست چې کټګوري «%s» حذف شي؟'), $dispName)) ?>" title="<?= _t('Delete', 'حذف', 'حذف') ?>">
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
