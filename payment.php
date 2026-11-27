<?php
require_once __DIR__ . '/config/database.php';

$user = require_login();
ensure_payment_schema();

$code = get('code');
$stmt = db()->prepare(
    'SELECT b.*, c.name AS court_name, c.location AS court_location, c.owner_id,
            c.qr_bank_image, c.qr_momo_image, c.bank_name, c.bank_account_no, c.bank_account_name,
            c.momo_phone, c.momo_account_name,
            i.invoice_code, i.status AS invoice_status, i.transfer_content, i.confirmed_at
     FROM bookings b
     JOIN courts c ON c.id = b.court_id
     LEFT JOIN invoices i ON i.booking_id = b.id
     WHERE b.booking_code = :code
     LIMIT 1'
);
$stmt->execute([':code' => $code]);
$booking = $stmt->fetch();

if (!$booking || ((int) $booking['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin')) {
    flash('error', 'Không tìm thấy đơn đặt sân cần thanh toán.');
    redirect('my-bookings.php');
}

$transferContent = !empty($booking['transfer_content'])
    ? $booking['transfer_content']
    : build_transfer_content(
        $user['name'],
        $booking['court_name'],
        $booking['start_time'],
        $booking['end_time'],
        (int) $booking['total_hours'],
        $booking['booking_date'],
        $booking['booking_code']
    );

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'confirm_paid') {
    $chosenMethod = in_array(post('payment_method'), ['chuyen_khoan', 'vi_dien_tu'], true)
        ? post('payment_method')
        : 'chuyen_khoan';

    db()->prepare('UPDATE bookings SET payment_method = :pm WHERE id = :id')
        ->execute([':pm' => $chosenMethod, ':id' => (int) $booking['id']]);

    if (!empty($booking['invoice_code'])) {
        db()->prepare("UPDATE invoices SET status = 'paid', payment_method = :pm, transfer_content = :tc, confirmed_at = NOW() WHERE booking_id = :bid")
            ->execute([':pm' => $chosenMethod, ':tc' => $transferContent, ':bid' => (int) $booking['id']]);
    }

    create_notification(
        (int) $booking['owner_id'],
        (int) $booking['court_id'],
        'invoice',
        "Khách xác nhận đã thanh toán đơn {$booking['booking_code']}",
        "{$user['name']} đã chuyển khoản " . vnd($booking['total_amount']) . " (" . payment_label($chosenMethod) . ") cho sân {$booking['court_name']}."
    );

    flash('success', 'Đã ghi nhận xác nhận thanh toán. Chủ sân sẽ duyệt đơn trong ít phút.');
    if (!empty($booking['invoice_code'])) {
        redirect('invoice.php?code=' . urlencode($booking['invoice_code']));
    }
    redirect('my-bookings.php');
}

$activeMethod = get('method', $booking['payment_method'] === 'vi_dien_tu' ? 'vi_dien_tu' : 'chuyen_khoan');
$bankQrUrl    = media_url($booking['qr_bank_image'] ?: 'assets/images/qr/default-bank-qr.png');
$momoQrUrl    = media_url($booking['qr_momo_image'] ?: 'assets/images/qr/default-momo-qr.png');

$pageTitle  = 'Thanh toán đơn ' . $booking['booking_code'];
$activePage = 'my-bookings';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width:960px;">
        <div style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <a href="<?= url('my-bookings.php') ?>" style="font-size:14px;color:var(--text-muted);">&larr; Quay lại lịch đặt sân</a>
            <span class="badge badge-pending">Mã đơn: <?= e($booking['booking_code']) ?></span>
        </div>

        <div class="grid-12" style="align-items:start;">
            <div class="col-7" style="grid-column:span 7;">
                <div class="card">
                    <h1 style="font-size:22px;margin-bottom:6px;">Thanh toán &amp; Quét mã QR của sân</h1>
                    <p style="font-size:14px;color:var(--text-muted);margin:0 0 18px;">
                        Chọn phương thức bên dưới để hiển thị đúng mã QR nhận tiền của <strong><?= e($booking['court_name']) ?></strong>.
                    </p>

                    <div class="detail-tabs" style="margin-bottom:20px;">
                        <a href="<?= url('payment.php?code=' . urlencode($booking['booking_code']) . '&method=chuyen_khoan') ?>"
                           class="tab-btn <?= $activeMethod === 'chuyen_khoan' ? 'is-active' : '' ?>">
                            Chuyển khoản ngân hàng
                        </a>
                        <a href="<?= url('payment.php?code=' . urlencode($booking['booking_code']) . '&method=vi_dien_tu') ?>"
                           class="tab-btn <?= $activeMethod === 'vi_dien_tu' ? 'is-active' : '' ?>">
                            Ví điện tử / MoMo
                        </a>
                    </div>

                    <div data-qr-countdown="600">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 14px;background:var(--bg-ivory);border:1px solid var(--border);border-radius:10px;margin-bottom:18px;flex-wrap:wrap;">
                            <span style="font-size:13.5px;color:var(--text-muted);">Thời gian giữ phiên mã QR cho giao dịch này:</span>
                            <span style="font-size:14px;font-weight:700;color:var(--gold-600);">Còn lại <strong data-qr-timer-text>10:00</strong></span>
                        </div>

                        <div data-qr-expired style="display:none;text-align:center;padding:24px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:12px;margin-bottom:16px;">
                            <p style="margin:0 0 10px;font-size:14.5px;font-weight:600;color:#b91c1c;">Phiên mã QR đã hết hạn.</p>
                            <button type="button" data-qr-refresh class="btn btn-outline btn-sm">Tạo lại phiên QR mới</button>
                        </div>

                        <div data-qr-active>
                            <?php if ($activeMethod === 'vi_dien_tu'): ?>
                                <div style="display:flex;gap:24px;align-items:center;flex-wrap:wrap;">
                                    <div style="padding:12px;border:1px solid var(--border);border-radius:12px;background:#fff;text-align:center;">
                                        <img src="<?= e($momoQrUrl) ?>" alt="Mã QR MoMo" style="width:200px;height:200px;object-fit:contain;">
                                        <div style="font-size:12px;color:#A50064;font-weight:700;margin-top:6px;">QR VÍ MOMO</div>
                                    </div>
                                    <div style="flex:1;min-width:220px;display:flex;flex-direction:column;gap:8px;font-size:14px;">
                                        <div><strong>Số ví MoMo:</strong> <span style="font-size:16px;color:var(--navy-900);"><?= e($booking['momo_phone'] ?: '0902000111') ?></span></div>
                                        <div><strong>Tên tài khoản:</strong> <?= e($booking['momo_account_name'] ?: 'SPORTBOOK MOMO') ?></div>
                                        <div><strong>Số tiền:</strong> <strong style="color:var(--gold-600);font-size:17px;"><?= vnd($booking['total_amount']) ?></strong></div>
                                        <div>
                                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px;">
                                                <strong>Lời nhắn chuyển tiền:</strong>
                                                <button type="button" class="btn btn-outline btn-sm" data-copy-target="#pageTransferContent" style="padding:2px 10px;font-size:12px;">Sao chép</button>
                                            </div>
                                            <code id="pageTransferContent" style="display:block;background:var(--bg-ivory);padding:8px 10px;border:1px dashed var(--gold-500);border-radius:6px;font-weight:700;word-break:break-word;"><?= e($transferContent) ?></code>
                                        </div>
                                        <div style="margin-top:8px;padding:10px 12px;background:var(--bg-ivory);border-radius:8px;font-size:13px;color:var(--text-muted);">
                                            <strong>Hướng dẫn MoMo:</strong><br>
                                            1. Mở ứng dụng MoMo &rarr; chọn <em>Quét mã</em>.<br>
                                            2. Quét mã QR bên cạnh hoặc chuyển tới số ví trên.<br>
                                            3. Dán đúng lời nhắn chuyển tiền ở trên và xác nhận.
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div style="display:flex;gap:24px;align-items:center;flex-wrap:wrap;">
                                    <div style="padding:12px;border:1px solid var(--border);border-radius:12px;background:#fff;text-align:center;">
                                        <img src="<?= e($bankQrUrl) ?>" alt="Mã QR Ngân hàng" style="width:200px;height:200px;object-fit:contain;">
                                        <div style="font-size:12px;color:var(--navy-900);font-weight:700;margin-top:6px;">QR NGÂN HÀNG</div>
                                    </div>
                                    <div style="flex:1;min-width:220px;display:flex;flex-direction:column;gap:8px;font-size:14px;">
                                        <div><strong>Ngân hàng:</strong> <?= e($booking['bank_name'] ?: 'Vietcombank') ?></div>
                                        <div><strong>Số tài khoản:</strong> <span style="font-size:16px;font-weight:700;color:var(--navy-900);"><?= e($booking['bank_account_no'] ?: '1029384756') ?></span></div>
                                        <div><strong>Chủ tài khoản:</strong> <?= e($booking['bank_account_name'] ?: 'SPORTBOOK COURT') ?></div>
                                        <div><strong>Số tiền:</strong> <strong style="color:var(--gold-600);font-size:17px;"><?= vnd($booking['total_amount']) ?></strong></div>
                                        <div>
                                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px;">
                                                <strong>Nội dung chuyển khoản:</strong>
                                                <button type="button" class="btn btn-outline btn-sm" data-copy-target="#pageTransferContent" style="padding:2px 10px;font-size:12px;">Sao chép</button>
                                            </div>
                                            <code id="pageTransferContent" style="display:block;background:var(--bg-ivory);padding:8px 10px;border:1px dashed var(--gold-500);border-radius:6px;font-weight:700;word-break:break-word;"><?= e($transferContent) ?></code>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (($booking['invoice_status'] ?? '') === 'paid' && !empty($booking['invoice_code'])): ?>
                        <div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                            <span class="badge badge-completed">Đã xác nhận chuyển khoản</span>
                            <a href="<?= url('invoice.php?code=' . urlencode($booking['invoice_code'])) ?>" class="btn btn-gold btn-lg">Xem &amp; In hóa đơn</a>
                        </div>
                    <?php else: ?>
                        <form method="post" style="margin-top:24px;padding-top:18px;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                            <input type="hidden" name="action" value="confirm_paid">
                            <input type="hidden" name="payment_method" value="<?= e($activeMethod) ?>">
                            <span style="font-size:13px;color:var(--text-muted);">Sau khi chuyển khoản thành công, bấm xác nhận để nhận hóa đơn điện tử và thông báo cho chủ sân.</span>
                            <button type="submit" class="btn btn-gold btn-lg">Tôi đã chuyển khoản</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-5" style="grid-column:span 5;">
                <div class="card">
                    <h2 style="font-size:18px;margin-bottom:14px;">Chi tiết đơn đặt sân</h2>
                    <div style="display:flex;flex-direction:column;gap:10px;font-size:14px;">
                        <div><strong>Sân:</strong> <?= e($booking['court_name']) ?></div>
                        <div><strong>Địa chỉ:</strong> <?= e($booking['court_location']) ?></div>
                        <div><strong>Ngày chơi:</strong> <?= e(date('d/m/Y', strtotime($booking['booking_date']))) ?></div>
                        <div><strong>Khung giờ:</strong> <?= e(substr($booking['start_time'], 0, 5)) ?> – <?= e(substr($booking['end_time'], 0, 5)) ?></div>
                        <div><strong>Tổng tiền:</strong> <strong style="color:var(--gold-600);font-size:16px;"><?= vnd($booking['total_amount']) ?></strong></div>
                        <?php if (!empty($booking['invoice_code'])): ?>
                            <div><strong>Mã hóa đơn:</strong> <?= e($booking['invoice_code']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
