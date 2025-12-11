<?php
require 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// لازم يكون المستخدم مسجل دخول
if (empty($_SESSION['is_logged_in'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit;
}

// الصفحة اللي بنرجع لها بعد إتمام التسجيل
$redirect_to = 'dashboard.php';
if (!empty($_GET['redirect'])) {
    $candidate = basename($_GET['redirect']); // حماية بسيطة
    if (preg_match('/^[A-Za-z0-9_\-\.]+$/', $candidate)) {
        $redirect_to = $candidate;
    }
}

$error = "";

// هنا ملف النتيجة اللي يكتبه سكربت Gradio الخاص بالتسجيل الصوتي
$RESULT_FILE = __DIR__ . '/voice_enroll_result.json';

// هذا (اختياري): نخزّن فين حفظنا الصوت، لو سكربت البايثون يكتب المسار
$DEFAULT_VOICE_DIR = 'voices'; // مجلد داخل المشروع مثلاً

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // زر تخطي (لك انتي وقت الاختبار، تفعّلينه لو حبيتي)
    if (isset($_POST['skip'])) {
        header("Location: " . $redirect_to);
        exit;
    }

    if (isset($_POST['done'])) {
        if (!file_exists($RESULT_FILE)) {
            $error = "لم يتم استلام أي بصمة صوتية. الرجاء التسجيل من المربع أعلاه ثم إعادة المحاولة.";
        } else {
            $data = json_decode(file_get_contents($RESULT_FILE), true);

            if (!$data || empty($data['success'])) {
                $msg = $data['message'] ?? 'تعذر قراءة نتيجة التسجيل.';
                $error = "فشل تسجيل البصمة الصوتية: " . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
            } else {
                // نتوقع إن سكربت البايثون رجع لنا اسم الملف أو المسار
                $saved_path = $data['file_path'] ?? null;

                // نحدّث المستخدم في الداتا بيس: صار عنده بصمة صوت
                $sql = "UPDATE users SET has_voice = 1, voice_path = :voice_path WHERE id = :id";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':voice_path' => $saved_path,
                    ':id'         => $user_id
                ]);

                // ممكن بعدين تمسحين voice_enroll_result.json لو حبيتي
                // unlink($RESULT_FILE);

                // خلاص نرجّع المستخدم للداشبورد أو الصفحة المطلوب العودة لها
                header("Location: " . $redirect_to);
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تسجيل البصمة الصوتية</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="dash-body">

<main class="verify-page">
    <div class="verify-box">
        <h1 class="verify-title">تسجيل البصمة الصوتية</h1>
        <p class="verify-text">
            الرجاء تسجيل مقطع صوتي قصير ليتم حفظه كبصمة صوتية تُستخدم لاحقًا في إجراءات التحقق الأمني
            عند رصد نشاط غير اعتيادي على الحساب.
        </p>

        <?php if ($error): ?>
            <div class="msg-error" style="margin-top:15px;">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- Gradio الخاص بالتسجيل الصوتي (voice_enroll.py على بورت 7863 مثلاً) -->
        <iframe
            src="http://127.0.0.1:7863"
            class="voice-frame"
            title="Voice Enroll"
            allow="microphone"
        ></iframe>

        <form method="POST" style="margin-top:20px;">
            <div class="verify-buttons">

                <!-- زر تخطي (لك فقط وقت الاختبار – خليه مع ستايل مخفي) -->
                <!--
                <button type="submit" name="skip" class="btn-secondary" style="opacity:0;pointer-events:none;">
                    تخطي (للاختبار)
                </button>
                -->

                <button type="submit" name="done" class="btn-primary" style="max-width:250px;">
                    تم تسجيل البصمة الصوتية
                </button>
            </div>
        </form>
    </div>
</main>

</body>
</html>
