<?php
require 'db.php';
include 'header.php';

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $national_id = trim($_POST['national_id'] ?? '');
    $password    = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM users WHERE national_id = ?");
    $stmt->execute([$national_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {

        // 1) توليد رمز تحقق عشوائي من 4 أرقام
        $otp = rand(1000, 9999);

        // 2) تخزين بيانات مؤقتة في السيشن لحين إدخال الرمز
        $_SESSION['pending_user_id']    = $user['id'];
        $_SESSION['pending_user_name']  = $user['full_name'];
        $_SESSION['pending_user_phone'] = $user['phone'];
        $_SESSION['otp_code']           = $otp;

        // ملاحظة: هنا ما ندخل المستخدم بشكل كامل إلا بعد التحقق
        $_SESSION['is_logged_in'] = false;

        // 3) تحويل المستخدم لصفحة التحقق
        header("Location: verify.php");
        exit;

    } else {
        $error = "رقم الهوية أو كلمة المرور غير صحيحة.";
    }
}
?>

<main class="login-two-column">

    <!-- يسار: الصورة -->
    <section class="login-left-image"></section>

    <!-- يمين: بوكس تسجيل الدخول -->
    <section class="login-right-box">
        <div class="login-card">
            <h2>تسجيل الدخول</h2>

            <?php if ($error): ?>
                <div class="msg-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">

                <div class="field">
                    <label>اسم المستخدم أو رقم الهوية</label>
                    <input type="text" name="national_id" placeholder="اسم المستخدم أو رقم الهوية" required>
                </div>

                <div class="field">
                    <label>كلمة المرور</label>
                    <input type="password" name="password" placeholder="كلمة المرور" required>
                </div>

                <a href="#" class="small-link">نسيت كلمة المرور؟</a>

                <button type="submit" class="btn-primary" style="margin-top:16px;">
                    تسجيل الدخول
                </button>

                <p style="text-align:center;margin-top:18px;font-size:13px;">
                    مستخدم جديد؟
                    <a href="register.php" class="link">تسجيل مستخدم جديد</a>
                </p>
            </form>
        </div>
    </section>

</main>

<?php include 'footer.php'; ?>
