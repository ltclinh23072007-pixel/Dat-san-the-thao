<?php
require_once dirname(__DIR__) . '/config/database.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = post('action');
    $bookingId = (int) post('booking_id');

    if ($action === 'update_status') {
        $status = post('status');
        if (in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            $stmt = db()->prepare('UPDATE bookings SET status = :status WHERE id = :id');
            $stmt->execute([':status' => $status, ':id' => $bookingId]);
            flash('success', 'Đã cập nhật trạng thái đơn đặt sân.');
        }
        redirect('admin/bookings.php');
    }

    if ($action === 'delete_booking') {
        $stmt = db()->prepare('DELETE FROM bookings WHERE id = :id');
        $stmt->execute([':id' => $bookingId]);
        flash('success', 'Đã xóa đơn đặt sân.');
        redirect('admin/bookings.php');
    }
}

$statusFilter = get('status', 'all');
$sql = 'SELECT b.*, c.name AS court_name, u.name AS customer_name, u.phone AS customer_phone
        FROM bookings b
        JOIN courts c ON c.id = b.court_id
        JOIN users u ON u.id = b.user_id';
$params = [];

if (in_array($statusFilter, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
    $sql .= ' WHERE b.status = :status';
    $params[':status'] = $statusFilter;
} else {
    $statusFilter = 'all';
}

$sql .= ' ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$panelRole  = 'admin';
$activeMenu = 'bookings';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Điều phối đơn đặt sân | <?= e(SITE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?php echo time(); ?>">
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
                <div class="section-eyebrow">Quản trị hệ thống</div>
                <h1 class="section-title">Điều phối toàn bộ đơn đặt sân</h1>
            </div>
        </div>

        <div class="filter-bar">
            <form method="get" class="filter-group">
                <div>
                    <label class="form-label">Trạng thái đơn</label>
                    <select name="status" class="form-control" onchange="this.form.submit()">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                        <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                        <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Hoàn thành</option>
                        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                    </select>
                </div>
            </form>
            <div style="font-size:14px;color:var(--text-muted);">Tổng: <strong><?= count($bookings) ?></strong> đơn</div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Sân</th>
                        <th>Ngày &amp; Giờ</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Điều phối</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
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
                                <div style="display:flex;gap:8px;align-items:center;">
                                    <form method="post" style="display:flex;gap:6px;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                        <select name="status" class="form-control" style="padding:6px 10px;width:auto;">
                                            <option value="pending" <?= $b['status'] === 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                                            <option value="confirmed" <?= $b['status'] === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                            <option value="completed" <?= $b['status'] === 'completed' ? 'selected' : '' ?>>Hoàn thành</option>
                                            <option value="cancelled" <?= $b['status'] === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                                        </select>
                                        <button type="submit" class="btn btn-navy btn-sm">Lưu</button>
                                    </form>
                                    <form method="post" onsubmit="return confirm('Xóa đơn <?= e($b['booking_code']) ?>?');">
                                        <input type="hidden" name="action" value="delete_booking">
                                        <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                        <button type="submit" class="btn btn-danger-outline btn-sm">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
