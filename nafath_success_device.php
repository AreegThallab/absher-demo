<?php
require 'db.php';
require 'device_trust_helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!($_SESSION['is_logged_in'] ?? false)) {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['pending_delegation'], $_SESSION['delegation_step']) ||
    $_SESSION['delegation_step'] !== 'device') {
    header("Location: delegate_vehicle.php");
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header("Location: login.php");
    exit;
}

// 1) نحفظ الجهاز في جدول trusted_devices (لو ما كان محفوظ أصلاً)
$token      = get_or_create_device_token();
$userAgent  = $_SERVER['HTTP_USER_AGENT'] ?? null;
$ipAddress  = $_SERVER['REMOTE_ADDR'] ?? null;
$deviceName = 'جهازي الشخصي';

$stmt = $conn->prepare("
    INSERT INTO trusted_devices (user_id, device_token, user_agent, ip_address, device_name, created_at, last_used_at, is_revoked)
    VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 0)
");
$stmt->execute([$userId, $token, $userAgent, $ipAddress, $deviceName]);

// نحذف متغيرات نفاذ المؤقتة
unset($_SESSION['nafath_code'], $_SESSION['nafath_code_started_at']);

// 2) نجهّز خطوة رمز المفوَّض له (لكن ما ننتقل إلا لما المستخدم يضغط زر المتابعة)
$code = random_int(100000, 999999);
$_SESSION['delegate_otp']         = (string)$code;
$_SESSION['delegate_otp_expires'] = time() + 5 * 60;
$_SESSION['delegation_step']      = 'delegate_otp';

include 'header.php';
?>

<main class="verify-page" style="background-color:#f5f7f8;">
    <div class="verify-box" style="max-width:420px; margin-top:80px; text-align:center;">

        <h1 style="font-size:22px; margin-bottom:10px; color:#333;">
            تم توثيق هذا الجهاز بنجاح
        </h1>

        <p style="font-size:14px; color:#666; margin-bottom:18px;">
            تم ربط هذا الجهاز بحسابك، ويمكنك الآن المتابعة لإكمال إصدار التفويض.
        </p>

        <p style="font-size:13px; color:#999; margin-bottom:24px;">
            اضغط على زر <strong>المتابعة إلى الخطوة التالية</strong> للانتقال إلى رمز التحقق للشخص المُفوَّض له.
        </p>

        <form method="GET" action="verify_delegation_delegate_otp.php">
            <button type="submit" class="btn-primary" style="min-width:240px;">
                المتابعة إلى الخطوة التالية
            </button>
        </form>

        <form method="GET" action="delegate_vehicle.php" style="margin-top:12px;">
            <button type="submit" class="btn-secondary">
                العودة لصفحة التفويضات
            </button>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>
