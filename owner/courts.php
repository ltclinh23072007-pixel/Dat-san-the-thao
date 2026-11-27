<?php
require_once dirname(__DIR__) . '/config/database.php';

$owner   = require_role('owner');
$ownerId = (int) $owner['id'];
ensure_payment_schema();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'save_court') {
        $courtId        = (int) post('court_id');
        $name           = post('name');
        $sportType      = array_key_exists(post('sport_type'), all_sports()) ? post('sport_type') : 'cau_long';
        $location       = post('location');
        $surface        = post('surface');
        $description    = post('description');
        $imageUrl       = handle_court_image_upload('image_file', post('image_url', 'assets/images/courts/court_1.jpg'));
        $videoUrl       = post('video_url');
        $bankName       = post('bank_name', 'Vietcombank');
        $bankAccNo      = post('bank_account_no', '1029384756');
        $bankAccName    = post('bank_account_name', 'SPORTBOOK COURT');
        $momoPhone      = post('momo_phone', '0902000111');
        $momoAccName    = post('momo_account_name', 'SPORTBOOK MOMO');
        $qrBankImg      = handle_qr_upload('qr_bank_file', post('qr_bank_image') ?: null);
        $qrMomoImg      = handle_qr_upload('qr_momo_file', post('qr_momo_image') ?: null);
        $priceMorning   = max(0, (int) post('price_morning'));
        $priceAfternoon = max(0, (int) post('price_afternoon'));
        $priceEvening   = max(0, (int) post('price_evening'));
        $status         = in_array(post('status'), ['active', 'maintenance'], true) ? post('status') : 'active';

        if ($name === '' || $location === '' || $surface === '') {
            flash('error', 'Vui lòng nhập đầy đủ tên sân, địa điểm và loại mặt sân.');
        } elseif ($courtId > 0) {
            $ownCheck = db()->prepare('SELECT id FROM courts WHERE id = :id AND owner_id = :oid LIMIT 1');
            $ownCheck->execute([':id' => $courtId, ':oid' => $ownerId]);
            if (!$ownCheck->fetchColumn()) {
                flash('error', 'Bạn không có quyền chỉnh sửa sân thuộc chủ sân khác.');
                redirect('owner/courts.php');
            }
            $stmt = db()->prepare(
                'UPDATE courts
                 SET name = :name, sport_type = :sport_type, location = :location, surface = :surface,
                     description = :description, image_url = :img, video_url = :vid,
                     bank_name = :bname, bank_account_no = :bno, bank_account_name = :bacc,
                     momo_phone = :mphone, momo_account_name = :macc,
                     qr_bank_image = :qrb, qr_momo_image = :qrm,
                     price_morning = :pm, price_afternoon = :pa, price_evening = :pe, status = :status
                 WHERE id = :id AND owner_id = :oid'
            );
            $stmt->execute([
                ':name'        => $name,
                ':sport_type'  => $sportType,
                ':location'    => $location,
                ':surface'     => $surface,
                ':description' => $description,
                ':img'         => $imageUrl,
                ':vid'         => $videoUrl,
                ':bname'       => $bankName,
                ':bno'         => $bankAccNo,
                ':bacc'        => $bankAccName,
                ':mphone'      => $momoPhone,
                ':macc'        => $momoAccName,
                ':qrb'         => $qrBankImg,
                ':qrm'         => $qrMomoImg,
                ':pm'          => $priceMorning,
                ':pa'          => $priceAfternoon,
                ':pe'          => $priceEvening,
                ':status'      => $status,
                ':id'          => $courtId,
                ':oid'         => $ownerId,
            ]);
            flash('success', 'Đã cập nhật thông tin sân, bảng giá & mã QR nhận tiền.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO courts
                 (owner_id, name, sport_type, location, surface, description, image_url, video_url, bank_name, bank_account_no, bank_account_name, momo_phone, momo_account_name, qr_bank_image, qr_momo_image, price_morning, price_afternoon, price_evening, status)
                 VALUES (:oid, :name, :sport_type, :location, :surface, :description, :img, :vid, :bname, :bno, :bacc, :mphone, :macc, :qrb, :qrm, :pm, :pa, :pe, :status)'
            );
            $stmt->execute([
                ':oid'         => $ownerId,
                ':name'        => $name,
                ':sport_type'  => $sportType,
                ':location'    => $location,
                ':surface'     => $surface,
                ':description' => $description,
                ':img'         => $imageUrl,
                ':vid'         => $videoUrl,
                ':bname'       => $bankName,
                ':bno'         => $bankAccNo,
                ':bacc'        => $bankAccName,
                ':mphone'      => $momoPhone,
                ':macc'        => $momoAccName,
                ':qrb'         => $qrBankImg,
                ':qrm'         => $qrMomoImg,
                ':pm'          => $priceMorning,
                ':pa'          => $priceAfternoon,
                ':pe'          => $priceEvening,
                ':status'      => $status,
            ]);
            flash('success', 'Đã thêm sân mới thành công.');
        }
        redirect('owner/courts.php');
    }

    if ($action === 'delete_court') {
        $courtId = (int) post('court_id');
        $stmt    = db()->prepare('DELETE FROM courts WHERE id = :id AND owner_id = :oid');
        $stmt->execute([':id' => $courtId, ':oid' => $ownerId]);
        if ($stmt->rowCount() > 0) {
            flash('success', 'Đã xóa sân khỏi danh sách.');
        } else {
            flash('error', 'Bạn không có quyền xóa sân thuộc chủ sân khác.');
        }
        redirect('owner/courts.php');
    }
}

$editCourt = null;
if ($editId = (int) get('edit')) {
    $stmt = db()->prepare('SELECT * FROM courts WHERE id = :id AND owner_id = :oid LIMIT 1');
    $stmt->execute([':id' => $editId, ':oid' => $ownerId]);
    $editCourt = $stmt->fetch() ?: null;
    if (!$editCourt) {
        flash('error', 'Không tìm thấy sân thuộc quyền quản lý của bạn.');
        redirect('owner/courts.php');
    }
}

$stmt = db()->prepare('SELECT * FROM courts WHERE owner_id = :oid ORDER BY id DESC');
$stmt->execute([':oid' => $ownerId]);
$courts = $stmt->fetchAll();

$panelRole  = 'owner';
$activeMenu = 'courts';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý sân &amp; giá | <?= e(SITE_NAME) ?></title>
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
                <div class="section-eyebrow">Cổng Chủ sân</div>
                <h1 class="section-title">Quản lý sân &amp; Đơn giá Sáng/Chiều/Tối</h1>
            </div>
            <?php if ($editCourt): ?>
                <a href="<?= url('owner/courts.php') ?>" class="btn btn-outline">+ Thêm sân mới</a>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-bottom:28px;">
            <h2 style="font-size:18px;margin-bottom:18px;">
                <?= $editCourt ? 'Chỉnh sửa sân: ' . e($editCourt['name']) : 'Thêm sân mới' ?>
            </h2>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save_court">
                <input type="hidden" name="court_id" value="<?= (int) ($editCourt['id'] ?? 0) ?>">

                <div class="grid-12" style="gap:16px;">
                    <div class="col-6">
                        <label class="form-label">Tên sân</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($editCourt['name'] ?? '') ?>" placeholder="Ví dụ: Sân Cầu Lông VIP 03">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Bộ môn</label>
                        <select name="sport_type" class="form-control">
                            <?php foreach (all_sports() as $k => $lbl): ?>
                                <option value="<?= e($k) ?>" <?= ($editCourt['sport_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4" style="grid-column:span 2;">
                        <label class="form-label">Trạng thái</label>
                        <select name="status" class="form-control">
                            <option value="active" <?= ($editCourt['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                            <option value="maintenance" <?= ($editCourt['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Bảo trì</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Địa chỉ cụm sân</label>
                        <input type="text" name="location" class="form-control" required value="<?= e($editCourt['location'] ?? '') ?>" placeholder="128 Nguyễn Thị Thập, Quận 7, TP.HCM">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Chất liệu mặt sân</label>
                        <input type="text" name="surface" class="form-control" required value="<?= e($editCourt['surface'] ?? '') ?>" placeholder="Thảm PVC Yonex / Mặt phủ Acrylic">
                    </div>

                    <div class="col-4">
                        <label class="form-label">Giá ca Sáng (06:00–11:00)</label>
                        <input type="number" name="price_morning" class="form-control" required min="0" step="5000" value="<?= (int) ($editCourt['price_morning'] ?? 80000) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Giá ca Chiều (11:00–17:00)</label>
                        <input type="number" name="price_afternoon" class="form-control" required min="0" step="5000" value="<?= (int) ($editCourt['price_afternoon'] ?? 100000) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Giá ca Tối (17:00–22:00)</label>
                        <input type="number" name="price_evening" class="form-control" required min="0" step="5000" value="<?= (int) ($editCourt['price_evening'] ?? 140000) ?>">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Ảnh sân (URL hoặc Upload file)</label>
                        <input type="text" name="image_url" class="form-control" value="<?= e($editCourt['image_url'] ?? 'assets/images/courts/court_1.jpg') ?>" style="margin-bottom:6px;">
                        <input type="file" name="image_file" class="form-control" accept="image/*" style="padding:7px 10px;">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Link Video hoạt động (YouTube / MP4)</label>
                        <input type="text" name="video_url" class="form-control" value="<?= e($editCourt['video_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
                    </div>

                    <div class="col-12" style="padding-top:12px;border-top:1px solid var(--border);">
                        <strong style="font-size:15px;">Thông tin nhận tiền &amp; Mã QR riêng của sân</strong>
                    </div>
                    <div class="col-4">
                        <label class="form-label">Ngân hàng</label>
                        <input type="text" name="bank_name" class="form-control" value="<?= e($editCourt['bank_name'] ?? 'Vietcombank') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Số tài khoản</label>
                        <input type="text" name="bank_account_no" class="form-control" value="<?= e($editCourt['bank_account_no'] ?? '1029384756') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Chủ tài khoản ngân hàng</label>
                        <input type="text" name="bank_account_name" class="form-control" value="<?= e($editCourt['bank_account_name'] ?? 'SPORTBOOK COURT') ?>">
                    </div>

                    <div class="col-4">
                        <label class="form-label">Số ví MoMo</label>
                        <input type="text" name="momo_phone" class="form-control" value="<?= e($editCourt['momo_phone'] ?? '0902000111') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Tên tài khoản MoMo</label>
                        <input type="text" name="momo_account_name" class="form-control" value="<?= e($editCourt['momo_account_name'] ?? 'SPORTBOOK MOMO') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Upload QR Ngân hàng &amp; QR MoMo</label>
                        <input type="hidden" name="qr_bank_image" value="<?= e($editCourt['qr_bank_image'] ?? '') ?>">
                        <input type="hidden" name="qr_momo_image" value="<?= e($editCourt['qr_momo_image'] ?? '') ?>">
                        <div style="display:flex;gap:8px;">
                            <input type="file" name="qr_bank_file" class="form-control" accept="image/*" title="QR Ngân hàng" style="padding:6px 8px;">
                            <input type="file" name="qr_momo_file" class="form-control" accept="image/*" title="QR MoMo" style="padding:6px 8px;">
                        </div>
                        <?php if (!empty($editCourt['qr_bank_image']) || !empty($editCourt['qr_momo_image'])): ?>
                            <div style="display:flex;gap:10px;margin-top:8px;">
                                <?php if (!empty($editCourt['qr_bank_image'])): ?>
                                    <img src="<?= media_url($editCourt['qr_bank_image']) ?>" alt="QR Bank" style="width:56px;height:56px;object-fit:cover;border:1px solid var(--border);border-radius:6px;">
                                <?php endif; ?>
                                <?php if (!empty($editCourt['qr_momo_image'])): ?>
                                    <img src="<?= media_url($editCourt['qr_momo_image']) ?>" alt="QR MoMo" style="width:56px;height:56px;object-fit:cover;border:1px solid var(--border);border-radius:6px;">
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Mô tả tiện ích sân</label>
                        <textarea name="description" rows="2" class="form-control" placeholder="Hệ thống đèn LED, mái che, dịch vụ thuê vợt..."><?= e($editCourt['description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-gold"><?= $editCourt ? 'Cập nhật sân' : 'Thêm sân ngay' ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tên sân</th>
                        <th>Bộ môn</th>
                        <th>Giá Sáng</th>
                        <th>Giá Chiều</th>
                        <th>Giá Tối</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courts as $c): ?>
                        <tr>
                            <td>
                                <strong><?= e($c['name']) ?></strong>
                                <div style="font-size:12px;color:var(--text-muted);"><?= e($c['surface']) ?></div>
                            </td>
                            <td><?= sport_badge($c['sport_type']) ?></td>
                            <td><?= vnd($c['price_morning']) ?></td>
                            <td><?= vnd($c['price_afternoon']) ?></td>
                            <td><strong style="color:var(--gold-600);"><?= vnd($c['price_evening']) ?></strong></td>
                            <td>
                                <?= $c['status'] === 'active' ? '<span class="badge badge-completed">Hoạt động</span>' : '<span class="badge badge-cancelled">Bảo trì</span>' ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:8px;">
                                    <a href="<?= url('owner/courts.php?edit=' . (int) $c['id']) ?>" class="btn btn-outline btn-sm">Sửa</a>
                                    <form method="post" onsubmit="return confirm('Xóa sân <?= e($c['name']) ?>?');">
                                        <input type="hidden" name="action" value="delete_court">
                                        <input type="hidden" name="court_id" value="<?= (int) $c['id'] ?>">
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
