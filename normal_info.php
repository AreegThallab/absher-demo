<?php
include 'header.php';
if (!($_SESSION['is_logged_in'] ?? false)) {
    header("Location: login.php");
    exit;
}
?>
<main class="page">
    <section class="card" style="max-width:600px;">
        <h2>التعليمات العامة</h2>
        <p style="font-size:14px;">
            هذه الصفحة تمثل مثالاً لخدمة عادية في منصة أبشر لا تحتاج إلى تحقق إضافي.
            يمكنك استخدامها في الشرح داخل العرض التقديمي لبيان الفرق بين الخدمات الحساسة
            والخدمات العادية.
        </p>
        <ul style="font-size:14px;">
            <li>لا تطلب إعادة إدخال كلمة المرور.</li>
            <li>لا تطلب كود تحقق (OTP).</li>
            <li>يكفي أن يكون المستخدم مسجلاً دخوله للنظام.</li>
        </ul>
        <p style="margin-top:15px;font-size:13px;">
            <a href="dashboard.php" class="link">العودة للوحة التحكم</a>
        </p>
    </section>
</main>
<?php include 'footer.php'; ?>
