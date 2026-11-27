<?php
require_once dirname(__DIR__) . '/config/database.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'save_team') {
        $tid          = (int) post('team_id');
        $name         = post('name');
        $sportType    = array_key_exists(post('sport_type'), all_sports()) ? post('sport_type') : 'cau_long';
        $captainName  = post('captain_name');
        $phone        = post('phone');
        $membersCount = max(2, (int) post('members_count', '6'));
        $desc         = post('description');

        if ($name === '' || $captainName === '' || $phone === '') {
            flash('error', 'Vui lòng nhập đầy đủ tên đội, đội trưởng và số điện thoại.');
        } elseif ($tid > 0) {
            $stmt = db()->prepare(
                'UPDATE teams SET name = :name, sport_type = :sport, captain_name = :cap, phone = :phone, members_count = :mc, description = :desc WHERE id = :id'
            );
            $stmt->execute([
                ':name'  => $name,
                ':sport' => $sportType,
                ':cap'   => $captainName,
                ':phone' => $phone,
                ':mc'    => $membersCount,
                ':desc'  => $desc,
                ':id'    => $tid,
            ]);
            flash('success', 'Đã cập nhật thông tin đội bóng.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO teams (captain_id, name, sport_type, captain_name, phone, members_count, description)
                 VALUES (:cid, :name, :sport, :cap, :phone, :mc, :desc)'
            );
            $stmt->execute([
                ':cid'   => (int) $admin['id'],
                ':name'  => $name,
                ':sport' => $sportType,
                ':cap'   => $captainName,
                ':phone' => $phone,
                ':mc'    => $membersCount,
                ':desc'  => $desc,
            ]);
            flash('success', 'Đã thêm đội bóng mới.');
        }
        redirect('admin/teams.php');
    }

    if ($action === 'delete_team') {
        $tid  = (int) post('team_id');
        $stmt = db()->prepare('DELETE FROM teams WHERE id = :id');
        $stmt->execute([':id' => $tid]);
        flash('success', 'Đã xóa đội bóng.');
        redirect('admin/teams.php');
    }
}

$editTeam = null;
if ($editId = (int) get('edit')) {
    $stmt = db()->prepare('SELECT * FROM teams WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $editId]);
    $editTeam = $stmt->fetch() ?: null;
}

$teams = db()->query(
    'SELECT tm.*, u.name AS account_name FROM teams tm JOIN users u ON u.id = tm.captain_id ORDER BY tm.id DESC'
)->fetchAll();

$panelRole  = 'admin';
$activeMenu = 'teams';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Đội bóng | <?= e(SITE_NAME) ?></title>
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
                <h1 class="section-title">Quản lý Đội bóng &amp; Câu lạc bộ</h1>
            </div>
            <?php if ($editTeam): ?>
                <a href="<?= url('admin/teams.php') ?>" class="btn btn-outline">+ Thêm đội</a>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-bottom:28px;">
            <h2 style="font-size:18px;margin-bottom:18px;">
                <?= $editTeam ? 'Sửa đội: ' . e($editTeam['name']) : 'Thêm đội bóng mới' ?>
            </h2>
            <form method="post">
                <input type="hidden" name="action" value="save_team">
                <input type="hidden" name="team_id" value="<?= (int) ($editTeam['id'] ?? 0) ?>">
                <div class="grid-12" style="gap:16px;">
                    <div class="col-4">
                        <label class="form-label">Tên đội</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($editTeam['name'] ?? '') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Bộ môn</label>
                        <select name="sport_type" class="form-control">
                            <?php foreach (all_sports() as $k => $lbl): ?>
                                <option value="<?= e($k) ?>" <?= ($editTeam['sport_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label">Số thành viên</label>
                        <input type="number" name="members_count" class="form-control" required min="2" value="<?= (int) ($editTeam['members_count'] ?? 10) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Đội trưởng</label>
                        <input type="text" name="captain_name" class="form-control" required value="<?= e($editTeam['captain_name'] ?? '') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control" required value="<?= e($editTeam['phone'] ?? '') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Mô tả</label>
                        <input type="text" name="description" class="form-control" value="<?= e($editTeam['description'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-gold"><?= $editTeam ? 'Cập nhật đội' : 'Thêm đội' ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tên đội</th>
                        <th>Bộ môn</th>
                        <th>Đội trưởng</th>
                        <th>Thành viên</th>
                        <th>Tài khoản tạo</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teams as $tm): ?>
                        <tr>
                            <td><strong><?= e($tm['name']) ?></strong></td>
                            <td><?= sport_badge($tm['sport_type']) ?></td>
                            <td><?= e($tm['captain_name']) ?> (<?= e($tm['phone']) ?>)</td>
                            <td><?= (int) $tm['members_count'] ?> người</td>
                            <td><?= e($tm['account_name']) ?></td>
                            <td>
                                <div style="display:flex;gap:8px;">
                                    <a href="<?= url('admin/teams.php?edit=' . (int) $tm['id']) ?>" class="btn btn-outline btn-sm">Sửa</a>
                                    <form method="post" onsubmit="return confirm('Xóa đội <?= e($tm['name']) ?>?');">
                                        <input type="hidden" name="action" value="delete_team">
                                        <input type="hidden" name="team_id" value="<?= (int) $tm['id'] ?>">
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
