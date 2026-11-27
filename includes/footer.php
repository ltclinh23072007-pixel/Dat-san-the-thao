<?php
/**
 * SportBook — Footer doanh nghiệp, thanh Cookie & Hỗ trợ trực tuyến
 */
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="<?= url('index.php') ?>" class="brand-logo">
                <img src="<?= asset('images/logo-sportbook.png') ?>" alt="<?= e(SITE_NAME) ?>" class="brand-logo-img footer-logo-img"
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
            <p class="footer-desc" style="margin-top:14px;">
                Nền tảng đặt sân thể thao &amp; tổ chức giải đấu toàn quốc. Lịch trống theo thời gian thực,
                giá niêm yết minh bạch và kết nối cộng đồng câu lạc bộ.
            </p>
        </div>

        <div>
            <h4 class="footer-heading">Dịch vụ</h4>
            <ul class="footer-links">
                <li><a href="<?= url('courts.php?category=casual') ?>">Đặt sân chơi thường ngày</a></li>
                <li><a href="<?= url('courts.php?category=tournament') ?>">Thuê sân tổ chức giải</a></li>
                <li><a href="<?= url('tournaments.php') ?>">Giải đấu đang mở</a></li>
                <li><a href="<?= url('teams.php') ?>">Quản lý đội bóng</a></li>
            </ul>
        </div>

        <div>
            <h4 class="footer-heading">Pháp lý &amp; Hỗ trợ</h4>
            <ul class="footer-links">
                <li><a href="<?= url('privacy.php') ?>">Bảo vệ dữ liệu cá nhân</a></li>
                <li><a href="<?= url('courts.php?category=casual&sport=cau_long') ?>">Cầu lông &amp; Pickleball</a></li>
                <li><a href="<?= url('courts.php?category=casual&sport=tennis') ?>">Tennis &amp; Bóng đá</a></li>
                <li><a href="<?= url('courts.php?category=casual&sport=bong_ro') ?>">Bóng rổ &amp; Bóng chuyền</a></li>
            </ul>
        </div>

        <div>
            <h4 class="footer-heading">Liên hệ</h4>
            <ul class="footer-contact">
                <li>Hotline: <strong>1900 6868</strong></li>
                <li>Email: <strong>support@sportbook.vn</strong></li>
                <li>Giờ mở cửa: <strong>06:00 – 22:00</strong></li>
                <li>Phạm vi: <strong>Toàn quốc</strong></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. Bảo lưu mọi quyền.</span>
            <span><a href="<?= url('privacy.php') ?>">Chính sách bảo vệ dữ liệu cá nhân</a></span>
        </div>
    </div>
</footer>

<!-- Thanh thông báo Cookie -->
<div class="cookie-banner" id="cookieBanner" role="dialog" aria-label="Thông báo Cookie" style="display:none;">
    <div class="container cookie-inner">
        <p class="cookie-text">
            <strong>SportBook</strong> sử dụng cookie thiết yếu để duy trì phiên đăng nhập, bảo mật tài khoản và lưu tùy chọn tìm sân theo vị trí của bạn.
            <a href="<?= url('privacy.php') ?>" style="color:var(--gold-500);text-decoration:underline;margin-left:6px;">Xem chính sách</a>
        </p>
        <div class="cookie-actions">
            <button type="button" class="btn btn-gold btn-sm" id="acceptCookieBtn">Chấp nhận</button>
            <button type="button" class="btn btn-outline-light btn-sm" id="closeCookieBtn">Đóng</button>
        </div>
    </div>
</div>

<!-- Khung Chat Hỗ trợ SportBook (Nút icon gọn gàng) -->
<div class="chat-widget" id="chatWidget" data-api="<?= url('api/chat-support.php') ?>">
    <button type="button" class="chat-fab chat-fab-icon" id="chatToggleBtn" aria-label="Hỗ trợ SportBook" title="Hỗ trợ SportBook">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
        </svg>
    </button>

    <div class="chat-panel" id="chatPanel" aria-hidden="true">
        <div class="chat-header">
            <div>
                <div class="chat-title">Hỗ trợ SportBook</div>
                <div class="chat-subtitle">Tư vấn đặt sân, giải đấu &amp; hóa đơn</div>
            </div>
            <button type="button" class="chat-close" id="chatCloseBtn" aria-label="Đóng">&times;</button>
        </div>

        <div class="chat-messages" id="chatMessages">
            <div class="chat-msg chat-msg-bot">
                <div class="chat-bubble">
                    Xin chào! Tôi có thể hỗ trợ bạn về <em>cách đặt sân</em>, <em>giá thuê</em>, <em>thuê sân tổ chức giải</em>, <em>hóa đơn</em> hoặc <em>bảo vệ dữ liệu cá nhân</em>.
                </div>
            </div>
        </div>

        <div class="chat-quick-replies">
            <button type="button" class="chat-chip" data-q="cách đặt sân">Cách đặt sân</button>
            <button type="button" class="chat-chip" data-q="thuê sân tổ chức giải">Thuê sân giải</button>
            <button type="button" class="chat-chip" data-q="hóa đơn thanh toán">Hóa đơn</button>
            <button type="button" class="chat-chip" data-q="bảo vệ dữ liệu cá nhân">Dữ liệu cá nhân</button>
        </div>

        <form class="chat-form" id="chatForm">
            <input type="text" id="chatInput" class="chat-input" placeholder="Nhập câu hỏi của bạn..." autocomplete="off">
            <button type="submit" class="btn btn-gold btn-sm">Gửi</button>
        </form>
    </div>
</div>

<script>window.DB_VN_LOCATIONS = <?= json_encode(province_ward_map(), JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= asset('js/vn-locations.js') ?>?v=<?php echo time(); ?>"></script>
<script src="<?= asset('js/main.js') ?>?v=<?php echo time(); ?>"></script>
<script src="<?= asset('js/motion.js') ?>?v=<?php echo time(); ?>"></script>
</body>
</html>
