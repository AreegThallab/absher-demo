<?php
require 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'header.php';

// لازم يكون المستخدم مسجل دخول
if (empty($_SESSION['is_logged_in'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit;
}

// الصفحة اللي بنرجع لها بعد التسجيل (مثلاً dashboard.php)
$redirect_to = 'dashboard.php';
if (!empty($_GET['redirect'])) {
    $candidate = basename($_GET['redirect']);
    if (preg_match('/^[A-Za-z0-9_\-\.]+$/', $candidate)) {
        $redirect_to = $candidate;
    }
}

// نجيب بيانات المستخدم
$stmt = $conn->prepare("SELECT full_name, national_id, voice_enrolled FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("المستخدم غير موجود في النظام.");
}

$full_name     = $user['full_name'] ?? 'مستخدم أبشر';
$national_id   = $user['national_id'] ?? '';
$voice_enrolled = (int)($user['voice_enrolled'] ?? 0);

// لو أصلاً مسجل بصمة صوت، نرجعه للداشبورد
if ($voice_enrolled === 1) {
    header("Location: $redirect_to");
    exit;
}

// نكتب ملف auth_target.json عشان سكربت بايثون يعرف أي هوية يربط بها البصمة
$auth_payload = [
    'national_id' => $national_id,
    'full_name'   => $full_name,
    'mode'        => 'voice_enroll'
];

file_put_contents(__DIR__ . '/auth_target.json', json_encode($auth_payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // زر تخطي مخفي للمطور فقط (مثلاً نفعّله من الـ DevTools)
    if (isset($_POST['skip_enroll'])) {
        header("Location: $redirect_to");
        exit;
    }

    // زر "تم تسجيل بصمة الصوت"
    if (isset($_POST['voice_ok'])) {

        $result_file = __DIR__ . '/voice_enroll_result.json';

        if (!file_exists($result_file)) {
            $error = "لا توجد نتيجة تسجيل حديثة من نظام بصمة الصوت. الرجاء تسجيل الصوت والضغط على زر التحقق داخل المربع، ثم المحاولة مرة أخرى.";
        } else {
            $json = file_get_contents($result_file);
            $data = json_decode($json, true);

            if (!$data || empty($data['enrolled'])) {
                $error = "تعذر قراءة نتيجة تسجيل البصمة الصوتية. الرجاء المحاولة مرة أخرى.";
            } else {
                $now = time();
                $ts  = isset($data['timestamp']) ? (int)$data['timestamp'] : 0;
                $nid = $data['national_id'] ?? null;

                // نتأكد أن التسجيل حديث (خلال آخر 10 دقائق مثلاً)
                if ($ts === 0 || ($now - $ts) > 600) {
                    $error = "نتيجة تسجيل البصمة قديمة. الرجاء إعادة التسجيل ثم المحاولة.";
                } elseif (!$national_id || strval($nid) !== strval($national_id)) {
                    $error = "تم تسجيل بصمة صوتية، لكنها لا تتطابق مع رقم الهوية الخاص بهذا الحساب.";
                } else {
                    // ✅ كل شيء تمام: نحدّث فلاغ voice_enrolled ونرجّع المستخدم للداشبورد
                    $upd = $conn->prepare("UPDATE users SET voice_enrolled = 1 WHERE id = ?");
                    $upd->execute([$user_id]);

                    header("Location: $redirect_to");
                    exit;
                }
            }
        }
    }
}
?>

<main class="verify-page">
    <div class="verify-box">

        <div class="verify-logos">
            <img src="images/absher-logo.png" alt="Absher" class="verify-logo-absher">
            <img src="images/Ministry-of-Interior-01.png" alt="Ministry of Interior" class="verify-logo-moi">
        </div>

        <h1 class="verify-title">إكمال التسجيل – بصمة الصوت</h1>

        <p class="verify-text">
            كجزء من تعزيز الأمان في منصة أبشر التجريبية، يلزم تسجيل بصمة صوتية
            لهذا الحساب ليتم استخدامها لاحقًا في إجراءات التحقق عند وجود نشاط غير اعتيادي.
        </p>

        <p class="verify-text" style="font-size:13px;color:#666;margin-top:6px;">
            سيتم ربط بصمة الصوت بالحساب التالي:
            <br>
            <strong>الاسم:</strong>
            <?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?><br>
            <strong>رقم الهوية:</strong>
            <?= htmlspecialchars($national_id, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <?php if ($error): ?>
            <div class="msg-error" style="margin-top:15px;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Gradio الخاص بتسجيل بصمة الصوت (voice_enroll_app.py على بورت 7863) -->
        <iframe
            src="http://127.0.0.1:7863"
            class="voice-frame"
            title="Voice Enroll"
            allow="microphone; camera"
        ></iframe>

        <form method="POST" style="margin-top:20px;">
            <div class="verify-buttons">
                <button type="submit" name="voice_ok" class="btn-primary" style="max-width: 260px;">
                    تم تسجيل بصمة الصوت
                </button>

                <!-- زر تخطي مخفي للمطور (تقدرين تحطين له style display:none وتفعلينه من أدوات المطور عند الحاجة) -->
                <button type="submit" name="skip_enroll" class="btn-secondary" style="display:none;">
                    تخطي (للاختبار فقط)
                </button>
            </div>
        </form>

    </div>
</main>

<?php include 'footer.php'; ?>
