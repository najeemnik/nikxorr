<?php
/**
 * NiKXor Accounting - About the Application & Developer
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
auth_require();

$pageTitle = _t('About NiK Smart Count - Store Management', 'درباره حسابی هوشمند نیک - اداره فروشگاه', 'د نیک ځیرک حساب - د پلورنځي مدیریت په اړه');
require_once __DIR__ . '/../includes/header.php';
$nikLogoUrl = '/public/assets/aistudio/NiK_Logo_with_Ahmad_Najeem_Nik_8d2003fd.png';
?>

<div style="max-width: 920px; margin: 0 auto; display: flex; flex-direction: column; gap: 22px;">

    <!-- 1. Hero Card: Developer Profile with Background-Free NiK Logo -->
    <div class="card" style="background: linear-gradient(135deg, #ffffff 0%, #f1f5ff 100%); color: #0f172a; border: 1px solid #e2e8f0; padding: 30px; border-radius: 20px; box-shadow: 0 12px 30px rgba(15, 29, 86, 0.06);">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 24px;">
            <div style="display: flex; align-items: center; gap: 22px; flex-wrap: wrap;">
                <!-- Delicate Background-Free Developer Brand Logo -->
                <img src="<?= $nikLogoUrl ?>"
                     alt="NiK - Ahmad Najeem Nik"
                     style="width: 112px; height: auto; max-height: 132px; object-fit: contain; background: transparent; border: none; padding: 0; filter: drop-shadow(0 8px 16px rgba(15, 23, 42, 0.10)); flex-shrink: 0;">

                <div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                        <span style="background: #ecfdf5; color: #047857; font-size: 11.5px; font-weight: 800; padding: 4px 12px; border-radius: 9999px; border: 1px solid #a7f3d0;">
                            <?= _t('System Architect & Developer', 'توسعه‌دهنده و طراح سیستم', 'د سیسټم طراح او پراختیا ورکوونکی') ?>
                        </span>
                    </div>
                    <h2 style="font-size: 23px; font-weight: 800; margin: 0 0 6px 0; color: #0f172a; letter-spacing: -0.4px;">
                        <?= _t('Ahmad Najeem Nik', 'احمد نجیم نیک', 'احمد نجیم نیک') ?>
                    </h2>
                    <p style="font-size: 13.5px; color: #475569; margin: 0; line-height: 1.65; max-width: 460px;">
                        <?= _t('Developer of Commercial Software, Smart Store Accounting & Business Automation Solutions', 'توسعه‌دهنده نرم‌افزارهای تجاری، سامانه‌های مالی یکپارچه و هوشمندسازی اداره فروشگاه', 'د سوداګریزو سافټویرونو، مالي سیسټمونو او د پلورنځیو د ځیرک مدیریت پراختیا ورکوونکی') ?>
                    </p>
                </div>
            </div>

            <!-- Contact Buttons -->
            <div style="display: flex; flex-direction: column; gap: 10px; min-width: 215px;">
                <a href="tel:+93783788278" class="btn" style="background: #0e2172; color: #ffffff; justify-content: center; padding: 11px 18px; font-weight: 700; border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-phone"></i>
                    <span dir="ltr">+93 783 788 278</span>
                </a>
                <a href="https://wa.me/93783788278" target="_blank" class="btn" style="background: #10b981; color: #ffffff; justify-content: center; padding: 11px 18px; font-weight: 700; border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-brands fa-whatsapp" style="font-size: 18px;"></i>
                    <span><?= _t('Contact via WhatsApp', 'ارتباط در واتساپ', 'په واټساپ اړیکه') ?></span>
                </a>
            </div>
        </div>
    </div>

    <!-- 2. About NiK Smart Count - Store Management -->
    <div class="card" style="padding: 28px;">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 18px;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 22px;">
                <i class="fa-solid fa-cubes"></i>
            </div>
            <div>
                <h3 style="font-size: 18px; font-weight: 800; margin: 0; color: #0f172a;">
                    <?= _t('About NiK Smart Count - Store Management', 'درباره حسابی هوشمند نیک - اداره فروشگاه', 'د نیک ځیرک حساب - د پلورنځي مدیریت په اړه') ?>
                </h3>
                <span style="font-size: 12px; color: #64748b;"><?= _t('Smart, secure, and offline-ready financial & inventory management for every store', 'سیستم هوشمند، امن و مستقل مدیریت مالی، گدام و فروش برای اداره هر نوع فروشگاه', 'د هر ډول پلورنځي او سوداګرۍ لپاره ځیرک، خوندي او خپلواک مالي سیسټم') ?></span>
            </div>
        </div>

        <p style="font-size: 14.5px; line-height: 1.8; color: #334155; margin-bottom: 20px;">
            <?= _t(
                'NiK Smart Count - Store Management is a universal store accounting, warehouse inventory, POS billing, partnership, and Mudaraba management platform built for retail stores, wholesalers, distributors, and trading businesses. It precisely separates working capital from net profit while keeping customer receivables, supplier payables, and multi-currency invoicing transparent.',
                'نرم‌افزار حسابی هوشمند نیک - اداره فروشگاه یک سامانه جامع و تخصصی برای مدیریت همه‌جانبه فروشگاه‌ها، عمده‌فروشی‌ها، شرکت‌های بازرگانی و کسب‌وکارهای تجاری است. این نرم‌افزار با تفکیک دقیق سرمایه در گردش از مفاد خالص، تمام حسابات مشتریان، بدهی‌ها، شرکاء و قراردادهای مضاربت را شفاف و منظم نگهداری می‌کند.',
                'د نیک ځیرک حساب - د پلورنځي مدیریت (NiK Smart Count - Store Management) د پرچون پلورنځیو، عمده پلورونکو او هر ډول سوداګریزو کاروبارونو لپاره یو هراړخیز مالي او د ګودام مدیریت سیسټم دی، چې پانګه او خالصه ګټه جلا کوي او ټول حسابونه شفاف ساتي.'
            ) ?>
        </p>

        <!-- Feature Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
            <div style="background: #f8fafc; padding: 16px; border-radius: 10px; border: 1px solid #e2e8f0;">
                <div style="color: #0284c7; font-size: 18px; margin-bottom: 8px;">
                    <i class="fa-solid fa-barcode"></i>
                </div>
                <h4 style="font-size: 14px; font-weight: 700; margin: 0 0 6px 0; color: #0f172a;"><?= _t('Barcode, SKU & Serial Tracking', 'رهگیری بارکد، کد کالا و سریال', 'د بارکوډ، کوډ او سیریل تعقیب') ?></h4>
                <p style="font-size: 12.5px; color: #64748b; margin: 0; line-height: 1.6;">
                    <?= _t('Assign unique barcodes or serial numbers to inventory batches with duplicate protection and instant POS invoicing.', 'ثبت شناسه اختصاصی و بارکد برای هر قلم کالا با جلوگیری از ثبت تکراری و صدور سریع بل رسمی.', 'هر توکي ته ځانګړی بارکوډ یا سیریل ثبتول او د رسمي بل چټک چاپول.') ?>
                </p>
            </div>

            <div style="background: #f8fafc; padding: 16px; border-radius: 10px; border: 1px solid #e2e8f0;">
                <div style="color: #10b981; font-size: 18px; margin-bottom: 8px;">
                    <i class="fa-solid fa-scale-balanced"></i>
                </div>
                <h4 style="font-size: 14px; font-weight: 700; margin: 0 0 6px 0; color: #0f172a;"><?= _t('Smart Capital & Profit Split', 'تفکیک هوشمند سرمایه و مفاد', 'د پانګې او ګټې هوښیار وېش') ?></h4>
                <p style="font-size: 12.5px; color: #64748b; margin: 0; line-height: 1.6;">
                    <?= _t('Automatically splits debt collections and installments into principal capital recovery and net profit.', 'تفکیک خودکار اقساط و طلبات به سهم اصل سرمایه تجارت و سهم مفاد خالص با قابلیت تنظیم دقیق.', 'د پورونو او قسطونو اتومات وېش په اصلي پانګه او خالصه ګټه کې.') ?>
                </p>
            </div>

            <div style="background: #f8fafc; padding: 16px; border-radius: 10px; border: 1px solid #e2e8f0;">
                <div style="color: #6366f1; font-size: 18px; margin-bottom: 8px;">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <h4 style="font-size: 14px; font-weight: 700; margin: 0 0 6px 0; color: #0f172a;"><?= _t('Smart Business Financial Advisor', 'مشاور مالی هوشمند تجارت', 'د سوداګرۍ ځیرک مالي سلاکار') ?></h4>
                <p style="font-size: 12.5px; color: #64748b; margin: 0; line-height: 1.6;">
                    <?= _t('Evaluates stock profitability, monitors receivables risk, and highlights top-performing products.', 'تحلیل سودآوری اجناس، بررسی وضعیت طلبات و ارائه راهکارهای بهبود نقدینگی و حاشیه سود.', 'د توکو د ګټې تحلیل، د پورونو څارنه او د نغدینې د ښه والي سپارښتنې.') ?>
                </p>
            </div>

            <div style="background: #f8fafc; padding: 16px; border-radius: 10px; border: 1px solid #e2e8f0;">
                <div style="color: #f59e0b; font-size: 18px; margin-bottom: 8px;">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h4 style="font-size: 14px; font-weight: 700; margin: 0 0 6px 0; color: #0f172a;"><?= _t('Security, Backup & Offline Ready', 'امنیت، بک‌آپ و عملکرد آفلاین', 'امنیت، بیک‌اپ او آفلاین فعالیت') ?></h4>
                <p style="font-size: 12.5px; color: #64748b; margin: 0; line-height: 1.6;">
                    <?= _t('Self-contained local database with one-click backup downloads and fast offline operation without internet dependency.', 'پایگاه داده مستقل و امن با قابلیت تهیه نسخه پشتیبان در هر لحظه و عملکرد سریع بدون نیاز به اینترنت.', 'خپلواک ډیټابیس په هر وخت کې د بیک‌اپ اخیستلو اسانتیا او چټک آفلاین کار.') ?>
                </p>
            </div>
        </div>
    </div>

    <!-- 3. Subscription & Validity Overview (Read-Only) -->
    <?php $subInfo = get_subscription_status(); ?>
    <div class="card" style="padding: 20px; border: 1px solid #e2e8f0; background: #ffffff;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: <?= $subInfo['is_valid'] ? '#dcfce7' : '#fee2e2' ?>; color: <?= $subInfo['is_valid'] ? '#15803d' : '#b91c1c' ?>; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                    <i class="fa-solid <?= $subInfo['is_valid'] ? 'fa-shield-check' : 'fa-clock' ?>"></i>
                </div>
                <div>
                    <div style="font-size: 14px; font-weight: 800; color: #0f172a;">
                        <?= _t('License & Subscription Status', 'وضعیت اشتراک و اعتبار سیستم', 'د اشتراک او اعتبار حالت') ?>
                    </div>
                    <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;">
                        <?= _t('Plan:', 'نوع اشتراک:', 'پلان:') ?>
                        <?php $__planMap = ['annual' => _t('Annual (1 Year)', 'سالانه (یک‌ساله)', 'کلنی (یو کال)'), 'monthly' => _t('Monthly', 'ماهانه', 'میاشتنی'), 'lifetime' => _t('Lifetime', 'دائمی', 'دایمي'), 'trial' => _t('Trial', 'آزمایشی', 'ازمایښتي')]; ?>
                        <strong><?= sanitize($__planMap[strtolower((string)$subInfo['plan'])] ?? _t(strtoupper($subInfo['plan']), strtoupper($subInfo['plan']), strtoupper($subInfo['plan']))) ?></strong>
                        <?php if (!empty($subInfo['is_unlimited'])): ?>
                            — <span style="color: #15803d; font-weight: 700;"><?= _t('Lifetime Valid', 'اعتبار دائمی (نامحدود)', 'دایمي اعتبار') ?></span>
                        <?php elseif (!empty($subInfo['expires_at'])): ?>
                            — <?= _t('Valid until:', 'تاریخ انقضا:', 'تر نېټې پورې:') ?>
                            <strong dir="ltr"><?= sanitize(to_persian_num(substr($subInfo['expires_at'], 0, 16))) ?></strong>
                            (<?= sprintf(_t('%d days left', '%d روز باقی‌مانده', '%d ورځې پاتې'), max(0, (int)($subInfo['days_left'] ?? 0))) ?>)
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <span class="badge <?= $subInfo['is_valid'] ? 'badge-success' : 'badge-danger' ?>" style="font-size: 12px; padding: 6px 12px;">
                <?= $subInfo['is_valid'] ? _t('Active', 'فعال و معتبر', 'فعال دی') : _t('Expired / Suspended', 'منقضی / متوقف', 'ختم شوی') ?>
            </span>
        </div>
    </div>

    <!-- 4. License & Support with Delicate NiK Signature Mark -->
    <div class="card" style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; background: #fdfefe; border: 1px solid #e2e8f0;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <img src="<?= $nikLogoUrl ?>"
                 alt="NiK Brand Mark"
                 style="height: 38px; width: auto; object-fit: contain; background: transparent; border: none; flex-shrink: 0;">
            <span style="font-size: 13px; color: #334155; font-weight: 600;">
                <?= _t('Software:', 'نام سیستم:', 'د سافټویر نوم:') ?> <strong><?= _t('NiK Smart Count - Store Management', 'حسابی هوشمند نیک - اداره فروشگاه', 'د نیک ځیرک حساب - د پلورنځي مدیریت') ?> (v<?= APP_VERSION ?>)</strong> — <?= _t('Developed by Ahmad Najeem Nik.', 'تمامی حقوق برای احمد نجیم نیک محفوظ است.', 'ټول حقوق د احمد نجیم نیک لپاره خوندي دي.') ?>
            </span>
        </div>
        <div style="font-size: 12.5px; color: #64748b;">
            <?= _t('Technical Support:', 'پشتیبانی فنی و سفارشی‌سازی:', 'تخنیکي ملاتړ:') ?> <a href="tel:+93783788278" style="color: #0284c7; font-weight: 700; text-decoration: none;" dir="ltr">+93783788278</a>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
