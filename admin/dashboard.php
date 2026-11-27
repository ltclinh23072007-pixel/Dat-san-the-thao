<?php
require_once dirname(__DIR__) . '/config/database.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'mark_notif_read') {
    $nid = (int) post('notif_id');
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id')->execute([':id' => $nid]);
    redirect('admin/dashboard.php');
}

$notifications = db()->query('SELECT * FROM notifications ORDER BY is_read ASC, created_at DESC LIMIT 6')->fetchAll();

$totalRevenue  = (int) db()->query("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status IN ('confirmed', 'completed')")->fetchColumn();
$totalBookings = (int) db()->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$totalCourts   = (int) db()->query('SELECT COUNT(*) FROM courts')->fetchColumn();
$totalUsers    = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();

$recentBookings = db()->query(
    'SELECT b.*, c.name AS court_name, u.name AS customer_name
     FROM bookings b
     JOIN courts c ON c.id = b.court_id
     JOIN users u ON u.id = b.user_id
     ORDER BY b.created_at DESC
     LIMIT 8'
)->fetchAll();

$recentContacts = db()->query(
    'SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5'
)->fetchAll();

$panelRole  = 'admin';
$activeMenu = 'dashboard';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan Quản trị | <?= e(SITE_NAME) ?></title>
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
                <div class="section-eyebrow">Quản trị hệ thống</div>
                <h1 class="section-title">Tổng quan &amp; Báo cáo doanh thu</h1>
            </div>
            <a href="<?= url('admin/bookings.php') ?>" class="btn btn-gold">Điều phối đơn đặt sân</a>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-label">Tổng doanh thu hệ thống</div>
                <div class="stat-value is-gold"><?= vnd($totalRevenue) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tổng đơn đặt sân</div>
                <div class="stat-value"><?= $totalBookings ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tổng số sân</div>
                <div class="stat-value"><?= $totalCourts ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tổng tài khoản</div>
                <div class="stat-value"><?= $totalUsers ?></div>
            </div>
        </div>

        <div class="grid-12">
            <div class="col-8">
                <div class="card">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                        <h2 style="font-size:18px;">Đơn đặt sân gần nhất</h2>
                        <a href="<?= url('admin/bookings.php') ?>" style="font-size:13.5px;color:var(--gold-600);font-weight:600;">Xem tất cả &rarr;</a>
                    </div>
                    <div class="table-wrap" style="box-shadow:none;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Khách hàng</th>
                                    <th>Sân</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentBookings as $b): ?>
                                    <tr>
                                        <td><strong><?= e($b['booking_code']) ?></strong></td>
                                        <td><?= e($b['customer_name']) ?></td>
                                        <td><?= e($b['court_name']) ?></td>
                                        <td><strong><?= vnd($b['total_amount']) ?></strong></td>
                                        <td><?= booking_status_badge($b['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-4">
                <div class="card" style="margin-bottom:20px;">
                    <h2 style="font-size:18px;margin-bottom:14px;">Thông báo phản ánh &amp; hóa đơn</h2>
                    <?php if (empty($notifications)): ?>
                        <p style="margin:0;color:var(--text-muted);">Chưa có thông báo.</p>
                    <?php else: ?>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <?php foreach ($notifications as $n): ?>
                                <div style="padding:10px 12px;background:var(--bg-ivory);border-radius:var(--radius-sm);border:1px solid var(--border);">
                                    <div style="font-weight:600;font-size:13px;"><?= e($n['title']) ?></div>
                                    <div style="font-size:12.5px;color:var(--text-muted);margin:3px 0 6px;"><?= e($n['message']) ?></div>
                                    <?php if ((int) $n['is_read'] === 0): ?>
                                        <form method="post">
                                            <input type="hidden" name="action" value="mark_notif_read">
                                            <input type="hidden" name="notif_id" value="<?= (int) $n['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm" style="padding:4px 10px;font-size:12px;">Đánh dấu đã đọc</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h2 style="font-size:18px;margin-bottom:16px;">Yêu cầu tư vấn mới</h2>
                    <?php if (empty($recentContacts)): ?>
                        <p style="margin:0;color:var(--text-muted);">Chưa có yêu cầu nào.</p>
                    <?php else: ?>
                        <div style="display:flex;flex-direction:column;gap:12px;">
                            <?php foreach ($recentContacts as $msg): ?>
                                <div style="padding:12px;background:var(--bg-ivory);border-radius:var(--radius-sm);border:1px solid var(--border);">
                                    <div style="font-weight:600;font-size:13.5px;"><?= e($msg['subject']) ?></div>
                                    <div style="font-size:12px;color:var(--gold-600);margin:2px 0 6px;"><?= e($msg['name']) ?> · <?= e($msg['email']) ?></div>
                                    <div style="font-size:13px;color:var(--text-muted);"><?= e($msg['message']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>
<script src="<?= asset('js/motion.js') ?>?v=<?php echo time(); ?>"></script>
</body>
</html>
