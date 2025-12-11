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

$code = $_SESSION['nafath_code'] ?? null;
if ($code === null) {
    header("Location: nafath_login.php");
    exit;
}

include 'header.php';
?>

<main class="verify-page" style="background-color:#f5f7f8;">
    <div class="verify-box" style="max-width:520px; margin-top:60px; text-align:center;">

                <div style="margin-bottom:16px;">
            <img src="images/NafathLogo.png" alt="نفاذ" style="max-width:110px; height:auto;">
        </div>

        <div style="font-size:18px; color:#333; margin-bottom:6px;">
            النفاذ الوطني الموحّد
        </div>


        <p style="font-size:14px; color:#555; margin-bottom:24px;">
            الرجاء فتح تطبيق نفاذ وتأكيد الطلب باختيار الرقم الظاهر
        </p>

        <div style="display:inline-flex; align-items:center; justify-content:center;
                    width:160px; height:160px; border-radius:16px;
                    background:#00a693; color:#fff; font-size:56px; font-weight:700; margin-bottom:18px;">
            <?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>
        </div>

        <div style="font-size:13px; color:#777; margin-bottom:10px;" id="countdown-text">
            سيتم المتابعة تلقائياً خلال 7 ثوانٍ...
        </div>

        <form method="POST" action="nafath_login.php">
            <button type="submit" name="cancel"
                    style="margin-top:4px; padding:8px 18px; border-radius:6px; border:none;
                           background:#e0e0e0; font-size:13px; cursor:pointer;">
                إلغاء
            </button>
        </form>

    </div>
</main>

<script>
    // عد تنازلي 7 ثواني ثم تحوّل تلقائيًا لصفحة اللود
    let seconds = 7;
    const text = document.getElementById('countdown-text');

    const timer = setInterval(function () {
        seconds--;
        if (seconds > 0) {
            if (text) {
                text.textContent = 'سيتم المتابعة تلقائياً خلال ' + seconds + ' ثوانٍ...';
            }
        } else {
            clearInterval(timer);
            window.location.href = 'nafath_loading.php';
        }
    }, 1000);
</script>

<?php include 'footer.php'; ?>
