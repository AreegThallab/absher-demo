<?php
session_start();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>التحقق بالصوت</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="dash-body">

<?php include "header.php"; ?>

<div class="dash-main-layout">
    
    <!-- القائمة الجانبية -->
    <?php include "sidebar.php"; ?>

    <!-- المحتوى -->
    <div class="dash-content">
        <h2 style="margin-bottom:20px;">التحقق من الصوت</h2>

        <iframe 
            src="http://127.0.0.1:7860" 
            class="voice-frame">
        </iframe>
    </div>
</div>

</body>
</html>
