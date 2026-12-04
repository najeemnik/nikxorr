# NiKXor — حسابی هوشمند نیک

سیستم مدیریت فروشگاه و حساب‌داری (PHP + SQLite/MySQL) با رابط سه‌زبانه: دری، پشتو، انگلیسی.

## ساختار پروژه

```
index.php        ← تغییر مسیر به nikxor/index.php
server.ts        ← پروکسی Node (پورت ۳۰۰۰) برای اجرا در محیط ابری
nikxor/
  index.php      ← داشبورد عمومی
  modules/       ← ۲۰ ماژول (گدام، فروش، بل‌ها، قرضه‌ها، مصارف، مضاربه، گزارش‌ها، تنظیمات …)
  includes/      ← header / footer / functions / auth / i18n / قفل صفحه
  config/        ← اتصال دیتابیس + ساخت خودکار جدول‌ها
  admin/         ← دفتر سه (پنل محرمانه)
  print/         ← نسخه چاپی بل و قرارداد مضاربه
  assets/        ← css, js, لوگو
  nikxor_db.sqlite  ← دیتابیس پیش‌فرض (SQLite)
  nikxor_database.sql ← اسکیمای MySQL (اختیاری)
```

## اجرا

**۱) با XAMPP (ویندوز):** پوشه را داخل `htdocs` بگذارید و در مرورگر باز کنید:
`http://localhost/nikxor/`

**۲) با Node (این ریپو):**

```bash
npm install
npm run dev      # http://localhost:3000
```

سرور Node خودش PHP را روی پورت ۸۰۸۸ اجرا و درخواست‌ها را پروکسی می‌کند (PHP باید روی سیستم نصب باشد).

- داشبورد: `/nikxor/index.php`
- دفتر سه (پنل محرمانه): `/office3` یا `/nikxor/admin/secret_panel_786.php`
- صفحه نصب لازم نیست؛ جدول‌ها و تنظیمات پیش‌فرض در اولین اجرا خودکار ساخته می‌شوند.
