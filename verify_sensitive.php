<?php
require 'db.php';
include 'header.php';

if (!($_SESSION['is_logged_in'] ?? false)) {
    header("Location: login.php");
    exit;
}

// تحديد الخدمة المطلوبة
$service = $_GET['service'] ?? ($_SESSION['pending_service'] ?? 'change_mobile');
$_SESSION['pending_service'] = $service;

// توليد كود تحقق في حال لم يكن موجود
if (!isset($_SESSION['otp_code'])) {
    $_SESSION['otp_code'] = rand(100000, 999999);
}

$otp = $_SESSION['otp_code'];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_otp = trim($_POST['user_otp'] ?? '');
    if ($user_otp === (string)$otp) {
        $_SESSION['sensitive_verified'] = true;
        unset($_SESSION['otp_code']);

        if ($service === 'update_profile') {
            header("Location: sensitive_update_profile.php");
        } else {
            header("Location: sensitive_change_mobile.php");
        }
        exit;
    } else {
        $error = "الكود الذي تم إدخاله غير صحيح. حاول مرة أخرى.";
    }
}
?>
<main class="page">
    <section class="card" style="max-width:480px;">
        <h2>التحقق الإضافي للخدمة الحساسة</h2>

        <p style="font-size:13px;">
            لأسباب أمنية، يلزم إدخال كود تحقق قبل استخدام الخدمات الحساسة.
            في النظام الحقيقي يتم إرسال الكود إلى الجوال، لكن هنا نعرضه على الشاشة لأغراض التدريب فقط.
        </p>

        <?php if ($error): ?>
            <div class="msg-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="msg-success">
            <strong>كود التحقق (تجريبي):</strong>
            <span style="font-family:monospace;font-size:16px;"><?= $otp ?></span>
        </div>

        <form method="POST">
            <div class="field">
                <label>أدخل كود التحقق:</label>
                <input type="text" name="user_otp" required>
            </div>
            <button type="submit" class="btn-primary">تأكيد</button>
        </form>

        <p style="font-size:12px;margin-top:10px;color:#777;">
            يمكن إعادة تحميل الصفحة لتوليد كود جديد (يُعاد تعيينه في كل مرة).
        </p>
    </section>
</main>
<?php include 'footer.php'; ?>
