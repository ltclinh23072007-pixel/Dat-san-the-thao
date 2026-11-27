<?php
require_once dirname(__DIR__) . '/config/database.php';

$admin = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'add_review') {
        $courtId    = (int) post('court_id');
        $authorName = post('author_name');
        $source     = in_array(post('source'), ['sportbook', 'google'], true) ? post('source') : 'google';
        $rating     = max(1, min(5, (int) post('rating', '5')));
        $comment    = post('comment');

        if ($courtId <= 0 || $authorName === '' || $comment === '') {
            flash('error', 'Vui lòng nhập đầy đủ thông tin đánh giá.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO reviews (user_id, author_name, source, court_id, rating, comment)
                 VALUES (NULL, :author, :source, :cid, :rating, :comment)'
            );
            $stmt->execute([
                ':author'  => $authorName,
                ':source'  => $source,
                ':cid'     => $courtId,
                ':rating'  => $rating,
                ':comment' => $comment,
            ]);
            flash('success', 'Đã thêm đánh giá địa điểm.');
        }
        redirect('admin/reviews.php');
    }

    if ($action === 'delete_review') {
        $rid  = (int) post('review_id');
        $stmt = db()->prepare('DELETE FROM reviews WHERE id = :id');
        $stmt->execute([':id' => $rid]);
        flash('success', 'Đã xóa đánh giá.');
        redirect('admin/reviews.php');
    }
}

$courts  = all_active_courts();
$reviews = db()->query(
    'SELECT r.*, c.name AS court_name
     FROM reviews r
     JOIN courts c ON c.id = r.court_id
     ORDER BY r.created_at DESC'
)->fetchAll();

$panelRole  = 'admin';
$activeMenu = 'reviews';
$flashes    = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Đánh giá | <?= e(SITE_NAME) ?></title>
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
                <h1 class="section-title">Quản lý Đánh giá địa điểm</h1>
            </div>
        </div>

        <div class="card" style="margin-bottom:28px;">
            <h2 style="font-size:18px;margin-bottom:16px;">Thêm đánh giá địa điểm (Google Maps / SportBook)</h2>
            <form method="post">
                <input type="hidden" name="action" value="add_review">
                <div class="grid-12" style="gap:16px;">
                    <div class="col-4">
                        <label class="form-label">Sân / Địa điểm</label>
                        <select name="court_id" class="form-control" required>
                            <?php foreach ($courts as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label">Tên người đánh giá</label>
                        <input type="text" name="author_name" class="form-control" required placeholder="Trần Hoàng Nam (Google Maps)">
                    </div>
                    <div class="col-4">
                        <label class="form-label">Nguồn &amp; Số sao</label>
                        <div style="display:flex;gap:8px;">
                            <select name="source" class="form-control">
                                <option value="google">Google Maps</option>
                                <option value="sportbook">SportBook</option>
                            </select>
                            <select name="rating" class="form-control">
                                <option value="5">5 sao</option>
                                <option value="4">4 sao</option>
                                <option value="3">3 sao</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Nội dung đánh giá</label>
                        <div style="display:flex;gap:10px;">
                            <input type="text" name="comment" class="form-control" required placeholder="Nhận xét về chất lượng sân...">
                            <button type="submit" class="btn btn-gold">Thêm đánh giá</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sân</th>
                        <th>Người đánh giá</th>
                        <th>Nguồn</th>
                        <th>Số sao</th>
                        <th>Nội dung</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $r): ?>
                        <tr>
                            <td><strong><?= e($r['court_name']) ?></strong></td>
                            <td><?= e($r['author_name']) ?></td>
                            <td><?= $r['source'] === 'google' ? '<span class="badge badge-confirmed">Google Maps</span>' : '<span class="badge badge-completed">SportBook</span>' ?></td>
                            <td style="color:var(--gold-600);font-weight:700;"><?= str_repeat('★', (int) $r['rating']) ?></td>
                            <td><?= e($r['comment']) ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Xóa đánh giá này?');">
                                    <input type="hidden" name="action" value="delete_review">
                                    <input type="hidden" name="review_id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="btn btn-danger-outline btn-sm">Xóa</button>
                                </form>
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
