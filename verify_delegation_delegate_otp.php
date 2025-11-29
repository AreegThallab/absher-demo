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

// نتأكد أننا فعلاً في خطوة رمز المفوَّض له
if ($_SESSION['delegation_step'] !== 'delegate_otp') {
    // لو أحد دخل الصفحة يدوي نرجّعه للخطوة الصحيحة
    header("Location: verify_delegation_voice.php");
    exit;
}

$pending = $_SESSION['pending_delegation'];
$error   = "";
$success = false;

// لأغراض التجربة فقط: لو ما كان فيه كود للمفوَّض له في السيشن نولّده ونحفظه
if (empty($_SESSION['delegate_otp'])) {
    $_SESSION['delegate_otp'] = str_pad((string)rand(0, 999999), 6, '0', STR_PAD_LEFT);
}
$delegateOtp = $_SESSION['delegate_otp'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // إلغاء
    if (isset($_POST['cancel'])) {
        unset(
            $_SESSION['pending_delegation'],
            $_SESSION['delegation_otp'],
            $_SESSION['delegation_otp_expires'],
            $_SESSION['delegation_step'],
            $_SESSION['delegate_otp']
        );
        header("Location: dashboard.php");
        exit;
    }

    // تأكيد الرمز
    if (isset($_POST['confirm'])) {

        // نجمع الأرقام من الـ 6 خانات
        $digits = [];
        for ($i = 1; $i <= 6; $i++) {
            $key = "d{$i}";
            $digits[] = isset($_POST[$key]) ? trim($_POST[$key]) : '';
        }
        $entered = implode('', $digits);

        if (strlen($entered) !== 6 || !ctype_digit($entered)) {
            $error = "الرجاء إدخال رمز تحقق مكوّن من 6 أرقام.";
        } elseif ($entered !== $delegateOtp) {
            $error = "رمز التحقق غير صحيح، الرجاء التأكد من الرمز المرسل للشخص المُفوَّض له.";
        } else {

            // ✅ كل شيء تمام – نحفظ التفويض في قاعدة البيانات
            try {
                $stmt = $conn->prepare("
                    INSERT INTO vehicle_delegations
                        (owner_user_id, vehicle_id, delegate_name, delegate_national_id,
                         delegation_type, start_date, end_date, status, created_at)
                    VALUES
                        (:owner_user_id, :vehicle_id, :delegate_name, :delegate_national_id,
                         :delegation_type, :start_date, :end_date, 'pending', NOW())
                ");

                $stmt->execute([
                    ':owner_user_id'        => $pending['owner_user_id'],
                    ':vehicle_id'           => $pending['vehicle_id'],
                    ':delegate_name'        => $pending['delegate_name'],
                    ':delegate_national_id' => $pending['delegate_national_id'],
                    ':delegation_type'      => $pending['delegation_type'],
                    ':start_date'           => $pending['start_date'],
                    ':end_date'             => $pending['end_date'],
                ]);

                // تنظيف السيشن بعد النجاح
                unset(
                    $_SESSION['pending_delegation'],
                    $_SESSION['delegation_otp'],
                    $_SESSION['delegation_otp_expires'],
                    $_SESSION['delegation_step'],
                    $_SESSION['delegate_otp']
                );

                $success = true;

            } catch (Exception $e) {
                $error = "حدث خطأ أثناء حفظ التفويض، الرجاء المحاولة لاحقًا.";
            }
        }
    }
}
?>

<main class="verify-page">
    <div class="verify-box delegate-otp-box">

        <div class="verify-logos">
            <img src="images/absher-logo.png" alt="Absher" class="verify-logo-absher">
            <img src="images/Ministry-of-Interior-01.png" alt="Ministry of Interior" class="verify-logo-moi">
        </div>

        <?php if ($success): ?>

            <h1 class="verify-title">تم إصدار تفويض المركبة</h1>
            <p class="verify-text">
                تم إتمام جميع خطوات التحقق بنجاح، وتم حفظ تفويض المركبة في النظام.
            </p>

            <a href="dashboard.php"
               class="btn-primary"
               style="display:inline-block;max-width:240px;margin-top:25px;text-align:center;">
                العودة إلى لوحة التحكم
            </a>

        <?php else: ?>

            <h1 class="verify-title">رمز تحقق الشخص المُفوَّض له</h1>
            <p class="verify-text">
                تم إرسال رمز تحقق إلى رقم جوال الشخص المُفوَّض له. الرجاء إدخال الرمز لإكمال إصدار تفويض المركبة.
            </p>
            <p class="verify-text" style="font-size:13px;color:#777;margin-top:6px;">
                (لأغراض النسخة التجريبية فقط، رمز التحقق الحالي هو:
                <strong><?= htmlspecialchars($delegateOtp) ?></strong> )
            </p>

            <?php if ($error): ?>
                <div class="msg-error" style="margin-top:15px;">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" style="margin-top:25px;">

                <div class="otp-inputs">
                    <input type="text" maxlength="1" class="otp-digit" name="d1" inputmode="numeric">
                    <input type="text" maxlength="1" class="otp-digit" name="d2" inputmode="numeric">
                    <input type="text" maxlength="1" class="otp-digit" name="d3" inputmode="numeric">
                    <input type="text" maxlength="1" class="otp-digit" name="d4" inputmode="numeric">
                    <input type="text" maxlength="1" class="otp-digit" name="d5" inputmode="numeric">
                    <input type="text" maxlength="1" class="otp-digit" name="d6" inputmode="numeric">
                </div>

                <div class="verify-buttons">
                    <button type="submit" name="confirm" class="btn-primary" style="max-width: 220px;">
                        تأكيد الرمز وإصدار التفويض
                    </button>
                    <button type="submit" name="cancel" class="btn-secondary">
                        إلغاء
                    </button>
                </div>
            </form>

            <script>
                // نفس تجربة أبشر: التنقل تلقائي بين الخانات
                const inputs = document.querySelectorAll('.otp-digit');
                inputs.forEach((input, idx) => {
                    input.addEventListener('input', () => {
                        if (input.value.length === 1 && idx < inputs.length - 1) {
                            inputs[idx + 1].focus();
                        }
                    });
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'Backspace' && !input.value && idx > 0) {
                            inputs[idx - 1].focus();
                        }
                    });
                });
                if (inputs.length) inputs[0].focus();
            </script>

        <?php endif; ?>

    </div>
</main>

<?php include 'footer.php'; ?>
