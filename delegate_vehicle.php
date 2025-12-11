<?php
require 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['is_logged_in'])) {
    header("Location: login.php");
    exit;
}

$user_id   = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? 'مستخدم أبشر';

// 0) جلب رقم هوية المستخدم من جدول users (لاستخدامه في auth_target.json)
$target_national_id = null;
if ($user_id !== null) {
    $stmtUser = $conn->prepare("SELECT national_id FROM users WHERE id = ?");
    $stmtUser->execute([$user_id]);
    $userRow = $stmtUser->fetch(PDO::FETCH_ASSOC);
    if ($userRow && !empty($userRow['national_id'])) {
        $target_national_id = trim($userRow['national_id']);
    }
}

// 1) جلب مركبات المستخدم لعرضها في القائمة المنسدلة
$stmt = $conn->prepare("SELECT id, plate_number, model FROM vehicles WHERE owner_user_id = ?");
$stmt->execute([$user_id]);
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// رسالة للواجهة
$message = '';
$message_type = ''; // success / error

// 2) عند إرسال الفورم نبدأ سلسلة التحقق
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_id            = $_POST['vehicle_id'] ?? '';
    $delegate_name         = trim($_POST['delegate_name'] ?? '');
    $delegate_national_id  = trim($_POST['delegate_national_id'] ?? '');
    $delegation_type       = $_POST['delegation_type'] ?? 'internal';
    $start_date            = $_POST['start_date'] ?? '';
    $end_date              = $_POST['end_date'] ?? '';

    if ($vehicle_id && $delegate_name && $delegate_national_id && $start_date && $end_date) {

        // نحفظ بيانات التفويض في Session كأنها "عملية حسّاسة معلّقة"
        $_SESSION['pending_delegation'] = [
            'owner_user_id'         => $user_id,
            'vehicle_id'            => (int)$vehicle_id,
            'delegate_name'         => $delegate_name,
            'delegate_national_id'  => $delegate_national_id,
            'delegation_type'       => $delegation_type,
            'start_date'            => $start_date,
            'end_date'              => $end_date,
        ];

        // إنشاء رمز تحقق (OTP) وحفظه مؤقتاً
        $otp = random_int(100000, 999999);
        $_SESSION['delegation_otp']          = (string)$otp;
        $_SESSION['delegation_otp_expires']  = time() + 5 * 60; // 5 دقائق
        $_SESSION['delegation_step']         = 'otp';

        // ✳️ هنا نحدد من هو المستخدم الذي سيتم التحقق من وجهه وصوته
        // في هذا السيناريو: صاحب الحساب (المفوِّض) بناءً على national_id من جدول users
        if (!empty($target_national_id)) {
            $authTargetFile = __DIR__ . '/auth_target.json';
            file_put_contents(
                $authTargetFile,
                json_encode(['id' => $target_national_id], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            );
            // مثال: يُكتب ملف auth_target.json بالشكل:
            // { "id": "1111111111" }
        }

        // في المشروع الفعلي هنا ترسلين SMS
        // الآن كديمو، نعرضه في الصفحة القادمة
        header("Location: verify_delegation.php");
        exit;
    } else {
        $message = 'الرجاء تعبئة جميع الحقول المطلوبة.';
        $message_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تفويض قيادة مركبة</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="dash-body">

<?php include 'header.php'; ?>

<main class="page">
    <section class="card">
        <h2>تفويض قيادة مركبة</h2>

        <?php if ($message): ?>
            <div class="msg-<?= $message_type === 'error' ? 'error' : 'success' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="delegate_vehicle.php">
            <div class="field">
                <label>المركبة</label>
                <select name="vehicle_id" required>
                    <option value="">اختر المركبة</option>
                    <?php foreach ($vehicles as $v): ?>
                        <option value="<?= (int)$v['id'] ?>">
                            <?= htmlspecialchars($v['plate_number'] . ' - ' . $v['model']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label>اسم المفوَّض</label>
                <input type="text" name="delegate_name" required>
            </div>

            <div class="field">
                <label>رقم هوية المفوَّض</label>
                <input type="text" name="delegate_national_id" required>
            </div>

            <div class="field">
                <label>نوع التفويض</label>
                <select name="delegation_type">
                    <option value="internal">تفويض داخلي</option>
                    <option value="external">تفويض خارجي</option>
                </select>
            </div>

            <div class="field">
                <label>تاريخ بداية التفويض</label>
                <input type="date" name="start_date" required>
            </div>

            <div class="field">
                <label>تاريخ نهاية التفويض</label>
                <input type="date" name="end_date" required>
            </div>

            <button type="submit" class="btn-primary">متابعة وإرسال التحقق</button>

            <p class="small-link">
                سيتم إرسال التفويض بعد إتمام التحقق برمز التحقق، ثم التحقق بالوجه والصوت.
            </p>
        </form>
    </section>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
