<?php
require 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// التحقق من تسجيل الدخول
if (empty($_SESSION['is_logged_in'])) {
    header("Location: login.php");
    exit;
}

$user_name = $_SESSION['user_name'] ?? 'مستخدم أبشر';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>خدمات المركبات</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="dash-body">

<header class="dash-header-strip">
    <div class="dash-header-right">
        <img src="images/absher-logo.png" alt="أبشر" class="dash-logo-absher">
        <img src="images/vision2030.png" alt="رؤية 2030" class="dash-logo-vision">
    </div>

    <div class="dash-header-center">
        <button class="dash-top-card" onclick="window.location.href='logout.php'">
            <span class="dash-top-icon">↩️</span>
            <span class="dash-top-text">تسجيل الخروج</span>
        </button>

        <button class="dash-top-card">
            <span class="dash-top-icon">EN</span>
            <span class="dash-top-text">English</span>
        </button>

        <button class="dash-top-card">
            <span class="dash-top-icon">📘</span>
            <span class="dash-top-text">دليل الخدمات</span>
        </button>

        <button class="dash-top-card">
            <span class="dash-top-icon">🔔</span>
            <span class="dash-top-text">الإشعارات</span>
        </button>

        <button class="dash-top-card">
            <span class="dash-top-icon">⚙️</span>
            <span class="dash-top-text">تعديل معلومات المستخدم</span>
        </button>

        <div class="dash-top-card dash-top-user">
            <div class="dash-user-avatar">
                <span><?= mb_substr($user_name, 0, 1, 'UTF-8'); ?></span>
            </div>
            <div class="dash-user-info">
                <div class="dash-user-name"><?= htmlspecialchars($user_name) ?></div>
                <div class="dash-user-label">حسابي</div>
            </div>
        </div>
    </div>

    <div class="dash-header-left">
        <img src="images/Ministry-of-Interior-01.png" alt="وزارة الداخلية" class="dash-logo-moi">
    </div>
</header>

<section class="dash-search-bar">
    <input type="text" placeholder="اكتب هنا للبحث">
    <button type="button">بحث</button>
</section>

<main class="dash-main-layout">

    <!-- محتوى خدمات المركبات -->
    <section class="dash-content">

        <!-- شريط العنوان مثل "خدمات المركبات" -->
        <div class="vehicles-header">
            <span class="vehicles-breadcrumb">خدمات &gt; خدمات المركبات</span>
            <span class="vehicles-icon">🚗</span>
        </div>

        <!-- تبويبات (خدمات / استعلامات) – نخلي خدمات مفعّل -->
        <div class="vehicles-tabs">
            <button class="vehicles-tab vehicles-tab-active">خدمات</button>
            <button class="vehicles-tab">استعلامات</button>
        </div>

        <div class="dash-divider-line"></div>

        <!-- قائمة خدمات المركبات -->
        <h3 class="dash-section-title">خدمات المركبات</h3>

        <ul class="vehicles-services-list">
            <li>
                <a href="delegate_vehicle.php">
                    <strong>تفويض قيادة مركبة</strong>
                    <span>إصدار تفويض قيادة مركبة لأحد المستخدمين.</span>
                </a>
            </li>
            <li>
                <a href="#">
                    <strong>إدارة المركبات</strong>
                    <span>عرض بيانات المركبات المسجّلة على حسابك.</span>
                </a>
            </li>
            <li>
                <a href="#">
                    <strong>متابعة المركبات</strong>
                    <span>الاطلاع على المخالفات وحالة المركبات.</span>
                </a>
            </li>
        </ul>

        <p style="margin-top:15px;font-size:13px;">
            <a href="dashboard.php" class="link">العودة للوحة الرئيسية</a>
        </p>
    </section>

    <!-- السايدبار على اليمين (نفس الداشبورد تقريبًا) -->
    <aside class="dash-sidebar">
        <div class="sidebar-header">
            <div class="sidebar-header-left">
                <span class="sidebar-menu-icon">☰</span>
                <span class="sidebar-title">الخدمات الإلكترونية</span>
            </div>
            <span class="sidebar-back">‹</span>
        </div>

        <ul class="sidebar-menu">
            <!-- هنا نخلي "التفويضات" تفتح صفحة التفويض مباشرة -->
            <li>
                <a href="delegate_vehicle.php" style="display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit;">
                    <span class="sidebar-icon">🤝</span>
                    <span>التفويضات</span>
                </a>
            </li>
            <li>
                <span class="sidebar-icon">🧾</span>
                <span>استبيانات أبشر</span>
            </li>
            <li>
                <span class="sidebar-icon">💳</span>
                <span>المدفوعات الحكومية</span>
            </li>
        </ul>
    </aside>

</main>

<footer class="dash-footer-strip">
    <div class="dash-footer-brand">
        <div class="dash-footer-logo-box">
            <span class="dash-footer-absher-text">أبشر</span>
        </div>
        <div class="dash-footer-number">920020405</div>
    </div>

    <div class="dash-footer-col">
        <h4>روابط مهمة</h4>
        <a href="#">بوابة وزارة الداخلية</a>
        <a href="#">المنصة الوطنية الموحدة</a>
        <a href="#">الاستراتيجية الوطنية للبيانات والذكاء الاصطناعي</a>
    </div>

    <div class="dash-footer-col">
        <h4>المساعدة والدعم</h4>
        <a href="#">اتصل بنا</a>
        <a href="#">بلاغ عن فساد (نزاهة)</a>
        <a href="#">الأسئلة الشائعة</a>
    </div>

    <div class="dash-footer-col">
        <h4>عن منصة أبشر</h4>
        <a href="#">عن أبشر</a>
        <a href="#">سياسة الخصوصية</a>
        <a href="#">شروط الاستخدام</a>

        <div class="dash-footer-social">
            <span class="social-icon"></span>
            <span class="social-icon"></span>
            <span class="social-icon"></span>
            <span class="social-icon">▶︎</span>
        </div>
    </div>
</footer>

</body>
</html>
