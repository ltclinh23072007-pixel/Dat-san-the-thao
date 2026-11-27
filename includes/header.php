<?php
/**
 * SportBook — Header 1 hàng duy nhất, tối giản và đồng bộ thương hiệu
 */
$currentUser = current_user();
$pageTitle   = isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME . ' — ' . SITE_SLOGAN;
$activePage  = $activePage ?? '';
$extraHead   = $extraHead ?? '';
$flashes     = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?= asset('css/motion.css') ?>?v=<?php echo time(); ?>">
    <?= $extraHead ?>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= url('index.php') ?>" class="brand-logo" aria-label="<?= e(SITE_NAME) ?>">
            <img src="<?= asset('images/logo-sportbook.png') ?>" alt="<?= e(SITE_NAME) ?>" class="brand-logo-img"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';">
            <span class="brand-logo-fallback" style="display:none;">
                <svg width="32" height="32" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <rect x="2" y="2" width="28" height="28" rx="8" stroke="#C5A059" stroke-width="2"/>
                    <path d="M9 22L16 9L23 22" stroke="#C5A059" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="16" cy="18" r="2.2" fill="#C5A059"/>
                </svg>
                <span>Sport<strong style="color:#C5A059">Book</strong></span>
            </span>
        </a>

        <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-label="Mở menu">
            <span></span><span></span><span></span>
        </button>

        <nav class="site-nav" id="siteNav">
            <a href="<?= url('index.php') ?>" class="nav-link <?= $activePage === 'home' ? 'is-active' : '' ?>">Trang chủ</a>
            <a href="<?= url('courts.php?category=casual') ?>" class="nav-link <?= $activePage === 'casual' ? 'is-active' : '' ?>">Đặt sân chơi</a>
            <a href="<?= url('courts.php?category=tournament') ?>" class="nav-link <?= $activePage === 'tournament-venues' ? 'is-active' : '' ?>">Sân tổ chức giải</a>
            <a href="<?= url('tournaments.php') ?>" class="nav-link <?= $activePage === 'tournaments' ? 'is-active' : '' ?>">Giải đấu</a>
            <a href="<?= url('teams.php') ?>" class="nav-link <?= $activePage === 'teams' ? 'is-active' : '' ?>">Đội bóng</a>
            <a href="<?= url('saved.php') ?>" class="nav-link <?= $activePage === 'saved' ? 'is-active' : '' ?>">Đã lưu</a>

            <?php if (!$currentUser): ?>
                <div class="nav-actions">
                    <a href="<?= url('login.php') ?>" class="btn btn-gold btn-sm">Đăng nhập</a>
                </div>
            <?php else: ?>
                <div class="user-dropdown" id="userDropdown">
                    <button type="button" class="user-trigger" aria-expanded="false">
                        <span class="user-avatar"><?= e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                        <span class="user-name"><?= e($currentUser['name']) ?></span>
                        <svg width="14" height="14" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="dropdown-menu">
                        <a href="<?= url('my-bookings.php') ?>" class="dropdown-item">Lịch của tôi</a>
                        <a href="<?= url('disputes.php') ?>" class="dropdown-item">Khiếu nại &amp; Hỗ trợ</a>
                        <?php if ($currentUser['role'] === 'admin'): ?>
                            <a href="<?= url('admin/dashboard.php') ?>" class="dropdown-item">Không gian quản lý</a>
                        <?php elseif ($currentUser['role'] === 'owner'): ?>
                            <a href="<?= url('owner/dashboard.php') ?>" class="dropdown-item">Không gian quản lý</a>
                        <?php endif; ?>
                        <a href="<?= url('profile.php') ?>" class="dropdown-item">Hồ sơ cá nhân</a>
                        <div class="dropdown-divider"></div>
                        <a href="<?= url('logout.php') ?>" class="dropdown-item text-danger">Đăng xuất</a>
                    </div>
                </div>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flashes): ?>
<div class="flash-stack" id="flashStack" aria-live="polite">
    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> toast-alert">
            <span><?= e($f['message']) ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Đóng">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Hộp thoại hỏi định vị GPS ở giữa màn hình (tự ẩn sau khi xác nhận) -->
<div class="gps-modal-overlay" id="gpsModalOverlay" role="dialog" aria-modal="true" aria-label="Xác nhận vị trí GPS" style="display:none;">
    <div class="gps-modal-card">
        <h3 style="font-size:18px;margin-bottom:8px;">Tìm sân gần vị trí của bạn</h3>
        <p style="font-size:14px;color:var(--text-muted);margin:0 0 20px;">
            Cho phép SportBook xác định vị trí GPS hiện tại để gợi ý các sân thể thao gần bạn nhất?
        </p>
        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button type="button" class="btn btn-outline btn-sm" id="gpsDismissBtn">Để sau</button>
            <button type="button" class="btn btn-gold btn-sm" id="gpsConfirmBtn" data-gps-btn>Cho phép</button>
        </div>
    </div>
</div>
