<?php
require_once __DIR__ . '/config/database.php';

$currentUser = current_user();
$allSports   = all_sports();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user   = require_login();
    $action = post('action');

    if ($action === 'save_team') {
        $teamId       = (int) post('team_id');
        $name         = post('name');
        $sportType    = array_key_exists(post('sport_type'), $allSports) ? post('sport_type') : 'cau_long';
        $captainName  = post('captain_name');
        $phone        = post('phone');
        $membersCount = max(2, (int) post('members_count', '6'));
        $description  = post('description');

        if ($name === '' || $captainName === '' || $phone === '') {
            flash('error', 'Vui lòng điền đầy đủ tên đội, đội trưởng và số điện thoại.');
        } elseif ($teamId > 0) {
            $stmt = db()->prepare(
                'UPDATE teams
                 SET name = :name, sport_type = :sport, captain_name = :cap, phone = :phone, members_count = :mc, description = :desc
                 WHERE id = :id AND captain_id = :uid'
            );
            $stmt->execute([
                ':name'  => $name,
                ':sport' => $sportType,
                ':cap'   => $captainName,
                ':phone' => $phone,
                ':mc'    => $membersCount,
                ':desc'  => $description,
                ':id'    => $teamId,
                ':uid'   => (int) $user['id'],
            ]);
            flash('success', 'Đã cập nhật thông tin đội bóng.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO teams (captain_id, name, sport_type, captain_name, phone, members_count, description)
                 VALUES (:uid, :name, :sport, :cap, :phone, :mc, :desc)'
            );
            $stmt->execute([
                ':uid'   => (int) $user['id'],
                ':name'  => $name,
                ':sport' => $sportType,
                ':cap'   => $captainName,
                ':phone' => $phone,
                ':mc'    => $membersCount,
                ':desc'  => $description,
            ]);
            flash('success', 'Đã tạo đội bóng / câu lạc bộ mới thành công.');
        }
        redirect('teams.php');
    }

    if ($action === 'delete_team') {
        $teamId = (int) post('team_id');
        $stmt   = db()->prepare('DELETE FROM teams WHERE id = :id AND captain_id = :uid');
        $stmt->execute([':id' => $teamId, ':uid' => (int) $user['id']]);
        flash('success', 'Đã xóa đội bóng.');
        redirect('teams.php');
    }
}

$editTeam = null;
if ($currentUser && ($editId = (int) get('edit'))) {
    $stmt = db()->prepare('SELECT * FROM teams WHERE id = :id AND captain_id = :uid LIMIT 1');
    $stmt->execute([':id' => $editId, ':uid' => (int) $currentUser['id']]);
    $editTeam = $stmt->fetch() ?: null;
}

$teams = db()->query(
    'SELECT tm.*, u.name AS owner_account
     FROM teams tm
     JOIN users u ON u.id = tm.captain_id
     ORDER BY tm.id DESC'
)->fetchAll();

$pageTitle  = 'Đội bóng & Câu lạc bộ';
$activePage = 'teams';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Cộng đồng thể thao</div>
                <h1 class="section-title">Quản lý Đội bóng &amp; Câu lạc bộ</h1>
                <p class="section-desc">Khởi tạo hồ sơ đội của bạn để giao lưu, đặt sân định kỳ và đăng ký các giải đấu trên SportBook.</p>
            </div>
        </div>

        <div class="card" style="margin-bottom:32px;">
            <h2 style="font-size:19px;margin-bottom:16px;">
                <?= $editTeam ? 'Chỉnh sửa đội: ' . e($editTeam['name']) : 'Tạo đội bóng / Câu lạc bộ mới' ?>
            </h2>
            <?php if (!$currentUser): ?>
                <p style="margin:0;color:var(--text-muted);">
                    Vui lòng <a href="<?= url('login.php') ?>" style="color:var(--gold-600);font-weight:600;">đăng nhập</a> để tạo và quản lý đội bóng của bạn.
                </p>
            <?php else: ?>
                <form method="post">
                    <input type="hidden" name="action" value="save_team">
                    <input type="hidden" name="team_id" value="<?= (int) ($editTeam['id'] ?? 0) ?>">
                    <div class="grid-12" style="gap:16px;">
                        <div class="col-4">
                            <label class="form-label">Tên đội / CLB</label>
                            <input type="text" name="name" class="form-control" required value="<?= e($editTeam['name'] ?? '') ?>" placeholder="Ví dụ: FC Nam Sài Gòn">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Bộ môn chính</label>
                            <select name="sport_type" class="form-control">
                                <?php foreach ($allSports as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>" <?= ($editTeam['sport_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label">Số thành viên</label>
                            <input type="number" name="members_count" class="form-control" required min="2" value="<?= (int) ($editTeam['members_count'] ?? 10) ?>">
                        </div>

                        <div class="col-4">
                            <label class="form-label">Tên đội trưởng / Đại diện</label>
                            <input type="text" name="captain_name" class="form-control" required value="<?= e($editTeam['captain_name'] ?? $currentUser['name']) ?>">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Số điện thoại liên hệ</label>
                            <input type="text" name="phone" class="form-control" required value="<?= e($editTeam['phone'] ?? ($currentUser['phone'] ?? '')) ?>">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Giới thiệu ngắn</label>
                            <input type="text" name="description" class="form-control" value="<?= e($editTeam['description'] ?? '') ?>" placeholder="Lịch sinh hoạt, trình độ...">
                        </div>

                        <div class="col-12" style="display:flex;gap:10px;">
                            <button type="submit" class="btn btn-gold"><?= $editTeam ? 'Cập nhật đội' : 'Tạo đội ngay' ?></button>
                            <?php if ($editTeam): ?>
                                <a href="<?= url('teams.php') ?>" class="btn btn-outline">Hủy sửa</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <div class="grid-12">
            <?php foreach ($teams as $tm): ?>
                <?php $isOwner = $currentUser && ((int) $currentUser['id'] === (int) $tm['captain_id']); ?>
                <div class="col-4">
                    <div class="card" style="height:100%;display:flex;flex-direction:column;justify-content:space-between;gap:16px;">
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                <?= sport_badge($tm['sport_type']) ?>
                                <span style="font-size:12.5px;color:var(--text-muted);"><?= (int) $tm['members_count'] ?> thành viên</span>
                            </div>
                            <h3 style="font-size:18px;margin-bottom:8px;"><?= e($tm['name']) ?></h3>
                            <p style="font-size:13.5px;color:var(--text-muted);margin:0 0 12px;"><?= e($tm['description'] ?: 'Câu lạc bộ hoạt động tích cực trên SportBook.') ?></p>
                            <div style="font-size:13px;">
                                <strong>Đội trưởng:</strong> <?= e($tm['captain_name']) ?> · <?= e($tm['phone']) ?>
                            </div>
                        </div>

                        <?php if ($isOwner): ?>
                            <div style="display:flex;gap:8px;padding-top:12px;border-top:1px solid var(--border);">
                                <a href="<?= url('teams.php?edit=' . (int) $tm['id']) ?>" class="btn btn-outline btn-sm">Sửa</a>
                                <form method="post" onsubmit="return confirm('Xóa đội <?= e($tm['name']) ?>?');">
                                    <input type="hidden" name="action" value="delete_team">
                                    <input type="hidden" name="team_id" value="<?= (int) $tm['id'] ?>">
                                    <button type="submit" class="btn btn-danger-outline btn-sm">Xóa</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
