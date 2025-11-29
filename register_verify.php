<?php
require 'db.php';
include 'header.php';

// لازم تكون بيانات التسجيل موجودة في السيشن
if (!isset($_SESSION['reg_otp'], $_SESSION['reg_national_id'])) {
    header("Location: register.php");
    exit;
}

$error      = "";
$completed  = false;
$name       = $_SESSION['reg_full_name'] ?? '';
$phone      = $_SESSION['reg_phone'] ?? '';
$last4      = $phone ? substr($phone, -4) : "****";
$masked     = "*****" . $last4;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // زر إلغاء
    if (isset($_POST['cancel'])) {
        unset(
            $_SESSION['reg_national_id'],
            $_SESSION['reg_full_name'],
            $_SESSION['reg_phone'],
            $_SESSION['reg_email'],
            $_SESSION['reg_password_hash'],
            $_SESSION['reg_otp']
        );
        header("Location: register.php");
        exit;
    }

    $d1 = trim($_POST['d1'] ?? '');
    $d2 = trim($_POST['d2'] ?? '');
    $d3 = trim($_POST['d3'] ?? '');
    $d4 = trim($_POST['d4'] ?? '');

    $entered = $d1 . $d2 . $d3 . $d4;

    if ($entered === (string)$_SESSION['reg_otp']) {

        // إدخال المستخدم فعليًا في قاعدة البيانات
        $national_id   = $_SESSION['reg_national_id'];
        $full_name     = $_SESSION['reg_full_name'];
        $phone         = $_SESSION['reg_phone'];
        $email         = $_SESSION['reg_email'];
        $password_hash = $_SESSION['reg_password_hash'];

        try {
            $stmt = $conn->prepare("
                INSERT INTO users (national_id, full_name, phone, email, password_hash)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$national_id, $full_name, $phone, $email, $password_hash]);

            // تنظيف بيانات التسجيل المؤقتة
            unset(
                $_SESSION['reg_national_id'],
                $_SESSION['reg_full_name'],
                $_SESSION['reg_phone'],
                $_SESSION['reg_email'],
                $_SESSION['reg_password_hash'],
                $_SESSION['reg_otp']
            );

            $completed = true;

        } catch (Exception $e) {
            $error = "حدث خطأ أثناء إنشاء الحساب، حاول مرة أخرى.";
        }

    } else {
        $error = "رمز التحقق غير صحيح، حاول مرة أخرى.";
    }
}
?>

<main class="verify-page">
    <div class="verify-box">

        <?php if ($completed): ?>

            <!-- حالة: تم إنشاء الحساب بنجاح -->
            <div class="verify-logos">
                <img src="images/absher-logo.png" alt="Absher" class="verify-logo-absher">
                <img src="images/Ministry-of-Interior-01.png" alt="Ministry of Interior" class="verify-logo-moi">
            </div>

            <h1 class="verify-title">تم إنشاء حسابك بنجاح</h1>
            <p class="verify-text">
                شكرًا لك <?= htmlspecialchars($name) ?>، تم تسجيل حسابك في النظام بنجاح.
            </p>

            <a href="login.php" class="btn-primary" style="display:inline-block;max-width:220px;margin-top:25px;text-align:center;">
                الانتقال إلى صفحة تسجيل الدخول
            </a>

        <?php else: ?>

            <!-- حالة: طلب إدخال رمز التحقق -->
            <div class="verify-logos">
                <img src="images/absher-logo.png" alt="Absher" class="verify-logo-absher">
                <img src="images/Ministry-of-Interior-01.png" alt="Ministry of Interior" class="verify-logo-moi">
            </div>

            <h1 class="verify-title">رمز التحقق</h1>
            <p class="verify-text">
                الرجاء إدخال رقم التأكيد الذي تم إرساله على الجوال
            </p>

            <p class="verify-phone">
                <?= htmlspecialchars($masked) ?>
            </p>

            <!-- للتجربة فقط: إظهار الرمز الحقيقي -->
            <p style="font-size:12px;color:#999;margin-top:4px;">
                (تجريبيًا، رمز التحقق هو: <?= htmlspecialchars($_SESSION['reg_otp']) ?> )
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

            <script>
            const inputs = document.querySelectorAll('.otp-digit');
            inputs.forEach((input, index) => {
                input.addEventListener('input', () => {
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

        <?php endif; ?>

    </div>
</main>

<?php include 'footer.php'; ?>
