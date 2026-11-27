<?php
require_once __DIR__ . '/config/database.php';

$user = require_login('Vui lòng đăng nhập để gửi và theo dõi khiếu nại.');
ensure_disputes_schema();

$uid = (int) $user['id'];
$prefillBooking = strtoupper(trim(get('booking')));

// Danh sách đơn đặt sân của người dùng để chọn nhanh khi tạo phiếu (mới nhất lên đầu)
$myBookingStmt = db()->prepare(
    'SELECT b.id, b.booking_code, b.booking_date, b.start_time, b.end_time, c.name AS court_name, c.owner_id
     FROM bookings b
     JOIN courts c ON c.id = b.court_id
     WHERE b.user_id = :uid
     ORDER BY b.booking_date DESC, b.id DESC
     LIMIT 30'
);
$myBookingStmt->execute([':uid' => $uid]);
$myBookings = $myBookingStmt->fetchAll();
$knownCodes = array_column($myBookings, 'booking_code');
$isCustomPrefill = ($prefillBooking !== '' && !in_array($prefillBooking, $knownCodes, true));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'create_dispute') {
        $category    = array_key_exists(post('category'), dispute_categories()) ? post('category') : 'other';
        $bookingCode = strtoupper(trim(post('booking_code')));
        $subject     = trim(post('subject'));
        $description = trim(post('description'));
        $proofImage  = handle_dispute_upload('proof_image', null);

        if ($subject === '' || $description === '') {
            flash('error', 'Vui lòng nhập tiêu đề và nội dung chi tiết khiếu nại.');
            redirect('disputes.php' . ($bookingCode !== '' ? '?booking=' . urlencode($bookingCode) : ''));
        }

        $bookingId = null;
        $ownerId   = null;
        $courtId   = null;
        if ($bookingCode !== '') {
            $bStmt = db()->prepare(
                'SELECT b.id, b.court_id, c.owner_id
                 FROM bookings b
                 JOIN courts c ON c.id = b.court_id
                 WHERE b.booking_code = :code AND b.user_id = :uid
                 LIMIT 1'
            );
            $bStmt->execute([':code' => $bookingCode, ':uid' => $uid]);
            $bRow = $bStmt->fetch();
            if ($bRow) {
                $bookingId = (int) $bRow['id'];
                $courtId   = (int) $bRow['court_id'];
                $ownerId   = (int) $bRow['owner_id'];
            }
        }

        $ticketCode = 'KN' . date('Ymd') . random_int(100, 999);
        $ins = db()->prepare(
            'INSERT INTO disputes (ticket_code, user_id, owner_id, booking_id, booking_code, category, subject, description, proof_image, status)
             VALUES (:tc, :uid, :oid, :bid, :bcode, :cat, :sub, :descr, :proof, \'open\')'
        );
        $ins->execute([
            ':tc'    => $ticketCode,
            ':uid'   => $uid,
            ':oid'   => $ownerId,
            ':bid'   => $bookingId,
            ':bcode' => $bookingCode !== '' ? $bookingCode : null,
            ':cat'   => $category,
            ':sub'   => $subject,
            ':descr' => $description,
            ':proof' => $proofImage,
        ]);
        $newId = (int) db()->lastInsertId();

        $notifTitle = "Phiếu khiếu nại mới {$ticketCode}";
        $notifMsg   = "{$user['name']} gửi phiếu \"" . $subject . "\"" . ($bookingCode !== '' ? " (Đơn {$bookingCode})" : '') . '.';
        if ($ownerId) {
            create_notification($ownerId, $courtId, 'dispute', $notifTitle, $notifMsg);
        }
        if ($ownerId !== 1) {
            create_notification(1, $courtId, 'dispute', $notifTitle, $notifMsg);
        }

        flash('success', "Đã gửi phiếu khiếu nại {$ticketCode}. Bộ phận hỗ trợ sẽ phản hồi sớm nhất.");
        redirect('disputes.php?id=' . $newId);
    }

    if ($action === 'reply_dispute') {
        $disputeId = (int) post('dispute_id');
        $message   = trim(post('message'));
        $attach    = handle_dispute_upload('attachment_image', null);

        $dStmt = db()->prepare('SELECT * FROM disputes WHERE id = :id LIMIT 1');
        $dStmt->execute([':id' => $disputeId]);
        $dRow = $dStmt->fetch();

        if (!$dRow || !can_access_dispute($dRow, $user)) {
            flash('error', 'Bạn không có quyền phản hồi phiếu khiếu nại này.');
            redirect('disputes.php');
        }
        if ($message === '' && !$attach) {
            flash('error', 'Vui lòng nhập nội dung tin nhắn hoặc đính kèm ảnh.');
            redirect('disputes.php?id=' . $disputeId);
        }

        $msgStmt = db()->prepare(
            "INSERT INTO dispute_messages (dispute_id, sender_id, sender_role, message, attachment_image)
             VALUES (:did, :sid, 'user', :msg, :att)"
        );
        $msgStmt->execute([
            ':did' => $disputeId,
            ':sid' => $uid,
            ':msg' => $message !== '' ? $message : '(Đã gửi ảnh minh chứng bổ sung)',
            ':att' => $attach,
        ]);

        $notifTitle = "Phản hồi mới trên phiếu {$dRow['ticket_code']}";
        $notifMsg   = "{$user['name']} đã gửi tin nhắn mới trong luồng xử lý khiếu nại.";
        if (!empty($dRow['owner_id'])) {
            create_notification((int) $dRow['owner_id'], null, 'dispute', $notifTitle, $notifMsg);
        }
        if ((int) ($dRow['owner_id'] ?? 0) !== 1) {
            create_notification(1, null, 'dispute', $notifTitle, $notifMsg);
        }

        flash('success', 'Đã gửi phản hồi trong phiếu khiếu nại.');
        redirect('disputes.php?id=' . $disputeId);
    }
}

$listStmt = db()->prepare(
    'SELECT d.*, u_owner.name AS owner_name
     FROM disputes d
     LEFT JOIN users u_owner ON u_owner.id = d.owner_id
     WHERE d.user_id = :uid
     ORDER BY d.updated_at DESC, d.id DESC'
);
$listStmt->execute([':uid' => $uid]);
$disputes = $listStmt->fetchAll();

$activeDispute = null;
$messages      = [];
$viewId        = (int) get('id');
if ($viewId > 0) {
    foreach ($disputes as $d) {
        if ((int) $d['id'] === $viewId) {
            $activeDispute = $d;
            break;
        }
    }
} elseif (!empty($disputes) && $prefillBooking === '') {
    $activeDispute = $disputes[0];
}

if ($activeDispute) {
    $mStmt = db()->prepare(
        'SELECT m.*, u.name AS sender_name
         FROM dispute_messages m
         JOIN users u ON u.id = m.sender_id
         WHERE m.dispute_id = :did
         ORDER BY m.created_at ASC, m.id ASC'
    );
    $mStmt->execute([':did' => (int) $activeDispute['id']]);
    $messages = $mStmt->fetchAll();
}

$pageTitle  = 'Khiếu nại & Giải quyết tranh chấp';
$activePage = 'my-bookings';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h1 class="section-title">Khiếu nại &amp; Giải quyết tranh chấp</h1>
                <p class="section-desc">Gửi yêu cầu đối soát chuyển khoản, phản ánh sự cố sân hoặc trao đổi giải quyết mâu thuẫn.</p>
            </div>
            <a href="<?= url('my-bookings.php') ?>" class="btn btn-outline">Quay lại lịch đặt sân</a>
        </div>

        <div class="grid-12" style="align-items:start;">
            <div style="grid-column:span 5;">
                <div class="card">
                    <h2 style="font-size:18px;margin-bottom:14px;">Tạo phiếu khiếu nại mới</h2>
                    <form method="post" enctype="multipart/form-data" style="accent-color:#C5A059;">
                        <input type="hidden" name="action" value="create_dispute">

                        <div class="form-group">
                            <label class="form-label" for="disputeCategory">Loại vấn đề</label>
                            <select id="disputeCategory" name="category" class="form-control">
                                <?php foreach (dispute_categories() as $k => $label): ?>
                                    <option value="<?= e($k) ?>"><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="disputeBookingSelect">Đơn đặt sân liên quan (tùy chọn)</label>
                            <select id="disputeBookingSelect" class="form-control" onchange="handleDisputeBookingChange(this)">
                                <option value="">-- Không chọn / Chưa có đơn --</option>
                                <?php foreach ($myBookings as $mb): ?>
                                    <option value="<?= e($mb['booking_code']) ?>" <?= $prefillBooking === $mb['booking_code'] ? 'selected' : '' ?>>
                                        <?= e($mb['booking_code']) ?> - <?= e($mb['court_name']) ?> (<?= e(date('d/m/Y', strtotime($mb['booking_date']))) ?>, <?= e(substr($mb['start_time'], 0, 5)) ?> - <?= e(substr($mb['end_time'], 0, 5)) ?>)
                                    </option>
                                <?php endforeach; ?>
                                <option value="__custom__" <?= $isCustomPrefill ? 'selected' : '' ?>>-- Nhập mã đơn khác --</option>
                            </select>
                        </div>

                        <div class="form-group" id="disputeBookingCodeGroup" style="display:<?= $isCustomPrefill ? 'block' : 'none' ?>;">
                            <label class="form-label" for="disputeBookingCode">Nhập mã đơn đặt sân</label>
                            <input type="text" id="disputeBookingCode" name="booking_code" class="form-control" value="<?= e($prefillBooking) ?>" placeholder="Ví dụ: SB2026001">
                        </div>

                        <script>
                        function handleDisputeBookingChange(selectEl) {
                            var group = document.getElementById('disputeBookingCodeGroup');
                            var input = document.getElementById('disputeBookingCode');
                            if (!group || !input) return;
                            if (selectEl.value === '__custom__') {
                                group.style.display = 'block';
                                input.value = '';
                                input.focus();
                            } else {
                                group.style.display = 'none';
                                input.value = selectEl.value;
                            }
                        }
                        </script>

                        <div class="form-group">
                            <label class="form-label" for="disputeSubject">Tiêu đề</label>
                            <input type="text" id="disputeSubject" name="subject" class="form-control" required placeholder="Ví dụ: Đã chuyển khoản nhưng đơn chưa duyệt">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="disputeDesc">Nội dung chi tiết / Thông tin đối soát</label>
                            <textarea id="disputeDesc" name="description" class="form-control" rows="4" required placeholder="Mô tả rõ thời gian chuyển khoản, số tiền, nội dung hoặc sự cố gặp phải..."></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="disputeProof">Ảnh minh chứng / Biên lai chuyển khoản (tùy chọn)</label>
                            <input type="file" id="disputeProof" name="proof_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                        </div>

                        <button type="submit" class="btn btn-gold btn-lg" style="width:100%;">Gửi phiếu khiếu nại</button>
                    </form>
                </div>
            </div>

            <div style="grid-column:span 7;display:flex;flex-direction:column;gap:20px;">
                <div class="card">
                    <h2 style="font-size:18px;margin-bottom:14px;">Danh sách phiếu của bạn (<?= count($disputes) ?>)</h2>
                    <?php if (empty($disputes)): ?>
                        <p style="margin:0;color:var(--text-muted);font-size:14px;">Bạn chưa gửi phiếu khiếu nại hoặc hỗ trợ nào.</p>
                    <?php else: ?>
                        <div class="table-wrap" style="box-shadow:none;">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Mã phiếu</th>
                                        <th>Tiêu đề &amp; Phân loại</th>
                                        <th>Trạng thái</th>
                                        <th>Chi tiết</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($disputes as $d): ?>
                                        <tr>
                                            <td>
                                                <strong><?= e($d['ticket_code']) ?></strong>
                                                <?php if (!empty($d['booking_code'])): ?>
                                                    <div style="font-size:12px;color:var(--text-muted);"><?= e($d['booking_code']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?= e($d['subject']) ?></strong>
                                                <div style="font-size:12px;color:var(--text-muted);"><?= e(dispute_category_label($d['category'])) ?></div>
                                            </td>
                                            <td><?= dispute_status_badge($d['status']) ?></td>
                                            <td>
                                                <a href="<?= url('disputes.php?id=' . (int) $d['id']) ?>" class="btn btn-outline btn-sm">Mở trao đổi</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($activeDispute): ?>
                    <div class="card">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;padding-bottom:14px;border-bottom:1px solid var(--border);margin-bottom:16px;">
                            <div>
                                <div style="font-size:12.5px;color:var(--gold-600);font-weight:700;">
                                    <?= e($activeDispute['ticket_code']) ?> · <?= e(dispute_category_label($activeDispute['category'])) ?>
                                </div>
                                <h3 style="font-size:19px;margin:4px 0;"><?= e($activeDispute['subject']) ?></h3>
                                <div style="font-size:13px;color:var(--text-muted);">
                                    Gửi lúc <?= e(date('d/m/Y H:i', strtotime($activeDispute['created_at']))) ?>
                                    <?php if (!empty($activeDispute['booking_code'])): ?>
                                        · Đơn: <strong><?= e($activeDispute['booking_code']) ?></strong>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?= dispute_status_badge($activeDispute['status']) ?>
                        </div>

                        <div style="padding:12px 14px;background:var(--bg-ivory);border-radius:var(--radius-sm);border:1px solid var(--border);margin-bottom:16px;font-size:14px;line-height:1.6;">
                            <?= nl2br(e($activeDispute['description'])) ?>
                            <?php if (!empty($activeDispute['proof_image'])): ?>
                                <div style="margin-top:10px;">
                                    <a href="<?= e(media_url($activeDispute['proof_image'])) ?>" target="_blank" style="display:inline-block;">
                                        <img src="<?= e(media_url($activeDispute['proof_image'])) ?>" alt="Ảnh minh chứng" style="max-width:240px;max-height:180px;border-radius:8px;border:1px solid var(--border);">
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($activeDispute['resolution_note'])): ?>
                            <div style="padding:12px 14px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:var(--radius-sm);margin-bottom:16px;font-size:13.5px;color:#065f46;">
                                <strong>Kết luận / Phương án giải quyết:</strong><br>
                                <?= nl2br(e($activeDispute['resolution_note'])) ?>
                            </div>
                        <?php endif; ?>

                        <h4 style="font-size:15px;margin-bottom:10px;">Luồng trao đổi giải quyết (<?= count($messages) ?>)</h4>
                        <div style="display:flex;flex-direction:column;gap:10px;max-height:340px;overflow-y:auto;margin-bottom:16px;padding-right:4px;">
                            <?php if (empty($messages)): ?>
                                <div style="font-size:13.5px;color:var(--text-muted);">Chưa có phản hồi mới. Bạn có thể bổ sung thông tin bên dưới.</div>
                            <?php endif; ?>
                            <?php foreach ($messages as $m): ?>
                                <?php $isMine = ((int) $m['sender_id'] === $uid); ?>
                                <div style="padding:10px 14px;border-radius:10px;border:1px solid var(--border);background:<?= $isMine ? 'var(--bg-ivory)' : '#fff' ?>;">
                                    <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text-muted);margin-bottom:4px;">
                                        <strong>
                                            <?= e($m['sender_name']) ?>
                                            (<?= $m['sender_role'] === 'admin' ? 'Quản trị viên' : ($m['sender_role'] === 'owner' ? 'Chủ sân' : 'Người gửi') ?>)
                                        </strong>
                                        <span><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?></span>
                                    </div>
                                    <div style="font-size:14px;color:var(--navy-900);"><?= nl2br(e($m['message'])) ?></div>
                                    <?php if (!empty($m['attachment_image'])): ?>
                                        <div style="margin-top:8px;">
                                            <a href="<?= e(media_url($m['attachment_image'])) ?>" target="_blank">
                                                <img src="<?= e(media_url($m['attachment_image'])) ?>" alt="Ảnh đính kèm" style="max-width:200px;max-height:150px;border-radius:8px;border:1px solid var(--border);">
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($activeDispute['status'] !== 'closed'): ?>
                            <form method="post" enctype="multipart/form-data" style="border-top:1px solid var(--border);padding-top:14px;">
                                <input type="hidden" name="action" value="reply_dispute">
                                <input type="hidden" name="dispute_id" value="<?= (int) $activeDispute['id'] ?>">
                                <div class="form-group">
                                    <textarea name="message" class="form-control" rows="2" placeholder="Nhập nội dung trao đổi thêm..."></textarea>
                                </div>
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                                    <input type="file" name="attachment_image" class="form-control" style="max-width:260px;" accept="image/jpeg,image/png,image/webp">
                                    <button type="submit" class="btn btn-gold btn-sm">Gửi phản hồi</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
