<?php
include 'header.php';
if (!($_SESSION['is_logged_in'] ?? false)) {
    header("Location: login.php");
    exit;
}
?>
<main class="page">
    <section class="card" style="max-width:520px;">
        <h2>استعلام عن حالة طلب (تجريبي)</h2>
        <p style="font-size:14px;">
            هذه خدمة تجريبية فقط لعرض مثال على خدمة عادية يمكن الوصول لها مباشرة بعد تسجيل الدخول.
        </p>

        <form method="GET">
            <div class="field">
                <label>رقم الطلب</label>
                <input type="text" name="request_id" placeholder="12345">
            </div>
            <button type="submit" class="btn-primary">استعلام</button>
        </form>

        <?php if (!empty($_GET['request_id'])): ?>
            <div class="msg-success" style="margin-top:15px;">
                حالة الطلب رقم <?= htmlspecialchars($_GET['request_id']) ?>: <strong>مكتمل (تجريبي)</strong>
            </div>
        <?php endif; ?>

        <p style="margin-top:15px;font-size:13px;">
            <a href="dashboard.php" class="link">العودة للوحة التحكم</a>
        </p>
    </section>
</main>
<?php include 'footer.php'; ?>
