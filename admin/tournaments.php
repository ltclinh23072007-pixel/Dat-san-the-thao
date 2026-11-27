<?php
require_once dirname(__DIR__) . '/config/database.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'save_tournament') {
        $tid       = (int) post('tournament_id');
        $name      = post('name');
        $sportType = array_key_exists(post('sport_type'), all_sports()) ? post('sport_type') : 'cau_long';
        $courtId   = (int) post('court_id');
        $format    = post('format', 'Chia bảng & Loại trực tiếp');
        $startDate = post('start_date');
        $endDate   = post('end_date');
        $maxTeams  = max(4, (int) post('max_teams', '16'));
        $entryFee  = max(0, (int) post('entry_fee', '0'));
        $prizePool = post('prize_pool');
        $status    = in_array(post('status'), ['open', 'ongoing', 'completed'], true) ? post('status') : 'open';
        $desc      = post('description');

        if ($name === '' || $startDate === '' || $endDate === '') {
            flash('error', 'Vui lòng nhập đầy đủ tên giải và ngày thi đấu.');
        } elseif ($tid > 0) {
            $stmt = db()->prepare(
                'UPDATE tournaments
                 SET court_id = :cid, name = :name, sport_type = :sport, format = :format,
                     start_date = :sd, end_date = :ed, max_teams = :max_t, entry_fee = :fee,
                     prize_pool = :prize, status = :status, description = :desc
                 WHERE id = :id'
            );
            $stmt->execute([
                ':cid'    => $courtId > 0 ? $courtId : null,
                ':name'   => $name,
                ':sport'  => $sportType,
                ':format' => $format,
                ':sd'     => $startDate,
                ':ed'     => $endDate,
                ':max_t'  => $maxTeams,
                ':fee'    => $entryFee,
                ':prize'  => $prizePool,
                ':status' => $status,
                ':desc'   => $desc,
                ':id'     => $tid,
            ]);
            flash('success', 'Đã cập nhật thông tin giải đấu.');
        } else {
            $banner = $sportType === 'bong_da' ? 'assets/images/courts/football-arena.jpg' : 'assets/images/courts/tournament-cup.jpg';
            $stmt = db()->prepare(
                'INSERT INTO tournaments
                 (organizer_id, court_id, name, sport_type, format, start_date, end_date, max_teams, entry_fee, prize_pool, banner_url, description, status)
                 VALUES (:oid, :cid, :name, :sport, :format, :sd, :ed, :max_t, :fee, :prize, :banner, :desc, :status)'
            );
            $stmt->execute([
                ':oid'    => (int) $admin['id'],
                ':cid'    => $courtId > 0 ? $courtId : null,
                ':name'   => $name,
                ':sport'  => $sportType,
                ':format' => $format,
                ':sd'     => $startDate,
                ':ed'     => $endDate,
                ':max_t'  => $maxTeams,
                ':fee'    => $entryFee,
                ':prize'  => $prizePool,
                ':banner' => $banner,
                ':desc'   => $desc,
                ':status' => $status,
            ]);
            flash('success', 'Đã tạo giải đấu mới thành công.');
        }
        redirect('admin/tournaments.php');
    }

    if ($action === 'delete_tournament') {
        $tid  = (int) post('tournament_id');
        $stmt = db()->prepare('DELETE FROM tournaments WHERE id = :id');
        $stmt->execute([':id' => $tid]);
        flash('success', 'Đã xóa giải đấu.');
        redirect('admin/tournaments.php');
    }
}

$editTour = null;
if ($editId = (int) get('edit')) {
    $stmt = db()->prepare('SELECT * FROM tournaments WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $editId]);
    $editTour = $stmt->fetch() ?: null;
}

$courts      = all_active_courts();
$tournaments = db()->query(
    'SELECT t.*, u.name AS organizer_name, c.name AS court_name
     FROM tournaments t
     JOIN users u ON u.id = t.organizer_id
     LEFT JOIN courts c ON c.id = t.court_id
     ORDER BY t.id DESC'
)->fetchAll();

$panelRole  = 'admin';
$activeMenu = 'tournaments';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Giải đấu | <?= e(SITE_NAME) ?></title>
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
                <h1 class="section-title">Quản lý Giải đấu</h1>
            </div>
            <?php if ($editTour): ?>
                <a href="<?= url('admin/tournaments.php') ?>" class="btn btn-outline">+ Tạo giải đấu</a>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-bottom:28px;">
            <h2 style="font-size:18px;margin-bottom:18px;">
                <?= $editTour ? 'Cập nhật giải đấu: ' . e($editTour['name']) : 'Thêm giải đấu mới' ?>
            </h2>
            <form method="post">
                <input type="hidden" name="action" value="save_tournament">
                <input type="hidden" name="tournament_id" value="<?= (int) ($editTour['id'] ?? 0) ?>">

                <div class="grid-12" style="gap:16px;">
                    <div class="col-6">
                        <label class="form-label">Tên giải đấu</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($editTour['name'] ?? '') ?>">
                    </div>
                    <div class="col-3" style="grid-column:span 3;">
                        <label class="form-label">Bộ môn</label>
                        <select name="sport_type" class="form-control">
                            <?php foreach (all_sports() as $k => $lbl): ?>
                                <option value="<?= e($k) ?>" <?= ($editTour['sport_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-3" style="grid-column:span 3;">
                        <label class="form-label">Trạng thái</label>
                        <select name="status" class="form-control">
                            <option value="open" <?= ($editTour['status'] ?? 'open') === 'open' ? 'selected' : '' ?>>Đang mở đăng ký</option>
                            <option value="ongoing" <?= ($editTour['status'] ?? '') === 'ongoing' ? 'selected' : '' ?>>Đang diễn ra</option>
                            <option value="completed" <?= ($editTour['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Đã kết thúc</option>
                        </select>
                    </div>

                    <div class="col-4">
                        <label class="form-label">Cụm sân tổ chức</label>
                        <select name="court_id" class="form-control">
                            <option value="0">-- Chưa chọn --</option>
                            <?php foreach ($courts as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= ((int) ($editTour['court_id'] ?? 0)) === (int) $c['id'] ? 'selected' : '' ?>>
                                    <?= e($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label">Ngày bắt đầu</label>
                        <input type="date" name="start_date" class="form-control" required value="<?= e($editTour['start_date'] ?? date('Y-m-d', strtotime('+7 day'))) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Ngày kết thúc</label>
                        <input type="date" name="end_date" class="form-control" required value="<?= e($editTour['end_date'] ?? date('Y-m-d', strtotime('+9 day'))) ?>">
                    </div>

                    <div class="col-4">
                        <label class="form-label">Thể thức</label>
                        <input type="text" name="format" class="form-control" value="<?= e($editTour['format'] ?? 'Chia bảng & Loại trực tiếp') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Số đội tối đa &amp; Lệ phí</label>
                        <div style="display:flex;gap:8px;">
                            <input type="number" name="max_teams" class="form-control" value="<?= (int) ($editTour['max_teams'] ?? 16) ?>">
                            <input type="number" name="entry_fee" class="form-control" value="<?= (int) ($editTour['entry_fee'] ?? 500000) ?>">
                        </div>
                    </div>
                    <div class="col-4">
                        <label class="form-label">Giải thưởng</label>
                        <input type="text" name="prize_pool" class="form-control" value="<?= e($editTour['prize_pool'] ?? '10.000.000 đ + Cúp') ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Mô tả giải đấu</label>
                        <textarea name="description" rows="2" class="form-control"><?= e($editTour['description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-gold"><?= $editTour ? 'Cập nhật giải' : 'Tạo giải đấu' ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tên giải đấu</th>
                        <th>Bộ môn</th>
                        <th>Thời gian</th>
                        <th>Lệ phí &amp; Giải thưởng</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tournaments as $t): ?>
                        <tr>
                            <td>
                                <strong><?= e($t['name']) ?></strong>
                                <div style="font-size:12px;color:var(--text-muted);"><?= e($t['court_name'] ?: 'Chưa gán sân') ?> · BTC: <?= e($t['organizer_name']) ?></div>
                            </td>
                            <td><?= sport_badge($t['sport_type']) ?></td>
                            <td><?= e(date('d/m/Y', strtotime($t['start_date']))) ?> – <?= e(date('d/m/Y', strtotime($t['end_date']))) ?></td>
                            <td>
                                <?= vnd($t['entry_fee']) ?>
                                <div style="font-size:12px;color:var(--gold-600);"><?= e($t['prize_pool']) ?></div>
                            </td>
                            <td><?= tournament_status_badge($t['status']) ?></td>
                            <td>
                                <div style="display:flex;gap:8px;">
                                    <a href="<?= url('admin/tournaments.php?edit=' . (int) $t['id']) ?>" class="btn btn-outline btn-sm">Sửa</a>
                                    <form method="post" onsubmit="return confirm('Xóa giải đấu <?= e($t['name']) ?>?');">
                                        <input type="hidden" name="action" value="delete_tournament">
                                        <input type="hidden" name="tournament_id" value="<?= (int) $t['id'] ?>">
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
