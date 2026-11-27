<?php
require_once dirname(__DIR__) . '/config/database.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'save_user') {
        $uid      = (int) post('user_id');
        $name     = post('name');
        $email    = post('email');
        $phone    = post('phone');
        $role     = in_array(post('role'), ['customer', 'owner', 'admin'], true) ? post('role') : 'customer';
        $isActive = (int) post('is_active', '1') === 1 ? 1 : 0;
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Vui lòng nhập họ tên và email hợp lệ.');
        } elseif ($uid > 0) {
            if ($password !== '') {
                $stmt = db()->prepare(
                    'UPDATE users SET name = :name, email = :email, phone = :phone, role = :role, is_active = :active, password = :pass WHERE id = :id'
                );
                $stmt->execute([
                    ':name'   => $name,
                    ':email'  => $email,
                    ':phone'  => $phone,
                    ':role'   => $role,
                    ':active' => $isActive,
                    ':pass'   => password_hash($password, PASSWORD_BCRYPT),
                    ':id'     => $uid,
                ]);
            } else {
                $stmt = db()->prepare(
                    'UPDATE users SET name = :name, email = :email, phone = :phone, role = :role, is_active = :active WHERE id = :id'
                );
                $stmt->execute([
                    ':name'   => $name,
                    ':email'  => $email,
                    ':phone'  => $phone,
                    ':role'   => $role,
                    ':active' => $isActive,
                    ':id'     => $uid,
                ]);
            }
            flash('success', 'Đã cập nhật thông tin tài khoản.');
        } else {
            if (strlen($password) < 6) {
                flash('error', 'Mật khẩu tạo mới phải có ít nhất 6 ký tự.');
            } else {
                $check = db()->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
                $check->execute([':email' => $email]);
                if ($check->fetchColumn()) {
                    flash('error', 'Email này đã tồn tại trên hệ thống.');
                } else {
                    $stmt = db()->prepare(
                        'INSERT INTO users (name, email, password, phone, role, is_active) VALUES (:name, :email, :pass, :phone, :role, :active)'
                    );
                    $stmt->execute([
                        ':name'   => $name,
                        ':email'  => $email,
                        ':pass'   => password_hash($password, PASSWORD_BCRYPT),
                        ':phone'  => $phone,
                        ':role'   => $role,
                        ':active' => $isActive,
                    ]);
                    flash('success', 'Đã tạo tài khoản mới thành công.');
                }
            }
        }
        redirect('admin/users.php');
    }

    if ($action === 'delete_user') {
        $uid = (int) post('user_id');
        if ($uid === (int) $admin['id']) {
            flash('error', 'Không thể tự xóa tài khoản quản trị đang đăng nhập.');
        } else {
            $stmt = db()->prepare('DELETE FROM users WHERE id = :id');
            $stmt->execute([':id' => $uid]);
            flash('success', 'Đã xóa tài khoản khỏi hệ thống.');
        }
        redirect('admin/users.php');
    }
}

$editUser = null;
if ($editId = (int) get('edit')) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $editId]);
    $editUser = $stmt->fetch() ?: null;
}

$users = db()->query('SELECT * FROM users ORDER BY FIELD(role, "admin", "owner", "customer"), id DESC')->fetchAll();

$panelRole  = 'admin';
$activeMenu = 'users';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý tài khoản | <?= e(SITE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?php echo time(); ?>">
</head>
<body class="panel-body">
<div class="panel-layout">
    <?php require dirname(__DIR__) . '/includes/admin_sidebar.php'; ?>

    <main class="panel-main">
        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>" style="margin-bottom:20px;">
                <span><?= e($f['message']) ?></span>
                <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endforeach; ?>

        <div class="panel-header">
            <div>
                <div class="section-eyebrow">Quản trị hệ thống</div>
                <h1 class="section-title">Quản lý tài khoản (Khách / Chủ sân / Admin)</h1>
            </div>
            <?php if ($editUser): ?>
                <a href="<?= url('admin/users.php') ?>" class="btn btn-outline">+ Thêm tài khoản</a>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-bottom:28px;">
            <h2 style="font-size:18px;margin-bottom:18px;">
                <?= $editUser ? 'Cập nhật tài khoản: ' . e($editUser['name']) : 'Thêm tài khoản mới' ?>
            </h2>
            <form method="post">
                <input type="hidden" name="action" value="save_user">
                <input type="hidden" name="user_id" value="<?= (int) ($editUser['id'] ?? 0) ?>">

                <div class="grid-12" style="gap:16px;">
                    <div class="col-4">
                        <label class="form-label">Họ và tên</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($editUser['name'] ?? '') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required value="<?= e($editUser['email'] ?? '') ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control" value="<?= e($editUser['phone'] ?? '') ?>">
                    </div>

                    <div class="col-4">
                        <label class="form-label">Vai trò</label>
                        <select name="role" class="form-control">
                            <option value="customer" <?= ($editUser['role'] ?? '') === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
                            <option value="owner" <?= ($editUser['role'] ?? '') === 'owner' ? 'selected' : '' ?>>Chủ sân</option>
                            <option value="admin" <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Quản trị viên</option>
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label">Trạng thái</label>
                        <select name="is_active" class="form-control">
                            <option value="1" <?= ((int) ($editUser['is_active'] ?? 1)) === 1 ? 'selected' : '' ?>>Đang hoạt động</option>
                            <option value="0" <?= ((int) ($editUser['is_active'] ?? 1)) === 0 ? 'selected' : '' ?>>Tạm khóa</option>
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label"><?= $editUser ? 'Mật khẩu mới (bỏ trống nếu giữ nguyên)' : 'Mật khẩu (tối thiểu 6 ký tự)' ?></label>
                        <input type="password" name="password" class="form-control" <?= $editUser ? '' : 'required minlength="6"' ?>>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-gold"><?= $editUser ? 'Lưu cập nhật' : 'Tạo tài khoản' ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Họ tên &amp; Email</th>
                        <th>Số điện thoại</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?= (int) $u['id'] ?></td>
                            <td>
                                <strong><?= e($u['name']) ?></strong>
                                <div style="font-size:12.5px;color:var(--text-muted);"><?= e($u['email']) ?></div>
                            </td>
                            <td><?= e($u['phone'] ?? '—') ?></td>
                            <td><span class="sport-tag sport-tag-pickleball"><?= e(role_label($u['role'])) ?></span></td>
                            <td>
                                <?= (int) $u['is_active'] === 1 ? '<span class="badge badge-completed">Hoạt động</span>' : '<span class="badge badge-cancelled">Bị khóa</span>' ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:8px;">
                                    <a href="<?= url('admin/users.php?edit=' . (int) $u['id']) ?>" class="btn btn-outline btn-sm">Sửa</a>
                                    <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                                        <form method="post" onsubmit="return confirm('Xóa tài khoản <?= e($u['email']) ?>?');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Xóa</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
