        </div> <!-- End app-content -->
    </main>
</div> <!-- End app-wrapper -->

<!-- Universal Feature Lock Modal -->
<div id="featureLockModal" class="feature-modal-backdrop" onclick="if(event.target === this) closeLockModal();">
    <div class="feature-modal-box">
        <button type="button" class="feature-modal-close" onclick="closeLockModal();" aria-label="Close">&times;</button>

        <div class="feature-modal-icon">
            <i class="fa-solid fa-lock"></i>
        </div>

        <h3 id="lockModalTitleFa" class="feature-modal-title"><?= __('feature_locked_title') ?></h3>
        <p id="lockModalSubtitle" class="feature-modal-subtitle"><?= _t('This service is controlled by the administrator in Office 3.', 'کنترول و قفل‌گذاری این بخش فقط از طریق دفتر سه (Office 3) انجام می‌شود.', 'د دې برخې کنترول یوازې د دفتر سه (Office 3) له لارې کیږي.') ?></p>

        <div class="feature-modal-en-box">
            <h5 id="lockModalTitleEn"><?= __('feature_locked_title') ?></h5>
            <p><?= __('feature_locked_desc') ?></p>
        </div>

        <div class="feature-modal-actions">
            <button type="button" class="btn btn-secondary" onclick="closeLockModal();" style="font-size: 13px;">
                <i class="fa-solid fa-xmark"></i> <?= __('close') ?>
            </button>
            <a id="lockModalWhatsappBtn" href="https://wa.me/93783788278?text=Hello%20Ahmad%20Najeem%20Nik,%20I%20would%20like%20to%20unlock%20this%20feature" target="_blank" class="btn-whatsapp-direct">
                <i class="fa-brands fa-whatsapp" style="font-size: 16px;"></i>
                <span><?= __('whatsapp_btn') ?></span>
            </a>
        </div>

        <div style="margin-top: 14px; padding-top: 10px; border-top: 1px solid #eef2f7; display: flex; align-items: center; justify-content: center; gap: 8px;">
            <img src="/public/assets/aistudio/NiK_Logo_with_Ahmad_Najeem_Nik_8d2003fd.png"
                 alt="NiK"
                 style="height: 28px; width: auto; object-fit: contain; background: transparent; border: none;">
            <span style="font-size: 11px; color: #64748b; font-weight: 600;">
                <?= _t('NiK Smart Count - Store Management', 'حسابی هوشمند نیک - اداره فروشگاه', 'د نیک ځیرک حساب - د پلورنځي مدیریت') ?>
            </span>
        </div>
    </div>
</div>

<script>
window.NIKXOR_I18N = {
    lang: <?= json_encode(get_current_lang()) ?>,
    currency: <?= json_encode(__currency()) ?>,
    unitPiece: <?= json_encode(__('pieces')) ?>,
    noSpecs: <?= json_encode(__('no_specs')) ?>,
    confirmAction: <?= json_encode(__('confirm_action_msg')) ?>
};

function showLockModal(key, titleEn, titleFa) {
    var modal = document.getElementById('featureLockModal');
    if (!modal) return;

    var tFa = document.getElementById('lockModalTitleFa');
    var tEn = document.getElementById('lockModalTitleEn');
    var waBtn = document.getElementById('lockModalWhatsappBtn');

    var currentLang = window.NIKXOR_I18N.lang;
    var lockedSuffix = <?= json_encode(' (' . _t('Locked', 'قفل است', 'قفل دی') . ')') ?>;
    var titleDisplay = (currentLang === 'en') ? (titleEn || key) : (titleFa || titleEn || key);

    if (tFa) tFa.textContent = titleDisplay + lockedSuffix;
    if (tEn) tEn.textContent = (currentLang === 'en') ? 'Protected Service' : ('Feature: ' + (titleEn || key));

    if (waBtn) {
        var query = encodeURIComponent("Hello Ahmad Najeem Nik, I would like to unlock the feature: " + (titleEn || key));
        waBtn.href = "https://wa.me/93783788278?text=" + query;
    }

    modal.style.display = 'flex';
}

function closeLockModal() {
    var modal = document.getElementById('featureLockModal');
    if (modal) modal.style.display = 'none';
}
</script>

<!-- Universal Screen Lock & Custom PIN System -->
<?php require_once __DIR__ . '/screen_lock_modal.php'; ?>

<!-- Main Application JS -->
<script src="<?= BASE_URL ?>assets/js/main.js?v=<?= APP_VERSION ?>.2"></script>
</body>
</html>
