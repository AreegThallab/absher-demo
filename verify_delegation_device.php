<?php
require 'db.php';
require 'device_trust_helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'header.php';

// التحقق إن عملية التفويض موجودة
if (!isset($_SESSION['pending_delegation'], $_SESSION['delegation_step'])) {
    header("Location: delegate_vehicle.php");
    exit;
}

// نضمن إننا في خطوة "device"
if ($_SESSION['delegation_step'] !== 'device') {
    if ($_SESSION['delegation_step'] === 'voice') {
        header("Location: verify_delegation_voice.php");
    } else {
        header("Location: delegate_vehicle.php");
    }
    exit;
}

// =============================
// معالجة الأزرار العامّة (إلغاء / جهاز سابق / نفاذ)
// =============================

// إلغاء العملية بالكامل (زر إلغاء)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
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

// لو اختار "توثيق عبر جهاز موثوق سابقاً"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['via_old_device'])) {
    // نخزّن إننا بنوثّق الجهاز الجديد عن طريق جهاز سابق
    $_SESSION['device_trust_mode'] = 'old_device';

    // نروح لصفحة تبدأ عملية الربط مع الجهاز السابق
    header("Location: trusted_device_start.php");
    exit;
}

// لو اختار "توثيق عبر نفاذ"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['via_nafath'])) {
    // نفس الفكرة – نقدر نخزّن المود لو حبّينا نستخدمه في التقارير
    $_SESSION['device_trust_mode'] = 'nafath';

    header("Location: nafath_login.php");
    exit;
}

// =============================
// من هنا نحدد هل هذا الجهاز موثوق أصلاً أو لا
// =============================

$isTrusted = is_device_trusted_for_current_user();

// لو ضغط زر "المتابعة للخطوة التالية" في حالة جهاز موثّق
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['go_next']) && $isTrusted) {

    // نولّد رمز للمفوَّض له وننتقل لخطوة رمز المفوَّض
    $code = random_int(100000, 999999);
    $_SESSION['delegate_otp'] = (string) $code;
    $_SESSION['delegate_otp_expires'] = time() + 5 * 60;
    $_SESSION['delegation_step'] = 'delegate_otp';

    header("Location: verify_delegation_delegate_otp.php");
    exit;
}

?>

<main class="verify-page">
    <div class="verify-box">

        <div class="verify-logos">
            <img src="images/absher-logo.png" alt="Absher" class="verify-logo-absher">
            <img src="images/Ministry-of-Interior-01.png" alt="Ministry of Interior" class="verify-logo-moi">
        </div>

        <?php if ($isTrusted): ?>
            <!-- ✅ حالة: الجهاز موثّق مسبقاً -->
            <div style="text-align:center; margin-top:20px;">

                <h1 class="verify-title">هذا الجهاز موثّق</h1>

                <p class="verify-text" style="font-size:14px; color:#555;">
                    تم ربط هذا الجهاز بحسابك من قبل، يمكنك المتابعة لإكمال إصدار التفويض.
                </p>

                <form method="POST" style="margin-top:24px;">
                    <button type="submit" name="go_next" class="btn-primary" style="min-width:260px;">
                        المتابعة إلى الخطوة التالية
                    </button>
                </form>

                <form method="POST" style="margin-top:12px;">
                    <button type="submit" name="cancel" class="btn-secondary">
                        إلغاء العملية
                    </button>
                </form>
            </div>

        <?php else: ?>
            <!-- ❌ حالة: الجهاز غير موثّق → نعطيه خيارين: جهاز سابق / نفاذ -->

            <h1 class="verify-title" style="margin-top:10px;">توثيق هذا الجهاز</h1>

            <p class="verify-text">
                حماية لحسابك، يلزم توثيق هذا الجهاز قبل المتابعة لإصدار التفويض.
            </p>

            <p class="verify-text" style="font-size:13px;color:#666;margin-top:6px;">
                يمكنك اختيار إحدى الطريقتين التاليتين:
            </p>

            <!-- الخيار 1: استخدام جهاز موثوق سابقاً -->
            <form method="POST" style="margin-top:20px; text-align:center;">
                <button type="submit" name="via_old_device"
                        class="btn-primary"
                        style="max-width:320px; margin:auto; display:flex;
                               align-items:center; justify-content:center;
                               gap:10px; padding:10px 18px;">

                    <i class="fa fa-mobile" style="font-size:18px;"></i>
                    توثيق هذا الجهاز باستخدام جهاز موثوق سابقاً
                </button>
            </form>

            <!-- سطر فصل بسيط -->
            <div style="text-align:center; margin:12px 0; color:#999; font-size:13px;">
                أو
            </div>

            <!-- الخيار 2: نفاذ -->
            <form method="POST" style="margin-top:4px; text-align:center;">
                <button type="submit" name="via_nafath"
                        class="btn-secondary"
                        style="max-width:320px; margin:auto; display:flex;
                               align-items:center; justify-content:center;
                               gap:12px; padding:10px 18px;">

                    <div style="
                        width:28px;
                        height:28px;
                        border-radius:50%;
                        background:#ffffff;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                    ">
                        <img src="images/NafathLogo.png" alt="نفاذ"
                             style="width:18px; height:18px; object-fit:contain;">
                    </div>

                    توثيق الجهاز عبر بوابة النفاذ الوطني
                </button>
            </form>

            <form method="POST" style="margin-top:16px;">
                <button type="submit" name="cancel" class="btn-secondary">
                    إلغاء العملية
                </button>
            </form>
        <?php endif; ?>

    </div>
</main>

<?php include 'footer.php'; ?>
