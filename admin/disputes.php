<?php
require_once dirname(__DIR__) . '/config/database.php';

$admin   = require_role('admin');
$adminId = (int) $admin['id'];
ensure_disputes_schema();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = post('action');
    $disputeId = (int) post('dispute_id');

    $dStmt = db()->prepare('SELECT * FROM disputes WHERE id = :id LIMIT 1');
    $dStmt->execute([':id' => $disputeId]);
    $dRow = $dStmt->fetch();

    if (!$dRow) {
        flash('error', 'Không tìm thấy phiếu khiếu nại.');
        redirect('admin/disputes.php');
    }

    if ($action === 'reply_dispute') {
        $message = trim(post('message'));
        $attach  = handle_dispute_upload('attachment_image', null);
        if ($message === '' && !$attach) {
            flash('error', 'Vui lòng nhập nội dung phản hồi.');
        } else {
            db()->prepare(
                "INSERT INTO dispute_messages (dispute_id, sender_id, sender_role, message, attachment_image)
                 VALUES (:did, :sid, 'admin', :msg, :att)"
            )->execute([
                ':did' => $disputeId,
                ':sid' => $adminId,
                ':msg' => $message !== '' ? $message : '(Quản trị viên đã gửi ảnh đính kèm)',
                ':att' => $attach,
            ]);

            if ($dRow['status'] === 'open') {
                db()->prepare("UPDATE disputes SET status = 'in_review' WHERE id = :id")->execute([':id' => $disputeId]);
            }

            create_notification((int) $dRow['user_id'], null, 'dispute', "Quản trị viên phản hồi phiếu {$dRow['ticket_code']}", "Quản trị viên SportBook đã gửi phản hồi mới.");
            if (!empty($dRow['owner_id'])) {
                create_notification((int) $dRow['owner_id'], null, 'dispute', "Quản trị viên phản hồi phiếu {$dRow['ticket_code']}", "Quản trị viên SportBook đã tham gia xử lý phiếu {$dRow['ticket_code']}.");
            }
            flash('success', 'Đã gửi phản hồi trong phiếu khiếu nại.');
        }
        redirect('admin/disputes.php?id=' . $disputeId);
    }

    if ($action === 'update_dispute') {
        $newStatus      = in_array(post('status'), ['open', 'in_review', 'resolved', 'closed'], true) ? post('status') : $dRow['status'];
        $resolutionNote = trim(post('resolution_note'));

        db()->prepare('UPDATE disputes SET status = :st, resolution_note = :note WHERE id = :id')
            ->execute([
                ':st'   => $newStatus,
                ':note' => $resolutionNote !== '' ? $resolutionNote : $dRow['resolution_note'],
                ':id'   => $disputeId,
            ]);

        $msgText = $resolutionNote !== '' ? $resolutionNote : "Phiếu {$dRow['ticket_code']} đã chuyển sang trạng thái " . dispute_status_label($newStatus) . '.';
        create_notification((int) $dRow['user_id'], null, 'dispute', "Cập nhật phiếu {$dRow['ticket_code']}: " . dispute_status_label($newStatus), $msgText);
        if (!empty($dRow['owner_id'])) {
            create_notification((int) $dRow['owner_id'], null, 'dispute', "Cập nhật phiếu {$dRow['ticket_code']}: " . dispute_status_label($newStatus), $msgText);
        }
        flash('success', 'Đã cập nhật trạng thái và kết luận xử lý.');
        redirect('admin/disputes.php?id=' . $disputeId);
    }
}

$statusFilter = get('status', 'all');
$sql = 'SELECT d.*, u.name AS customer_name, u.phone AS customer_phone, o.name AS owner_name
        FROM disputes d
        JOIN users u ON u.id = d.user_id
        LEFT JOIN users o ON o.id = d.owner_id
        WHERE 1=1';
$params = [];

if (in_array($statusFilter, ['open', 'in_review', 'resolved', 'closed'], true)) {
    $sql .= ' AND d.status = :st';
    $params[':st'] = $statusFilter;
} else {
    $statusFilter = 'all';
}
$sql .= ' ORDER BY FIELD(d.status, "open", "in_review", "resolved", "closed"), d.updated_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$disputes = $stmt->fetchAll();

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
} elseif (!empty($disputes)) {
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

$panelRole  = 'admin';
$activeMenu = 'disputes';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khiếu nại &amp; Tranh chấp | <?= e(SITE_NAME) ?></title>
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
                <h1 class="section-title">Khiếu nại &amp; Giải quyết tranh chấp</h1>
            </div>
        </div>

        <div class="filter-bar">
            <form method="get" class="filter-group">
                <div>
                    <select name="status" class="form-control" onchange="this.form.submit()">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                        <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Mới tiếp nhận</option>
                        <option value="in_review" <?= $statusFilter === 'in_review' ? 'selected' : '' ?>>Đang xử lý</option>
                        <option value="resolved" <?= $statusFilter === 'resolved' ? 'selected' : '' ?>>Đã giải quyết</option>
                        <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Đã đóng</option>
                    </select>
                </div>
            </form>
            <div style="font-size:14px;color:var(--text-muted);">Tổng số phiếu: <strong><?= count($disputes) ?></strong></div>
        </div>

        <div class="grid-12" style="align-items:start;">
            <div style="grid-column:span 6;">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Mã phiếu</th>
                                <th>Người gửi &amp; Nội dung</th>
                                <th>Trạng thái</th>
                                <th>Xử lý</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($disputes)): ?>
                                <tr><td colspan="4" style="text-align:center;color:var(--text-muted);">Chưa có phiếu khiếu nại nào trên hệ thống.</td></tr>
                            <?php endif; ?>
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
                                        <div style="font-size:12px;color:var(--text-muted);">
                                            <?= e($d['customer_name']) ?> · <?= e(dispute_category_label($d['category'])) ?>
                                            <?php if (!empty($d['owner_name'])): ?>
                                                · Chủ sân: <?= e($d['owner_name']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?= dispute_status_badge($d['status']) ?></td>
                                    <td><a href="<?= url('admin/disputes.php?id=' . (int) $d['id'] . '&status=' . urlencode($statusFilter)) ?>" class="btn btn-navy btn-sm">Xem</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="grid-column:span 6;">
                <?php if ($activeDispute): ?>
                    <div class="card">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;border-bottom:1px solid var(--border);padding-bottom:12px;margin-bottom:14px;">
                            <div>
                                <div style="font-size:12px;color:var(--gold-600);font-weight:700;"><?= e($activeDispute['ticket_code']) ?> · <?= e(dispute_category_label($activeDispute['category'])) ?></div>
                                <h2 style="font-size:18px;margin:4px 0;"><?= e($activeDispute['subject']) ?></h2>
                                <div style="font-size:13px;color:var(--text-muted);">
                                    Khách: <strong><?= e($activeDispute['customer_name']) ?></strong> (<?= e($activeDispute['customer_phone'] ?? '') ?>)
                                    <?php if (!empty($activeDispute['owner_name'])): ?>
                                        · Chủ sân: <strong><?= e($activeDispute['owner_name']) ?></strong>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?= dispute_status_badge($activeDispute['status']) ?>
                        </div>

                        <div style="padding:12px;background:var(--bg-ivory);border:1px solid var(--border);border-radius:8px;font-size:13.5px;margin-bottom:14px;">
                            <?= nl2br(e($activeDispute['description'])) ?>
                            <?php if (!empty($activeDispute['proof_image'])): ?>
                                <div style="margin-top:10px;">
                                    <a href="<?= e(media_url($activeDispute['proof_image'])) ?>" target="_blank">
                                        <img src="<?= e(media_url($activeDispute['proof_image'])) ?>" alt="Ảnh minh chứng" style="max-width:220px;max-height:160px;border-radius:8px;border:1px solid var(--border);">
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <form method="post" style="padding:12px;background:#fff;border:1px solid var(--border);border-radius:8px;margin-bottom:14px;">
                            <input type="hidden" name="action" value="update_dispute">
                            <input type="hidden" name="dispute_id" value="<?= (int) $activeDispute['id'] ?>">
                            <div class="form-group" style="margin-bottom:10px;">
                                <label class="form-label">Trạng thái xử lý</label>
                                <select name="status" class="form-control">
                                    <option value="open" <?= $activeDispute['status'] === 'open' ? 'selected' : '' ?>>Mới tiếp nhận</option>
                                    <option value="in_review" <?= $activeDispute['status'] === 'in_review' ? 'selected' : '' ?>>Đang xử lý</option>
                                    <option value="resolved" <?= $activeDispute['status'] === 'resolved' ? 'selected' : '' ?>>Đã giải quyết</option>
                                    <option value="closed" <?= $activeDispute['status'] === 'closed' ? 'selected' : '' ?>>Đã đóng</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom:10px;">
                                <label class="form-label">Kết luận / Phương án giải quyết</label>
                                <textarea name="resolution_note" class="form-control" rows="2" placeholder="Ví dụ: Đã đối soát chuyển khoản, hoàn tiền hoặc hòa giải hai bên..."><?= e($activeDispute['resolution_note'] ?? '') ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-navy btn-sm">Lưu kết luận xử lý</button>
                        </form>

                        <h3 style="font-size:14.5px;margin-bottom:8px;">Trao đổi giải quyết (<?= count($messages) ?>)</h3>
                        <div style="display:flex;flex-direction:column;gap:8px;max-height:260px;overflow-y:auto;margin-bottom:12px;">
                            <?php foreach ($messages as $m): ?>
                                <div style="padding:8px 12px;border-radius:8px;border:1px solid var(--border);background:<?= $m['sender_role'] === 'admin' ? 'var(--bg-ivory)' : '#fff' ?>;">
                                    <div style="display:flex;justify-content:space-between;font-size:11.5px;color:var(--text-muted);margin-bottom:3px;">
                                        <strong><?= e($m['sender_name']) ?> (<?= $m['sender_role'] === 'admin' ? 'Quản trị viên' : ($m['sender_role'] === 'owner' ? 'Chủ sân' : 'Khách') ?>)</strong>
                                        <span><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?></span>
                                    </div>
                                    <div style="font-size:13.5px;"><?= nl2br(e($m['message'])) ?></div>
                                    <?php if (!empty($m['attachment_image'])): ?>
                                        <div style="margin-top:6px;">
                                            <a href="<?= e(media_url($m['attachment_image'])) ?>" target="_blank">
                                                <img src="<?= e(media_url($m['attachment_image'])) ?>" alt="Ảnh đính kèm" style="max-width:180px;max-height:130px;border-radius:6px;border:1px solid var(--border);">
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="reply_dispute">
                            <input type="hidden" name="dispute_id" value="<?= (int) $activeDispute['id'] ?>">
                            <div class="form-group" style="margin-bottom:8px;">
                                <textarea name="message" class="form-control" rows="2" placeholder="Nhập phản hồi của quản trị viên..."></textarea>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                                <input type="file" name="attachment_image" class="form-control" style="max-width:220px;" accept="image/jpeg,image/png,image/webp">
                                <button type="submit" class="btn btn-gold btn-sm">Gửi phản hồi</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<script src="<?= asset('js/motion.js') ?>?v=<?php echo time(); ?>"></script>
</body>
</html>
