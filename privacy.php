<?php
require_once __DIR__ . '/config/database.php';

$pageTitle  = 'Chính sách bảo vệ dữ liệu cá nhân';
$activePage = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width:860px;">
        <div class="section-header" style="margin-bottom:28px;">
            <div>
                <div class="section-eyebrow">Tuân thủ pháp luật Việt Nam</div>
                <h1 class="section-title">Chính sách Bảo vệ Dữ liệu Cá nhân</h1>
                <p class="section-desc">SportBook cam kết bảo mật và xử lý dữ liệu cá nhân minh bạch theo quy định pháp luật hiện hành.</p>
            </div>
        </div>

        <div class="card" style="display:flex;flex-direction:column;gap:20px;">
            <div>
                <h2 style="font-size:18px;margin-bottom:8px;">1. Dữ liệu cá nhân được thu thập</h2>
                <p style="margin:0;color:var(--text-muted);">
                    Khi đăng ký tài khoản hoặc đặt sân trên SportBook, hệ thống chỉ thu thập các thông tin cần thiết gồm:
                    <strong>Họ tên, Địa chỉ Email, Số điện thoại</strong> và <strong>Tọa độ vị trí (GPS)</strong> khi bạn chủ động bấm cho phép tìm sân gần đây.
                </p>
            </div>

            <div>
                <h2 style="font-size:18px;margin-bottom:8px;">2. Mục đích sử dụng</h2>
                <p style="margin:0;color:var(--text-muted);">
                    Thông tin được dùng duy nhất để xác nhận lịch đặt sân, gửi hóa đơn điện tử qua email, quản lý đội bóng/giải đấu và gợi ý địa điểm thể thao gần vị trí người dùng. SportBook tuyệt đối không bán hoặc chia sẻ dữ liệu cá nhân cho bên thứ ba trái phép.
                </p>
            </div>

            <div>
                <h2 style="font-size:18px;margin-bottom:8px;">3. Quyền của chủ thể dữ liệu</h2>
                <p style="margin:0;color:var(--text-muted);">
                    Bạn có toàn quyền xem, chỉnh sửa thông tin cá nhân, rút lại sự đồng ý chia sẻ vị trí hoặc yêu cầu xóa tài khoản trực tiếp tại trang
                    <a href="<?= url('profile.php') ?>" style="color:var(--gold-600);font-weight:600;">Hồ sơ cá nhân</a>.
                </p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
