<?php
require 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'header.php';

// لازم تكون عملية التفويض شغّالة
if (!isset($_SESSION['pending_delegation'], $_SESSION['delegation_step'])) {
    header("Location: delegate_vehicle.php");
    exit;
}

// نتأكد إنه خلص Face ID والآن في خطوة الصوت
//if ($_SESSION['delegation_step'] !== 'voice') {
  //  header("Location: verify_delegation_face.php");
    //exit;
//}

$pending  = $_SESSION['pending_delegation'];
$error    = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) زر إلغاء بالكامل
    if (isset($_POST['cancel'])) {
        unset(
            $_SESSION['pending_delegation'],
            $_SESSION['delegation_otp'],
            $_SESSION['delegation_otp_expires'],
            $_SESSION['delegation_step'],
            $_SESSION['delegate_otp'],
            $_SESSION['delegate_otp_expires']
        );
        header("Location: delegate_vehicle.php");
        exit;
    }

    // 2) زر تخطي التحقق الصوتي (اختياري)
    if (isset($_POST['skip_voice'])) {
        // ننتقل مباشرة لخطوة توثيق الأجهزة
        $_SESSION['delegation_step'] = 'device';
        header("Location: verify_delegation_device.php");
        exit;
    }

    // 3) زر تم التحقق الصوتي → نقرأ نتيجة Gradio
    if (isset($_POST['voice_ok'])) {

        // نقرأ نتيجة التحقق الصوتي من ملف JSON يكتبه voice_app.py
        $result_file = __DIR__ . '/voice_result.json';

        if (!file_exists($result_file)) {
            $error = "لا توجد نتيجة تحقق صوتي حديثة من نظام التعرف على الصوت. الرجاء تنفيذ التحقق ثم المحاولة مرة أخرى (تأكدي من الضغط على زر Submit داخل مربع الصوت).";
        } else {

            $json = file_get_contents($result_file);
            $data = json_decode($json, true);

            if (!$data || !isset($data['verified'])) {
                $error = "تعذر قراءة نتيجة التحقق الصوتي. الرجاء المحاولة مرة أخرى.";
            } else {

                // تأكد أن النتيجة حديثة (مثلاً آخر دقيقتين)
                $now = time();
                $ts  = isset($data['timestamp']) ? (int)$data['timestamp'] : 0;

                if ($ts === 0 || ($now - $ts) > 120) {
                    $error = "نتيجة التحقق الصوتي قديمة. الرجاء إعادة التحقق ثم المحاولة.";
                } elseif (empty($data['verified'])) {
                    // verified = false → صوت غير مطابق
                    $error = "نتيجة التحقق الصوتي تشير إلى أن الصوت غير مطابق، لا يمكن متابعة إصدار التفويض.";
                } else {
                    // ✅ التحقق الصوتي ناجح → ننتقل لخطوة توثيق الأجهزة
                    $_SESSION['delegation_step'] = 'device';
                    header("Location: verify_delegation_device.php");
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

        <h1 class="verify-title">التحقق الصوتي</h1>
        <p class="verify-text">
            هذه الخطوة اختيارية في النسخة التجريبية. يمكنك تنفيذ التحقق الصوتي لزيادة مستوى الأمان
            أو تخطيه والمتابعة لإكمال إصدار تفويض المركبة.
        </p>

        <p class="verify-text" style="font-size:13px;color:#666;margin-top:6px;">
            (يتم مقارنة الصوت الحالي بالصوت المرجعي باستخدام خصائص MFCC عبر Librosa.)
        </p>

        <?php if ($error): ?>
            <div class="msg-error" style="margin-top:15px;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

<!-- دمج Gradio الخاص بالصوت (voice_app.py على بورت 7860) --> 
<iframe
    src="https://multigyrate-chere-uncharily.ngrok-free.dev"
    width="100%"
    height="500"
    style="border:none; border-radius:14px;"
    allow="microphone; camera; autoplay"
    sandbox="allow-same-origin allow-scripts allow-modals allow-forms allow-popups allow-presentation"
></iframe>


        <form method="POST" style="margin-top:20px;">
            <div class="verify-buttons" style="gap:10px; flex-wrap:wrap; justify-content:center;">
                <button type="submit" name="cancel" class="btn-secondary">
                    إلغاء
                </button>

                <button type="submit" name="skip_voice" class="btn-secondary">
                    تخطي التحقق الصوتي
                </button>

                <button type="submit" name="voice_ok" class="btn-primary" style="max-width: 260px;">
                    تم التحقق الصوتي
                </button>
            </div>
        </form>

    </div>
</main>

<?php include 'footer.php'; ?>
