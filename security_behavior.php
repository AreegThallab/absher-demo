<?php
// security_behavior.php

function check_user_behavior($userId, $metrics) {
    // عدّلي مسار البايثون حسب جهازك 👇
    $python = 'C:\\Users\\areeg\\AppData\\Local\\Programs\\Python\\Python312\\python.exe';

    // عدّلي المسار حسب مكان ملف user_behavior.py 👇
    $script = 'C:\\xampp\\htdocs\\absher\\user_behavior.py';

    $args = [
        $userId,
        $metrics['app_usage_min'],
        $metrics['screen_on_hours'],
        $metrics['data_usage_mb'],
        $metrics['keyboard_pressures'],
        $metrics['mouse_clicks'],
        $metrics['failed_logins'],
        $metrics['downloads_per_min'],
        $metrics['uploads_per_min'],
        $metrics['nav_speed'],
        $metrics['tabs_quickly'],
    ];

    $cmd = escapeshellarg($python) . ' ' . escapeshellarg($script);
    foreach ($args as $a) {
        $cmd .= ' ' . escapeshellarg((string)$a);
    }

    $output = shell_exec($cmd);

    if ($output === null) {
        return ['error' => 'لم يتمكن النظام من تشغيل سكربت تحليل السلوك.'];
    }

    $result = json_decode($output, true);

    if ($result === null) {
        return ['error' => 'تعذّر قراءة نتيجة تحليل السلوك.'];
    }

    return $result;
}
