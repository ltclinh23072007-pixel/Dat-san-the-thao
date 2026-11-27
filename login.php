<?php
require_once __DIR__ . '/config/database.php';

if ($u = current_user()) {
    if ($u['role'] === 'admin') redirect('admin/dashboard.php');
    if ($u['role'] === 'owner') redirect('owner/dashboard.php');
    redirect('index.php');
}

$loginNotice = $_SESSION['login_notice'] ?? '';
unset($_SESSION['login_notice']);

$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = post('email');
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $formError = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $formError = 'Email hoặc mật khẩu không chính xác.';
        } elseif ((int) $user['is_active'] !== 1) {
            $formError = 'Tài khoản này đang bị tạm khóa. Vui lòng liên hệ quản trị viên.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            flash('success', 'Đăng nhập thành công. Xin chào ' . $user['name'] . '!');

            if ($user['role'] === 'admin') redirect('admin/dashboard.php');
            if ($user['role'] === 'owner') redirect('owner/dashboard.php');

            $next = $_SESSION['redirect_after_login'] ?? '';
            unset($_SESSION['redirect_after_login']);
            if ($next && strpos($next, 'login.php') === false && strpos($next, 'register.php') === false) {
                header('Location: ' . $next);
                exit;
            }
            redirect('index.php');
        }
    }
}

$pageTitle  = 'Đăng nhập';
$activePage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-split-wrap">
    <div class="auth-hero-panel">
        <div>
            <h1 style="font-size:36px;color:var(--text-light);margin-bottom:14px;">
                Nền tảng Đặt sân, Đội bóng &amp; Giải đấu Thể thao
            </h1>
            <p style="color:var(--text-light-muted);font-size:15.5px;max-width:480px;margin:0;">
                Đồng bộ dữ liệu tức thì giữa người chơi, ban tổ chức giải đấu và chủ cụm sân trên toàn quốc.
            </p>

            <div class="auth-feature-list">
                <div class="auth-feature-item">
                    <strong>1. Đặt sân theo thời gian thực</strong>
                    <span>Chọn nhiều khung giờ liên tiếp, tự động tính tiền và chống trùng lịch tuyệt đối.</span>
                </div>
                <div class="auth-feature-item">
                    <strong>2. Tổ chức &amp; Điều hành Giải đấu</strong>
                    <span>Khởi tạo giải đấu, thiết lập thể thức, giải thưởng và duyệt đội đăng ký tham dự.</span>
                </div>
                <div class="auth-feature-item">
                    <strong>3. Hóa đơn điện tử &amp; Bảo mật dữ liệu</strong>
                    <span>Xuất hóa đơn qua email minh bạch và tuân thủ bảo vệ dữ liệu cá nhân.</span>
                </div>
            </div>
        </div>

        <div style="font-size:13px;color:var(--text-light-muted);margin-top:32px;">
            &copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>
        </div>
    </div>

    <div class="auth-form-panel">
        <div class="auth-form-inner">
            <div class="auth-brand">
                <img src="<?= asset('images/logo-sportbook.png') ?>" alt="<?= e(SITE_NAME) ?>" class="brand-logo-img"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';">
                <span class="brand-logo-fallback" style="display:none;">
                    <svg width="30" height="30" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <rect x="2" y="2" width="28" height="28" rx="8" stroke="#C5A059" stroke-width="2"/>
                        <path d="M9 22L16 9L23 22" stroke="#C5A059" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="16" cy="18" r="2.2" fill="#C5A059"/>
                    </svg>
                    <span>Sport<strong style="color:#C5A059">Book</strong></span>
                </span>
            </div>

            <h2 style="font-size:24px;margin-bottom:6px;text-align:center;">Đăng nhập tài khoản</h2>
            <p style="text-align:center;color:var(--text-muted);font-size:14px;margin:0 0 22px;">
                Chào mừng bạn quay trở lại hệ thống SportBook.
            </p>

            <?php if ($loginNotice): ?>
                <div class="alert alert-success" style="margin-bottom:16px;background:var(--info-bg);color:var(--info);border-color:#BFDBFE;">
                    <span><?= e($loginNotice) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($formError): ?>
                <div class="alert alert-error" style="margin-bottom:16px;">
                    <span><?= e($formError) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= url('login.php') ?>" method="post">
                <div class="form-group">
                    <label class="form-label" for="loginEmail">Email</label>
                    <input type="email" id="loginEmail" name="email" class="form-control" required
                           value="<?= e(post('email')) ?>" placeholder="email@sportbook.vn">
                </div>

                <div class="form-group">
                    <label class="form-label" for="loginPassword">Mật khẩu</label>
                    <div class="password-wrap">
                        <input type="password" id="loginPassword" name="password" class="form-control" required placeholder="Nhập mật khẩu">
                        <button type="button" class="password-toggle" data-toggle-password="loginPassword" aria-label="Hiện mật khẩu">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-gold btn-lg" style="width:100%;margin-top:6px;">Đăng nhập</button>
            </form>

            <p style="text-align:center;font-size:14px;color:var(--text-muted);margin:20px 0 0;">
                Chưa có tài khoản? <a href="<?= url('register.php') ?>" style="color:var(--gold-600);font-weight:600;">Đăng ký ngay</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
