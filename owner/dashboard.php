<?php
require_once dirname(__DIR__) . '/config/database.php';

$owner = require_role('owner');
$ownerId = (int) $owner['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'mark_notif_read') {
    $nid = (int) post('notif_id');
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid')
        ->execute([':id' => $nid, ':uid' => $ownerId]);
    redirect('owner/dashboard.php');
}

// Duyệt nhanh hoặc hủy đơn ngay tại Dashboard (chỉ cho phép đơn thuộc sân của chủ sân đang đăng nhập)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'quick_status') {
    $bookingId = (int) post('booking_id');
    $newStatus = post('status');
    if (in_array($newStatus, ['confirmed', 'completed', 'cancelled'], true)) {
        $ownCheck = db()->prepare(
            'SELECT b.id
             FROM bookings b
             JOIN courts c ON c.id = b.court_id
             WHERE b.id = :bid AND c.owner_id = :oid
             LIMIT 1'
        );
        $ownCheck->execute([':bid' => $bookingId, ':oid' => $ownerId]);
        if (!$ownCheck->fetchColumn()) {
            flash('error', 'Bạn không có quyền duyệt hoặc hủy đơn đặt sân thuộc chủ sân khác.');
        } else {
            $stmt = db()->prepare(
                'UPDATE bookings b
                 JOIN courts c ON c.id = b.court_id
                 SET b.status = :status
                 WHERE b.id = :bid AND c.owner_id = :oid'
            );
            $stmt->execute([
                ':status' => $newStatus,
                ':bid'    => $bookingId,
                ':oid'    => $ownerId,
            ]);
            flash('success', 'Đã cập nhật trạng thái đơn đặt sân.');
        }
    }
    redirect('owner/dashboard.php');
}

// Thống kê của chủ sân
$statStmt = db()->prepare(
    "SELECT
        COUNT(*) AS total_bookings,
        SUM(CASE WHEN b.status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS revenue
     FROM bookings b
     JOIN courts c ON c.id = b.court_id
     WHERE c.owner_id = :oid"
);
$statStmt->execute([':oid' => $ownerId]);
$stats = $statStmt->fetch();

$courtCountStmt = db()->prepare('SELECT COUNT(*) FROM courts WHERE owner_id = :oid');
$courtCountStmt->execute([':oid' => $ownerId]);
$totalCourts = (int) $courtCountStmt->fetchColumn();

$recentStmt = db()->prepare(
    'SELECT b.*, c.name AS court_name, c.sport_type, u.name AS customer_name, u.phone AS customer_phone
     FROM bookings b
     JOIN courts c ON c.id = b.court_id
     JOIN users u ON u.id = b.user_id
     WHERE c.owner_id = :oid
     ORDER BY (b.status = "pending") DESC, b.booking_date DESC, b.start_time DESC
     LIMIT 12'
);
$recentStmt->execute([':oid' => $ownerId]);
$recentBookings = $recentStmt->fetchAll();

$notifStmt = db()->prepare('SELECT * FROM notifications WHERE user_id = :uid ORDER BY is_read ASC, created_at DESC LIMIT 6');
$notifStmt->execute([':uid' => $ownerId]);
$notifications = $notifStmt->fetchAll();

$panelRole  = 'owner';
$activeMenu = 'dashboard';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan Chủ sân | <?= e(SITE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?= asset('css/motion.css') ?>?v=<?php echo time(); ?>">
</head>
<body class="panel-body">
<div class="panel-layout">
    <?php require dirname(__DIR__) . '/includes/admin_sidebar.php'; ?>

    <main class="panel-main">
        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>" style="margin-bottom:20px;">
                <span><?= e($f['message']) ?></span>
                <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endforeach; ?>

        <div class="panel-header">
            <div>
                <div class="section-eyebrow">Cổng Chủ sân</div>
                <h1 class="section-title">Tổng quan hoạt động</h1>
            </div>
            <a href="<?= url('owner/courts.php') ?>" class="btn btn-gold">+ Thêm sân mới</a>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-label">Doanh thu (Đã xác nhận &amp; Hoàn thành)</div>
                <div class="stat-value is-gold"><?= vnd($stats['revenue'] ?? 0) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tổng lượt đặt sân</div>
                <div class="stat-value"><?= (int) ($stats['total_bookings'] ?? 0) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Đơn chờ xác nhận</div>
                <div class="stat-value"><?= (int) ($stats['pending_count'] ?? 0) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Số sân đang quản lý</div>
                <div class="stat-value"><?= $totalCourts ?></div>
            </div>
        </div>

        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
                <h2 style="font-size:18px;">Đơn đặt sân mới &amp; cần xử lý</h2>
                <a href="<?= url('owner/bookings.php') ?>" style="font-size:13.5px;color:var(--gold-600);font-weight:600;">Xem tất cả &rarr;</a>
            </div>

            <div class="table-wrap" style="box-shadow:none;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Sân</th>
                            <th>Ngày &amp; Giờ</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Duyệt nhanh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentBookings)): ?>
                            <tr><td colspan="7" style="color:var(--text-muted);">Chưa có đơn đặt sân nào.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentBookings as $b): ?>
                                <tr>
                                    <td><strong><?= e($b['booking_code']) ?></strong></td>
                                    <td>
                                        <strong><?= e($b['customer_name']) ?></strong>
                                        <div style="font-size:12px;color:var(--text-muted);"><?= e($b['customer_phone'] ?? '') ?></div>
                                    </td>
                                    <td><?= e($b['court_name']) ?></td>
                                    <td>
                                        <?= e(date('d/m/Y', strtotime($b['booking_date']))) ?><br>
                                        <span style="font-size:12.5px;color:var(--text-muted);"><?= e(substr($b['start_time'], 0, 5)) ?> – <?= e(substr($b['end_time'], 0, 5)) ?></span>
                                    </td>
                                    <td><strong><?= vnd($b['total_amount']) ?></strong></td>
                                    <td><?= booking_status_badge($b['status']) ?></td>
                                    <td>
                                        <?php if ($b['status'] === 'pending'): ?>
                                            <div style="display:flex;gap:6px;">
                                                <form method="post">
                                                    <input type="hidden" name="action" value="quick_status">
                                                    <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                                    <input type="hidden" name="status" value="confirmed">
                                                    <button type="submit" class="btn btn-gold btn-sm">Xác nhận</button>
                                                </form>
                                                <form method="post" onsubmit="return confirm('Hủy đơn này?');">
                                                    <input type="hidden" name="action" value="quick_status">
                                                    <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <button type="submit" class="btn btn-danger-outline btn-sm">Hủy</button>
                                                </form>
                                            </div>
                                        <?php elseif ($b['status'] === 'confirmed'): ?>
                                            <form method="post">
                                                <input type="hidden" name="action" value="quick_status">
                                                <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="btn btn-navy btn-sm">Hoàn thành</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color:var(--text-muted);font-size:12.5px;">Đã xử lý</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="margin-top:24px;">
            <h2 style="font-size:18px;margin-bottom:16px;">Thông báo phản ánh &amp; đơn đặt mới</h2>
            <?php if (empty($notifications)): ?>
                <p style="margin:0;color:var(--text-muted);">Chưa có thông báo mới.</p>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <?php foreach ($notifications as $n): ?>
                        <div style="padding:12px 14px;background:var(--bg-ivory);border-radius:var(--radius-sm);border:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:12px;">
                            <div>
                                <div style="font-weight:600;font-size:14px;">
                                    <?= e($n['title']) ?>
                                    <?php if ((int) $n['is_read'] === 0): ?>
                                        <span class="badge badge-pending" style="margin-left:6px;">Mới</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:13px;color:var(--text-muted);"><?= e($n['message']) ?></div>
                            </div>
                            <?php if ((int) $n['is_read'] === 0): ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="mark_notif_read">
                                    <input type="hidden" name="notif_id" value="<?= (int) $n['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">Đã đọc</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<script src="<?= asset('js/motion.js') ?>?v=<?php echo time(); ?>"></script>
</body>
</html>
