<?php
require 'db.php';
include 'header.php';

if (!($_SESSION['is_logged_in'] ?? false)) {
    header("Location: login.php");
    exit;
}

$owner_id   = $_SESSION['user_id'] ?? null;
$owner_name = $_SESSION['user_name'] ?? '';

// إلغاء تفويض (تغيير الحالة إلى cancelled)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $cancel_id = (int) $_POST['cancel_id'];

    $stmt = $conn->prepare("
        UPDATE vehicle_delegations
        SET status = 'cancelled'
        WHERE id = ? AND owner_user_id = ? AND status = 'pending'
    ");
    $stmt->execute([$cancel_id, $owner_id]);
}

// جلب كل التفويضات الخاصة بالمستخدم
$stmt = $conn->prepare("
    SELECT vd.id,
           vd.delegate_name,
           vd.delegate_national_id,
           vd.delegation_type,
           vd.start_date,
           vd.end_date,
           vd.status,
           v.plate_number,
           v.model
    FROM vehicle_delegations vd
    JOIN vehicles v ON vd.vehicle_id = v.id
    WHERE vd.owner_user_id = ?
    ORDER BY vd.created_at DESC
");
$stmt->execute([$owner_id]);
$delegations = $stmt->fetchAll(PDO::FETCH_ASSOC);

function status_label($status) {
    switch ($status) {
        case 'pending':   return 'قيد الموافقة';
        case 'accepted':  return 'مقبول';
        case 'cancelled': return 'ملغى';
        default:          return $status;
    }
}
?>
<main class="page">
    <section class="card">
        <h2>تفويضات المركبات الخاصة بي</h2>

        <p style="font-size:13px;color:#555;margin-bottom:15px;">
            مالك التفويضات: <strong><?= htmlspecialchars($owner_name) ?></strong>
        </p>

        <?php if (empty($delegations)): ?>
            <p>لا توجد تفويضات مسجّلة حالياً.</p>
        <?php else: ?>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                <tr style="background:#f5f5f5;">
                    <th style="padding:8px;border-bottom:1px solid #ddd;">المركبة</th>
                    <th style="padding:8px;border-bottom:1px solid #ddd;">المفوَّض</th>
                    <th style="padding:8px;border-bottom:1px solid #ddd;">النوع</th>
                    <th style="padding:8px;border-bottom:1px solid #ddd;">من</th>
                    <th style="padding:8px;border-bottom:1px solid #ddd;">إلى</th>
                    <th style="padding:8px;border-bottom:1px solid #ddd;">الحالة</th>
                    <th style="padding:8px;border-bottom:1px solid #ddd;">إجراء</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($delegations as $d): ?>
                    <tr>
                        <td style="padding:8px;border-bottom:1px solid #eee;">
                            <?= htmlspecialchars($d['plate_number'] . ' - ' . $d['model']) ?>
                        </td>
                        <td style="padding:8px;border-bottom:1px solid #eee;">
                            <?= htmlspecialchars($d['delegate_name']) ?><br>
                            <span style="color:#777;">(<?= htmlspecialchars($d['delegate_national_id']) ?>)</span>
                        </td>
                        <td style="padding:8px;border-bottom:1px solid #eee;">
                            <?= $d['delegation_type'] === 'internal' ? 'داخلي' : 'خارجي' ?>
                        </td>
                        <td style="padding:8px;border-bottom:1px solid #eee;"><?= htmlspecialchars($d['start_date']) ?></td>
                        <td style="padding:8px;border-bottom:1px solid #eee;"><?= htmlspecialchars($d['end_date']) ?></td>
                        <td style="padding:8px;border-bottom:1px solid #eee;">
                            <?= htmlspecialchars(status_label($d['status'])) ?>
                        </td>
                        <td style="padding:8px;border-bottom:1px solid #eee;">
                            <?php if ($d['status'] === 'pending'): ?>
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="cancel_id" value="<?= (int)$d['id'] ?>">
                                    <button type="submit" class="btn-secondary" style="font-size:12px;padding:6px 10px;">
                                        إلغاء التفويض
                                    </button>
                                </form>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <p style="margin-top:15px;font-size:13px;">
            <a href="dashboard.php" class="link">العودة للوحة التحكم</a>
        </p>
    </section>
</main>

<?php include 'footer.php'; ?>
