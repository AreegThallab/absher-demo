<?php
require 'db.php';
require 'device_trust_helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// لازم يكون المستخدم مسجّل دخول وعملية التفويض في خطوة "device"
if (!($_SESSION['is_logged_in'] ?? false)) {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['pending_delegation'], $_SESSION['delegation_step']) ||
    $_SESSION['delegation_step'] !== 'device') {
    header("Location: delegate_vehicle.php");
    exit;
}

include 'header.php';

$error = $_SESSION['nafath_login_error'] ?? '';
unset($_SESSION['nafath_login_error']);

$entered_national_id = $_SESSION['nafath_entered_nid'] ?? '';
unset($_SESSION['nafath_entered_nid']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // إلغاء من هنا يرجعه لصفحة خطوة الجهاز
    if (isset($_POST['cancel'])) {
        header("Location: verify_delegation_device.php");
        exit;
    }

    $entered_national_id = trim($_POST['national_id'] ?? '');

    if ($entered_national_id === '') {
        $error = 'الرجاء إدخال رقم الهوية.';
    } else {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            header("Location: login.php");
            exit;
        }

        $stmt = $conn->prepare("SELECT national_id FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = 'حدث خطأ في جلب بيانات المستخدم.';
        } elseif ($user['national_id'] !== $entered_national_id) {
            $error = 'رقم الهوية المدخل لا يطابق المستخدم الحالي.';
        } else {
            // نجاح التحقق من الهوية → نولّد كود نفاذ ونروح لصفحة الكود
            $code = random_int(10, 99); // رقم من خانتين مثل 54
            $_SESSION['nafath_code'] = $code;
            $_SESSION['nafath_code_started_at'] = time();

            header("Location: nafath_code.php");
            exit;
        }
    }

    $_SESSION['nafath_login_error'] = $error;
    $_SESSION['nafath_entered_nid'] = $entered_national_id;
    header("Location: nafath_login.php");
    exit;
}
?>

<main class="verify-page" style="background-color:#f5f7f8;">
    <div class="verify-box" style="max-width:520px; margin-top:60px;">

                <div style="text-align:center; margin-bottom:16px;">
            <img src="images/NafathLogo.png" alt="نفاذ" style="max-width:110px; height:auto;">
        </div>

        <div style="text-align:center; margin-bottom:20px; font-size:18px; color:#333;">
            النفاذ الوطني الموحّد
        </div>


        <p style="text-align:center; font-size:13px; color:#777; margin-bottom:28px;">
            مرحباً بك، لإتمام العملية يرجى تسجيل الدخول عبر نفاذ.
        </p>

        <div style="background:#fff; border-radius:12px; padding:28px 26px; box-shadow:0 0 0 1px #e1e5ea;">
            <h2 style="font-size:18px; margin:0 0 20px; text-align:center;">الدخول عبر تطبيق نفاذ</h2>

            <?php if (!empty($error)): ?>
                <div style="margin-bottom:15px; padding:10px; border-radius:6px; background:#ffe5e5; color:#b20000; font-size:13px; text-align:center;">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <label for="national_id" style="display:block; font-size:13px; margin-bottom:6px;">
                    رقم الهوية <span style="color:#e53935;">*</span>
                </label>
                <input
                    type="text"
                    id="national_id"
                    name="national_id"
                    value="<?php echo htmlspecialchars($entered_national_id, ENT_QUOTES, 'UTF-8'); ?>"
                    style="width:100%; padding:10px 12px; border-radius:6px; border:1px solid #ccd4dd; font-size:14px; text-align:right;"
                >

                <button type="submit"
                        style="margin-top:18px; width:100%; padding:11px; border:none; border-radius:6px;
                               background-color:#009688; color:#fff; font-size:15px; cursor:pointer;">
                    ﹤ تسجيل الدخول
                </button>

                <div style="margin:16px 0; text-align:center; font-size:13px; color:#999;">
                    أو باستخدام
                </div>

                <button type="button"
                        style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccd4dd;
                               background:#fff; font-size:14px; cursor:not-allowed; color:#888;">
                    اسم المستخدم وكلمة المرور
                </button>

                <button type="submit" name="cancel"
                        style="margin-top:16px; width:100%; padding:10px; border-radius:6px; border:none;
                               background:#e0e0e0; font-size:14px; cursor:pointer;">
                    إلغاء
                </button>
            </form>
        </div>

        <!-- فوتر بسيط مشابه -->
        <div style="margin-top:24px; text-align:center; font-size:12px; color:#777; line-height:1.8;">
            <span>عن نفاذ</span> ·
            <span>الدعم الفني</span> ·
            <span>سياسة الخصوصية</span> ·
            <span>الشروط والأحكام</span>
        </div>

    </div>
</main>

<?php include 'footer.php'; ?>
