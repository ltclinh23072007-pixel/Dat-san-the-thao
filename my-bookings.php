<?php
require_once __DIR__ . '/config/database.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'cancel_booking') {
    $bookingId = (int) post('booking_id');
    $stmt = db()->prepare(
        "UPDATE bookings
         SET status = 'cancelled'
         WHERE id = :id AND user_id = :uid AND status IN ('pending', 'confirmed')"
    );
    $stmt->execute([
        ':id'  => $bookingId,
        ':uid' => (int) $user['id'],
    ]);

    if ($stmt->rowCount() > 0) {
        flash('success', 'Đã hủy lịch đặt sân thành công.');
    } else {
        flash('error', 'Không thể hủy đơn đặt sân này.');
    }
    redirect('my-bookings.php');
}

$statusFilter = get('status', 'all');
$sql = 'SELECT b.*, c.name AS court_name, c.sport_type, c.venue_category, c.location,
               i.invoice_code, i.status AS invoice_status
        FROM bookings b
        JOIN courts c ON c.id = b.court_id
        LEFT JOIN invoices i ON i.booking_id = b.id
        WHERE b.user_id = :uid';
$params = [':uid' => (int) $user['id']];

if (in_array($statusFilter, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
    $sql .= ' AND b.status = :status';
    $params[':status'] = $statusFilter;
} else {
    $statusFilter = 'all';
}

$sql .= ' ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle  = 'Lịch đặt sân của tôi';
$activePage = 'my-bookings';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h1 class="section-title">Lịch đặt sân của tôi</h1>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <a href="<?= url('disputes.php') ?>" class="btn btn-outline">Khiếu nại &amp; Hỗ trợ</a>
                <a href="<?= url('courts.php?category=casual') ?>" class="btn btn-gold">Đặt thêm lịch mới</a>
            </div>
        </div>

        <div class="filter-bar">
            <form action="<?= url('my-bookings.php') ?>" method="get" class="filter-group">
                <div>
                    <label class="form-label" for="statusFilter">Trạng thái đơn</label>
                    <select id="statusFilter" name="status" class="form-control" onchange="this.form.submit()">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                        <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                        <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Hoàn thành</option>
                        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                    </select>
                </div>
            </form>
            <div style="font-size:14px;color:var(--text-muted);">
                Tổng cộng: <strong><?= count($bookings) ?></strong> đơn đặt sân
            </div>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="card">
                <p style="margin:0 0 14px;color:var(--text-muted);">Bạn chưa có đơn đặt sân nào.</p>
                <a href="<?= url('courts.php') ?>" class="btn btn-navy btn-sm">Tìm sân ngay</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Địa điểm</th>
                            <th>Ngày</th>
                            <th>Khung giờ</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <?php
                                $isPaid = (($b['invoice_status'] ?? 'unpaid') === 'paid');
                                $canShowInvoice = !empty($b['invoice_code']) && ($isPaid || in_array($b['status'], ['confirmed', 'completed'], true));
                            ?>
                            <tr>
                                <td><strong><?= e($b['booking_code']) ?></strong></td>
                                <td>
                                    <a href="<?= url('court-detail.php?id=' . (int) $b['court_id']) ?>" style="font-weight:600;color:var(--navy-900);">
                                        <?= e($b['court_name']) ?>
                                    </a>
                                </td>
                                <td><?= e(date('d/m/Y', strtotime($b['booking_date']))) ?></td>
                                <td>
                                    <strong><?= e(substr($b['start_time'], 0, 5)) ?> – <?= e(substr($b['end_time'], 0, 5)) ?></strong>
                                </td>
                                <td><strong style="color:var(--gold-600);"><?= vnd($b['total_amount']) ?></strong></td>
                                <td><?= booking_status_badge($b['status']) ?></td>
                                <td>
                                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                        <?php if ($b['status'] !== 'cancelled' && !$isPaid): ?>
                                            <a href="<?= url('payment.php?code=' . urlencode($b['booking_code'])) ?>" class="btn btn-gold btn-sm">Thanh toán QR</a>
                                        <?php endif; ?>
                                        <?php if ($canShowInvoice): ?>
                                            <a href="<?= url('invoice.php?code=' . urlencode($b['invoice_code'])) ?>" class="btn btn-outline btn-sm">Hóa đơn</a>
                                        <?php endif; ?>
                                        <a href="<?= url('disputes.php?booking=' . urlencode($b['booking_code'])) ?>" class="btn btn-outline btn-sm">Khiếu nại</a>
                                        <?php if (in_array($b['status'], ['pending', 'confirmed'], true)): ?>
                                            <form action="<?= url('my-bookings.php') ?>" method="post" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn <?= e($b['booking_code']) ?>?');">
                                                <input type="hidden" name="action" value="cancel_booking">
                                                <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                                <button type="submit" class="btn btn-danger-outline btn-sm">Hủy lịch</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
