<?php
require_once __DIR__ . '/config/database.php';

$tid  = (int) get('id');
$stmt = db()->prepare(
    'SELECT t.*, u.name AS organizer_name, u.phone AS organizer_phone, c.name AS court_name, c.location AS court_location
     FROM tournaments t
     JOIN users u ON u.id = t.organizer_id
     LEFT JOIN courts c ON c.id = t.court_id
     WHERE t.id = :id LIMIT 1'
);
$stmt->execute([':id' => $tid]);
$tournament = $stmt->fetch();

if (!$tournament) {
    flash('error', 'Không tìm thấy thông tin giải đấu.');
    redirect('tournaments.php');
}

$currentUser = current_user();
$isOrganizer = $currentUser && ((int) $currentUser['id'] === (int) $tournament['organizer_id'] || $currentUser['role'] === 'admin');

// Đăng ký đội vào giải
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'register_team') {
    $user   = require_login();
    $teamId = (int) post('team_id');

    $teamStmt = db()->prepare('SELECT * FROM teams WHERE id = :tid AND captain_id = :uid LIMIT 1');
    $teamStmt->execute([':tid' => $teamId, ':uid' => (int) $user['id']]);
    $team = $teamStmt->fetch();

    if (!$team) {
        flash('error', 'Vui lòng chọn đội bóng thuộc quyền quản lý của bạn.');
    } else {
        try {
            $ins = db()->prepare(
                "INSERT INTO tournament_registrations (tournament_id, team_id, user_id, status)
                 VALUES (:tour_id, :team_id, :uid, 'pending')"
            );
            $ins->execute([
                ':tour_id' => $tid,
                ':team_id' => $teamId,
                ':uid'     => (int) $user['id'],
            ]);
            flash('success', 'Đã gửi đăng ký đội "' . $team['name'] . '" vào giải đấu.');
        } catch (PDOException $e) {
            flash('error', 'Đội bóng này đã đăng ký tham gia giải đấu trước đó.');
        }
    }
    redirect('tournament-detail.php?id=' . $tid);
}

// Ban tổ chức duyệt / từ chối đội
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'review_reg' && $isOrganizer) {
    $regId  = (int) post('reg_id');
    $status = post('status');
    if (in_array($status, ['approved', 'rejected'], true)) {
        $upd = db()->prepare('UPDATE tournament_registrations SET status = :st WHERE id = :id AND tournament_id = :tid');
        $upd->execute([':st' => $status, ':id' => $regId, ':tid' => $tid]);
        flash('success', 'Đã cập nhật trạng thái đăng ký đội.');
    }
    redirect('tournament-detail.php?id=' . $tid);
}

$regStmt = db()->prepare(
    'SELECT tr.*, tm.name AS team_name, tm.captain_name, tm.phone, tm.members_count
     FROM tournament_registrations tr
     JOIN teams tm ON tm.id = tr.team_id
     WHERE tr.tournament_id = :tid
     ORDER BY tr.created_at DESC'
);
$regStmt->execute([':tid' => $tid]);
$registrations = $regStmt->fetchAll();

$myTeams = [];
if ($currentUser) {
    $mtStmt = db()->prepare('SELECT * FROM teams WHERE captain_id = :uid ORDER BY id DESC');
    $mtStmt->execute([':uid' => (int) $currentUser['id']]);
    $myTeams = $mtStmt->fetchAll();
}

$pageTitle  = $tournament['name'];
$activePage = 'tournaments';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div style="margin-bottom:20px;">
            <a href="<?= url('tournaments.php') ?>" style="font-size:14px;color:var(--text-muted);">&larr; Quay lại danh sách giải đấu</a>
        </div>

        <div class="grid-12" style="align-items:start;">
            <div class="col-8">
                <div class="card" style="padding:0;overflow:hidden;margin-bottom:24px;">
                    <div style="aspect-ratio:16/8;background:var(--navy-950);">
                        <img src="<?= media_url($tournament['banner_url'], 'assets/images/courts/tournament-cup.jpg') ?>"
                             alt="<?= e($tournament['name']) ?>" style="width:100%;height:100%;object-fit:cover;">
                    </div>
                    <div style="padding:28px;">
                        <div style="display:flex;gap:10px;align-items:center;margin-bottom:12px;">
                            <?= sport_badge($tournament['sport_type']) ?>
                            <?= tournament_status_badge($tournament['status']) ?>
                        </div>
                        <h1 style="font-size:28px;margin-bottom:12px;"><?= e($tournament['name']) ?></h1>
                        <p style="color:var(--text-muted);margin:0;"><?= e($tournament['description']) ?></p>
                        <?php if (!empty($tournament['video_url'])): ?>
                            <div style="margin-top:18px;">
                                <?= render_activity_video($tournament['video_url']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <h2 style="font-size:20px;margin-bottom:16px;">Danh sách đội đăng ký (<?= count($registrations) ?> / <?= (int) $tournament['max_teams'] ?>)</h2>
                    <?php if (empty($registrations)): ?>
                        <p style="margin:0;color:var(--text-muted);">Chưa có đội nào đăng ký tham dự giải đấu này.</p>
                    <?php else: ?>
                        <div class="table-wrap" style="box-shadow:none;">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Tên đội</th>
                                        <th>Đội trưởng</th>
                                        <th>Thành viên</th>
                                        <th>Trạng thái</th>
                                        <?php if ($isOrganizer): ?><th>Duyệt đội</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($registrations as $r): ?>
                                        <tr>
                                            <td><strong><?= e($r['team_name']) ?></strong></td>
                                            <td>
                                                <?= e($r['captain_name']) ?>
                                                <div style="font-size:12px;color:var(--text-muted);"><?= e($r['phone']) ?></div>
                                            </td>
                                            <td><?= (int) $r['members_count'] ?> người</td>
                                            <td>
                                                <?php if ($r['status'] === 'approved'): ?>
                                                    <span class="badge badge-completed">Đã duyệt</span>
                                                <?php elseif ($r['status'] === 'rejected'): ?>
                                                    <span class="badge badge-cancelled">Từ chối</span>
                                                <?php else: ?>
                                                    <span class="badge badge-pending">Chờ duyệt</span>
                                                <?php endif; ?>
                                            </td>
                                            <?php if ($isOrganizer): ?>
                                                <td>
                                                    <div style="display:flex;gap:6px;">
                                                        <form method="post">
                                                            <input type="hidden" name="action" value="review_reg">
                                                            <input type="hidden" name="reg_id" value="<?= (int) $r['id'] ?>">
                                                            <input type="hidden" name="status" value="approved">
                                                            <button type="submit" class="btn btn-gold btn-sm">Duyệt</button>
                                                        </form>
                                                        <form method="post">
                                                            <input type="hidden" name="action" value="review_reg">
                                                            <input type="hidden" name="reg_id" value="<?= (int) $r['id'] ?>">
                                                            <input type="hidden" name="status" value="rejected">
                                                            <button type="submit" class="btn btn-danger-outline btn-sm">Từ chối</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-4">
                <div class="card" style="margin-bottom:24px;">
                    <h3 style="font-size:18px;margin-bottom:14px;">Thông tin giải đấu</h3>
                    <div style="display:flex;flex-direction:column;gap:10px;font-size:14px;">
                        <div><strong>Ban tổ chức:</strong> <?= e($tournament['organizer_name']) ?></div>
                        <div><strong>Thể thức:</strong> <?= e($tournament['format']) ?></div>
                        <div><strong>Thời gian:</strong> <?= e(date('d/m/Y', strtotime($tournament['start_date']))) ?> – <?= e(date('d/m/Y', strtotime($tournament['end_date']))) ?></div>
                        <div><strong>Địa điểm:</strong> <?= e($tournament['court_name'] ?: 'Đang cập nhật') ?></div>
                        <?php if (!empty($tournament['court_location'])): ?>
                            <div><strong>Địa chỉ:</strong> <?= e($tournament['court_location']) ?></div>
                        <?php endif; ?>
                        <div><strong>Lệ phí:</strong> <strong><?= vnd($tournament['entry_fee']) ?></strong></div>
                        <div><strong>Giải thưởng:</strong> <strong style="color:var(--gold-600);"><?= e($tournament['prize_pool']) ?></strong></div>
                    </div>
                </div>

                <div class="card">
                    <h3 style="font-size:18px;margin-bottom:12px;">Đăng ký đội tham gia</h3>
                    <?php if (!$currentUser): ?>
                        <p style="font-size:14px;color:var(--text-muted);margin:0 0 14px;">Đăng nhập để chọn đội bóng của bạn đăng ký thi đấu.</p>
                        <a href="<?= url('login.php') ?>" class="btn btn-gold" style="width:100%;">Đăng nhập ngay</a>
                    <?php elseif (empty($myTeams)): ?>
                        <p style="font-size:14px;color:var(--text-muted);margin:0 0 14px;">Bạn chưa có đội bóng nào. Hãy tạo đội bóng trước khi đăng ký giải.</p>
                        <a href="<?= url('teams.php') ?>" class="btn btn-navy" style="width:100%;">Tạo đội bóng ngay</a>
                    <?php else: ?>
                        <form method="post">
                            <input type="hidden" name="action" value="register_team">
                            <div class="form-group">
                                <label class="form-label" for="teamSelect">Chọn đội của bạn</label>
                                <select id="teamSelect" name="team_id" class="form-control" required>
                                    <?php foreach ($myTeams as $mt): ?>
                                        <option value="<?= (int) $mt['id'] ?>"><?= e($mt['name']) ?> (<?= e(sport_label($mt['sport_type'])) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-gold" style="width:100%;">Gửi đăng ký tham gia</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
