<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!($_SESSION['is_logged_in'] ?? false)) {
    header("Location: login.php");
    exit;
}

include 'header.php';
?>

<main class="verify-page" style="background-color:#f5f7f8;">
    <div class="verify-box" style="max-width:420px; margin-top:80px; text-align:center;">

        <div class="loader" style="margin-bottom:20px;">
            <!-- دائرة لود بسيطة -->
            <div style="
                width:40px; height:40px; border-radius:50%;
                border:4px solid #e0e0e0; border-top-color:#009688;
                margin:0 auto; animation: spin 1s linear infinite;
            "></div>
        </div>

        <p style="font-size:15px; color:#555;">
            جاري إتمام توثيق الجهاز...
        </p>
    </div>
</main>

<style>
@keyframes spin {
    to { transform: rotate(360deg); }
}
</style>

<script>
    // بعد حوالي ثانيتين يروح لصفحة النجاح
    setTimeout(function () {
        window.location.href = 'nafath_success_device.php';
    }, 2000);
</script>

<?php include 'footer.php'; ?>
