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

// =======================
// جلب بيانات المستخدم من قاعدة البيانات (نتأكد من has_voice)
// =======================
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit;
}

$stmtUser = $conn->prepare("SELECT full_name, has_voice, voice_path FROM users WHERE id = ?");
$stmtUser->execute([$user_id]);
$userRow = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$userRow) {
    // لو صار شيء غريب والمستخدم مو موجود
    header("Location: logout.php");
    exit;
}

$user_name = $_SESSION['user_name'] ?? ($userRow['full_name'] ?? 'مستخدم أبشر');
$has_voice = (int)($userRow['has_voice'] ?? 0);

$voice_error = "";

// =======================
// بوابة تسجيل البصمة الصوتية للمستخدم الجديد
// =======================
if ($has_voice === 0) {

    // لو المستخدم ضغط زر "تم تسجيل البصمة الصوتية"
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['voice_done'])) {
        $result_file = __DIR__ . '/voice_enroll_result.json';

        if (file_exists($result_file)) {
            $data = json_decode(file_get_contents($result_file), true);

            if (!empty($data['success']) && !empty($data['file_path'])) {
                // نخزن أن المستخدم صار عنده بصمة صوتية
                $update = $conn->prepare("UPDATE users SET has_voice = 1, voice_path = ? WHERE id = ?");
                $update->execute([$data['file_path'], $user_id]);

                // نرجع نحمّل الصفحة من جديد، الآن has_voice = 1 → يدخل الداشبورد العادي
                header("Location: dashboard.php");
                exit;
            } else {
                $msg = $data['message'] ?? 'تعذر قراءة نتيجة التسجيل.';
                $voice_error = "فشل تسجيل البصمة الصوتية: " . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
            }
        } else {
            $voice_error = "لم يتم استلام أي بصمة صوتية. الرجاء التسجيل من المربع أعلاه ثم إعادة المحاولة.";
        }
    }

    // نعرض صفحة تسجيل البصمة الصوتية فقط، ونوقف بقية الكود
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <title>تسجيل البصمة الصوتية</title>
        <link rel="stylesheet" href="styles.css">
    </head>
    <body class="dash-body">

    <main class="verify-page">
        <div class="verify-box">
            <div class="verify-logos">
                <img src="images/absher-logo.png" alt="Absher" class="verify-logo-absher">
                <img src="images/Ministry-of-Interior-01.png" alt="Ministry of Interior" class="verify-logo-moi">
            </div>

            <h1 class="verify-title">تسجيل البصمة الصوتية</h1>
            <p class="verify-text">
                عزيزي المستخدم، نحتاج إلى تسجيل بصمتك الصوتية مرة واحدة فقط،
                ليتم استخدامها لاحقًا في إجراءات التحقق الأمني المتقدمة.
            </p>
            <p class="verify-text" style="font-size:13px;color:#666;margin-top:6px;">
                الرجاء تسجيل مقطع صوتي واضح من خلال النموذج أدناه، ثم الضغط على زر
                <strong>تم تسجيل البصمة الصوتية</strong>.
            </p>

            <?php if (!empty($voice_error)): ?>
                <div class="msg-error" style="margin-top:15px;">
                    <?= $voice_error ?>
                </div>
            <?php endif; ?>

            <!-- Gradio الخاص بالتسجيل الصوتي (voice_enroll.py على بورت 7863) -->
            <iframe
                src="http://127.0.0.1:7863"
                class="voice-frame"
                title="Voice Enroll"
                allow="microphone"
            ></iframe>

            <form method="POST" style="margin-top:20px;">
                <div class="verify-buttons" style="justify-content:center;">
                    <button type="submit" name="voice_done" class="btn-primary" style="max-width:250px;">
                        تم تسجيل البصمة الصوتية
                    </button>
                </div>
            </form>
        </div>
    </main>

    </body>
    </html>
    <?php
    exit; // مهم: نوقف هنا ولا نعرض الداشبورد قبل ما يسجل الصوت
}

// =======================
// من هنا وطالع: الداشبورد العادية + نظام التحذير الأمني
// =======================

// مصفوفة تجمع كل التحذيرات مع نوعها
$warnings = [];

// =======================
// منطق بسيط لرصد حركة غير اعتيادية داخل الويب (تنقل سريع بين الصفحات)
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

// لو تجاوز عدد الحركات 6 خلال 30 ثانية → نعتبرها سلوك غريب (تنقل غير اعتيادي)
if (count($_SESSION['page_moves']) > 6) {
    $warnings[] = [
        'type' => 'nav',
        'text' => 'تم رصد تنقّل غير اعتيادي عبر صفحات المنصة، نوصي بالتحقق من هوية المستخدم.'
    ];
}

// =======================
// استدعاء تحليل سلوك المستخدم (بايثون)
// =======================
require_once 'security_behavior.php';   // تأكدي أن الملف موجود في نفس المجلد

if ($user_id > 0) {

    // ============= حساب فيتشر pages_last_30s و intervals =============
    $pageMoves = $_SESSION['page_moves'] ?? [];
    $pages_last_30s = count($pageMoves);

    $avg_page_interval = 30; // قيمة افتراضية
    $idle_time = 0;

    if ($pages_last_30s >= 2) {
        $intervals = [];
        $prev = null;
        foreach ($pageMoves as $t) {
            if ($prev !== null) {
                $intervals[] = $t - $prev;
            }
            $prev = $t;
        }

        if (!empty($intervals)) {
            $avg_page_interval = array_sum($intervals) / count($intervals);
            $idle_time = max($intervals);
        }
    }

    // ============= مدة الجلسة ============
    $now = time();
    if (!isset($_SESSION['session_start_time'])) {
        $_SESSION['session_start_time'] = $now;
    }
    $session_duration = $now - $_SESSION['session_start_time'];

    // بما إننا الآن في صفحة الهوم فقط، نخلي عدد الصفحات المختلفة = 1
    $unique_pages_count = 1;

    // الأشياء اللي ما نقيسها فعلياً الآن نخليها 0 أو قيمة بسيطة
    $avg_mouse_speed = 0.0;
    $files_last_60s  = 0.0;
    $size_last_60s   = 0.0;
    $click_rate      = 0.0;

    // ============= هنا نجهز المصفوفة بالشكل اللي يبغاه المودل ============
    $behaviorMetrics = [
        'pages_last_30s'     => $pages_last_30s,
        'avg_page_interval'  => $avg_page_interval,
        'avg_mouse_speed'    => $avg_mouse_speed,
        'files_last_60s'     => $files_last_60s,
        'size_last_60s'      => $size_last_60s,
        'session_duration'   => $session_duration,
        'unique_pages_count' => $unique_pages_count,
        'click_rate'         => $click_rate,
        'idle_time'          => $idle_time,
    ];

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
            $warnings[] = [
                'type' => 'model',
                'text' => 'تم رصد سلوك غير اعتيادي من نموذج تحليل السلوك، قد يتم تقييد بعض الخدمات لأسباب أمنية.'
            ];
        }
    }
}

// هل عندنا تحذيرات من PHP (تنقل + مودل)؟
$has_php_warnings = !empty($warnings);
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
            display: none;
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
        .behavior-modal-content ul {
            text-align: right;
            margin: 0 0 10px 0;
            padding-right: 20px;
            font-size: 13px;
        }
        .behavior-modal-content li {
            margin-bottom: 4px;
        }
    </style>
</head>
<body class="dash-body">

<?php if ($has_php_warnings): ?>
    <!-- بوب أب التنبيه الأمني (تحذيرات من PHP: مودل + تنقل + ممكن Mouse) -->
    <div id="behaviorModal" class="behavior-modal" style="display:flex;">
        <div class="behavior-modal-content">
            <h3>تنبيه أمني</h3>
            <ul id="behaviorWarningList">
                <?php foreach ($warnings as $w): ?>
                    <?php
                        $prefix = '';
                        if ($w['type'] === 'nav') {
                            $prefix = 'تنبيه من نظام مراقبة التنقل: ';
                        } elseif ($w['type'] === 'model') {
                            $prefix = 'تنبيه من نموذج تحليل السلوك: ';
                        } elseif ($w['type'] === 'mouse') {
                            $prefix = 'تنبيه من مراقبة حركة المؤشر: ';
                        }
                    ?>
                    <li>
                        <strong><?= $prefix ?></strong>
                        <?= htmlspecialchars($w['text'], ENT_QUOTES, 'UTF-8') ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <button id="behaviorModalAction"
                    class="btn-primary"
                    style="max-width:230px;margin-top:8px;">
                الرجاء التحقق من المستخدم
            </button>
        </div>
    </div>
<?php else: ?>
    <!-- مودال فاضي يستخدمه JS عند تحذير الماوس -->
    <div id="behaviorModal" class="behavior-modal">
        <div class="behavior-modal-content">
            <h3>تنبيه أمني</h3>
            <ul id="behaviorWarningList"></ul>
            <button id="behaviorModalAction"
                    class="btn-primary"
                    style="max-width:230px;margin-top:8px;">
                الرجاء التحقق من المستخدم
            </button>
        </div>
    </div>
<?php endif; ?>

<header class="dash-header-strip">
    <!-- يمين: شعار أبشر + رؤية 2030 -->
    <div class="dash-header-right">
        <img src="images/absher-logo.png" alt="أبشر" class="dash-logo-absher">
        <img src="images/vision2030.png" alt="رؤية 2030" class="dash-logo-vision">
    </div>

    <!-- وسط: كروت -->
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

<section class="dash-search-bar">
    <input type="text" placeholder="اكتب هنا للبحث">
    <button type="button">بحث</button>
</section>

<main class="dash-main-layout">

    <!-- المحتوى الرئيسي (يسار) -->
    <section class="dash-content">

        <!-- 🔐 رسالة نظام تحليل السلوك داخل الصفحة -->
        <?php if ($has_php_warnings): ?>
            <div class="msg-error" style="margin-bottom:15px;">
                <strong>تنبيهات أمنية مفعّلة:</strong>
                <ul style="margin:8px 0 0 0;padding-right:20px;font-size:13px;text-align:right;">
                    <?php foreach ($warnings as $w): ?>
                        <?php
                            $prefix = '';
                            if ($w['type'] === 'nav') {
                                $prefix = 'تنقل الصفحات: ';
                            } elseif ($w['type'] === 'model') {
                                $prefix = 'نموذج تحليل السلوك: ';
                            } elseif ($w['type'] === 'mouse') {
                                $prefix = 'حركة الماوس: ';
                            }
                        ?>
                        <li>
                            <strong><?= $prefix ?></strong>
                            <?= htmlspecialchars($w['text'], ENT_QUOTES, 'UTF-8') ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- الخدمات الرئيسية -->
        <div class="main-services-row">
            <div class="main-service-card">
                <div class="main-service-icon">📅</div>
                <div class="main-service-title">مواعيد</div>
            </div>

            <div class="main-service-card">
                <div class="main-service-icon">👥</div>
                <div class="main-service-title">العمالة</div>
            </div>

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

        <div class="dash-divider-line"></div>

        <h3 class="dash-section-title">خدمات أخرى</h3>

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

<script>
// زر "الرجاء التحقق من المستخدم" → يحول لصفحة التحقق بالوجه
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('behaviorModalAction');
    if (btn) {
        btn.addEventListener('click', function () {
            var current = window.location.pathname.split('/').pop() || 'dashboard.php';
            var redirectParam = encodeURIComponent(current);
            window.location.href = 'verify_risk_face.php?redirect=' + redirectParam;
        });
    }
});

// منطق حركة الماوس (تحذير من نوع mouse)
document.addEventListener('DOMContentLoaded', function () {
    let modal = document.getElementById('behaviorModal');
    let warningList = document.getElementById('behaviorWarningList');

    let mouseMoves = [];
    const WINDOW_MS = 5000;
    const MOVE_THRESHOLD = 80;
    let mouseWarningShown = false;

    document.addEventListener('mousemove', function () {
        const now = Date.now();
        mouseMoves.push(now);

        mouseMoves = mouseMoves.filter(t => now - t <= WINDOW_MS);

        if (!mouseWarningShown && mouseMoves.length > MOVE_THRESHOLD) {
            mouseWarningShown = true;

            const li = document.createElement('li');
            li.innerHTML = '<strong>تنبيه من مراقبة حركة المؤشر: </strong>' +
                'تم رصد حركة غير اعتيادية للفأرة على هذه الجلسة، نوصي بالتحقق من هوية المستخدم.';
            if (warningList) {
                warningList.appendChild(li);
            }

            if (modal) {
                modal.style.display = 'flex';
            }
        }
    });
});
</script>

</body>
</html>
