<?php
require_once __DIR__ . '/config/database.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'update_profile') {
        $name  = post('name');
        $phone = post('phone');
        if ($name === '' || $phone === '') {
            flash('error', 'Họ tên và số điện thoại không được để trống.');
        } else {
            $stmt = db()->prepare('UPDATE users SET name = :name, phone = :phone WHERE id = :id');
            $stmt->execute([
                ':name'  => $name,
                ':phone' => $phone,
                ':id'    => (int) $user['id'],
            ]);
            flash('success', 'Đã cập nhật thông tin hồ sơ.');
        }
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $currentPass = (string) ($_POST['current_password'] ?? '');
        $newPass     = (string) ($_POST['new_password'] ?? '');
        $confirmPass = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPass, $user['password'])) {
            flash('error', 'Mật khẩu hiện tại không đúng.');
        } elseif (strlen($newPass) < 6) {
            flash('error', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
        } elseif ($newPass !== $confirmPass) {
            flash('error', 'Xác nhận mật khẩu mới không khớp.');
        } else {
            $stmt = db()->prepare('UPDATE users SET password = :pass WHERE id = :id');
            $stmt->execute([
                ':pass' => password_hash($newPass, PASSWORD_BCRYPT),
                ':id'   => (int) $user['id'],
            ]);
            flash('success', 'Đổi mật khẩu thành công.');
        }
        redirect('profile.php');
    }

    if ($action === 'delete_account') {
        if ($user['role'] === 'admin') {
            flash('error', 'Không thể tự xóa tài khoản quản trị viên tại đây.');
            redirect('profile.php');
        }
        $stmt = db()->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => (int) $user['id']]);
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('success', 'Tài khoản và dữ liệu cá nhân của bạn đã được xóa khỏi hệ thống.');
        redirect('index.php');
    }
}

$pageTitle  = 'Hồ sơ cá nhân';
$activePage = 'profile';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Tài khoản SportBook</div>
                <h1 class="section-title">Hồ sơ cá nhân &amp; Quyền dữ liệu</h1>
            </div>
        </div>

        <div class="grid-12">
            <div class="col-6">
                <div class="card">
                    <h2 style="font-size:19px;margin-bottom:18px;">Thông tin cơ bản</h2>
                    <form action="<?= url('profile.php') ?>" method="post">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="form-group">
                            <label class="form-label">Email đăng nhập</label>
                            <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="profName">Họ và tên</label>
                            <input type="text" id="profName" name="name" class="form-control" required value="<?= e($user['name']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="profPhone">Số điện thoại</label>
                            <input type="text" id="profPhone" name="phone" class="form-control" required value="<?= e($user['phone'] ?? '') ?>">
                        </div>
                        <button type="submit" class="btn btn-gold">Lưu thay đổi</button>
                    </form>
                </div>
            </div>

            <div class="col-6">
                <div class="card" style="margin-bottom:24px;">
                    <h2 style="font-size:19px;margin-bottom:18px;">Đổi mật khẩu</h2>
                    <form action="<?= url('profile.php') ?>" method="post">
                        <input type="hidden" name="action" value="change_password">
                        <div class="form-group">
                            <label class="form-label" for="curPass">Mật khẩu hiện tại</label>
                            <div class="password-wrap">
                                <input type="password" id="curPass" name="current_password" class="form-control" required>
                                <button type="button" class="password-toggle" data-toggle-password="curPass" aria-label="Hiện mật khẩu">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="newPass">Mật khẩu mới (tối thiểu 6 ký tự)</label>
                            <div class="password-wrap">
                                <input type="password" id="newPass" name="new_password" class="form-control" required minlength="6">
                                <button type="button" class="password-toggle" data-toggle-password="newPass" aria-label="Hiện mật khẩu">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="cfmPass">Xác nhận mật khẩu mới</label>
                            <div class="password-wrap">
                                <input type="password" id="cfmPass" name="confirm_password" class="form-control" required minlength="6">
                                <button type="button" class="password-toggle" data-toggle-password="cfmPass" aria-label="Hiện mật khẩu">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-navy">Cập nhật mật khẩu</button>
                    </form>
                </div>

                <?php if ($user['role'] !== 'admin'): ?>
                <div class="card">
                    <h2 style="font-size:17px;margin-bottom:8px;">Quyền bảo vệ dữ liệu cá nhân</h2>
                    <p style="font-size:13.5px;color:var(--text-muted);margin:0 0 14px;">
                        Theo quy định bảo vệ dữ liệu cá nhân, bạn có quyền yêu cầu xóa vĩnh viễn tài khoản và thông tin liên quan khỏi hệ thống.
                    </p>
                    <form action="<?= url('profile.php') ?>" method="post" onsubmit="return confirm('Bạn chắc chắn muốn xóa vĩnh viễn tài khoản này?');">
                        <input type="hidden" name="action" value="delete_account">
                        <button type="submit" class="btn btn-danger-outline btn-sm">Xóa tài khoản &amp; dữ liệu của tôi</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
