<?php
require 'db.php';
include 'header.php';

if (!($_SESSION['is_logged_in'] ?? false)) {
    header("Location: login.php");
    exit;
}

if (!($_SESSION['sensitive_verified'] ?? false)) {
    header("Location: verify_sensitive.php?service=update_profile");
    exit;
}

$stmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$success = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($full_name !== "" && $email !== "") {
        $update = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
        $update->execute([$full_name, $email, $_SESSION['user_id']]);
        $success = "تم تحديث البيانات بنجاح (محاكاة).";
        $_SESSION['sensitive_verified'] = false;
    }
}
?>
<main class="page">
    <section class="card" style="max-width:520px;">
        <h2>تحديث البيانات الشخصية (خدمة حساسة)</h2>

        <?php if ($success): ?>
            <div class="msg-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="field">
                <label>الاسم الكامل</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
            </div>

            <div class="field">
                <label>البريد الإلكتروني</label>
                <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
            </div>

            <button type="submit" class="btn-primary">حفظ التعديلات</button>
        </form>

        <p style="margin-top:15px;font-size:13px;">
            <a href="dashboard.php" class="link">العودة للوحة التحكم</a>
        </p>
    </section>
</main>
<?php include 'footer.php'; ?>
