# NiK Smart Count (NSC) — حسابی هوشمند نیک

سیستم مدیریت فروشگاه و حساب‌داری — PHP + SQLite/MySQL، سه‌زبانه (دری، پشتو، انگلیسی).

> اسم قبلی برنامه «NikXor» بود؛ حالا همه‌جا **NSC** استفاده می‌شود و نام نمایشی برنامه **NiK Smart Count - Store Management** است.

## ساختار

```
index.php              ← تغییر مسیر به nsc/index.php
server.ts              ← پروکسی Node (پورت ۳۰۰۰) برای اجرا در محیط ابری
nsc/
  index.php            ← داشبورد عمومی (خانه)
  demo.php             ← صفحه نمایشی برای مشتری (لینک قابل ارسال)
  modules/             ← ۲۰ ماژول: گدام، فروش، بل‌ها، قرضه‌ها، مصارف، مضاربه، گزارش‌ها، تنظیمات …
  includes/            ← header / footer / functions / auth / i18n / قفل صفحه
  config/              ← اتصال دیتابیس + ساخت خودکار جدول‌ها
  admin/               ← دفتر سه (پنل محرمانه)
  print/               ← نسخه چاپی بل و قرارداد مضاربه
  assets/              ← css, js, لوگو
  nsc_db.sqlite        ← دیتابیس پیش‌فرض (SQLite)
  nsc_database.sql     ← اسکیمای MySQL (اختیاری)
```

## اجرا

**۱) XAMPP (آفلاین):** پوشه را در `htdocs` بگذارید و باز کنید: `http://localhost/nsc/`
(MySQL لازم نیست؛ اگر خاموش باشد خودکار از SQLite استفاده می‌کند.)

**۲) Node:** `npm install` و بعد `npm run dev` → `http://localhost:3000`

**۳) هاست اشتراکی (ProFreeHost):** محتویات فایل `nsc-profreehost.zip` را در `htdocs` آپلود کنید
(`index.php` + `.htaccess` + `favicon.ico` + پوشه `nsc/`). PHP باید نسخه **۸.۰ یا بالاتر** باشد.

## دیتابیس

- پیش‌فرض: فایل `nsc/nsc_db.sqlite` — همه معلومات در همین یک فایل است (بکاپ = کاپی همین فایل).
- MySQL: چهار خط اول `nsc/config/database.php` را با معلومات هاست پر کنید (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
- اگر از نسخه قبلی (NikXor) معلومات دارید، فایل `nikxor_db.sqlite` خودکار به `nsc_db.sqlite` منتقل می‌شود.

## صفحه نمایشی برای مشتری (Demo)

- از **خانه** (داشبورد) لینک دیمو را کاپی و برای مشتری بفرستید: `https://دامنه/nsc/demo.php`
- خدمات و قیمت‌ها را در **دفتر سه → Customer Demo Page** تعیین کنید (هر خدمت یک خط:
  `نام فارسی | نوم پشتو | English name | قیمت | توضیح`).
- این صفحه فقط معلومات **نمونه** نشان می‌دهد؛ معلومات واقعی فروشگاه هرگز نمایش داده نمی‌شود.
  از همان بخش دفتر سه می‌توانید دیمو را فعال/غیرفعال کنید.

## دسترسی‌ها

- داشبورد: `/nsc/index.php` (ورود غیرفعال است)
- دفتر سه: `/office3` یا `/nsc/admin/secret_panel_786.php`
