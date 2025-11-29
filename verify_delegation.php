<?php
require 'db.php';
include 'header.php';

// لازم تكون بيانات التفويض موجودة في السيشن
if (!isset($_SESSION['delegation_otp'], $_SESSION['pending_delegation'])) {
    header("Location: delegate_vehicle.php");
    exit;
}

$error   = "";
$phone   = $_SESSION['user_phone'] ?? '';   // خزّني رقم الجوال في السيشن وقت تسجيل الدخول لو تبين
$last4   = $phone ? substr($phone, -4) : "0000";
$masked  = "********" . $last4;            // نفس الشكل في الصورة

$otp     = (string)($_SESSION['delegation_otp'] ?? '');
$otp_exp = $_SESSION['delegation_otp_expires'] ?? 0;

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

    // ست خانات
    $d1 = trim($_POST['d1'] ?? '');
    $d2 = trim($_POST['d2'] ?? '');
    $d3 = trim($_POST['d3'] ?? '');
    $d4 = trim($_POST['d4'] ?? '');
    $d5 = trim($_POST['d5'] ?? '');
    $d6 = trim($_POST['d6'] ?? '');

    $entered = $d1 . $d2 . $d3 . $d4 . $d5 . $d6;

    // التحقق من انتهاء صلاحية الرمز
    if (!$otp || time() > $otp_exp) {
        $error = "انتهت صلاحية رمز التحقق، الرجاء إعادة طلب التفويض من جديد.";
    } elseif ($entered === $otp) {
        // نجاح الرمز → نحط المرحلة التالية Face ID وننقل المستخدم
        $_SESSION['delegation_step'] = 'face';
        header("Location: verify_delegation_face.php");
        exit;
    } else {
        $error = "رمز التحقق غير صحيح، حاول مرة أخرى.";
    }
}
?>

<main class="verify-page">
    <div class="verify-box">

        <div class="verify-logos">
            <img src="images/absher-logo.png" alt="Absher" class="verify-logo-absher">
            <img src="images/Ministry-of-Interior-01.png" alt="Ministry of Interior" class="verify-logo-moi">
        </div>

        <h1 class="verify-title">رمز التحقق</h1>
        <p class="verify-text">
            الرجاء إدخال رقم التأكيد الذي تم إرساله على الجوال لإتمام تفويض المركبة.
        </p>

        <p class="verify-phone">
            <?= htmlspecialchars($masked) ?>
        </p>

        <!-- للتجربة فقط: إظهار الرمز الحقيقي -->
        <p style="font-size:12px;color:#999;margin-top:4px;">
            (تجريبيًا، رمز التحقق هو: <?= htmlspecialchars($otp) ?> )
        </p>

        <?php if ($error): ?>
            <div class="msg-error" style="margin-top:15px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="verify-form">
            <div class="otp-inputs">
                <input type="text" name="d1" maxlength="1" class="otp-digit" inputmode="numeric" autocomplete="one-time-code">
                <input type="text" name="d2" maxlength="1" class="otp-digit" inputmode="numeric">
                <input type="text" name="d3" maxlength="1" class="otp-digit" inputmode="numeric">
                <input type="text" name="d4" maxlength="1" class="otp-digit" inputmode="numeric">
                <input type="text" name="d5" maxlength="1" class="otp-digit" inputmode="numeric">
                <input type="text" name="d6" maxlength="1" class="otp-digit" inputmode="numeric">
            </div>

            <div class="verify-buttons">
                <button type="submit" name="cancel" class="btn-secondary">
                    إلغاء
                </button>
                <button type="submit" class="btn-primary" style="max-width: 200px;">
                    تأكيد
                </button>
            </div>
        </form>

        <script>
        const inputs = document.querySelectorAll('.otp-digit');
        inputs.forEach((input, index) => {
            input.addEventListener('input', () => {
                // أرقام فقط
                input.value = input.value.replace(/\D/g, '');
                if (input.value && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !input.value && index > 0) {
                    inputs[index - 1].focus();
                }
            });
        });

        if (inputs.length > 0) {
            inputs[0].focus();
        }
        </script>

    </div>
</main>

<?php include 'footer.php'; ?>
