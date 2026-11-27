<?php
require_once __DIR__ . '/config/database.php';

$user = require_login();
$uid  = (int) $user['id'];

$savedCourtsStmt = db()->prepare(
    "SELECT c.*
     FROM saved_items s
     JOIN courts c ON c.id = s.item_id
     WHERE s.user_id = :uid AND s.item_type = 'court'
     ORDER BY s.created_at DESC"
);
$savedCourtsStmt->execute([':uid' => $uid]);
$savedCourts = $savedCourtsStmt->fetchAll();

$savedToursStmt = db()->prepare(
    "SELECT t.*, c.name AS court_name
     FROM saved_items s
     JOIN tournaments t ON t.id = s.item_id
     LEFT JOIN courts c ON c.id = t.court_id
     WHERE s.user_id = :uid AND s.item_type = 'tournament'
     ORDER BY s.created_at DESC"
);
$savedToursStmt->execute([':uid' => $uid]);
$savedTournaments = $savedToursStmt->fetchAll();

$pageTitle  = 'Mục đã lưu';
$activePage = 'saved';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Danh sách quan tâm</div>
                <h1 class="section-title">Sân &amp; Giải đấu đã lưu</h1>
            </div>
        </div>

        <h2 style="font-size:20px;margin-bottom:16px;">Sân đã lưu (<?= count($savedCourts) ?>)</h2>
        <?php if (empty($savedCourts)): ?>
            <div class="card" style="margin-bottom:32px;">
                <p style="margin:0;color:var(--text-muted);">Bạn chưa lưu sân nào. <a href="<?= url('courts.php') ?>" style="color:var(--gold-600);font-weight:600;">Tìm sân ngay</a></p>
            </div>
        <?php else: ?>
            <div class="grid-12" style="margin-bottom:40px;">
                <?php foreach ($savedCourts as $c): ?>
                    <div class="col-4">
                        <div class="court-card" style="height:100%;">
                            <div>
                                <div class="court-card-media">
                                    <img src="<?= media_url($c['image_url']) ?>" alt="<?= e($c['name']) ?>">
                                    <button type="button" class="btn-save is-saved"
                                            data-save-type="court" data-save-id="<?= (int) $c['id'] ?>"
                                            data-save-api="<?= url('api/toggle-save.php') ?>" title="Bỏ lưu">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3H7c-1.1 0-2 .9-2 2v16l7-3 7 3V5c0-1.1-.9-2-2-2z"/></svg>
                                    </button>
                                </div>
                                <?= sport_badge($c['sport_type']) ?>
                                <h3 class="court-card-title"><?= e($c['name']) ?></h3>
                                <p class="court-card-meta"><?= e($c['location']) ?></p>
                            </div>
                            <a href="<?= url('court-detail.php?id=' . (int) $c['id']) ?>" class="btn btn-gold btn-sm" style="width:100%;">Đặt sân ngay</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 style="font-size:20px;margin-bottom:16px;">Giải đấu đã lưu (<?= count($savedTournaments) ?>)</h2>
        <?php if (empty($savedTournaments)): ?>
            <div class="card">
                <p style="margin:0;color:var(--text-muted);">Bạn chưa lưu giải đấu nào. <a href="<?= url('tournaments.php') ?>" style="color:var(--gold-600);font-weight:600;">Xem các giải đấu</a></p>
            </div>
        <?php else: ?>
            <div class="grid-12">
                <?php foreach ($savedTournaments as $t): ?>
                    <div class="col-4">
                        <div class="court-card" style="height:100%;">
                            <div>
                                <div class="court-card-media">
                                    <img src="<?= media_url($t['banner_url'], 'assets/images/courts/tournament-cup.jpg') ?>" alt="<?= e($t['name']) ?>">
                                    <button type="button" class="btn-save is-saved"
                                            data-save-type="tournament" data-save-id="<?= (int) $t['id'] ?>"
                                            data-save-api="<?= url('api/toggle-save.php') ?>" title="Bỏ lưu">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3H7c-1.1 0-2 .9-2 2v16l7-3 7 3V5c0-1.1-.9-2-2-2z"/></svg>
                                    </button>
                                </div>
                                <?= sport_badge($t['sport_type']) ?>
                                <h3 class="court-card-title"><?= e($t['name']) ?></h3>
                                <p class="court-card-meta"><?= e(date('d/m/Y', strtotime($t['start_date']))) ?> · <?= e($t['court_name'] ?: 'TP.HCM') ?></p>
                            </div>
                            <a href="<?= url('tournament-detail.php?id=' . (int) $t['id']) ?>" class="btn btn-navy btn-sm" style="width:100%;">Xem giải đấu</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
