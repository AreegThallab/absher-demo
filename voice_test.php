<?php
session_start();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>اختبار النظام الصوتي</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="dash-body">

<div style="padding: 40px;">
    <h2>اختبار التحقق الصوتي</h2>
    <p style="color:#555; margin-bottom:18px;">
        يتم الآن عرض واجهة Gradio داخل موقعك للتأكد أنها تعمل بشكل صحيح.
    </p>

    <iframe 
        src="http://127.0.0.1:7860" 
        class="voice-frame"
        style="width:100%; height:600px; border:none; border-radius:14px; box-shadow:0 8px 20px rgba(0,0,0,0.06);">
    </iframe>
</div>

</body>
</html>
