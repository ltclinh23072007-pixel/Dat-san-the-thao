<?php
require_once dirname(__DIR__) . '/config/database.php';

$admin     = require_role('admin');
$allSports = all_sports();
ensure_courts_ward_column();
ensure_payment_schema();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'save_court') {
        $courtId        = (int) post('court_id');
        $ownerId        = (int) post('owner_id');
        $name           = post('name');
        $sportType      = array_key_exists(post('sport_type'), $allSports) ? post('sport_type') : 'cau_long';
        $venueCategory  = in_array(post('venue_category'), ['casual', 'tournament'], true) ? post('venue_category') : 'casual';
        $capacity       = post('capacity', '4 sân tiêu chuẩn');
        $amenities      = post('amenities');
        $location       = post('location');
        $province       = post('province', 'TP. Hồ Chí Minh');
        $ward           = post('ward', 'Phường Tân Mỹ');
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
        $latitude       = (float) post('latitude', '10.776889');
        $longitude      = (float) post('longitude', '106.700806');
        $priceMorning   = max(0, (int) post('price_morning'));
        $priceAfternoon = max(0, (int) post('price_afternoon'));
        $priceEvening   = max(0, (int) post('price_evening'));
        $status         = in_array(post('status'), ['active', 'maintenance'], true) ? post('status') : 'active';

        if ($name === '' || $location === '' || $surface === '' || $ownerId <= 0) {
            flash('error', 'Vui lòng điền đầy đủ thông tin sân và chọn chủ sân.');
        } elseif ($courtId > 0) {
            $stmt = db()->prepare(
                'UPDATE courts
                 SET owner_id = :oid, name = :name, sport_type = :sport_type, venue_category = :vcat,
                     province = :prov, district = :dist, ward = :ward, capacity = :cap, amenities = :amen,
                     location = :location, surface = :surface, description = :description,
                     image_url = :img, video_url = :vid,
                     bank_name = :bname, bank_account_no = :bno, bank_account_name = :bacc,
                     momo_phone = :mphone, momo_account_name = :macc,
                     qr_bank_image = :qrb, qr_momo_image = :qrm,
                     latitude = :lat, longitude = :lng,
                     price_morning = :pm, price_afternoon = :pa, price_evening = :pe, status = :status
                 WHERE id = :id'
            );
            $stmt->execute([
                ':oid'         => $ownerId,
                ':name'        => $name,
                ':sport_type'  => $sportType,
                ':vcat'        => $venueCategory,
                ':prov'        => $province,
                ':dist'        => $ward,
                ':ward'        => $ward,
                ':cap'         => $capacity,
                ':amen'        => $amenities,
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
                ':lat'         => $latitude,
                ':lng'         => $longitude,
                ':pm'          => $priceMorning,
                ':pa'          => $priceAfternoon,
                ':pe'          => $priceEvening,
                ':status'      => $status,
                ':id'          => $courtId,
            ]);
            flash('success', 'Đã cập nhật thông tin sân & mã QR.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO courts
                 (owner_id, name, sport_type, venue_category, province, district, ward, capacity, amenities, location, surface, description, image_url, gallery_images, video_url, bank_name, bank_account_no, bank_account_name, momo_phone, momo_account_name, qr_bank_image, qr_momo_image, latitude, longitude, panorama_url, price_morning, price_afternoon, price_evening, status)
                 VALUES (:oid, :name, :sport_type, :vcat, :prov, :dist, :ward, :cap, :amen, :location, :surface, :description, :img, :gal, :vid, :bname, :bno, :bacc, :mphone, :macc, :qrb, :qrm, :lat, :lng, :pano, :pm, :pa, :pe, :status)'
            );
            $stmt->execute([
                ':oid'         => $ownerId,
                ':name'        => $name,
                ':sport_type'  => $sportType,
                ':vcat'        => $venueCategory,
                ':prov'        => $province,
                ':dist'        => $ward,
                ':ward'        => $ward,
                ':cap'         => $capacity,
                ':amen'        => $amenities,
                ':location'    => $location,
                ':surface'     => $surface,
                ':description' => $description,
                ':img'         => $imageUrl,
                ':gal'         => $imageUrl . ',assets/images/courts/hero-arena.jpg',
                ':vid'         => $videoUrl,
                ':bname'       => $bankName,
                ':bno'         => $bankAccNo,
                ':bacc'        => $bankAccName,
                ':mphone'      => $momoPhone,
                ':macc'        => $momoAccName,
                ':qrb'         => $qrBankImg,
                ':qrm'         => $qrMomoImg,
                ':lat'         => $latitude,
                ':lng'         => $longitude,
                ':pano'        => $imageUrl,
                ':pm'          => $priceMorning,
                ':pa'          => $priceAfternoon,
                ':pe'          => $priceEvening,
                ':status'      => $status,
            ]);
            flash('success', 'Đã thêm địa điểm mới vào hệ thống.');
        }
        redirect('admin/courts.php');
    }

    if ($action === 'bulk_import') {
        $rawText = post('bulk_data');
        if (!empty($_FILES['bulk_file']['tmp_name']) && ($_FILES['bulk_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $rawText = (string) file_get_contents($_FILES['bulk_file']['tmp_name']);
        }
        $rows = [];
        $trimmed = trim($rawText);
        if ($trimmed !== '' && ($trimmed[0] === '[' || $trimmed[0] === '{')) {
            $decoded = json_decode($trimmed, true);
            if (isset($decoded['venues']) && is_array($decoded['venues'])) {
                $rows = $decoded['venues'];
            } elseif (is_array($decoded)) {
                $rows = $decoded;
            }
        } elseif ($trimmed !== '') {
            $lines  = preg_split('/\r\n|\r|\n/', $trimmed);
            $header = str_getcsv(array_shift($lines));
            foreach ($lines as $line) {
                if (trim($line) === '') continue;
                $cols = str_getcsv($line);
                if (count($cols) === count($header)) {
                    $rows[] = array_combine($header, $cols);
                }
            }
        }

        if (empty($rows)) {
            flash('error', 'Không đọc được dữ liệu JSON hoặc CSV hợp lệ.');
            redirect('admin/courts.php');
        }

        $updateOnDup = post('dup_mode', 'skip') === 'update';
        $findStmt = db()->prepare('SELECT id FROM courts WHERE name = :name AND location = :loc LIMIT 1');
        $updStmt  = db()->prepare(
            'UPDATE courts
             SET sport_type = :sport, venue_category = :vcat, province = :prov, image_url = :img,
                 google_maps_url = :gmap, price_morning = :pm, price_afternoon = :pa, price_evening = :pe
             WHERE id = :id'
        );
        $insStmt = db()->prepare(
            'INSERT INTO courts
             (owner_id, name, sport_type, venue_category, province, district, ward, capacity, amenities, location, surface, description, image_url, gallery_images, google_maps_url, panorama_url, price_morning, price_afternoon, price_evening, status)
             VALUES (:oid, :name, :sport, :vcat, :prov, :dist, :ward, :cap, :amen, :loc, :surf, :desc, :img, :gal, :gmap, :pano, :pm, :pa, :pe, "active")'
        );
        $inserted = 0;
        $updated  = 0;
        $skipped  = 0;
        foreach ($rows as $r) {
            $rName = trim((string) ($r['name'] ?? ($r['venue_name'] ?? '')));
            if ($rName === '') continue;
            $rSport = trim((string) ($r['sport_type'] ?? ($r['sports'][0] ?? 'cau_long')));
            $sportMap = [
                'badminton' => 'cau_long', 'pickleball' => 'pickleball', 'tennis' => 'tennis',
                'football' => 'bong_da', 'mini_football' => 'bong_da', 'basketball' => 'bong_ro',
                'volleyball' => 'bong_chuyen', 'gym' => 'gym', 'swimming' => 'boi_loi',
            ];
            $rSport = $sportMap[$rSport] ?? (array_key_exists($rSport, $allSports) ? $rSport : 'cau_long');
            $rProv  = trim((string) ($r['province'] ?? ($r['province_current'] ?? 'TP. Hồ Chí Minh')));
            $rWard  = trim((string) ($r['ward'] ?? ($r['district'] ?? '')));
            $rLoc   = trim((string) ($r['location'] ?? ($r['address'] ?? $rProv)));
            $rImg   = trim((string) ($r['image_url'] ?? 'assets/images/courts/caulong.jpg'));
            $rGmap  = trim((string) ($r['google_maps_url'] ?? ''));
            $rCat   = in_array($r['venue_category'] ?? '', ['casual', 'tournament'], true) ? $r['venue_category'] : 'casual';
            $pm     = max(0, (int) ($r['price_morning'] ?? ($r['rental_price_min'] ?? 80000)));
            $pa     = max(0, (int) ($r['price_afternoon'] ?? 100000));
            $pe     = max(0, (int) ($r['price_evening'] ?? ($r['rental_price_max'] ?? 140000)));

            $findStmt->execute([':name' => $rName, ':loc' => $rLoc]);
            if ($existId = $findStmt->fetchColumn()) {
                if ($updateOnDup) {
                    $updStmt->execute([
                        ':sport' => $rSport, ':vcat' => $rCat, ':prov' => $rProv, ':img' => $rImg,
                        ':gmap' => $rGmap, ':pm' => $pm, ':pa' => $pa, ':pe' => $pe, ':id' => (int) $existId,
                    ]);
                    $updated++;
                } else {
                    $skipped++;
                }
                continue;
            }

            $insStmt->execute([
                ':oid'   => (int) $admin['id'],
                ':name'  => $rName,
                ':sport' => $rSport,
                ':vcat'  => $rCat,
                ':prov'  => $rProv,
                ':dist'  => $rWard,
                ':ward'  => $rWard,
                ':cap'   => 'Nhiều sân tiêu chuẩn',
                ':amen'  => 'Đèn LED chiếu sáng, Bãi giữ xe',
                ':loc'   => $rLoc,
                ':surf'  => 'Tiêu chuẩn thi đấu',
                ':desc'  => "Địa điểm {$rName} tại {$rLoc}.",
                ':img'   => $rImg,
                ':gal'   => $rImg,
                ':gmap'  => $rGmap,
                ':pano'  => $rImg,
                ':pm'    => $pm,
                ':pa'    => $pa,
                ':pe'    => $pe,
            ]);
            $inserted++;
        }
        flash('success', "Nhập dữ liệu xong: thêm mới {$inserted} sân, cập nhật {$updated} sân, bỏ qua {$skipped} sân trùng.");
        redirect('admin/courts.php');
    }

    if ($action === 'delete_court') {
        $courtId = (int) post('court_id');
        $stmt    = db()->prepare('DELETE FROM courts WHERE id = :id');
        $stmt->execute([':id' => $courtId]);
        flash('success', 'Đã xóa sân khỏi hệ thống.');
        redirect('admin/courts.php');
    }
}

$editCourt = null;
if ($editId = (int) get('edit')) {
    $editCourt = find_court($editId);
}

$owners = db()->query("SELECT id, name FROM users WHERE role IN ('owner', 'admin') ORDER BY id ASC")->fetchAll();
$courts = db()->query(
    'SELECT c.*, u.name AS owner_name FROM courts c JOIN users u ON u.id = c.owner_id ORDER BY c.id DESC'
)->fetchAll();

$panelRole  = 'admin';
$activeMenu = 'courts';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý toàn bộ sân | <?= e(SITE_NAME) ?></title>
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
                <h1 class="section-title">Quản lý Sân chơi &amp; Địa điểm tổ chức giải</h1>
            </div>
            <?php if ($editCourt): ?>
                <a href="<?= url('admin/courts.php') ?>" class="btn btn-outline">+ Thêm sân mới</a>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-bottom:28px;">
            <h2 style="font-size:18px;margin-bottom:18px;">
                <?= $editCourt ? 'Chỉnh sửa: ' . e($editCourt['name']) : 'Thêm sân / nhà thi đấu mới' ?>
            </h2>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save_court">
                <input type="hidden" name="court_id" value="<?= (int) ($editCourt['id'] ?? 0) ?>">

                <div class="grid-12" style="gap:16px;">
                    <div class="col-4">
                        <label class="form-label">Tên sân / Nhà thi đấu</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($editCourt['name'] ?? '') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Phân loại</label>
                        <select name="venue_category" class="form-control">
                            <option value="casual" <?= ($editCourt['venue_category'] ?? 'casual') === 'casual' ? 'selected' : '' ?>>Sân chơi thường ngày</option>
                            <option value="tournament" <?= ($editCourt['venue_category'] ?? '') === 'tournament' ? 'selected' : '' ?>>Địa điểm tổ chức giải</option>
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label">Bộ môn &amp; Trạng thái</label>
                        <div style="display:flex;gap:8px;">
                            <select name="sport_type" class="form-control">
                                <?php foreach ($allSports as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>" <?= ($editCourt['sport_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="status" class="form-control">
                                <option value="active" <?= ($editCourt['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                                <option value="maintenance" <?= ($editCourt['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Bảo trì</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-4">
                        <label class="form-label">Chủ sân quản lý</label>
                        <select name="owner_id" class="form-control" required>
                            <?php foreach ($owners as $ow): ?>
                                <option value="<?= (int) $ow['id'] ?>" <?= ((int) ($editCourt['owner_id'] ?? 0)) === (int) $ow['id'] ? 'selected' : '' ?>>
                                    <?= e($ow['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label">Địa chỉ</label>
                        <input type="text" name="location" class="form-control" required value="<?= e($editCourt['location'] ?? '') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Sức chứa / Số lượng sân</label>
                        <input type="text" name="capacity" class="form-control" value="<?= e($editCourt['capacity'] ?? '6 sân tiêu chuẩn') ?>">
                    </div>

                    <div class="col-4">
                        <label class="form-label">Mặt sân</label>
                        <input type="text" name="surface" class="form-control" required value="<?= e($editCourt['surface'] ?? '') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Ảnh đại diện (URL hoặc Upload file)</label>
                        <input type="text" name="image_url" class="form-control" value="<?= e($editCourt['image_url'] ?? 'assets/images/courts/court_1.jpg') ?>" style="margin-bottom:6px;">
                        <input type="file" name="image_file" class="form-control" accept="image/*" style="padding:7px 10px;">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Tiện ích</label>
                        <input type="text" name="amenities" class="form-control" value="<?= e($editCourt['amenities'] ?? '') ?>" placeholder="Mái che, đèn LED, bãi xe...">
                    </div>

                    <div class="col-4">
                        <label class="form-label">Giá Sáng / Nửa ngày</label>
                        <input type="number" name="price_morning" class="form-control" required min="0" step="5000" value="<?= (int) ($editCourt['price_morning'] ?? 80000) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Giá Chiều / Nguyên ngày</label>
                        <input type="number" name="price_afternoon" class="form-control" required min="0" step="5000" value="<?= (int) ($editCourt['price_afternoon'] ?? 100000) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Giá Tối / Trọn giải</label>
                        <input type="number" name="price_evening" class="form-control" required min="0" step="5000" value="<?= (int) ($editCourt['price_evening'] ?? 140000) ?>">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Tỉnh / Thành phố</label>
                        <select name="province" class="form-control" data-vn-province="admin_court" data-full-list="1" data-selected="<?= e($editCourt['province'] ?? 'TP. Hồ Chí Minh') ?>"></select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Link Video hoạt động (YouTube / MP4)</label>
                        <input type="text" name="video_url" class="form-control" value="<?= e($editCourt['video_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Vĩ độ (Latitude)</label>
                        <input type="text" name="latitude" class="form-control" value="<?= e($editCourt['latitude'] ?? '10.7768890') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Kinh độ (Longitude)</label>
                        <input type="text" name="longitude" class="form-control" value="<?= e($editCourt['longitude'] ?? '106.7008060') ?>">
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
                            <input type="file" name="qr_bank_file" class="form-control" accept="image/*" style="padding:6px 8px;">
                            <input type="file" name="qr_momo_file" class="form-control" accept="image/*" style="padding:6px 8px;">
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Mô tả</label>
                        <textarea name="description" rows="2" class="form-control"><?= e($editCourt['description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-gold"><?= $editCourt ? 'Cập nhật sân' : 'Thêm sân' ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card" style="margin-bottom:28px;">
            <h2 style="font-size:18px;margin-bottom:8px;">Nhập hàng loạt sân từ JSON / CSV (Google Maps)</h2>
            <p style="font-size:13.5px;color:var(--text-muted);margin:0 0 14px;">
                Tải file <code>.json</code> / <code>.csv</code> hoặc dán dữ liệu JSON (gồm các trường: <code>name, location, province, ward, sport_type, price_morning, price_afternoon, price_evening, google_maps_url, image_url</code>).
            </p>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="bulk_import">
                <div class="grid-12" style="gap:12px;">
                    <div class="col-6">
                        <label class="form-label">Chọn file JSON hoặc CSV</label>
                        <input type="file" name="bulk_file" class="form-control" accept=".json,.csv,text/csv,application/json" style="padding:7px 10px;">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Xử lý khi trùng tên &amp; địa chỉ</label>
                        <select name="dup_mode" class="form-control">
                            <option value="skip">Bỏ qua sân trùng lặp</option>
                            <option value="update">Cập nhật thông tin sân trùng</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Hoặc dán nội dung JSON / CSV tại đây</label>
                        <textarea name="bulk_data" rows="3" class="form-control" placeholder='[{"name":"Sân Cầu lông ABC","location":"12 Lê Lợi, TP.HCM","province":"TP. Hồ Chí Minh","ward":"Phường Bến Thành","sport_type":"cau_long","price_morning":80000,"price_afternoon":100000,"price_evening":130000}]'></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-navy">Nhập hàng loạt vào MySQL</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tên địa điểm</th>
                        <th>Loại &amp; Bộ môn</th>
                        <th>Đơn giá</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courts as $c): ?>
                        <tr>
                            <td>
                                <strong><?= e($c['name']) ?></strong>
                                <div style="font-size:12px;color:var(--text-muted);"><?= e($c['location']) ?></div>
                            </td>
                            <td>
                                <?= sport_badge($c['sport_type']) ?>
                                <div style="font-size:12px;color:var(--text-muted);margin-top:4px;"><?= e(venue_category_label($c['venue_category'])) ?></div>
                            </td>
                            <td><?= vnd($c['price_morning']) ?> / <?= vnd($c['price_afternoon']) ?> / <strong style="color:var(--gold-600);"><?= vnd($c['price_evening']) ?></strong></td>
                            <td>
                                <?= $c['status'] === 'active' ? '<span class="badge badge-completed">Hoạt động</span>' : '<span class="badge badge-cancelled">Bảo trì</span>' ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:8px;">
                                    <a href="<?= url('admin/courts.php?edit=' . (int) $c['id']) ?>" class="btn btn-outline btn-sm">Sửa</a>
                                    <form method="post" onsubmit="return confirm('Xóa <?= e($c['name']) ?>?');">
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
<script src="<?= asset('js/vn-locations.js') ?>?v=<?php echo time(); ?>"></script>
</body>
</html>
