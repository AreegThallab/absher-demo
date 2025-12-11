<?php
// security_behavior.php

function check_user_behavior($userId, $metrics): mixed {
    // مسار البايثون على جهازك (عدّليه لو يختلف)
    $python = 'c:\\Users\\areeg\\AppData\\Local\\Programs\\Python\\Python312\\python.exe';

    // مسار سكربت user_behavior.py
    $script = 'c:\\xampp\\htdocs\\absher\\user_behavior.py';

    // نرسل للمودل 10 قيم: user_id + 9 فيتشر
    $args = [
        $userId,
        $metrics['pages_last_30s'],
        $metrics['avg_page_interval'],
        $metrics['avg_mouse_speed'],
        $metrics['files_last_60s'],
        $metrics['size_last_60s'],
        $metrics['session_duration'],
        $metrics['unique_pages_count'],
        $metrics['click_rate'],
        $metrics['idle_time'],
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
        return ['error' => 'تعذر قراءة نتيجة تحليل السلوك.'];
    }

    // نضيف مفتاح suspicious عشان الكود القديم يستخدمه
    if (isset($result['status'])) {
        $result['suspicious'] = ($result['status'] === 'Anomaly');
    }

    return $result;
}
