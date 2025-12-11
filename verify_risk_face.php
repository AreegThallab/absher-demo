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

// نجيب بيانات المستخدم عشان نطابق رقم الهوية مع نتيجة المودل
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit;
}

// الصفحة اللي بنرجع لها بعد التحقق (مثلاً dashboard.php افتراضيًا)
$redirect_to = 'dashboard.php';
if (!empty($_GET['redirect'])) {
    $candidate = basename($_GET['redirect']); // حماية بسيطة
    if (preg_match('/^[A-Za-z0-9_\-\.]+$/', $candidate)) {
        $redirect_to = $candidate;
    }
}

// نفترض عندك جدول users فيه full_name, national_id
$stmt = $conn->prepare("SELECT full_name, national_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("المستخدم غير موجود في النظام.");
}

$full_name   = $user['full_name'] ?? 'مستخدم أبشر';
$national_id = $user['national_id'] ?? '';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ✅ زر تخطي مخفي (للتجربة فقط) – يظهر عند ?debug=1
    if (isset($_POST['skip_face'])) {
        $_SESSION['last_risk_face_verified_at'] = time();
        header("Location: " . $redirect_to);
        exit;
    }

    // زر "تم التحقق بالوجه بنجاح"
    if (isset($_POST['face_ok'])) {

        $result_file = __DIR__ . '/face_result.json';

        if (!file_exists($result_file)) {
            $error = "لا توجد نتيجة تحقق حديثة من نظام التعرف على الوجه. الرجاء تنفيذ التحقق ثم المحاولة مرة أخرى.";
        } else {
            $json = file_get_contents($result_file);
            $data = json_decode($json, true);

            if (!$data || !isset($data['verified'])) {
                $error = "تعذر قراءة نتيجة التحقق من الوجه. الرجاء المحاولة مرة أخرى.";
            } else {

                $now        = time();
                $ts         = isset($data['timestamp']) ? (int)$data['timestamp'] : 0;
                $verified   = !empty($data['verified']);
                $matched_id = $data['matched_id'] ?? null;

                // التحقق أن النتيجة حديثة
                if ($ts === 0 || ($now - $ts) > 120) {
                    $error = "نتيجة التحقق قديمة. الرجاء إعادة التحقق بالوجه ثم المحاولة.";
                } elseif (!$verified) {
                    $error = "نتيجة التحقق من الوجه تشير إلى أن الوجه غير مطابق، لا يمكن تأكيد الهوية.";
                } elseif (!$national_id || strval($matched_id) !== strval($national_id)) {
                    // تطابق رقم الهوية
                    $error = "تم التحقق من وجه، لكنه لا يطابق رقم هوية صاحب هذا الحساب. تم رفض التحقق.";
                } else {
                    // ✅ كله تمام
                    $_SESSION['last_risk_face_verified_at'] = $now;
                    header("Location: " . $redirect_to);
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

        <h1 class="verify-title">التحقق من هوية المستخدم بالوجه</h1>

        <p class="verify-text">
            تم رصد نشاط أمني غير اعتيادي على هذا الحساب، لذلك نحتاج إلى التحقق من هوية المستخدم
            عن طريق مطابقة بصمة الوجه مع البيانات المسجلة في النظام.
        </p>

        <p class="verify-text" style="font-size:13px;color:#666;margin-top:6px;">
            سيتم مقارنة صورتك الحالية مع الصورة المرتبطة برقم الهوية:
            <br>
            <strong>الاسم:</strong>
            <?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>
            <br>
            <strong>رقم الهوية المسجّل:</strong>
            <?= htmlspecialchars($national_id, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <?php if ($error): ?>
            <div class="msg-error" style="margin-top:15px;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Gradio الخاص بالتحقق من الوجه -->
        <iframe
            src="http://127.0.0.1:7860"
            class="voice-frame"
            title="Face Verification"
            allow="camera; microphone"
        ></iframe>

        <form method="POST" style="margin-top:20px;">
            <div class="verify-buttons" style="justify-content:center; gap:10px;">
                <button type="submit" name="face_ok" class="btn-primary" style="max-width: 260px;">
                    تم التحقق بالوجه ومطابقة الهوية
                </button>

                <?php if (isset($_GET['debug']) && $_GET['debug'] == '1'): ?>
                    <button type="submit" name="skip_face" class="btn-secondary" style="background:#ccc;">
                        ⚠️ تخطي (للتجربة فقط)
                    </button>
                <?php endif; ?>
            </div>
        </form>

    </div>
</main>

<?php include 'footer.php'; ?>
