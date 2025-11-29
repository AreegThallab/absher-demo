<?php
// تحديد الصفحة الحالية
$current_page = basename($_SERVER['PHP_SELF']);
?>

<?php if ($current_page !== 'dashboard.php'): ?>
<footer>
    <div>هذا الموقع للتجربة التعليمية فقط ولا يتبع لأي جهة رسمية.</div>
    <div class="footer-links">
        <a href="#">سياسة الخصوصية</a>
        <a href="#">شروط الاستخدام</a>
        <a href="#">خريطة الموقع</a>
    </div>
</footer>
<?php endif; ?>

</body>
</html>
