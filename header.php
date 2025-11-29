<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>محاكاة منصة أبشر</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php if ($current_page !== 'dashboard.php'): ?>
<header class="top-nav">
    <!-- يسار: شعارات الوزارة + رؤية 2030 -->
    <div class="nav-left">
        <img src="images/moi-vision.png" alt="وزارة الداخلية ورؤية 2030" class="moi-vision-img">
    </div>

    <!-- وسط: English + أيقونة الكرة + البحث -->
    <div class="nav-center">
        <a href="#">English</a>
        <span class="icon-globe">🌐</span>
        <a href="#">ابحث</a>
    </div>

    <!-- يمين: شعار أبشر + الروابط -->
    <div class="nav-right">
        <img src="images/absher-logo.png" alt="أبشر" class="absher-logo-img">
        <a href="login.php" class="active">الرئيسية</a>
        <a href="#">عن أبشر</a>
        <a href="#">المشاركة الإلكترونية</a>
        <a href="#">دليل الخدمات</a>
        <a href="#">منصات أبشر الأخرى ▾</a>
    </div>
</header>
<?php endif; ?>
