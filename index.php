<?php
require_once __DIR__ . '/config/database.php';

$casualSport    = get('casual_sport', 'all');
$casualProvince = get('province', 'all');
if ($casualSport !== 'all' && !array_key_exists($casualSport, all_sports())) {
    $casualSport = 'all';
}

$casualSql    = "SELECT c.*, u.name AS owner_name FROM courts c JOIN users u ON u.id = c.owner_id WHERE c.status = 'active' AND c.venue_category = 'casual'";
$casualParams = [];
if ($casualSport !== 'all') {
    $casualSql .= ' AND c.sport_type = :sp';
    $casualParams[':sp'] = $casualSport;
}
$casualSql .= ' ORDER BY c.id ASC';
$casualStmt = db()->prepare($casualSql);
$casualStmt->execute($casualParams);
$casualAll = $casualStmt->fetchAll();

if ($casualProvince !== 'all' && $casualProvince !== '' && normalize_vi_text($casualProvince) !== 'toan quoc') {
    $normHomeProv = normalize_vi_text($casualProvince);
    $casualAll    = array_values(array_filter($casualAll, static function (array $c) use ($normHomeProv): bool {
        $cp = normalize_vi_text((string) ($c['province'] ?? ''));
        return $cp === $normHomeProv || strpos($cp, $normHomeProv) !== false;
    }));
}
$casualCourts = array_slice($casualAll, 0, 6);

$tournamentVenues = all_active_courts(null, 'tournament');
$dates            = available_dates(14);
$allSports        = all_sports();
$allProvinces     = all_provinces();

$savedCourtIds      = user_saved_ids(current_user()['id'] ?? null, 'court');
$savedTournamentIds = user_saved_ids(current_user()['id'] ?? null, 'tournament');

$openTournaments = db()->query(
    "SELECT t.*, c.name AS court_name,
            (SELECT COUNT(*) FROM tournament_registrations tr WHERE tr.tournament_id = t.id AND tr.status != 'rejected') AS reg_count
     FROM tournaments t
     LEFT JOIN courts c ON c.id = t.court_id
     WHERE t.status IN ('open', 'ongoing')
     ORDER BY t.start_date ASC
     LIMIT 3"
)->fetchAll();

$topReviews = db()->query(
    'SELECT r.*, c.name AS court_name
     FROM reviews r
     JOIN courts c ON c.id = r.court_id
     ORDER BY r.created_at DESC
     LIMIT 3'
)->fetchAll();

$pageTitle  = 'Đặt sân Thể thao & Tổ chức Giải đấu';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- HERO GỌN GÀNG VỚI THANH TÌM KIẾM -->
<section class="hero-section hero-section-photo hero-compact" style="background-image:url('<?= media_url('assets/images/courts/hero-arena.jpg') ?>');">
    <div class="container">
        <div style="max-width:760px;">
            <h1 class="hero-title">
                Đặt sân Thể thao &amp; Thuê địa điểm <span>Tổ chức Giải đấu</span>
            </h1>
            <p class="hero-subtitle" style="margin-bottom:0;">
                6 bộ môn: Cầu lông, Pickleball, Tennis, Bóng đá, Bóng rổ, Bóng chuyền. Xem lịch trống, bản đồ vị trí và đặt sân tức thì.
            </p>
        </div>

        <form action="<?= url('courts.php') ?>" method="get" class="hero-search-bar" style="grid-template-columns:1fr 1fr 1fr 1fr auto;">
            <div>
                <label class="form-label" for="searchCat">Nhu cầu</label>
                <select id="searchCat" name="category" class="form-control">
                    <option value="casual">Đặt sân chơi lẻ</option>
                    <option value="tournament">Thuê sân tổ chức giải</option>
                </select>
            </div>
            <div>
                <label class="form-label" for="searchProvince">Tỉnh / Thành phố</label>
                <select id="searchProvince" name="province" class="form-control"
                        data-vn-province="hero" data-include-all="1" data-selected="all">
                </select>
            </div>
            <div>
                <label class="form-label" for="searchSport">Môn thể thao</label>
                <select id="searchSport" name="sport" class="form-control">
                    <option value="all">Tất cả bộ môn</option>
                    <?php foreach ($allSports as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="searchDate">Ngày chơi</label>
                <select id="searchDate" name="date" class="form-control">
                    <?php foreach ($dates as $d): ?>
                        <option value="<?= e($d['value']) ?>">
                            <?= e($d['label']) ?> (<?= e($d['weekday']) ?> - <?= e(date('d/m', strtotime($d['value']))) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-gold btn-lg">Tìm sân</button>
        </form>
    </div>
</section>

<!-- KHỐI 1: SÂN CHƠI THƯỜNG NGÀY NỔI BẬT (DÙNG SELECT CHUẨN) -->
<section class="section" id="san-choi-le">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Đặt lịch theo giờ</div>
                <h2 class="section-title">Sân chơi thường ngày nổi bật</h2>
                <p class="section-desc">Lọc nhanh theo tỉnh thành và bộ môn yêu thích của bạn.</p>
            </div>
            <a href="<?= url('courts.php?category=casual') ?>" class="btn btn-outline">Xem tất cả sân chơi</a>
        </div>

        <form action="<?= url('index.php') ?>#san-choi-le" method="get" class="filter-bar" style="padding:14px 18px;margin-bottom:20px;">
            <div class="filter-group">
                <div>
                    <label class="form-label" for="homeProvince">Tỉnh / Thành phố</label>
                    <select id="homeProvince" name="province" class="form-control"
                            data-vn-province="home" data-include-all="1" data-selected="<?= e($casualProvince) ?>"
                            onchange="this.form.submit()">
                    </select>
                </div>
                <div>
                    <label class="form-label" for="homeSport">Bộ môn</label>
                    <select id="homeSport" name="casual_sport" class="form-control" onchange="this.form.submit()">
                        <option value="all" <?= $casualSport === 'all' ? 'selected' : '' ?>>Tất cả</option>
                        <?php foreach ($allSports as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $casualSport === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>

        <div class="grid-12">
            <?php foreach ($casualCourts as $c): ?>
                <?php $isSaved = in_array((int) $c['id'], $savedCourtIds, true); ?>
                <div class="col-4">
                    <article class="court-card" style="height:100%;">
                        <div>
                            <div class="court-card-media">
                                <img src="<?= media_url($c['image_url']) ?>" alt="<?= e($c['name']) ?>">
                                <button type="button"
                                        class="btn-save <?= $isSaved ? 'is-saved' : '' ?>"
                                        data-save-type="court"
                                        data-save-id="<?= (int) $c['id'] ?>"
                                        data-save-api="<?= url('api/toggle-save.php') ?>"
                                        title="<?= $isSaved ? 'Bỏ lưu' : 'Lưu địa điểm' ?>">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3H7c-1.1 0-2 .9-2 2v16l7-3 7 3V5c0-1.1-.9-2-2-2z"/></svg>
                                </button>
                            </div>
                            <div class="court-card-top">
                                <?= sport_badge($c['sport_type']) ?>
                                <span style="font-size:13px;font-weight:600;color:var(--gold-600);">★ <?= e($c['google_rating']) ?> (<?= (int) $c['google_review_count'] ?>)</span>
                            </div>
                            <h3 class="court-card-title"><?= e($c['name']) ?></h3>
                            <p class="court-card-meta"><?= e($c['location']) ?></p>
                        </div>

                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-top:12px;border-top:1px solid var(--border);">
                                <span style="font-size:13px;color:var(--text-muted);">Giá từ</span>
                                <strong style="font-size:16px;color:var(--navy-900);"><?= vnd($c['price_morning']) ?>/giờ</strong>
                            </div>
                            <a href="<?= url('court-detail.php?id=' . (int) $c['id']) ?>" class="btn btn-gold" style="width:100%;">Đặt ngay</a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- KHỐI 2: ĐỊA ĐIỂM & NHÀ THI ĐẤU TỔ CHỨC GIẢI -->
<section class="section section-white" id="san-giai-dau">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Quy mô sự kiện toàn quốc</div>
                <h2 class="section-title">Địa điểm &amp; Nhà thi đấu tổ chức giải</h2>
                <p class="section-desc">Thuê theo gói Nửa ngày, Nguyên ngày hoặc Trọn gói giải đấu với khán đài và trang thiết bị chuẩn.</p>
            </div>
            <a href="<?= url('courts.php?category=tournament') ?>" class="btn btn-outline">Xem tất cả địa điểm giải</a>
        </div>

        <div class="grid-12">
            <?php if (empty($tournamentVenues)): ?>
                <div class="col-12">
                    <div class="card">
                        <p style="margin:0;color:var(--text-muted);">Hiện chưa có địa điểm tổ chức giải đang mở. <a href="<?= url('courts.php?category=tournament') ?>" style="color:var(--gold-600);font-weight:600;">Xem danh sách sân giải</a>.</p>
                    </div>
                </div>
            <?php endif; ?>
            <?php foreach (array_slice($tournamentVenues, 0, 3) as $v): ?>
                <div class="col-4">
                    <article class="court-card" style="height:100%;">
                        <div>
                            <div class="court-card-media">
                                <img src="<?= media_url($v['image_url']) ?>" alt="<?= e($v['name']) ?>">
                            </div>
                            <div class="court-card-top">
                                <?= sport_badge($v['sport_type']) ?>
                                <span class="badge badge-confirmed"><?= e($v['province']) ?></span>
                            </div>
                            <h3 class="court-card-title"><?= e($v['name']) ?></h3>
                            <p class="court-card-meta"><?= e($v['location']) ?> · <?= e($v['capacity']) ?></p>
                        </div>

                        <div>
                            <div class="court-price-row" style="grid-template-columns:repeat(2, 1fr);margin-bottom:14px;">
                                <div class="price-cell">
                                    <span>Gói Nửa ngày</span>
                                    <strong><?= vnd($v['price_morning']) ?></strong>
                                </div>
                                <div class="price-cell">
                                    <span>Gói Nguyên ngày</span>
                                    <strong style="color:var(--gold-600);"><?= vnd($v['price_afternoon']) ?></strong>
                                </div>
                            </div>
                            <div style="display:flex;gap:8px;">
                                <a href="<?= url('court-detail.php?id=' . (int) $v['id']) ?>" class="btn btn-navy btn-sm" style="flex:1;">Xem chi tiết</a>
                                <a href="<?= url('tournaments.php?court_id=' . (int) $v['id'] . '#tao-giai-dau') ?>" class="btn btn-gold btn-sm" style="flex:1;">Thuê tổ chức giải</a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- KHỐI 3: GIẢI ĐẤU ĐANG MỞ ĐĂNG KÝ -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Sân chơi kết nối cộng đồng</div>
                <h2 class="section-title">Giải đấu đang mở đăng ký</h2>
            </div>
            <a href="<?= url('tournaments.php') ?>" class="btn btn-outline">Tất cả giải đấu</a>
        </div>

        <div class="grid-12">
            <?php if (empty($openTournaments)): ?>
                <div class="col-12">
                    <div class="card">
                        <p style="margin:0;color:var(--text-muted);">Hiện chưa có giải đấu đang mở đăng ký. <a href="<?= url('tournaments.php') ?>" style="color:var(--gold-600);font-weight:600;">Xem tất cả giải đấu</a>.</p>
                    </div>
                </div>
            <?php endif; ?>
            <?php foreach ($openTournaments as $t): ?>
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
                                        title="Lưu giải đấu">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3H7c-1.1 0-2 .9-2 2v16l7-3 7 3V5c0-1.1-.9-2-2-2z"/></svg>
                                </button>
                            </div>
                            <div class="court-card-top">
                                <?= sport_badge($t['sport_type']) ?>
                                <?= tournament_status_badge($t['status']) ?>
                            </div>
                            <h3 class="court-card-title"><?= e($t['name']) ?></h3>
                            <p class="court-card-meta">
                                <?= e(date('d/m/Y', strtotime($t['start_date']))) ?> · <?= e($t['court_name'] ?: 'Toàn quốc') ?><br>
                                Đã đăng ký: <strong><?= (int) $t['reg_count'] ?> / <?= (int) $t['max_teams'] ?> đội</strong>
                            </p>
                        </div>
                        <a href="<?= url('tournament-detail.php?id=' . (int) $t['id']) ?>" class="btn btn-gold" style="width:100%;">Xem giải đấu &amp; Đăng ký</a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- KHỐI 4: QUY TRÌNH 3 BƯỚC & ĐÁNH GIÁ -->
<section class="section section-white" id="bang-gia">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Đơn giản &amp; Minh bạch</div>
                <h2 class="section-title">Quy trình 3 bước: Book • Play • Enjoy</h2>
            </div>
        </div>

        <div class="grid-12" style="margin-bottom:56px;">
            <div class="col-4">
                <div class="process-card">
                    <div class="process-step">01</div>
                    <h3 style="margin-bottom:8px;">Tìm sân gần nhất</h3>
                    <p style="margin:0;color:var(--text-muted);">Lọc theo tỉnh thành, 6 bộ môn, tiện ích hoặc bật định vị GPS để tìm sân ngay quanh bạn.</p>
                </div>
            </div>
            <div class="col-4">
                <div class="process-card">
                    <div class="process-step">02</div>
                    <h3 style="margin-bottom:8px;">Giữ lịch &amp; Nhận hóa đơn</h3>
                    <p style="margin:0;color:var(--text-muted);">Hệ thống khóa trùng giờ tự động, xuất mã đơn và gửi hóa đơn thanh toán qua email.</p>
                </div>
            </div>
            <div class="col-4">
                <div class="process-card">
                    <div class="process-step">03</div>
                    <h3 style="margin-bottom:8px;">Ra sân &amp; Thi đấu</h3>
                    <p style="margin:0;color:var(--text-muted);">Check-in bằng mã đơn tại quầy, quản lý đội bóng và tham gia giải đấu dễ dàng.</p>
                </div>
            </div>
        </div>

        <div class="section-header" style="margin-bottom:24px;">
            <div>
                <div class="section-eyebrow">Đánh giá thực tế</div>
                <h2 class="section-title">Nhận xét từ người chơi &amp; Ban tổ chức</h2>
            </div>
        </div>

        <div class="grid-12">
            <?php foreach ($topReviews as $rev): ?>
                <div class="col-4">
                    <div class="card" style="height:100%;">
                        <div style="color:var(--gold-600);font-weight:700;margin-bottom:10px;"><?= str_repeat('★', (int) $rev['rating']) ?></div>
                        <p style="margin:0 0 14px;color:var(--text-main);">"<?= e($rev['comment']) ?>"</p>
                        <div style="font-size:13px;color:var(--text-muted);">
                            <strong style="color:var(--navy-900);"><?= e($rev['author_name']) ?></strong> · <?= e($rev['court_name']) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
