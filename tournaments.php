<?php
require_once __DIR__ . '/config/database.php';

$allSports        = all_sports();
$preselectedCourt = (int) get('court_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'create_tournament') {
    $user       = require_login();
    $name       = post('name');
    $sportType  = array_key_exists(post('sport_type'), $allSports) ? post('sport_type') : 'cau_long';
    $courtId    = (int) post('court_id');
    $format     = post('format', 'Chia bảng & Loại trực tiếp');
    $startDate  = post('start_date');
    $endDate    = post('end_date');
    $maxTeams   = max(4, (int) post('max_teams', '16'));
    $entryFee   = max(0, (int) post('entry_fee', '0'));
    $prizePool  = post('prize_pool', 'Cúp vô địch & Huy chương');
    $desc       = post('description');

    if ($name === '' || $startDate === '' || $endDate === '') {
        flash('error', 'Vui lòng điền đầy đủ tên giải đấu và thời gian thi đấu.');
    } elseif ($endDate < $startDate) {
        flash('error', 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.');
    } else {
        $courtObj = $courtId > 0 ? find_court($courtId) : null;
        $banner   = $courtObj ? $courtObj['image_url'] : 'assets/images/courts/tournament-cup.jpg';

        $stmt = db()->prepare(
            "INSERT INTO tournaments
             (organizer_id, court_id, name, sport_type, format, start_date, end_date, max_teams, entry_fee, prize_pool, banner_url, description, status)
             VALUES
             (:oid, :cid, :name, :sport, :format, :sd, :ed, :max_t, :fee, :prize, :banner, :desc, 'open')"
        );
        $stmt->execute([
            ':oid'    => (int) $user['id'],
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
        ]);
        flash('success', 'Đã khởi tạo giải đấu "' . $name . '" thành công!');
        redirect('tournaments.php');
    }
}

$sportFilter = get('sport', 'all');
$sql = 'SELECT t.*, u.name AS organizer_name, c.name AS court_name,
               (SELECT COUNT(*) FROM tournament_registrations tr WHERE tr.tournament_id = t.id AND tr.status != "rejected") AS reg_count
        FROM tournaments t
        JOIN users u ON u.id = t.organizer_id
        LEFT JOIN courts c ON c.id = t.court_id';
$params = [];

if (array_key_exists($sportFilter, $allSports)) {
    $sql .= ' WHERE t.sport_type = :sport';
    $params[':sport'] = $sportFilter;
} else {
    $sportFilter = 'all';
}

$sql .= ' ORDER BY t.start_date ASC, t.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$tournaments = $stmt->fetchAll();

$tournamentVenues   = all_active_courts(null, 'tournament');
$casualVenues       = all_active_courts(null, 'casual');
$savedTournamentIds = user_saved_ids(current_user()['id'] ?? null, 'tournament');

$pageTitle  = 'Giải đấu Thể thao';
$activePage = 'tournaments';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Sân chơi chuyên nghiệp</div>
                <h1 class="section-title">Giải đấu Thể thao SportBook</h1>
                <p class="section-desc">Khám phá các giải đấu đang mở đăng ký hoặc khởi tạo giải đấu gắn liền với địa điểm tổ chức thực tế.</p>
            </div>
            <a href="#tao-giai-dau" class="btn btn-gold">+ Tạo giải đấu mới</a>
        </div>

        <div class="filter-bar">
            <form method="get" class="filter-group">
                <div>
                    <label class="form-label" for="tourSportFilter">Lọc theo bộ môn</label>
                    <select id="tourSportFilter" name="sport" class="form-control" onchange="this.form.submit()">
                        <option value="all" <?= $sportFilter === 'all' ? 'selected' : '' ?>>Tất cả 6 bộ môn</option>
                        <?php foreach ($allSports as $k => $lbl): ?>
                            <option value="<?= e($k) ?>" <?= $sportFilter === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
            <div style="font-size:14px;color:var(--text-muted);">
                Hiện có <strong><?= count($tournaments) ?></strong> giải đấu
            </div>
        </div>

        <div class="grid-12" style="margin-bottom:56px;">
            <?php foreach ($tournaments as $t): ?>
                <?php $isSaved = in_array((int) $t['id'], $savedTournamentIds, true); ?>
                <div class="col-4">
                    <article class="court-card" style="height:100%;">
                        <div>
                            <div class="court-card-media">
                                <img src="<?= media_url($t['banner_url'], 'assets/images/courts/tournament-cup.jpg') ?>" alt="<?= e($t['name']) ?>">
                                <button type="button"
                                        class="btn-save <?= $isSaved ? 'is-saved' : '' ?>"
                                        data-save-type="tournament"
                                        data-save-id="<?= (int) $t['id'] ?>"
                                        data-save-api="<?= url('api/toggle-save.php') ?>"
                                        title="<?= $isSaved ? 'Bỏ lưu' : 'Lưu giải đấu' ?>">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3H7c-1.1 0-2 .9-2 2v16l7-3 7 3V5c0-1.1-.9-2-2-2z"/></svg>
                                </button>
                            </div>
                            <div class="court-card-top">
                                <?= sport_badge($t['sport_type']) ?>
                                <?= tournament_status_badge($t['status']) ?>
                            </div>
                            <h2 class="court-card-title"><?= e($t['name']) ?></h2>
                            <p class="court-card-meta">
                                <strong>Thời gian:</strong> <?= e(date('d/m/Y', strtotime($t['start_date']))) ?> – <?= e(date('d/m/Y', strtotime($t['end_date']))) ?><br>
                                <strong>Địa điểm:</strong> <?= e($t['court_name'] ?: 'Đang cập nhật') ?><br>
                                <strong>Quy mô:</strong> <?= (int) $t['reg_count'] ?> / <?= (int) $t['max_teams'] ?> đội
                            </p>
                        </div>

                        <div>
                            <div style="padding:12px;background:var(--bg-ivory);border-radius:var(--radius-sm);border:1px solid var(--border);margin-bottom:14px;font-size:13px;">
                                <div>Lệ phí: <strong><?= vnd($t['entry_fee']) ?></strong></div>
                                <div>Giải thưởng: <strong style="color:var(--gold-600);"><?= e($t['prize_pool']) ?></strong></div>
                            </div>
                            <a href="<?= url('tournament-detail.php?id=' . (int) $t['id']) ?>" class="btn btn-gold" style="width:100%;">
                                Chi tiết &amp; Đăng ký đội
                            </a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- FORM TẠO GIẢI ĐẤU MỚI LIÊN KẾT ĐỊA ĐIỂM TỔ CHỨC -->
        <div class="card" id="tao-giai-dau">
            <div style="margin-bottom:22px;">
                <div class="section-eyebrow">Ban tổ chức</div>
                <h2 style="font-size:22px;">Khởi tạo giải đấu mới</h2>
                <p style="margin:4px 0 0;color:var(--text-muted);font-size:14px;">
                    Chọn địa điểm tổ chức giải trực tiếp từ hệ thống nhà thi đấu và cụm sân trên SportBook.
                </p>
            </div>

            <?php if (!is_logged_in()): ?>
                <div style="padding:16px;background:var(--bg-ivory);border-radius:var(--radius-sm);border:1px solid var(--border);">
                    Vui lòng <a href="<?= url('login.php') ?>" style="color:var(--gold-600);font-weight:600;">đăng nhập</a> để khởi tạo giải đấu mới.
                </div>
            <?php else: ?>
                <form action="<?= url('tournaments.php') ?>" method="post">
                    <input type="hidden" name="action" value="create_tournament">
                    <div class="grid-12" style="gap:16px;">
                        <div class="col-6">
                            <label class="form-label">Tên giải đấu</label>
                            <input type="text" name="name" class="form-control" required placeholder="Ví dụ: Cúp Pickleball Mở Rộng 2026">
                        </div>
                        <div class="col-3" style="grid-column:span 3;">
                            <label class="form-label">Bộ môn</label>
                            <select name="sport_type" class="form-control">
                                <?php foreach ($allSports as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-3" style="grid-column:span 3;">
                            <label class="form-label">Địa điểm tổ chức</label>
                            <select name="court_id" class="form-control" required>
                                <optgroup label="Nhà thi đấu & Sân tổ chức giải">
                                    <?php foreach ($tournamentVenues as $tv): ?>
                                        <option value="<?= (int) $tv['id'] ?>" <?= $preselectedCourt === (int) $tv['id'] ? 'selected' : '' ?>>
                                            <?= e($tv['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <optgroup label="Cụm sân khác">
                                    <?php foreach ($casualVenues as $cv): ?>
                                        <option value="<?= (int) $cv['id'] ?>" <?= $preselectedCourt === (int) $cv['id'] ? 'selected' : '' ?>>
                                            <?= e($cv['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </div>

                        <div class="col-4">
                            <label class="form-label">Thể thức thi đấu</label>
                            <input type="text" name="format" class="form-control" required value="Chia bảng & Loại trực tiếp">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Ngày bắt đầu</label>
                            <input type="date" name="start_date" class="form-control" required value="<?= date('Y-m-d', strtotime('+7 day')) ?>">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Ngày kết thúc</label>
                            <input type="date" name="end_date" class="form-control" required value="<?= date('Y-m-d', strtotime('+9 day')) ?>">
                        </div>

                        <div class="col-4">
                            <label class="form-label">Số đội tối đa</label>
                            <input type="number" name="max_teams" class="form-control" required min="4" max="64" value="16">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Lệ phí tham dự (VNĐ)</label>
                            <input type="number" name="entry_fee" class="form-control" required min="0" step="50000" value="500000">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Cơ cấu giải thưởng</label>
                            <input type="text" name="prize_pool" class="form-control" required value="15.000.000 đ + Cúp vô địch">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Mô tả &amp; Điều lệ giải</label>
                            <textarea name="description" rows="3" class="form-control" placeholder="Thông tin đối tượng tham dự, quy định thi đấu..."></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-gold btn-lg">Khởi tạo giải đấu</button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
