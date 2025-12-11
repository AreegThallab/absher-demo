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

    <!-- 🔍 سكربت تتبع سلوك المستخدم (ماوس + نقرات + زيارة صفحة) -->
    <script>
    (function () {
        // مسار الصفحة الحالية + بعض بيانات المستخدم من الـ session
        const pagePath   = <?= json_encode($_SERVER['PHP_SELF'] ?? ''); ?>;
        const currentUserId   = <?= json_encode($_SESSION['user_id']   ?? null); ?>;
        const currentUserName = <?= json_encode($_SESSION['user_name'] ?? null); ?>;

        let lastMouseSend = 0;

        function sendBehavior(eventType, extraData = {}) {
            const now = Date.now();

            // تقليل ضغط الإرسال في حالة حركة الماوس
            if (eventType === 'mousemove' && (now - lastMouseSend) < 800) {
                return;
            }
            if (eventType === 'mousemove') {
                lastMouseSend = now;
            }

            const payload = {
                event_type: eventType,       // page_view, mousemove, click, ...
                page: pagePath,
                url: window.location.href,
                timestamp: now,
                user_id: currentUserId,
                user_name: currentUserName,
                extra: extraData
            };

            fetch('http://127.0.0.1:5051/track', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).catch((err) => {
                // ما نعرض شيء للمستخدم، فقط لو حابة تشوفي في الـ Console
                // console.log('behavior error:', err);
            });
        }

        // تتبع فتح الصفحة
        sendBehavior('page_view');

        // تتبع حركة الماوس (إحداثيات)
        document.addEventListener('mousemove', function (e) {
            sendBehavior('mousemove', {
                x: e.clientX,
                y: e.clientY
            });
        });

        // تتبع النقرات (زر، رابط، ..)
        document.addEventListener('click', function (e) {
            const targetTag  = e.target.tagName;
            const targetText = (e.target.innerText || '').slice(0, 60);

            sendBehavior('click', {
                tag: targetTag,
                text: targetText
            });
        });
    })();
    </script>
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
