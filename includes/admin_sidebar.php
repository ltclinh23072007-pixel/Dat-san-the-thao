<?php
/**
 * SportBook — Sidebar dùng chung cho khu vực Chủ sân (owner/) và Quản trị viên (admin/)
 * Flexbox chuẩn, luôn có nút "Về trang chủ" & "Đăng xuất" ở đáy sidebar.
 */
$panelRole   = $panelRole ?? 'owner';
$activeMenu  = $activeMenu ?? 'dashboard';
$currentUser = current_user();
$unreadNotif = 0;
try {
    if ($panelRole === 'admin') {
        $unreadNotif = (int) db()->query('SELECT COUNT(*) FROM notifications WHERE is_read = 0')->fetchColumn();
    } elseif ($currentUser) {
        $nStmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
        $nStmt->execute([':uid' => (int) $currentUser['id']]);
        $unreadNotif = (int) $nStmt->fetchColumn();
    }
} catch (Throwable $e) {
    $unreadNotif = 0;
}
?>
<aside class="panel-sidebar">
    <div class="sidebar-top">
        <a href="<?= url('index.php') ?>" class="brand-logo">
            <img src="<?= asset('images/logo-sportbook.png') ?>" alt="<?= e(SITE_NAME) ?>" class="brand-logo-img"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';">
            <span class="brand-logo-fallback" style="display:none;">
                <svg width="26" height="26" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <rect x="2" y="2" width="28" height="28" rx="8" stroke="#C5A059" stroke-width="2"/>
                    <path d="M9 22L16 9L23 22" stroke="#C5A059" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="16" cy="18" r="2.2" fill="#C5A059"/>
                </svg>
                <span>Sport<strong style="color:#C5A059">Book</strong></span>
            </span>
        </a>
        <div class="sidebar-role-badge">
            <?= $panelRole === 'admin' ? 'Quản trị hệ thống' : 'Cổng Chủ sân' ?>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($panelRole === 'owner'): ?>
            <a href="<?= url('owner/dashboard.php') ?>" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                <span>Tổng quan</span>
                <?php if ($unreadNotif > 0): ?>
                    <span class="badge badge-pending" style="margin-left:auto;"><?= $unreadNotif ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= url('owner/courts.php') ?>" class="sidebar-link <?= $activeMenu === 'courts' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><line x1="12" y1="5" x2="12" y2="19"/><line x1="3" y1="12" x2="21" y2="12"/></svg>
                <span>Quản lý sân &amp; giá</span>
            </a>
            <a href="<?= url('owner/bookings.php') ?>" class="sidebar-link <?= $activeMenu === 'bookings' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>Quản lý đặt sân</span>
            </a>
            <a href="<?= url('owner/disputes.php') ?>" class="sidebar-link <?= $activeMenu === 'disputes' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Khiếu nại &amp; Tranh chấp</span>
            </a>
        <?php else: ?>
            <a href="<?= url('admin/dashboard.php') ?>" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                <span>Tổng quan</span>
                <?php if ($unreadNotif > 0): ?>
                    <span class="badge badge-pending" style="margin-left:auto;"><?= $unreadNotif ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= url('admin/courts.php') ?>" class="sidebar-link <?= $activeMenu === 'courts' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><line x1="12" y1="5" x2="12" y2="19"/><line x1="3" y1="12" x2="21" y2="12"/></svg>
                <span>Quản lý sân</span>
            </a>
            <a href="<?= url('admin/bookings.php') ?>" class="sidebar-link <?= $activeMenu === 'bookings' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>Đơn đặt sân</span>
            </a>
            <a href="<?= url('admin/tournaments.php') ?>" class="sidebar-link <?= $activeMenu === 'tournaments' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                <span>Giải đấu</span>
            </a>
            <a href="<?= url('admin/teams.php') ?>" class="sidebar-link <?= $activeMenu === 'teams' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Đội bóng</span>
            </a>
            <a href="<?= url('admin/reviews.php') ?>" class="sidebar-link <?= $activeMenu === 'reviews' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <span>Đánh giá</span>
            </a>
            <a href="<?= url('admin/disputes.php') ?>" class="sidebar-link <?= $activeMenu === 'disputes' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <span>Khiếu nại &amp; Tranh chấp</span>
            </a>
            <a href="<?= url('admin/users.php') ?>" class="sidebar-link <?= $activeMenu === 'users' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M6 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/></svg>
                <span>Tài khoản</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-bottom">
        <div class="sidebar-user-info">
            <span class="user-avatar"><?= e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
            <div class="sidebar-user-meta">
                <strong><?= e($currentUser['name']) ?></strong>
                <span><?= e(role_label($currentUser['role'])) ?></span>
            </div>
        </div>
        <a href="<?= url('index.php') ?>" class="sidebar-link sidebar-link-ghost">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span>Về trang chủ</span>
        </a>
        <a href="<?= url('logout.php') ?>" class="sidebar-link sidebar-link-danger">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Đăng xuất</span>
        </a>
    </div>
</aside>
