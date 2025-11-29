<?php
require 'db.php';
include 'header.php';

// لو ما فيه رمز أو مستخدم معلّق، رجّعه لتسجيل الدخول
if (!isset($_SESSION['otp_code']) || !isset($_SESSION['pending_user_id'])) {
    header("Location: login.php");
    exit;
}

$error = "";
$phone = $_SESSION['pending_user_phone'] ?? '';
$last4 = $phone ? substr($phone, -4) : "****";
$masked_phone = "*****" . $last4;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['cancel'])) {
        // إلغاء التحقق
        unset($_SESSION['pending_user_id'], $_SESSION['pending_user_name'], $_SESSION['pending_user_phone'], $_SESSION['otp_code']);
        header("Location: login.php");
        exit;
    }

    // جمع الأرقام من الخانات الأربع
    $d1 = trim($_POST['d1'] ?? '');
    $d2 = trim($_POST['d2'] ?? '');
    $d3 = trim($_POST['d3'] ?? '');
    $d4 = trim($_POST['d4'] ?? '');

    $entered = $d1 . $d2 . $d3 . $d4;

    if ($entered === (string)$_SESSION['otp_code']) {
        // تفعيل تسجيل الدخول
        $_SESSION['user_id']      = $_SESSION['pending_user_id'];
        $_SESSION['user_name']    = $_SESSION['pending_user_name'];
        $_SESSION['is_logged_in'] = true;

        // تنظيف الجلسة المؤقتة
        unset($_SESSION['pending_user_id'], $_SESSION['pending_user_name'], $_SESSION['pending_user_phone'], $_SESSION['otp_code']);

        header("Location: dashboard.php");
        exit;
    } else {
        $error = "رمز التحقق غير صحيح، حاول مرة أخرى.";
    }
}
?>

<main class="verify-page">
    <div class="verify-box">

        <!-- الشعارات -->
        <div class="verify-logos">
            <!-- شعار أبشر (عدّل المسار حسب اسم ملفك) -->
            <img src="images/absher-logo.png" alt="Absher" class="verify-logo-absher">
            <!-- شعار وزارة الداخلية -->
            <img src="images/Ministry-of-Interior-01.png" alt="Ministry of Interior" class="verify-logo-moi">
        </div>

        <h1 class="verify-title">رمز التحقق</h1>
        <p class="verify-text">
            الرجاء إدخال رقم التأكيد الذي تم إرساله على الجوال
        </p>

        <p class="verify-phone">
            <?= htmlspecialchars($masked_phone) ?>
        </p>

        <!-- (اختياري) إظهار الرمز الحقيقي للتجربة -->
        <p style="font-size:12px;color:#999;margin-top:4px;">
            (تجريبيًا، رمز التحقق هو: <?= htmlspecialchars($_SESSION['otp_code']) ?> )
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
    </div>

    <script>
    // تحريك الفوكس بين خانات الرمز
    const inputs = document.querySelectorAll('.otp-digit');
    inputs.forEach((input, index) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, ''); // أرقام فقط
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

    // فوكس على أول خانة عند فتح الصفحة
    if (inputs.length > 0) {
        inputs[0].focus();
    }
    </script>
</main>

<?php include 'footer.php'; ?>
