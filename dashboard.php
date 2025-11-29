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

// متغيّر رسالة التنبيه
$behavior_warning = "";

// =======================
// منطق بسيط لرصد حركة غير اعتيادية داخل الويب
// (عدد التنقلات خلال 30 ثانية)
// =======================
if (!isset($_SESSION['page_moves'])) {
    $_SESSION['page_moves'] = [];
}

// نسجّل هذا الدخول / التحديث
$_SESSION['page_moves'][] = time();

// نحذف الحركات الأقدم من 30 ثانية
$_SESSION['page_moves'] = array_filter($_SESSION['page_moves'], function($t) {
    return (time() - $t) < 30;
});

// لو تجاوز عدد الحركات 6 خلال 30 ثانية → نعتبرها سلوك غريب
if (count($_SESSION['page_moves']) > 6) {
    $behavior_warning = "تم رصد تنقّل غير اعتيادي عبر صفحات المنصة، نوصي بالتحقق من هوية المستخدم.";
}

// =======================
// استدعاء تحليل سلوك المستخدم (بايثون)
// =======================
require_once 'security_behavior.php';   // تأكدي أن الملف موجود في نفس المجلد

$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

if ($user_id > 0) {

    // قيم تجريبية (مبالغ فيها لتوليد سلوك مشبوه)
    $behaviorMetrics = [
    'app_usage_min'      => 1500,
    'screen_on_hours'    => 16,
    'data_usage_mb'      => 8000,
    'keyboard_pressures' => 900,
    'mouse_clicks'       => 400,
    'failed_logins'      => 5,
    'downloads_per_min'  => 20,
    'uploads_per_min'    => 10,
    'nav_speed'          => 0.2,
    'tabs_quickly'       => 40,
];


    $now = time();

    // عشان ما نشغل بايثون كل رفريش: مرة كل 10 دقائق
    if (
        empty($_SESSION['last_behavior_check']) ||
        ($now - $_SESSION['last_behavior_check']) > 600
    ) {
        $behaviorResult = check_user_behavior($user_id, $behaviorMetrics);
        $_SESSION['last_behavior_check'] = $now;
        $_SESSION['behavior_result'] = $behaviorResult;
    } else {
        $behaviorResult = $_SESSION['behavior_result'] ?? null;
    }

    if (is_array($behaviorResult)) {
        if (!empty($behaviorResult['suspicious'])) {
            $msg = "تم رصد سلوك غير اعتيادي على هذا الحساب، قد يتم تقييد بعض الخدمات لأسباب أمنية.";
            // لو فيه رسالة سابقة من منطق الحركة نضيف فوقها
            if (!empty($behavior_warning)) {
                $behavior_warning .= " " . $msg;
            } else {
                $behavior_warning = $msg;
            }
        }
        // لو حابة تعرضين أخطاء النظام الداخلي:
        // elseif (!empty($behaviorResult['error'])) {
        //     $behavior_warning = "تنبيه من نظام الأمان: " . $behaviorResult['error'];
        // }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة خدمات أبشر</title>
    <link rel="stylesheet" href="styles.css">

    <!-- ستايل بسيط لبوب أب التنبيه الأمني -->
    <style>
        .behavior-modal {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            display: none; /* نفعّله بالـ JS فقط عند وجود تحذير */
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }
        .behavior-modal-content {
            background: #ffffff;
            padding: 24px 28px;
            border-radius: 16px;
            max-width: 420px;
            width: 90%;
            box-shadow: 0 16px 40px rgba(0,0,0,0.25);
            text-align: center;
            direction: rtl;
        }
        .behavior-modal-content h3 {
            margin-top: 0;
            margin-bottom: 12px;
            font-size: 20px;
            color: #c62828;
        }
        .behavior-modal-content p {
            margin: 0;
            font-size: 14px;
            color: #444;
        }
    </style>
</head>
<body class="dash-body">

<?php if (!empty($behavior_warning)): ?>
    <!-- بوب أب التنبيه الأمني -->
    <div id="behaviorModal" class="behavior-modal">
        <div class="behavior-modal-content">
            <h3>تنبيه أمني</h3>
            <p><?= htmlspecialchars($behavior_warning, ENT_QUOTES, 'UTF-8') ?></p>
            <button id="behaviorModalClose"
                    class="btn-primary"
                    style="max-width:200px;margin-top:18px;">
                حسنًا، فهمت
            </button>
        </div>
    </div>
<?php endif; ?>

<!-- ===== الهيدر الخاص بالداشبورد (مثل أبشر الرسمي) ===== -->
<header class="dash-header-strip">

    <!-- يمين: شعار أبشر + رؤية 2030 -->
    <div class="dash-header-right">
        <img src="images/absher-logo.png" alt="أبشر" class="dash-logo-absher">
        <img src="images/vision2030.png" alt="رؤية 2030" class="dash-logo-vision">
    </div>

    <!-- وسط: كروت (تسجيل خروج / English / دليل الخدمات / إشعارات / تعديل بيانات / الحساب) -->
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

    <!-- يسار: شعار وزارة الداخلية -->
    <div class="dash-header-left">
        <img src="images/Ministry-of-Interior-01.png" alt="وزارة الداخلية" class="dash-logo-moi">
    </div>
</header>

<!-- ===== شريط البحث ===== -->
<section class="dash-search-bar">
    <input type="text" placeholder="اكتب هنا للبحث">
    <button type="button">بحث</button>
</section>

<!-- ===== المحتوى الرئيسي: يسار خدمات – يمين قائمة إلكترونية ===== -->
<main class="dash-main-layout">

    <!-- المحتوى الرئيسي (يسار) -->
    <section class="dash-content">

        <!-- 🔐 رسالة نظام تحليل السلوك (إن وجدت) داخل الصفحة أيضاً -->
        <?php if (!empty($behavior_warning)): ?>
            <div class="msg-error" style="margin-bottom:15px;">
                <?= htmlspecialchars($behavior_warning, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- الخدمات الرئيسية (نفس ترتيب أبشر) -->
        <div class="main-services-row">
            <div class="main-service-card">
                <div class="main-service-icon">📅</div>
                <div class="main-service-title">مواعيد</div>
            </div>

            <div class="main-service-card">
                <div class="main-service-icon">👥</div>
                <div class="main-service-title">العمالة</div>
            </div>

            <!-- ✅ كرت "المركبات" صار رابط لصفحة خدمات المركبات -->
            <a href="vehicles_services.php" style="text-decoration:none;color:inherit;display:block;">
                <div class="main-service-card">
                    <div class="main-service-icon">🚗</div>
                    <div class="main-service-title">المركبات</div>
                </div>
            </a>

            <div class="main-service-card">
                <div class="main-service-icon">👨‍👩‍👧</div>
                <div class="main-service-title">أفراد الأسرة</div>
            </div>

            <div class="main-service-card">
                <div class="main-service-icon">💻</div>
                <div class="main-service-title">خدماتي</div>
            </div>
        </div>

        <!-- فاصل -->
        <div class="dash-divider-line"></div>

        <!-- عنوان خدمات أخرى -->
        <h3 class="dash-section-title">خدمات أخرى</h3>

        <!-- خدمات أخرى -->
        <div class="other-services-row">
            <div class="other-service-card">
                <div class="other-service-icon">✈️</div>
                <div class="other-service-title">إيقاف الخدمات وقيود السفر</div>
                <p class="other-service-text">عرض القيود وإدارة خدمات السفر.</p>
            </div>

            <div class="other-service-card">
                <div class="other-service-icon">💳</div>
                <div class="other-service-title">مزاد اللوحات الإلكتروني</div>
                <p class="other-service-text">المشاركة في مزادات اللوحات المميزة.</p>
            </div>

            <div class="other-service-card">
                <div class="other-service-icon">💰</div>
                <div class="other-service-title">متابعة المركبات</div>
                <p class="other-service-text">الاطلاع على المخالفات وحالة المركبات.</p>
            </div>

            <div class="other-service-card">
                <span class="tag-label">جديد</span>
                <div class="other-service-icon">📑</div>
                <div class="other-service-title">تقارير أبشر</div>
                <p class="other-service-text">عرض جميع تقارير أبشر الخاصة بك.</p>
            </div>

            <div class="other-service-card">
                <span class="tag-label">جديد</span>
                <div class="other-service-icon">📄</div>
                <div class="other-service-title">إصدار شهادة خلو سوابق</div>
                <p class="other-service-text">إصدار شهادة خلو سوابق إلكترونياً.</p>
            </div>
        </div>
    </section>

    <!-- القائمة الإلكترونية (يمين) -->
    <aside class="dash-sidebar">
        <div class="sidebar-header">
            <div class="sidebar-header-left">
                <span class="sidebar-menu-icon">☰</span>
                <span class="sidebar-title">الخدمات الإلكترونية</span>
            </div>
            <span class="sidebar-back">‹</span>
        </div>

        <ul class="sidebar-menu">
            <li>
                <span class="sidebar-icon">🤝</span>
                <span>التفويضات</span>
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

<!-- ===== الفوتر الخاص بالداشبورد (مثل أبشر) ===== -->
<footer class="dash-footer-strip">
    <!-- الصندوق الأخضر -->
    <div class="dash-footer-brand">
        <div class="dash-footer-logo-box">
            <span class="dash-footer-absher-text">أبشر</span>
        </div>
        <div class="dash-footer-number">920020405</div>
    </div>

    <!-- روابط مهمة -->
    <div class="dash-footer-col">
        <h4>روابط مهمة</h4>
        <a href="#">بوابة وزارة الداخلية</a>
        <a href="#">المنصة الوطنية الموحدة</a>
        <a href="#">الاستراتيجية الوطنية للبيانات والذكاء الاصطناعي</a>
    </div>

    <!-- المساعدة والدعم -->
    <div class="dash-footer-col">
        <h4>المساعدة والدعم</h4>
        <a href="#">اتصل بنا</a>
        <a href="#">بلاغ عن فساد (نزاهة)</a>
        <a href="#">الأسئلة الشائعة</a>
    </div>

    <!-- عن منصة أبشر + السوشيال -->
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

<?php if (!empty($behavior_warning)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('behaviorModal');
    var btn   = document.getElementById('behaviorModalClose');
    if (modal && btn) {
        modal.style.display = 'flex';
        btn.addEventListener('click', function () {
            modal.style.display = 'none';
        });
    }
});
</script>
<?php endif; ?>

</body>
</html>
