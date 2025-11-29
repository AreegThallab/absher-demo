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

// نتأكد إنه خلص رمز التحقق
if ($_SESSION['delegation_step'] !== 'face') {
    header("Location: verify_delegation.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // زر إلغاء
    if (isset($_POST['cancel'])) {
        unset(
            $_SESSION['pending_delegation'],
            $_SESSION['delegation_otp'],
            $_SESSION['delegation_otp_expires'],
            $_SESSION['delegation_step']
        );
        header("Location: delegate_vehicle.php");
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

                // تحقّق من أن النتيجة حديثة (مثلاً خلال آخر دقيقتين)
                $now = time();
                $ts  = isset($data['timestamp']) ? (int)$data['timestamp'] : 0;

                if ($ts === 0 || ($now - $ts) > 120) {
                    $error = "نتيجة التحقق قديمة. الرجاء إعادة التحقق بالوجه ثم المحاولة.";
                } elseif (empty($data['verified'])) {
                    // verified = false → شخص مختلف
                    $error = "نتيجة التحقق من الوجه تشير إلى أن الشخص مختلف، لا يمكن المتابعة لإصدار التفويض.";
                } else {
                    // verified = true → نكمّل للخطوة التالية (الصوت)
                    $_SESSION['delegation_step'] = 'voice';
                    header("Location: verify_delegation_voice.php");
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

        <h1 class="verify-title">التحقق بالوجه</h1>
        <p class="verify-text">
            الرجاء تنفيذ التحقق بالوجه (Face ID) قبل متابعة إصدار تفويض المركبة.
        </p>

        <p class="verify-text" style="font-size:13px;color:#666;margin-top:6px;">
            (يتم استخدام نموذج DeepFace لمقارنة صورتك الحالية بالصورة المرجعية المسجلة في النظام.)
        </p>

        <?php if ($error): ?>
            <div class="msg-error" style="margin-top:15px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- دمج Gradio الخاص بـ face_app.py -->
        <iframe
            src="http://127.0.0.1:7861"
            class="voice-frame"
            title="Face ID Demo"
            allow="camera; microphone"
        ></iframe>

        <form method="POST" style="margin-top:20px;">
            <div class="verify-buttons">
                <button type="submit" name="cancel" class="btn-secondary">
                    إلغاء
                </button>
                <button type="submit" name="face_ok" class="btn-primary" style="max-width: 220px;">
                    تم التحقق بالوجه بنجاح
                </button>
            </div>
        </form>

    </div>
</main>

<?php include 'footer.php'; ?>
