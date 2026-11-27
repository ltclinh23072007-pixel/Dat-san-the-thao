<?php
require_once __DIR__ . '/config/database.php';

$user = require_login();
ensure_payment_schema();
$code = get('code');

$stmt = db()->prepare(
    'SELECT i.*, b.booking_code, b.booking_date, b.start_time, b.end_time, b.total_hours, b.payment_method AS booking_payment_method, b.booking_type, b.event_name,
            c.name AS court_name, c.location AS court_location, u.name AS customer_name
     FROM invoices i
     JOIN bookings b ON b.id = i.booking_id
     JOIN courts c ON c.id = b.court_id
     JOIN users u ON u.id = i.user_id
     WHERE i.invoice_code = :code
     LIMIT 1'
);
$stmt->execute([':code' => $code]);
$inv = $stmt->fetch();

if (!$inv || ((int) $inv['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin')) {
    flash('error', 'Không tìm thấy hóa đơn hợp lệ.');
    redirect('my-bookings.php');
}

$pm               = $inv['payment_method'] ?: $inv['booking_payment_method'];
$mailStatus       = $inv['mail_status'] ?? 'saved_local';
$savedFile        = 'storage/invoices/' . preg_replace('/[^A-Za-z0-9_-]/', '', $inv['invoice_code']) . '.html';
$hasFile          = is_file(ROOT_PATH . '/' . $savedFile);
$isPaid           = ($inv['status'] === 'paid');
$isTransferMethod = in_array($pm, ['chuyen_khoan', 'vi_dien_tu'], true);
$canPrintInvoice  = $isPaid || !$isTransferMethod;

$pageTitle  = 'Hóa đơn ' . $inv['invoice_code'];
$activePage = 'my-bookings';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width:740px;">
        <div style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <a href="<?= url('my-bookings.php') ?>" style="font-size:14px;color:var(--text-muted);">&larr; Quay lại lịch đặt sân</a>
            <?php if ($canPrintInvoice): ?>
                <div style="display:flex;gap:8px;">
                    <?php if ($hasFile): ?>
                        <a href="<?= url($savedFile) ?>" download="<?= e($inv['invoice_code']) ?>.html" class="btn btn-outline btn-sm">Tải bản HTML</a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-navy btn-sm" onclick="window.print()">In / Lưu PDF</button>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <?php if (!$canPrintInvoice): ?>
                <div style="padding:14px 16px;background:#fef3c7;border:1px solid #f59e0b;border-radius:10px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                    <div style="font-size:13.5px;color:#92400e;">
                        <strong>Chưa hoàn tất xác nhận chuyển khoản.</strong> Vui lòng quét mã QR và bấm <em>"Tôi đã chuyển khoản"</em> để mở khóa bản in hóa đơn.
                    </div>
                    <a href="<?= url('payment.php?code=' . urlencode($inv['booking_code'])) ?>" class="btn btn-gold btn-sm">Thanh toán qua QR ngay</a>
                </div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:1px solid var(--border);padding-bottom:20px;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
                <div>
                    <div class="section-eyebrow">Hóa đơn điện tử SportBook</div>
                    <h1 style="font-size:24px;"><?= e($inv['invoice_code']) ?></h1>
                    <p style="margin:4px 0 0;font-size:13.5px;color:var(--text-muted);">
                        Email người nhận: <strong><?= e($inv['email_sent_to']) ?></strong>
                        <span class="badge <?= $mailStatus === 'sent' ? 'badge-completed' : 'badge-confirmed' ?>" style="margin-left:6px;">
                            <?= $mailStatus === 'sent' ? 'Đã gửi Email' : 'Đã lưu hóa đơn trên hệ thống' ?>
                        </span>
                    </p>
                </div>
                <div>
                    <?= $inv['status'] === 'paid' ? '<span class="badge badge-completed">Đã thanh toán</span>' : '<span class="badge badge-pending">Chưa thanh toán</span>' ?>
                </div>
            </div>

            <div class="table-wrap" style="box-shadow:none;margin-bottom:20px;">
                <table class="data-table">
                    <tbody>
                        <tr><td>Mã đơn đặt sân</td><td style="text-align:right;"><strong><?= e($inv['booking_code']) ?></strong></td></tr>
                        <tr><td>Khách hàng</td><td style="text-align:right;"><strong><?= e($inv['customer_name']) ?></strong></td></tr>
                        <tr><td>Địa điểm</td><td style="text-align:right;"><strong><?= e($inv['court_name']) ?></strong></td></tr>
                        <tr><td>Địa chỉ</td><td style="text-align:right;"><?= e($inv['court_location']) ?></td></tr>
                        <tr><td>Ngày &amp; Khung giờ</td><td style="text-align:right;"><?= e(date('d/m/Y', strtotime($inv['booking_date']))) ?> (<?= e(substr($inv['start_time'], 0, 5)) ?> – <?= e(substr($inv['end_time'], 0, 5)) ?>)</td></tr>
                        <tr><td>Hình thức</td><td style="text-align:right;"><?= e(booking_type_label($inv['booking_type'])) ?> · <?= e(payment_label($pm)) ?></td></tr>
                        <?php if (!empty($inv['transfer_content'])): ?>
                            <tr>
                                <td>Nội dung chuyển khoản</td>
                                <td style="text-align:right;"><code style="background:var(--bg-ivory);padding:3px 8px;border:1px solid var(--border);border-radius:4px;font-size:12.5px;"><?= e($inv['transfer_content']) ?></code></td>
                            </tr>
                        <?php endif; ?>
                        <?php if (!empty($inv['confirmed_at'])): ?>
                            <tr>
                                <td>Xác nhận thanh toán lúc</td>
                                <td style="text-align:right;"><?= e(date('d/m/Y H:i', strtotime($inv['confirmed_at']))) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td><strong>Tổng thanh toán</strong></td>
                            <td style="text-align:right;font-size:18px;color:var(--gold-600);"><strong><?= vnd($inv['amount']) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;font-size:13px;color:var(--text-muted);">
                <span>Thời gian lập: <?= e(date('d/m/Y H:i', strtotime($inv['created_at']))) ?></span>
                <?php if ($inv['status'] !== 'paid'): ?>
                    <a href="<?= url('payment.php?code=' . urlencode($inv['booking_code'])) ?>" class="btn btn-gold btn-sm">Thanh toán qua QR ngay</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
