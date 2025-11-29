<?php
require 'db.php';
include 'header.php';

if (!($_SESSION['is_logged_in'] ?? false)) {
    header("Location: login.php");
    exit;
}

if (!($_SESSION['sensitive_verified'] ?? false)) {
    header("Location: verify_sensitive.php?service=change_mobile");
    exit;
}

$success = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_phone = trim($_POST['new_phone'] ?? '');
    if ($new_phone !== "") {
        $stmt = $conn->prepare("UPDATE users SET phone = ? WHERE id = ?");
        $stmt->execute([$new_phone, $_SESSION['user_id']]);
        $success = "تم تحديث رقم الجوال بنجاح (محاكاة).";
        $_SESSION['sensitive_verified'] = false;
    }
}
?>
<main class="page">
    <section class="card" style="max-width:480px;">
        <h2>تغيير رقم الجوال (خدمة حساسة)</h2>

        <?php if ($success): ?>
            <div class="msg-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="field">
                <label>رقم الجوال الجديد</label>
                <input type="text" name="new_phone" placeholder="5xxxxxxxx" required>
            </div>
            <button type="submit" class="btn-primary">حفظ التعديل</button>
        </form>

        <p style="margin-top:15px;font-size:13px;">
            <a href="dashboard.php" class="link">العودة للوحة التحكم</a>
        </p>
    </section>
</main>
<?php include 'footer.php'; ?>
