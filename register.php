<?php
require 'db.php';
include 'header.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $national_id = trim($_POST['national_id'] ?? '');
    $full_name   = trim($_POST['full_name'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $confirm     = $_POST['confirm_password'] ?? '';

    // 1) التحقق من الحقول الفارغة
    if ($national_id === "" || $full_name === "" || $phone === "" || $email === "" || $password === "" || $confirm === "") {
        $errors[] = "الرجاء تعبئة جميع الحقول المطلوبة.";
    }

    // 2) شروط كلمة المرور – نفس المكتوب في الصفحة
    if (strlen($password) < 8) {
        $errors[] = "يجب أن تتكون كلمة المرور من 8 رموز على الأقل.";
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "يجب أن تحتوي كلمة المرور على حرف إنجليزي كبير واحد على الأقل.";
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "يجب أن تحتوي كلمة المرور على حرف إنجليزي صغير واحد على الأقل.";
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "يجب أن تحتوي كلمة المرور على رقم واحد على الأقل.";
    }
    if ($password !== $confirm) {
        $errors[] = "كلمة المرور المؤكدة يجب أن تكون مطابقة لكلمة المرور الجديدة.";
    }

    // 3) التأكد أن رقم الهوية غير مسجل سابقًا
    if (!$errors) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE national_id = ?");
        $stmt->execute([$national_id]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "رقم الهوية مسجل مسبقًا.";
        }
    }

    // 4) إن لم توجد أخطاء → نحضر بيانات التسجيل ونرسل للـ OTP
    if (!$errors) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // تخزين بيانات التسجيل مؤقتًا في السيشن
        $_SESSION['reg_national_id']    = $national_id;
        $_SESSION['reg_full_name']      = $full_name;
        $_SESSION['reg_phone']          = $phone;
        $_SESSION['reg_email']          = $email;
        $_SESSION['reg_password_hash']  = $password_hash;

        // توليد رمز تحقق للتسجيل
        $_SESSION['reg_otp'] = rand(1000, 9999);

        // الانتقال لصفحة التحقق الخاصة بالتسجيل
        header("Location: register_verify.php");
        exit;
    }
}
?>

<main class="register-layout">

    <!-- القسم الأيمن: النصائح وشروط كلمة المرور (نفس أبشر) -->
    <section class="register-info">
        <h3>فضلاً مراعاة التالي:</h3>
        <ol>
            <li>إدخال رقم الهوية/الإقامة الخاص بك.</li>
            <li>إدخال غير الصحيح لرقم الجوال سيؤدي إلى فشل عملية التسجيل.</li>
            <li>استخدام رقم جوال تم تسجيله في حساب آخر غير قانوني.</li>
            <li>رقم الجوال يمكن تسجيله فقط في حساب آخر بعد تنفيذ إلغاء.</li>
            <li>المسموح به في اسم المستخدم: أحرف إنجليزية، أرقام، على الأقل 8 رموز، والبداية بحرف.</li>
            <li>لا يمكن التعديل على اسم المستخدم بعد الانتهاء من عملية التسجيل.</li>
        </ol>

        <h3 style="margin-top:25px;">شروط كلمة المرور:</h3>
        <ol>
            <li>يجب أن تتكون من 8 رموز على الأقل.</li>
            <li>يجب أن تحتوي على حرف كبير.</li>
            <li>يجب أن تحتوي على حرف صغير.</li>
            <li>يجب أن تحتوي على رقم واحد.</li>
            <li>يجب أن تكون كلمة المرور المؤكدة مطابقة لكلمة المرور الجديدة.</li>
            <li>يسمح باستخدام الرموز الخاصة مثل (@,#,$,%).</li>
        </ol>
    </section>

    <!-- القسم الأيسر: الفورم + التحذير + الخطوات -->
    <section class="card register-card">
        <h2 style="margin-bottom:15px;">تسجيل مستخدم جديد</h2>

        <div class="steps">
            <div class="step active">1 المستخدم</div>
            <div class="step">2 التحقق</div>
            <div class="step">3 انتهاء التسجيل</div>
        </div>

        <!-- صندوق التحذير الأزرق -->
        <div class="warning-box">
            في حال أن رقم الجوال الجديد مستخدم في حساب آخر في أبشر سيتم إلغاء ذلك الحساب واعتماده في حسابك.
        </div>

        <?php if ($errors): ?>
            <div class="msg-error">
                <?php foreach ($errors as $e): ?>
                    <p><?= htmlspecialchars($e) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <h3 class="section-title">المعلومات الشخصية</h3>

            <div class="field">
                <label>رقم الهوية أو الإقامة أو الحدود *</label>
                <input type="text" name="national_id" value="<?= htmlspecialchars($_POST['national_id'] ?? '') ?>" required>
            </div>

            <div class="field">
                <label>رقم الجوال *</label>
                <div class="phone-input">
                    <span>+966</span>
                    <input type="text" name="phone" placeholder="5xxxxxxxx" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                </div>
            </div>

            <div class="field">
                <label>عنوان البريد الإلكتروني *</label>
                <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <h3 class="section-title">معلومات الحساب</h3>

            <div class="field">
                <label>اسم المستخدم *</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
            </div>

            <div class="field">
                <label>كلمة المرور *</label>
                <input type="password" name="password" required>
            </div>

            <div class="field">
                <label>تأكيد كلمة المرور *</label>
                <input type="password" name="confirm_password" required>
            </div>

            <button type="submit" class="btn-primary">إنشاء حساب</button>
        </form>
    </section>

</main>

<?php include 'footer.php'; ?>
