<?php
// هذا الملف مسؤول عن إدارة "الأجهزة الموثوقة"

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

/**
 * إنشاء أو إعادة قراءة توكن الجهاز من الكوكي
 */
function get_or_create_device_token() {
    $cookieName = 'trusted_device_token';

    // لو فيه كوكي قديم نرجّعه
    if (!empty($_COOKIE[$cookieName])) {
        return $_COOKIE[$cookieName];
    }

    // إنشاء توكن عشوائي جديد
    $token = bin2hex(random_bytes(32)); // 64 حرف

    // تخزينه في كوكي لمدة سنة
    setcookie(
        $cookieName,
        $token,
        time() + 365*24*60*60, // سنة
        '/',                   // متاح لكل المشروع
        '',                    // نفس الدومين
        isset($_SERVER['HTTPS']), // استخدم secure لو فيه https
        true                   // HttpOnly
    );

    return $token;
}

/**
 * التحقق هل هذا الجهاز موثوق للمستخدم الحالي
 */
function is_device_trusted_for_current_user() {
    global $conn;

    // لازم يكون فيه مستخدم مسجّل دخول
    if (!($_SESSION['is_logged_in'] ?? false)) {
        return false;
    }

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        return false;
    }

    $cookieName = 'trusted_device_token';
    if (empty($_COOKIE[$cookieName])) {
        return false;
    }

    $token = $_COOKIE[$cookieName];

    $stmt = $conn->prepare("
        SELECT id 
        FROM trusted_devices
        WHERE user_id = ? 
          AND device_token = ?
          AND is_revoked = 0
        LIMIT 1
    ");
    $stmt->execute([$userId, $token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        // تحديث آخر استخدام للجهاز
        $update = $conn->prepare("UPDATE trusted_devices SET last_used_at = NOW() WHERE id = ?");
        $update->execute([$row['id']]);
        return true;
    }

    return false;
}

/**
 * لو الجهاز غير موثوق → نوجّه المستخدم لصفحة "الجهاز غير موثّق"
 * مع حفظ الصفحة اللي كان رايح لها، عشان نرجّعه بعدها
 */
function require_trusted_device_or_redirect($serviceName) {
    if (is_device_trusted_for_current_user()) {
        // الجهاز موثوق، نكمّل عادي
        return;
    }

    // حفظ الصفحة الحالية عشان نرجع لها بعد التوثيق
    $_SESSION['after_trust_redirect'] = $_SERVER['REQUEST_URI'] ?? 'dashboard.php';
    // حفظ نوع الخدمة (مثلاً: update_profile / change_mobile / delegation ...)
    $_SESSION['pending_trust_service'] = $serviceName;

    // إرسال المستخدم لصفحة توثيق الجهاز (UI على شكل نفاذ)
    header("Location: device_trust_start.php");
    exit;
}
