<?php
/**
 * NSC - Root Entry Redirector for Apache / XAMPP / Host
 */
header('Location: nsc/index.php');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="0;url=nsc/index.php">
    <title>در حال انتقال به NiK Smart Count...</title>
</head>
<body style="background:#0f172a;color:#fff;font-family:sans-serif;text-align:center;padding-top:50px;">
    <h3>در حال انتقال به سیستم حسابداری NiK Smart Count...</h3>
    <p><a href="nsc/index.php" style="color:#fbbf24;">کلیک کنید اگر به صورت خودکار منتقل نشدید</a></p>
    <script>window.location.replace("nsc/index.php");</script>
</body>
</html>
