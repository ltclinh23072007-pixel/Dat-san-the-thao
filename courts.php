<?php
require_once __DIR__ . '/config/database.php';

$category = get('category', 'all');
if (!in_array($category, ['all', 'casual', 'tournament'], true)) {
    $category = 'all';
}

$sport     = get('sport', 'all');
$province  = get('province', 'all');
$keyword   = get('q', '');
$date      = get('date', date('Y-m-d'));
$amenities = isset($_GET['amenities']) && is_array($_GET['amenities']) ? $_GET['amenities'] : [];

$userLat = isset($_GET['lat']) && is_numeric($_GET['lat']) ? (float) $_GET['lat'] : null;
$userLng = isset($_GET['lng']) && is_numeric($_GET['lng']) ? (float) $_GET['lng'] : null;
$hasGps  = ($userLat !== null && $userLng !== null);

$sql    = "SELECT c.*, u.name AS owner_name FROM courts c JOIN users u ON u.id = c.owner_id WHERE c.status = 'active'";
$params = [];

if ($category !== 'all') {
    $sql .= ' AND c.venue_category = :cat';
    $params[':cat'] = $category;
}

if (array_key_exists($sport, all_sports())) {
    $sql .= ' AND c.sport_type = :sport';
    $params[':sport'] = $sport;
} else {
    $sport = 'all';
}

if ($keyword !== '') {
    $sql .= ' AND (c.name LIKE :kw1 OR c.location LIKE :kw2 OR c.province LIKE :kw3)';
    $like           = '%' . $keyword . '%';
    $params[':kw1'] = $like;
    $params[':kw2'] = $like;
    $params[':kw3'] = $like;
}

foreach ($amenities as $idx => $am) {
    $key          = ':am' . $idx;
    $sql         .= " AND c.amenities LIKE $key";
    $params[$key] = '%' . trim((string) $am) . '%';
}

$sql .= ' ORDER BY c.venue_category ASC, c.id ASC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$courts = $stmt->fetchAll();

// Lọc linh hoạt theo Tỉnh/Thành phố (bỏ dấu, chuẩn hóa tên)
if ($province !== '' && $province !== 'all' && normalize_vi_text($province) !== 'toan quoc') {
    $normProv = normalize_vi_text($province);
    $courts   = array_values(array_filter($courts, static function (array $c) use ($normProv): bool {
        $cProv = normalize_vi_text((string) ($c['province'] ?? ''));
        return $cProv === $normProv || strpos($cProv, $normProv) !== false || strpos($normProv, $cProv) !== false;
    }));
}

if ($hasGps && !empty($courts)) {
    foreach ($courts as &$ct) {
        $ct['distance_km'] = haversine_km($userLat, $userLng, (float) $ct['latitude'], (float) $ct['longitude']);
    }
    unset($ct);
    usort($courts, static fn(array $a, array $b): int => $a['distance_km'] <=> $b['distance_km']);
}

$savedCourtIds = user_saved_ids(current_user()['id'] ?? null, 'court');
$amenityOpts   = ['Mái che', 'Đèn LED', 'Bãi xe', 'Khán đài'];
$areaDisplay   = ($province === 'all' || $province === '') ? 'Toàn quốc' : $province;

$pageTitle  = $category === 'tournament' ? 'Sân tổ chức giải đấu' : 'Đặt sân chơi';
$activePage = $category === 'tournament' ? 'tournament-venues' : 'casual';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Danh sách sân</div>
                <h1 class="section-title">
                    <?= $category === 'tournament' ? 'Địa điểm & Nhà thi đấu tổ chức giải' : ($category === 'casual' ? 'Sân chơi thường ngày' : 'Tìm sân thể thao') ?>
                </h1>
            </div>
            <div class="location-status-note">
                Khu vực hiển thị: <strong><?= e($areaDisplay) ?></strong> · <strong><?= count($courts) ?></strong> địa điểm
            </div>
        </div>

        <form action="<?= url('courts.php') ?>" method="get" class="card filter-card" style="margin-bottom:24px;padding:20px;">
            <input type="hidden" name="date" value="<?= e($date) ?>">
            <?php if ($hasGps): ?>
                <input type="hidden" name="lat" value="<?= e((string) $userLat) ?>">
                <input type="hidden" name="lng" value="<?= e((string) $userLng) ?>">
            <?php endif; ?>

            <div class="filter-grid-4">
                <div>
                    <label class="form-label" for="filterCat">Loại địa điểm</label>
                    <select id="filterCat" name="category" class="form-control">
                        <option value="all" <?= $category === 'all' ? 'selected' : '' ?>>Tất cả loại sân</option>
                        <option value="casual" <?= $category === 'casual' ? 'selected' : '' ?>>Sân chơi thường ngày</option>
                        <option value="tournament" <?= $category === 'tournament' ? 'selected' : '' ?>>Sân tổ chức giải</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="filterProv">Tỉnh / Thành phố</label>
                    <select id="filterProv" name="province" class="form-control"
                            data-vn-province="filter" data-include-all="1" data-selected="<?= e($province) ?>">
                    </select>
                </div>

                <div>
                    <label class="form-label" for="filterSport">Bộ môn</label>
                    <select id="filterSport" name="sport" class="form-control">
                        <option value="all" <?= $sport === 'all' ? 'selected' : '' ?>>Tất cả bộ môn</option>
                        <?php foreach (all_sports() as $k => $lbl): ?>
                            <option value="<?= e($k) ?>" <?= $sport === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label" for="filterQ">Tên sân / Địa chỉ</label>
                    <input type="text" id="filterQ" name="q" value="<?= e($keyword) ?>" class="form-control" placeholder="Tìm theo tên sân, đường, quận...">
                </div>
            </div>

            <div class="filter-bottom-row">
                <div class="checkbox-group">
                    <span style="font-size:13px;font-weight:600;color:var(--navy-900);">Tiện ích:</span>
                    <?php foreach ($amenityOpts as $am): ?>
                        <label class="checkbox-item">
                            <input type="checkbox" name="amenities[]" value="<?= e($am) ?>" <?= in_array($am, $amenities, true) ? 'checked' : '' ?>>
                            <span><?= e($am) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex;gap:10px;align-items:center;">
                    <button type="submit" class="btn btn-gold">Lọc kết quả</button>
                    <a href="<?= url('courts.php?category=' . urlencode($category)) ?>" class="btn btn-outline">Đặt lại</a>
                </div>
            </div>
        </form>

        <?php if (empty($courts)): ?>
            <div class="card">
                <p style="margin:0;color:var(--text-muted);">Không tìm thấy địa điểm phù hợp với bộ lọc hiện tại.</p>
            </div>
        <?php else: ?>
            <div class="grid-12">
                <?php foreach ($courts as $court): ?>
                    <?php $isSaved = in_array((int) $court['id'], $savedCourtIds, true); ?>
                    <div class="col-4">
                        <article class="court-card" style="height:100%;">
                            <div>
                                <div class="court-card-media">
                                    <img src="<?= media_url($court['image_url']) ?>" alt="<?= e($court['name']) ?>">
                                    <button type="button"
                                            class="btn-save <?= $isSaved ? 'is-saved' : '' ?>"
                                            data-save-type="court"
                                            data-save-id="<?= (int) $court['id'] ?>"
                                            data-save-api="<?= url('api/toggle-save.php') ?>"
                                            title="<?= $isSaved ? 'Bỏ lưu' : 'Lưu địa điểm' ?>">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3H7c-1.1 0-2 .9-2 2v16l7-3 7 3V5c0-1.1-.9-2-2-2z"/></svg>
                                    </button>
                                </div>

                                <div class="court-card-top">
                                    <?= sport_badge($court['sport_type']) ?>
                                    <?php if (isset($court['distance_km'])): ?>
                                        <span class="distance-tag">Cách <?= e((string) $court['distance_km']) ?> km</span>
                                    <?php else: ?>
                                        <span style="font-size:12.5px;font-weight:600;color:var(--gold-600);">★ <?= e($court['google_rating']) ?> (<?= (int) $court['google_review_count'] ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <h2 class="court-card-title"><?= e($court['name']) ?></h2>
                                <p class="court-card-meta">
                                    <strong>Địa chỉ:</strong> <?= e($court['location']) ?><br>
                                    <strong>Quy mô:</strong> <?= e($court['capacity']) ?>
                                </p>
                            </div>

                            <div>
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-top:12px;border-top:1px solid var(--border);">
                                    <span style="font-size:13px;color:var(--text-muted);">
                                        <?= $court['venue_category'] === 'tournament' ? 'Gói từ' : 'Giá từ' ?>
                                    </span>
                                    <strong style="font-size:16px;color:var(--navy-900);">
                                        <?= vnd($court['price_morning']) ?><?= $court['venue_category'] === 'tournament' ? '/buổi' : '/giờ' ?>
                                    </strong>
                                </div>
                                <a href="<?= url('court-detail.php?id=' . (int) $court['id'] . '&date=' . urlencode($date)) ?>" class="btn btn-gold" style="width:100%;">
                                    <?= $court['venue_category'] === 'tournament' ? 'Xem gói thuê giải đấu' : 'Xem giờ trống & Đặt sân' ?>
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
