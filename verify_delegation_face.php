<?php
require 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'header.php';

// وضع الاختبار؟ (لو تبين زر تخطي)
$debug_mode = isset($_GET['debug']) && $_GET['debug'] == '1';

// لازم تكون عملية التفويض شغّالة
if (!isset($_SESSION['pending_delegation'], $_SESSION['delegation_step'])) {
    header("Location: delegate_vehicle.php");
    exit;
}

// لازم نكون في خطوة الوجه
if ($_SESSION['delegation_step'] !== 'face') {
    header("Location: verify_delegation.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // زر إلغاء العملية كاملة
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

    // زر تخطي الوجه (للاختبار فقط)
    if ($debug_mode && isset($_POST['skip'])) {
        $_SESSION['delegation_step'] = 'voice';
        header("Location: verify_delegation_voice.php");
        exit;
    }

    // زر "تم التحقق بالوجه بنجاح"
    if (isset($_POST['face_ok'])) {

        $result_file = __DIR__ . '/face_result.json';

        if (!file_exists($result_file)) {
            $error = "لا توجد نتيجة تحقق حديثة. الرجاء تنفيذ التحقق بالوجه أولاً.";
        } else {
            $json = file_get_contents($result_file);
            $data = json_decode($json, true);

            if (!$data || !isset($data['verified'])) {
                $error = "تعذّر قراءة نتيجة التحقق من الوجه.";
            } else {
                $now = time();
                $ts  = isset($data['timestamp']) ? intval($data['timestamp']) : 0;

                // نتأكد إن النتيجة جديدة (مثلاً خلال آخر دقيقتين)
                if ($ts === 0 || ($now - $ts) > 120) {
                    $error = "نتيجة التحقق قديمة. الرجاء إعادة المحاولة.";
                } elseif (empty($data['verified'])) {
                    $score = isset($data['score']) ? $data['score'] : null;
                    $error = "الوجه غير مطابق لصاحب الحساب." .
                             ($score !== null ? " (درجة التطابق: " . htmlspecialchars($score) . ")" : "");
                } else {
                    // ✅ هنا الوجه متحقق → ننتقل للصوت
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
            <img src="images/absher-logo.png" class="verify-logo-absher" alt="Absher">
            <img src="images/Ministry-of-Interior-01.png" class="verify-logo-moi" alt="MOI">
        </div>

        <h1 class="verify-title">التحقق بالوجه</h1>

        <p class="verify-text">
            الرجاء تنفيذ التحقق بالوجه قبل متابعة إصدار التفويض.
        </p>

        <?php if ($error): ?>
            <div class="msg-error" style="margin-top:15px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- رابط يفتح واجهة التحقق بالوجه (Gradio) -->
<iframe 
    src="https://randal-apish-nondistortedly.ngrok-free.dev/?ngrok-skip-browser-warning=true"
    width="100%"
    height="500"
    style="border:none; border-radius:14px;"
    allow="camera; microphone; autoplay"
    sandbox="allow-same-origin allow-scripts allow-modals allow-forms allow-popups allow-presentation">
</iframe>


        <form method="POST" style="margin-top:20px;">
            <div class="verify-buttons">

                <?php if ($debug_mode): ?>
                    <button type="submit" name="skip" class="btn-secondary" style="background:#666;">
                        تخطي خطوة التحقق بالوجه (اختبار)
                    </button>
                <?php endif; ?>

                <button type="submit" name="cancel" class="btn-secondary">
                    إلغاء العملية
                </button>

                <button type="submit" name="face_ok" class="btn-primary" style="max-width:230px;">
                    تم التحقق بالوجه بنجاح
                </button>
            </div>
        </form>

    </div>
</main>

<?php include 'footer.php'; ?>
