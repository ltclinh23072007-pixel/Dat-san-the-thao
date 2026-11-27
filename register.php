<?php
require_once __DIR__ . '/config/database.php';

if ($u = current_user()) {
    redirect('index.php');
}

$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = post('name');
    $email    = post('email');
    $phone    = post('phone');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');
    $agreed   = isset($_POST['agree_privacy']);

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
        $formError = 'Vui lòng nhập đầy đủ họ tên, email hợp lệ và số điện thoại.';
    } elseif (!$agreed) {
        $formError = 'Vui lòng đồng ý với Chính sách bảo vệ dữ liệu cá nhân để tiếp tục.';
    } elseif (
        strlen($password) < 8
        || !preg_match('/[A-Z]/', $password)
        || !preg_match('/[a-z]/', $password)
        || !preg_match('/[0-9]/', $password)
    ) {
        $formError = 'Mật khẩu chưa đủ mạnh: cần ít nhất 8 ký tự, gồm chữ hoa, chữ thường và chữ số.';
    } elseif ($password !== $confirm) {
        $formError = 'Mật khẩu nhập lại chưa đúng, vui lòng kiểm tra lại.';
    } else {
        $check = db()->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $check->execute([':email' => $email]);
        if ($check->fetchColumn()) {
            $formError = 'Email này đã được đăng ký. Vui lòng dùng email khác.';
        } else {
            $stmt = db()->prepare(
                "INSERT INTO users (name, email, password, phone, role, is_active)
                 VALUES (:name, :email, :password, :phone, 'customer', 1)"
            );
            $stmt->execute([
                ':name'     => $name,
                ':email'    => $email,
                ':password' => password_hash($password, PASSWORD_BCRYPT),
                ':phone'    => $phone,
            ]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) db()->lastInsertId();
            flash('success', 'Đăng ký tài khoản thành công. Chào mừng bạn đến với SportBook!');
            redirect('index.php');
        }
    }
}

$pageTitle  = 'Đăng ký tài khoản';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-split-wrap">
    <div class="auth-hero-panel">
        <div>
            <h1 style="font-size:36px;color:var(--text-light);margin-bottom:14px;">
                Khởi tạo tài khoản SportBook ngay hôm nay
            </h1>
            <p style="color:var(--text-light-muted);font-size:15.5px;max-width:480px;margin:0;">
                Trải nghiệm đặt sân nhanh chóng trên toàn quốc, lưu địa điểm yêu thích, lập đội bóng và tổ chức giải đấu chuyên nghiệp.
            </p>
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

            <h2 style="font-size:24px;margin-bottom:6px;text-align:center;">Đăng ký thành viên</h2>
            <p style="text-align:center;color:var(--text-muted);font-size:14px;margin:0 0 22px;">
                Điền thông tin bên dưới để tạo tài khoản mới.
            </p>

            <?php if ($formError): ?>
                <div class="alert alert-error" style="margin-bottom:16px;">
                    <span><?= e($formError) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= url('register.php') ?>" method="post" id="registerForm" novalidate>
                <div class="form-group">
                    <label class="form-label" for="regName">Họ và tên / Tên tổ chức</label>
                    <input type="text" id="regName" name="name" class="form-control" required value="<?= e(post('name')) ?>" placeholder="Nguyễn Minh An">
                </div>

                <div class="form-group">
                    <label class="form-label" for="regEmail">Email</label>
                    <input type="email" id="regEmail" name="email" class="form-control" required value="<?= e(post('email')) ?>" placeholder="email@gmail.com">
                </div>

                <div class="form-group">
                    <label class="form-label" for="regPhone">Số điện thoại</label>
                    <input type="text" id="regPhone" name="phone" class="form-control" required value="<?= e(post('phone')) ?>" placeholder="0901234567">
                </div>

                <div class="form-group">
                    <label class="form-label" for="regPassword">Mật khẩu (tối thiểu 8 ký tự)</label>
                    <div class="password-wrap">
                        <input type="password" id="regPassword" name="password" class="form-control" required minlength="8" placeholder="Nhập mật khẩu">
                        <button type="button" class="password-toggle" data-toggle-password="regPassword" aria-label="Hiện mật khẩu">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <div class="pw-strength" id="pwStrengthBox" style="display:none;">
                        <div class="pw-bars">
                            <span class="pw-bar" id="pwBar1"></span>
                            <span class="pw-bar" id="pwBar2"></span>
                            <span class="pw-bar" id="pwBar3"></span>
                        </div>
                        <div class="pw-hint" id="pwHintText"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="regConfirm">Xác nhận mật khẩu</label>
                    <div class="password-wrap">
                        <input type="password" id="regConfirm" name="password_confirm" class="form-control" required minlength="8" placeholder="Nhập lại mật khẩu">
                        <button type="button" class="password-toggle" data-toggle-password="regConfirm" aria-label="Hiện mật khẩu">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <div class="field-feedback" id="pwConfirmFeedback"></div>
                </div>

                <div class="form-group">
                    <label class="checkbox-item">
                        <input type="checkbox" name="agree_privacy" value="1" required>
                        <span>Tôi đồng ý với <a href="<?= url('privacy.php') ?>" style="color:var(--gold-600);font-weight:600;text-decoration:underline;">Chính sách bảo vệ dữ liệu cá nhân</a></span>
                    </label>
                </div>

                <button type="submit" class="btn btn-gold btn-lg" style="width:100%;margin-top:6px;">Tạo tài khoản</button>
            </form>

            <p style="text-align:center;font-size:14px;color:var(--text-muted);margin:20px 0 0;">
                Đã có tài khoản? <a href="<?= url('login.php') ?>" style="color:var(--gold-600);font-weight:600;">Đăng nhập</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
