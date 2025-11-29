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

// نتأكد إننا في خطوة "device"
if ($_SESSION['delegation_step'] !== 'device') {
    // لو لسه في الصوت رجّعيهم هناك، غير كذا رجّعيهم للبداية
    if ($_SESSION['delegation_step'] === 'voice') {
        header("Location: verify_delegation_voice.php");
    } else {
        header("Location: delegate_vehicle.php");
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // إلغاء العملية بالكامل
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

    // تخطي توثيق الأجهزة → نولّد رمز للشخص المفوَّض له ونروح لصفحة الرمز
    if (isset($_POST['skip_device'])) {
        $code = random_int(100000, 999999);
        $_SESSION['delegate_otp']         = (string)$code;
        $_SESSION['delegate_otp_expires'] = time() + 5 * 60; // صالح لخمس دقائق
        $_SESSION['delegation_step']      = 'delegate_otp';

        header("Location: verify_delegation_delegate_otp.php");
        exit;
    }
}
?>

<main class="verify-page">
    <div class="verify-box">

        <div class="verify-logos">
            <img src="images/absher-logo.png" alt="Absher" class="verify-logo-absher">
            <img src="images/Ministry-of-Interior-01.png" alt="Ministry of Interior" class="verify-logo-moi">
        </div>

        <h1 class="verify-title">توثيق الأجهزة</h1>
        <p class="verify-text">
            قريبًا سيتم إضافة طبقة إضافية لحماية الحساب من خلال توثيق أجهزة المستخدم
            واعتماد الدخول من الأجهزة الموثوقة فقط.
        </p>

        <p class="verify-text" style="font-size:13px;color:#666;margin-top:6px;">
            في هذه النسخة التجريبية، يمكنك تخطي خطوة توثيق الأجهزة والمتابعة لإدخال
            <strong>رمز تحقق الشخص المُفوَّض له</strong> لإكمال إصدار التفويض.
        </p>

        <form method="POST" style="margin-top:24px;">
            <div class="verify-buttons" style="gap:10px; flex-wrap:wrap; justify-content:center;">
                <button type="submit" name="cancel" class="btn-secondary">
                    إلغاء
                </button>

                <button type="submit" name="skip_device" class="btn-primary" style="max-width:260px;">
                    تخطي توثيق الأجهزة والمتابعة
                </button>
            </div>
        </form>

    </div>
</main>

<?php include 'footer.php'; ?>
