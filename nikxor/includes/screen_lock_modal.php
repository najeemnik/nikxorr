<?php
/**
 * NiKXor - Business & Inventory Management System
 * Universal Screen Lock & Custom PIN Component
 */

$isScreenLocked = (!empty($_SESSION['screen_locked']) || (isset($_GET['locked']) && $_GET['locked'] === '1'));
$lockPinEnabled = (get_setting('screen_lock_enabled', '1') === '1');
$lockShopName   = get_setting('shop_name', DEFAULT_SHOP_NAME);
?>

<!-- 1. FULLSCREEN SCREEN LOCK OVERLAY -->
<div id="nikxorScreenLockOverlay" class="nikxor-lock-overlay" style="display: <?= $isScreenLocked ? 'flex' : 'none' ?>;">
    <div class="nikxor-lock-card">
        <div class="nikxor-lock-header">
            <div class="nikxor-lock-badge">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h2 class="nikxor-lock-title"><?= sanitize(function_exists('get_shop_title') ? get_shop_title() : $lockShopName) ?></h2>
            <p class="nikxor-lock-desc">
                <?= $lockPinEnabled ? __('screen_locked_desc_pin') : __('screen_locked_desc_nopin') ?>
            </p>
        </div>

        <div id="nikxorLockError" class="nikxor-lock-error" style="display: none;"></div>

        <?php if ($lockPinEnabled): ?>
            <div class="nikxor-pin-display-box" id="nikxorPinDisplayBox" onclick="document.getElementById('nikxorHiddenPinInput').focus();">
                <div class="pin-dot" id="pindot_1"></div>
                <div class="pin-dot" id="pindot_2"></div>
                <div class="pin-dot" id="pindot_3"></div>
                <div class="pin-dot" id="pindot_4"></div>
            </div>

            <input type="password" id="nikxorHiddenPinInput" inputmode="numeric" maxlength="12" style="position: absolute; opacity: 0; pointer-events: none;" autocomplete="off">

            <div class="nikxor-keypad">
                <button type="button" class="kp-btn" onclick="pressLockKey('1')"><?= to_persian_num('1') ?></button>
                <button type="button" class="kp-btn" onclick="pressLockKey('2')"><?= to_persian_num('2') ?></button>
                <button type="button" class="kp-btn" onclick="pressLockKey('3')"><?= to_persian_num('3') ?></button>
                <button type="button" class="kp-btn" onclick="pressLockKey('4')"><?= to_persian_num('4') ?></button>
                <button type="button" class="kp-btn" onclick="pressLockKey('5')"><?= to_persian_num('5') ?></button>
                <button type="button" class="kp-btn" onclick="pressLockKey('6')"><?= to_persian_num('6') ?></button>
                <button type="button" class="kp-btn" onclick="pressLockKey('7')"><?= to_persian_num('7') ?></button>
                <button type="button" class="kp-btn" onclick="pressLockKey('8')"><?= to_persian_num('8') ?></button>
                <button type="button" class="kp-btn" onclick="pressLockKey('9')"><?= to_persian_num('9') ?></button>
                <button type="button" class="kp-btn kp-action" onclick="clearLockPin()" title="<?= __('delete') ?>">
                    <i class="fa-solid fa-delete-left"></i>
                </button>
                <button type="button" class="kp-btn" onclick="pressLockKey('0')"><?= to_persian_num('0') ?></button>
                <button type="button" class="kp-btn kp-submit" onclick="submitUnlockPin()" id="btnSubmitLockPin" title="<?= __('confirm') ?>">
                    <i class="fa-solid fa-check"></i>
                </button>
            </div>
        <?php else: ?>
            <div style="margin-top: 20px; margin-bottom: 20px;">
                <button type="button" onclick="submitUnlockPin(true)" class="btn btn-primary" style="width: 100%; padding: 14px 20px; font-size: 15px; font-weight: 800; border-radius: 14px;">
                    <i class="fa-solid fa-lock-open"></i>
                    <span><?= __('instant_unlock_btn') ?></span>
                </button>
            </div>
        <?php endif; ?>

        <div class="nikxor-lock-footer-links">
            <button type="button" onclick="openScreenLockSettingsModal();" class="link-btn-settings">
                <i class="fa-solid fa-gear ml-1"></i> <?= __('lock_settings_link') ?>
            </button>
        </div>
    </div>
</div>

<!-- 2. SCREEN LOCK SETTINGS MODAL -->
<div id="screenLockSettingsModal" class="feature-modal-backdrop" style="display: none; z-index: 1000001;" onclick="if(event.target === this) closeScreenLockSettingsModal();">
    <div class="feature-modal-box" style="max-width: 480px; width: 100%; text-align: <?= get_current_dir() === 'rtl' ? 'right' : 'left' ?>; direction: <?= get_current_dir() ?>; padding: 24px; border-radius: 22px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eef1f8; padding-bottom: 14px; margin-bottom: 16px;">
            <h3 style="margin: 0; font-size: 16px; font-weight: 800; color: #0f163a; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-shield-halved" style="color: #5271ff;"></i> <?= __('lock_settings_title') ?>
            </h3>
            <button type="button" onclick="closeScreenLockSettingsModal();" style="background: none; border: none; font-size: 20px; color: #7c86a2; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="<?= BASE_URL ?>includes/screen_lock_action.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_screen_lock_settings">

            <div style="background: #eef2ff; border: 1px solid #dbe2ff; border-radius: 12px; padding: 12px 14px; margin-bottom: 16px; font-size: 12.5px; color: #1e3a8a; line-height: 1.6;">
                <i class="fa-solid fa-circle-check" style="color: #5271ff;"></i>
                <?= __('lock_settings_help_text') ?>
            </div>

            <div class="form-group" style="margin-bottom: 16px; display: flex; align-items: center; gap: 10px; background: #f8faff; padding: 12px 14px; border-radius: 12px; border: 1px solid #e6eaf6;">
                <input type="checkbox" id="chk_screen_lock_enabled" name="screen_lock_enabled" value="1" <?= $lockPinEnabled ? 'checked' : '' ?> style="width: 18px; height: 18px; cursor: pointer;">
                <label for="chk_screen_lock_enabled" style="margin-bottom: 0; font-weight: 700; font-size: 13px; color: #0f163a; cursor: pointer;">
                    <?= __('lock_settings_enable_label') ?>
                </label>
            </div>

            <div id="pinSettingsInputs" style="display: <?= $lockPinEnabled ? 'block' : 'none' ?>;">
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label"><?= __('lock_settings_new_pin') ?></label>
                    <input type="password" name="new_pin" id="inp_new_lock_pin" class="form-control" placeholder="<?= __('lock_settings_new_pin_placeholder') ?>" style="direction: ltr; text-align: center; font-size: 18px; letter-spacing: 4px;">
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label"><?= __('lock_settings_repeat_pin') ?></label>
                    <input type="password" name="confirm_pin" id="inp_confirm_lock_pin" class="form-control" placeholder="<?= __('lock_settings_repeat_pin_placeholder') ?>" style="direction: ltr; text-align: center; font-size: 18px; letter-spacing: 4px;">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
                <button type="button" onclick="closeScreenLockSettingsModal();" class="btn btn-secondary">
                    <?= __('cancel') ?>
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check"></i> <?= __('save_settings') ?>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.nikxor-lock-overlay {
    position: fixed;
    inset: 0;
    z-index: 999999;
    background: linear-gradient(145deg, rgba(14, 33, 114, 0.88), rgba(15, 22, 58, 0.94));
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    backdrop-filter: blur(16px);
}
body.screen-is-locked .app-wrapper {
    filter: blur(14px);
    pointer-events: none !important;
    user-select: none !important;
}
.nikxor-lock-card {
    background: #ffffff;
    border-radius: 24px;
    padding: 32px 28px;
    max-width: 390px;
    width: 100%;
    text-align: center;
    color: #0f163a;
    box-shadow: 0 28px 60px rgba(14, 33, 114, 0.35);
}
.nikxor-lock-badge {
    width: 64px;
    height: 64px;
    margin: 0 auto 14px;
    background: #eef2ff;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    color: #5271ff;
}
.nikxor-lock-title {
    font-size: 19px;
    font-weight: 800;
    color: #0f163a;
    margin: 0 0 6px 0;
}
.nikxor-lock-desc {
    font-size: 12.5px;
    color: #7c86a2;
    line-height: 1.6;
    margin: 0 0 18px 0;
}
.nikxor-lock-error {
    background: #ffe8e8;
    border: 1px solid #fecaca;
    color: #dc2626;
    padding: 8px 12px;
    border-radius: 10px;
    font-size: 12.5px;
    margin-bottom: 16px;
    animation: lockShake 0.4s ease-in-out;
}
@keyframes lockShake {
    0%, 100% { transform: translateX(0); }
    20%, 60% { transform: translateX(-8px); }
    40%, 80% { transform: translateX(8px); }
}
.nikxor-pin-display-box {
    display: flex;
    justify-content: center;
    gap: 14px;
    margin-bottom: 20px;
    cursor: pointer;
}
.pin-dot {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    border: 2px solid #cbd5e1;
    background: transparent;
    transition: all 0.2s ease;
}
.pin-dot.filled {
    border-color: #5271ff;
    background: #5271ff;
    box-shadow: 0 0 10px rgba(82, 113, 255, 0.45);
    transform: scale(1.12);
}
.nikxor-keypad {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-bottom: 18px;
}
.kp-btn {
    background: #f4f6fc;
    border: 1px solid #e6eaf6;
    color: #0f163a;
    font-size: 19px;
    font-weight: 700;
    padding: 13px 0;
    border-radius: 14px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.kp-btn:hover {
    background: #eef2ff;
    border-color: #9fb3ff;
}
.kp-btn.kp-action {
    background: #ffe8e8;
    color: #dc2626;
    border-color: #fecaca;
}
.kp-btn.kp-submit {
    background: #5271ff;
    color: #ffffff;
    border-color: #5271ff;
}
.nikxor-lock-footer-links {
    margin-top: 14px;
    border-top: 1px solid #eef1f8;
    padding-top: 14px;
}
.link-btn-settings {
    background: none;
    border: none;
    color: #7c86a2;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: underline;
}
.link-btn-settings:hover {
    color: #5271ff;
}
</style>

<script>
var currentEnteredPin = "";
var isPinLockEnabled = <?= $lockPinEnabled ? 'true' : 'false' ?>;

function updatePinDisplay() {
    for (var i = 1; i <= 4; i++) {
        var dot = document.getElementById('pindot_' + i);
        if (dot) {
            if (currentEnteredPin.length >= i) dot.classList.add('filled');
            else dot.classList.remove('filled');
        }
    }
}

function pressLockKey(num) {
    if (currentEnteredPin.length < 10) {
        currentEnteredPin += num;
        updatePinDisplay();
        hideLockError();
        if (currentEnteredPin.length === 4) {
            setTimeout(function() { submitUnlockPin(); }, 100);
        }
    }
}

function clearLockPin() {
    currentEnteredPin = currentEnteredPin.slice(0, -1);
    updatePinDisplay();
    hideLockError();
}

var MSG_INVALID_PIN = <?= json_encode(__('msg_invalid_pin')) ?>;
var MSG_ENTER_PIN = <?= json_encode(__('msg_enter_pin')) ?>;
var MSG_SERVER_ERROR = <?= json_encode(__('msg_server_error')) ?>;

function showLockError(msg) {
    var errBox = document.getElementById('nikxorLockError');
    if (errBox) {
        errBox.textContent = msg || MSG_INVALID_PIN;
        errBox.style.display = 'block';
    }
}

function hideLockError() {
    var errBox = document.getElementById('nikxorLockError');
    if (errBox) errBox.style.display = 'none';
}

function lockShopScreen() {
    var overlay = document.getElementById('nikxorScreenLockOverlay');
    if (overlay) {
        overlay.style.display = 'flex';
        document.body.classList.add('screen-is-locked');
        localStorage.setItem('nikxor_screen_locked', '1');
        currentEnteredPin = "";
        updatePinDisplay();
        hideLockError();
        fetch('<?= BASE_URL ?>includes/screen_lock_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=lock_screen'
        }).catch(function() {});
    }
}

function submitUnlockPin(bypassPin) {
    if (bypassPin || !isPinLockEnabled) { performUnlock(); return; }
    if (!currentEnteredPin) { showLockError(MSG_ENTER_PIN); return; }
    var submitBtn = document.getElementById('btnSubmitLockPin');
    if (submitBtn) submitBtn.disabled = true;
    var params = new URLSearchParams();
    params.append('action', 'verify_unlock');
    params.append('pin', currentEnteredPin);
    fetch('<?= BASE_URL ?>includes/screen_lock_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (submitBtn) submitBtn.disabled = false;
        if (data.success) {
            performUnlock();
        } else {
            showLockError(data.message || MSG_INVALID_PIN);
            currentEnteredPin = "";
            updatePinDisplay();
        }
    })
    .catch(function() {
        if (submitBtn) submitBtn.disabled = false;
        showLockError(MSG_SERVER_ERROR);
    });
}

function performUnlock() {
    var overlay = document.getElementById('nikxorScreenLockOverlay');
    if (overlay) overlay.style.display = 'none';
    document.body.classList.remove('screen-is-locked');
    localStorage.setItem('nikxor_screen_locked', '0');
    currentEnteredPin = "";
    updatePinDisplay();
    hideLockError();
    if (window.location.search.includes('locked=1')) {
        var cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
        window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
    }
}

function openScreenLockSettingsModal() {
    var modal = document.getElementById('screenLockSettingsModal');
    if (modal) modal.style.display = 'flex';
}

function closeScreenLockSettingsModal() {
    var modal = document.getElementById('screenLockSettingsModal');
    if (modal) modal.style.display = 'none';
}

document.addEventListener('keydown', function(e) {
    var overlay = document.getElementById('nikxorScreenLockOverlay');
    if (overlay && overlay.style.display !== 'none') {
        if (e.key >= '0' && e.key <= '9') pressLockKey(e.key);
        else if (e.key === 'Backspace') clearLockPin();
        else if (e.key === 'Enter') submitUnlockPin();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    var isLockedInStorage = localStorage.getItem('nikxor_screen_locked');
    var isLockedSession = <?= $isScreenLocked ? 'true' : 'false' ?>;
    if (isLockedInStorage === '1' || isLockedSession) lockShopScreen();
    var chkLock = document.getElementById('chk_screen_lock_enabled');
    if (chkLock) {
        chkLock.addEventListener('change', function() {
            var inputsBox = document.getElementById('pinSettingsInputs');
            if (inputsBox) inputsBox.style.display = this.checked ? 'block' : 'none';
        });
    }
});
</script>
