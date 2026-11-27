<?php
require_once __DIR__ . '/config/database.php';

$courtId = (int) get('id');
$court   = find_court($courtId);

if (!$court) {
    flash('error', 'Không tìm thấy thông tin địa điểm.');
    redirect('courts.php');
}

$isTournamentVenue = ($court['venue_category'] === 'tournament');
$selectedDate      = get('date', $isTournamentVenue ? date('Y-m-d', strtotime('+7 day')) : date('Y-m-d'));
if (!is_valid_booking_date($selectedDate, 180)) {
    $selectedDate = date('Y-m-d');
}

// 1. Đặt sân chơi thường ngày (theo giờ)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'book_court') {
    $user          = require_login();
    $bookingDate   = post('booking_date');
    $hours         = $_POST['hours'] ?? [];
    $paymentMethod = post('payment_method', 'tai_san');
    $note          = post('note');

    $result = create_court_bookings((int) $user['id'], $court, $bookingDate, (array) $hours, $paymentMethod, $note);
    if ($result['ok']) {
        flash('success', 'Đặt sân thành công! Mã đơn: ' . implode(', ', $result['codes']));
        if (in_array($paymentMethod, ['chuyen_khoan', 'vi_dien_tu'], true)) {
            redirect('payment.php?code=' . urlencode($result['codes'][0]) . '&method=' . urlencode($paymentMethod));
        }
        redirect('my-bookings.php');
    } else {
        flash('error', $result['error']);
        redirect('court-detail.php?id=' . $courtId . '&date=' . urlencode($bookingDate));
    }
}

// 2. Đặt địa điểm tổ chức giải đấu (Nửa ngày / Nguyên ngày / Nhiều ngày)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'book_tournament_venue') {
    $user          = require_login();
    $bookingDate   = post('booking_date');
    $packageType   = post('package_type', 'full_day');
    $eventName     = post('event_name');
    $paymentMethod = post('payment_method', 'chuyen_khoan');
    $note          = post('note');

    $result = create_tournament_venue_booking((int) $user['id'], $court, $bookingDate, $packageType, $eventName, $paymentMethod, $note);
    if ($result['ok']) {
        flash('success', 'Đã gửi yêu cầu thuê địa điểm tổ chức giải! Mã đơn: ' . $result['code']);
        if (in_array($paymentMethod, ['chuyen_khoan', 'vi_dien_tu'], true)) {
            redirect('payment.php?code=' . urlencode($result['code']) . '&method=' . urlencode($paymentMethod));
        }
        redirect('my-bookings.php');
    } else {
        flash('error', $result['error']);
        redirect('court-detail.php?id=' . $courtId . '&date=' . urlencode($bookingDate));
    }
}

// 3. Gửi đánh giá địa điểm
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'add_review') {
    $user    = require_login();
    $rating  = max(1, min(5, (int) post('rating', '5')));
    $comment = post('comment');

    if ($comment === '') {
        flash('error', 'Vui lòng nhập nội dung đánh giá.');
    } else {
        $stmt = db()->prepare(
            "INSERT INTO reviews (user_id, author_name, source, court_id, rating, comment)
             VALUES (:uid, :author, 'sportbook', :cid, :rating, :comment)"
        );
        $stmt->execute([
            ':uid'     => (int) $user['id'],
            ':author'  => $user['name'],
            ':cid'     => $courtId,
            ':rating'  => $rating,
            ':comment' => $comment,
        ]);

        // Gửi thông báo phản ánh mới tới chủ sân và quản trị viên
        $notifTitle = "Phản ánh & đánh giá mới ({$rating}★) tại {$court['name']}";
        $notifMsg   = "{$user['name']}: \"{$comment}\"";
        create_notification((int) $court['owner_id'], $courtId, 'review', $notifTitle, $notifMsg);
        if ((int) $court['owner_id'] !== 1) {
            create_notification(1, $courtId, 'review', $notifTitle, $notifMsg);
        }

        flash('success', 'Cảm ơn bạn đã gửi đánh giá. Phản ánh đã được chuyển tới quản lý sân.');
    }
    redirect('court-detail.php?id=' . $courtId . '&date=' . urlencode($selectedDate) . '#reviews');
}

$bookedMap     = booked_slots_for_date($selectedDate, [$courtId]);
$courtBookings = $bookedMap[$courtId] ?? [];
$slots         = time_slots();
$dates         = available_dates(14);
$isToday       = ($selectedDate === date('Y-m-d'));
$currentHour   = (int) date('G');

$galleryList = array_values(array_filter(array_map('trim', explode(',', (string) ($court['gallery_images'] ?? '')))));
if (empty($galleryList)) {
    $galleryList = [$court['image_url']];
}
$mainImageUrl = media_url($galleryList[0]);

$revStmt = db()->prepare('SELECT * FROM reviews WHERE court_id = :cid ORDER BY created_at DESC');
$revStmt->execute([':cid' => $courtId]);
$reviews = $revStmt->fetchAll();

$savedCourtIds = user_saved_ids(current_user()['id'] ?? null, 'court');
$isSaved       = in_array($courtId, $savedCourtIds, true);

$gmapsLink = !empty($court['google_maps_url'])
    ? $court['google_maps_url']
    : 'https://www.google.com/maps/search/?api=1&query=' . urlencode($court['location']);

$gmapsEmbed = 'https://maps.google.com/maps?q=' . urlencode($court['latitude'] . ',' . $court['longitude']) . '&z=16&output=embed';

$myOpenTours = [];
if ($isTournamentVenue) {
    $myOpenTours = db()->query("SELECT id, name FROM tournaments WHERE status IN ('open', 'ongoing') ORDER BY start_date ASC")->fetchAll();
}

$pageTitle  = $court['name'];
$activePage = $isTournamentVenue ? 'tournament-venues' : 'casual';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <a href="<?= url('courts.php?category=' . urlencode($court['venue_category'])) ?>" style="font-size:14px;color:var(--text-muted);">
                &larr; Quay lại danh sách <?= $isTournamentVenue ? 'sân tổ chức giải' : 'sân chơi' ?>
            </a>
            <span class="badge badge-confirmed"><?= e(venue_category_label($court['venue_category'])) ?></span>
        </div>

        <!-- BỐ CỤC 2 CỘT CHUẨN MỰC (CỘT TRÁI NỘI DUNG, CỘT PHẢI ĐẶT SÂN CỐ ĐỊNH) -->
        <div class="detail-two-col">
            <!-- CỘT TRÁI: ẢNH THẬT + 4 TAB CHỨC NĂNG -->
            <div>
                <div class="court-gallery-main">
                    <img id="courtMainPhoto" src="<?= e($mainImageUrl) ?>" alt="<?= e($court['name']) ?>">
                </div>
                <div class="court-thumb-strip" style="margin-bottom:24px;">
                    <?php foreach ($galleryList as $idx => $imgPath): ?>
                        <?php $fullUrl = media_url($imgPath); ?>
                        <button type="button"
                                class="court-thumb-btn <?= $idx === 0 ? 'is-active' : '' ?>"
                                data-gallery-thumb="<?= e($fullUrl) ?>">
                            <img src="<?= e($fullUrl) ?>" alt="Hình ảnh <?= $idx + 1 ?>">
                        </button>
                    <?php endforeach; ?>
                </div>

                <div style="margin-bottom:24px;">
                    <div style="display:flex;gap:10px;align-items:center;margin-bottom:10px;flex-wrap:wrap;">
                        <?= sport_badge($court['sport_type']) ?>
                        <span style="font-weight:700;color:var(--gold-600);font-size:14px;">
                            ★ <?= e($court['google_rating']) ?> (<?= (int) $court['google_review_count'] ?> đánh giá Google)
                        </span>
                    </div>
                    <h1 style="font-size:28px;margin-bottom:8px;"><?= e($court['name']) ?></h1>
                    <p style="margin:0;color:var(--text-muted);font-size:15px;">
                        <?= e($court['location']) ?> · <strong><?= e($court['capacity']) ?></strong>
                    </p>
                </div>

                <!-- 4 TAB RÕ RÀNG -->
                <div class="detail-tabs" role="tablist">
                    <button type="button" class="tab-btn is-active" data-tab-target="pricing">Bảng giá &amp; Tiện ích</button>
                    <button type="button" class="tab-btn" data-tab-target="location">Vị trí &amp; Bản đồ</button>
                    <button type="button" class="tab-btn" data-tab-target="space-3d">Xem không gian 360° / 3D</button>
                    <button type="button" class="tab-btn" data-tab-target="reviews">Đánh giá địa điểm (<?= count($reviews) ?>)</button>
                </div>

                <!-- TAB 1: BẢNG GIÁ & TIỆN ÍCH -->
                <div class="tab-pane is-active" data-tab-pane="pricing" id="pricing">
                    <div class="card">
                        <h2 style="font-size:19px;margin-bottom:14px;">
                            <?= $isTournamentVenue ? 'Bảng gói thuê tổ chức giải đấu' : 'Bảng giá thuê sân theo khung giờ' ?>
                        </h2>
                        <div class="table-wrap" style="box-shadow:none;margin-bottom:20px;">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th><?= $isTournamentVenue ? 'Gói thuê địa điểm' : 'Khung giờ' ?></th>
                                        <th>Thời gian áp dụng</th>
                                        <th>Đơn giá</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($isTournamentVenue): ?>
                                        <tr>
                                            <td><strong>Gói Nửa ngày</strong></td>
                                            <td>07:00 – 13:00 (6 tiếng)</td>
                                            <td><strong><?= vnd($court['price_morning']) ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Gói Nguyên ngày</strong></td>
                                            <td>07:00 – 21:00 (14 tiếng)</td>
                                            <td><strong style="color:var(--gold-600);"><?= vnd($court['price_afternoon']) ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Gói Trọn giải (Nhiều ngày)</strong></td>
                                            <td>Theo lịch thi đấu của Ban tổ chức</td>
                                            <td><strong><?= vnd($court['price_evening']) ?></strong></td>
                                        </tr>
                                    <?php else: ?>
                                        <tr>
                                            <td><strong>Ca Sáng</strong></td>
                                            <td>06:00 – 11:00</td>
                                            <td><strong><?= vnd($court['price_morning']) ?></strong>/giờ</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Ca Chiều</strong></td>
                                            <td>11:00 – 17:00</td>
                                            <td><strong><?= vnd($court['price_afternoon']) ?></strong>/giờ</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Ca Tối</strong></td>
                                            <td>17:00 – 22:00</td>
                                            <td><strong style="color:var(--gold-600);"><?= vnd($court['price_evening']) ?></strong>/giờ</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <h3 style="font-size:16px;margin-bottom:8px;">Mô tả &amp; Tiện ích đi kèm</h3>
                        <p style="margin:0 0 12px;color:var(--text-muted);"><?= e($court['description']) ?></p>
                        <div style="padding:14px;background:var(--bg-ivory);border-radius:var(--radius-sm);border:1px solid var(--border);font-size:14px;">
                            <div><strong>Mặt sân:</strong> <?= e($court['surface']) ?></div>
                            <div style="margin-top:6px;"><strong>Tiện ích:</strong> <?= e($court['amenities'] ?: 'Đèn chiếu sáng, Bãi giữ xe, Phòng thay đồ') ?></div>
                        </div>

                        <?php if (!empty($court['video_url'])): ?>
                            <div style="margin-top:20px;">
                                <h3 style="font-size:16px;margin-bottom:10px;">Video hoạt động thực tế tại sân</h3>
                                <?= render_activity_video($court['video_url']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 2: VỊ TRÍ & BẢN ĐỒ -->
                <div class="tab-pane" data-tab-pane="location" id="location">
                    <div class="card">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
                            <div>
                                <h2 style="font-size:19px;">Bản đồ Google Maps</h2>
                                <p style="margin:4px 0 0;color:var(--text-muted);font-size:14px;"><?= e($court['location']) ?></p>
                            </div>
                            <a href="<?= e($gmapsLink) ?>" target="_blank" rel="noopener" class="btn btn-gold btn-sm">
                                Mở chỉ đường trên Google Maps
                            </a>
                        </div>
                        <iframe
                            title="Bản đồ <?= e($court['name']) ?>"
                            src="<?= e($gmapsEmbed) ?>"
                            style="width:100%;height:360px;border:1px solid var(--border);border-radius:var(--radius-md);"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>

                <!-- TAB 3: XEM KHÔNG GIAN 360° / 3D -->
                <div class="tab-pane" data-tab-pane="space-3d" id="space-3d">
                    <div class="card">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
                            <div>
                                <h2 style="font-size:19px;">Không gian 360° / 3D khu vực sân</h2>
                                <p style="margin:4px 0 0;color:var(--text-muted);font-size:14px;">Kéo chuột để xoay góc nhìn toàn cảnh xung quanh cụm sân.</p>
                            </div>
                            <a href="https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=<?= urlencode($court['latitude'] . ',' . $court['longitude']) ?>"
                               target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                                Mở Google Street View
                            </a>
                        </div>

                        <div class="panorama-viewer">
                            <div class="panorama-stage" id="panoramaStage">
                                <div class="panorama-canvas" id="panoramaCanvas"
                                     style="background-image:url('<?= e(media_url($court['panorama_url'] ?: $court['image_url'])) ?>');">
                                </div>
                                <div class="panorama-hud">
                                    <span class="panorama-badge" id="panoViewpointLabel">Góc nhìn 360°: Khu vực sân chính</span>
                                    <div style="display:flex;gap:8px;">
                                        <button type="button" class="vp-btn" id="panoZoomOut">-</button>
                                        <button type="button" class="vp-btn" id="panoZoomIn">+</button>
                                        <button type="button" class="vp-btn" id="panoReset">Đặt lại</button>
                                        <button type="button" class="vp-btn" id="panoFullscreen">Toàn màn hình</button>
                                    </div>
                                </div>
                            </div>

                            <div class="panorama-controls">
                                <div class="panorama-viewpoints">
                                    <button type="button" class="vp-btn is-active"
                                            data-vp-img="<?= e(media_url($court['image_url'])) ?>"
                                            data-vp-label="Góc nhìn 360°: Khu vực sân chính">
                                        Khu vực sân chính
                                    </button>
                                    <button type="button" class="vp-btn"
                                            data-vp-img="<?= e(media_url('assets/images/courts/hero-arena.jpg')) ?>"
                                            data-vp-label="Góc nhìn 360°: Toàn cảnh xung quanh">
                                        Toàn cảnh xung quanh
                                    </button>
                                </div>
                                <span style="font-size:12.5px;color:var(--text-light-muted);">Kéo chuột để xoay góc nhìn</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: ĐÁNH GIÁ ĐỊA ĐIỂM -->
                <div class="tab-pane" data-tab-pane="reviews" id="reviews">
                    <div class="card">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
                            <div>
                                <h2 style="font-size:19px;">Đánh giá địa điểm</h2>
                                <p style="margin:4px 0 0;color:var(--text-muted);font-size:14px;">
                                    Điểm trung bình: <strong style="color:var(--gold-600);">★ <?= e($court['google_rating']) ?> / 5.0</strong>
                                    (<?= (int) $court['google_review_count'] ?> đánh giá)
                                </p>
                            </div>
                            <a href="<?= e($gmapsLink) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                                Xem đánh giá trên Google Maps
                            </a>
                        </div>

                        <?php if (is_logged_in()): ?>
                            <form action="<?= url('court-detail.php?id=' . $courtId . '&date=' . urlencode($selectedDate)) ?>" method="post" style="margin-bottom:20px;padding-bottom:18px;border-bottom:1px solid var(--border);">
                                <input type="hidden" name="action" value="add_review">
                                <div class="grid-12" style="gap:12px;">
                                    <div class="col-4">
                                        <label class="form-label">Số sao</label>
                                        <select name="rating" class="form-control">
                                            <option value="5">5 sao — Xuất sắc</option>
                                            <option value="4">4 sao — Rất tốt</option>
                                            <option value="3">3 sao — Khá</option>
                                            <option value="2">2 sao — Chưa tốt</option>
                                            <option value="1">1 sao — Kém</option>
                                        </select>
                                    </div>
                                    <div class="col-8">
                                        <label class="form-label">Nhận xét của bạn</label>
                                        <div style="display:flex;gap:10px;">
                                            <input type="text" name="comment" class="form-control" required placeholder="Chia sẻ cảm nhận về mặt sân, ánh sáng, dịch vụ...">
                                            <button type="submit" class="btn btn-gold">Gửi</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>

                        <div style="display:flex;flex-direction:column;gap:12px;">
                            <?php foreach ($reviews as $rev): ?>
                                <div style="padding:14px;background:var(--bg-ivory);border-radius:var(--radius-sm);border:1px solid var(--border);">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                                        <div>
                                            <strong><?= e($rev['author_name']) ?></strong>
                                            <span class="badge <?= $rev['source'] === 'google' ? 'badge-confirmed' : 'badge-completed' ?>" style="margin-left:6px;">
                                                <?= $rev['source'] === 'google' ? 'Google Maps' : 'SportBook' ?>
                                            </span>
                                        </div>
                                        <span style="color:var(--gold-600);font-weight:700;"><?= str_repeat('★', (int) $rev['rating']) ?></span>
                                    </div>
                                    <p style="margin:0;font-size:14px;"><?= e($rev['comment']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI: KHUNG ĐẶT SÂN CỐ ĐỊNH (STICKY BOX) -->
            <aside class="detail-sticky-box">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                    <h2 style="font-size:19px;">
                        <?= $isTournamentVenue ? 'Thuê địa điểm tổ chức giải' : 'Đặt lịch theo khung giờ' ?>
                    </h2>
                    <button type="button"
                            class="btn btn-outline btn-sm <?= $isSaved ? 'btn-gold' : '' ?>"
                            data-save-type="court"
                            data-save-id="<?= $courtId ?>"
                            data-save-api="<?= url('api/toggle-save.php') ?>">
                        <?= $isSaved ? 'Đã lưu' : 'Lưu địa điểm' ?>
                    </button>
                </div>

                <?php if ($isTournamentVenue): ?>
                    <!-- FORM ĐẶT SÂN TỔ CHỨC GIẢI -->
                    <form action="<?= url('court-detail.php?id=' . $courtId) ?>" method="post">
                        <input type="hidden" name="action" value="book_tournament_venue">

                        <div class="form-group">
                            <label class="form-label" for="tourDate">Ngày tổ chức</label>
                            <input type="date" id="tourDate" name="booking_date" class="form-control" required min="<?= date('Y-m-d') ?>" value="<?= e($selectedDate) ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="tourPkg">Chọn gói thuê</label>
                            <select id="tourPkg" name="package_type" class="form-control">
                                <option value="half_day">Gói Nửa ngày (07:00–13:00) — <?= vnd($court['price_morning']) ?></option>
                                <option value="full_day" selected>Gói Nguyên ngày (07:00–21:00) — <?= vnd($court['price_afternoon']) ?></option>
                                <option value="multi_day">Gói Trọn giải (Nhiều ngày) — <?= vnd($court['price_evening']) ?></option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="eventName">Tên giải đấu / Sự kiện</label>
                            <input type="text" id="eventName" name="event_name" class="form-control" required placeholder="Ví dụ: Giải Cầu lông Công ty ABC 2026"
                                   list="openToursList">
                            <datalist id="openToursList">
                                <?php foreach ($myOpenTours as $ot): ?>
                                    <option value="<?= e($ot['name']) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="tourPay">Hình thức thanh toán</label>
                            <select id="tourPay" name="payment_method" class="form-control">
                                <option value="chuyen_khoan">Chuyển khoản ngân hàng</option>
                                <option value="tai_san">Thanh toán trực tiếp tại ban quản lý</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="tourNote">Yêu cầu kỹ thuật (âm thanh, bảng điểm...)</label>
                            <textarea id="tourNote" name="note" rows="2" class="form-control" placeholder="Số lượng bàn trọng tài, backdrop..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-gold btn-lg" style="width:100%;">Gửi yêu cầu đặt sân giải đấu</button>
                    </form>
                <?php else: ?>
                    <!-- FORM ĐẶT SÂN CHƠI THƯỜNG NGÀY (06:00 - 22:00) -->
                    <form action="<?= url('court-detail.php') ?>" method="get" class="form-group">
                        <input type="hidden" name="id" value="<?= $courtId ?>">
                        <label class="form-label" for="casualDate">Ngày chơi</label>
                        <select id="casualDate" name="date" class="form-control" onchange="this.form.submit()">
                            <?php foreach ($dates as $d): ?>
                                <option value="<?= e($d['value']) ?>" <?= $selectedDate === $d['value'] ? 'selected' : '' ?>>
                                    <?= e($d['label']) ?> (<?= e($d['weekday']) ?> - <?= e(date('d/m/Y', strtotime($d['value']))) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>

                    <div class="form-label">Chọn khung giờ trống (06:00 – 22:00)</div>
                    <div data-slot-selector data-single-court="1" style="display:grid;grid-template-columns:repeat(2, 1fr);gap:8px;max-height:320px;overflow-y:auto;padding-right:4px;margin-bottom:16px;">
                        <?php foreach ($slots as $slot): ?>
                            <?php
                                $isBooked = slot_is_booked($courtBookings, $slot['start'], $slot['end']);
                                $isPast   = $isToday && ($slot['hour'] <= $currentHour);
                                $disabled = $isBooked || $isPast || $court['status'] !== 'active';
                                $price    = slot_price($court, $slot['start']);
                            ?>
                            <button
                                type="button"
                                class="slot-cell <?= $disabled ? 'is-booked' : '' ?>"
                                <?= $disabled ? 'disabled' : '' ?>
                                data-court-id="<?= $courtId ?>"
                                data-court-name="<?= e($court['name']) ?>"
                                data-hour="<?= (int) $slot['hour'] ?>"
                                data-price="<?= $price ?>"
                                style="min-height:52px;"
                            >
                                <strong style="font-size:12.5px;color:var(--navy-900);"><?= e($slot['range']) ?></strong>
                                <?php if ($isBooked): ?>
                                    <span class="slot-state">Đã đặt</span>
                                <?php elseif ($isPast): ?>
                                    <span class="slot-state">Đã qua</span>
                                <?php else: ?>
                                    <span class="slot-price"><?= vnd($price) ?></span>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <form action="<?= url('court-detail.php?id=' . $courtId . '&date=' . urlencode($selectedDate)) ?>" method="post">
                        <input type="hidden" name="action" value="book_court">
                        <input type="hidden" name="booking_date" value="<?= e($selectedDate) ?>">
                        <input type="hidden" name="court_id" id="bookingCourtId" value="<?= $courtId ?>">
                        <div id="bookingHoursInputs"></div>

                        <div style="padding:12px 14px;background:var(--bg-ivory);border-radius:var(--radius-sm);border:1px solid var(--border);margin-bottom:14px;">
                            <div style="display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:4px;">
                                <span style="color:var(--text-muted);">Thời lượng:</span>
                                <strong id="selectedCount">0 giờ</strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;font-size:15px;">
                                <span style="color:var(--text-muted);">Tổng thanh toán:</span>
                                <strong id="selectedTotal" style="color:var(--gold-600);">0 đ</strong>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="payMethod">Thanh toán</label>
                            <select id="payMethod" name="payment_method" class="form-control">
                                <option value="tai_san">Thanh toán tại sân</option>
                                <option value="chuyen_khoan">Chuyển khoản ngân hàng (Mã QR)</option>
                                <option value="vi_dien_tu">Ví điện tử / MoMo (Mã QR)</option>
                            </select>
                        </div>

                        <?php
                            $previewUser     = current_user();
                            $previewUserName = $previewUser['name'] ?? 'Khach hang';
                            $previewBankQr   = media_url($court['qr_bank_image'] ?? null, 'assets/images/qr/default-bank-qr.png');
                            $previewMomoQr   = media_url($court['qr_momo_image'] ?? null, 'assets/images/qr/default-momo-qr.png');
                            $previewBankInfo = trim(implode(' · ', array_filter([
                                $court['bank_name'] ?: 'Vietcombank',
                                $court['bank_account_no'] ?: '1029 8888 6868',
                                $court['bank_account_name'] ?: ($court['owner_name'] ?: 'CHU SAN SPORTBOOK'),
                            ])));
                            $previewMomoInfo = trim(implode(' · ', array_filter([
                                'MoMo ' . ($court['momo_phone'] ?: ($court['owner_phone'] ?: '0909 686 868')),
                                $court['momo_account_name'] ?: ($court['owner_name'] ?: 'CHU SAN SPORTBOOK'),
                            ])));
                        ?>
                        <div id="liveQrPreviewBox"
                             style="display:none;margin-bottom:14px;padding:12px;border-radius:var(--radius-sm);background:#fff;border:1.5px solid var(--gold-500);"
                             data-user-name="<?= e($previewUserName) ?>"
                             data-court-name="<?= e($court['name']) ?>"
                             data-play-date="<?= e(date('d/m/Y', strtotime($selectedDate))) ?>"
                             data-bank-qr="<?= e($previewBankQr) ?>"
                             data-momo-qr="<?= e($previewMomoQr) ?>"
                             data-bank-info="<?= e($previewBankInfo) ?>"
                             data-momo-info="<?= e($previewMomoInfo) ?>">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
                                <strong id="liveQrTitle" style="font-size:13px;color:var(--navy-900);">Mã QR chuyển khoản</strong>
                                <span style="font-size:12px;font-weight:700;color:var(--gold-600);background:var(--bg-ivory);padding:3px 8px;border-radius:999px;border:1px solid var(--border);">
                                    Còn lại <span id="liveQrTimer">10:00</span>
                                </span>
                            </div>
                            <div id="liveQrBody" style="text-align:center;">
                                <img id="liveQrImg" src="<?= e($previewBankQr) ?>" alt="Mã QR thanh toán" style="width:168px;height:168px;object-fit:contain;border-radius:10px;border:1px solid var(--border);background:#fff;padding:6px;margin:0 auto 8px;">
                                <div id="liveQrAccountInfo" style="font-size:12.5px;color:var(--navy-900);font-weight:600;margin-bottom:4px;"></div>
                                <div style="font-size:12.5px;color:var(--text-muted);margin-bottom:8px;">
                                    Số tiền: <strong id="liveQrAmount" style="color:var(--gold-600);">0 đ</strong>
                                </div>
                            </div>
                            <div id="liveQrExpiredMsg" style="display:none;text-align:center;padding:10px 8px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;margin-bottom:8px;font-size:12.5px;color:#b91c1c;">
                                Phiên mã QR đã hết hạn.
                                <button type="button" id="liveQrRefreshBtn" class="btn btn-outline btn-sm" style="margin-top:6px;">Tạo lại phiên QR</button>
                            </div>
                            <div style="background:var(--bg-ivory);border:1px dashed var(--gold-500);border-radius:8px;padding:8px 10px;text-align:left;">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:4px;">
                                    <span style="font-size:11.5px;color:var(--text-muted);font-weight:600;">Nội dung chuyển khoản:</span>
                                    <button type="button" class="btn btn-outline btn-sm" data-copy-target="#liveTransferContent" style="padding:2px 8px;font-size:11.5px;">Sao chép</button>
                                </div>
                                <div id="liveTransferContent" style="font-size:12px;font-weight:700;color:var(--navy-900);word-break:break-word;"></div>
                            </div>
                        </div>

                        <div class="form-group">
                            <input type="text" name="note" class="form-control" placeholder="Ghi chú (tùy chọn)">
                        </div>

                        <?php if (!current_user()): ?>
                            <div style="margin-bottom:12px;padding:10px 12px;border-radius:var(--radius-sm);background:var(--bg-ivory);border:1px solid var(--border);font-size:12.5px;color:var(--text-muted);">
                                Bạn cần <a href="<?= url('login.php') ?>" style="color:var(--gold-600);font-weight:700;text-decoration:underline;">đăng nhập</a> để hoàn tất đặt sân.
                            </div>
                        <?php endif; ?>

                        <button type="submit" id="submitSlotBookingBtn" class="btn btn-gold btn-lg" style="width:100%;" disabled>
                            Đặt sân ngay
                        </button>
                    </form>
                <?php endif; ?>

                <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--border);font-size:13px;color:var(--text-muted);display:flex;flex-direction:column;gap:6px;">
                    <div><strong>Hotline:</strong> <?= e($court['owner_phone'] ?: '1900 6868') ?></div>
                    <div><strong>Giờ mở cửa:</strong> 06:00 – 22:00 hằng ngày</div>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
