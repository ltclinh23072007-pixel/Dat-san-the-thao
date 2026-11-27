<?php
/**
 * SportBook — Cấu hình kết nối & tiện ích dùng chung
 * PHP thuần + PDO (không dùng Composer)
 * Tự động nhận diện môi trường Local (XAMPP) và Hosting (InfinityFree)
 */

$httpHostRaw = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
$httpHost    = preg_replace('/:\d+$/', '', $httpHostRaw);
$isLocalHost = in_array($httpHost, ['localhost', '127.0.0.1', '::1'], true)
    || (bool) preg_match('/\.(local|test)$/', $httpHost);

// Thông số kết nối môi trường Local (XAMPP)
define('LOCAL_DB_HOST', 'localhost');
define('LOCAL_DB_NAME', 'sportbook_db');
define('LOCAL_DB_USER', 'root');
define('LOCAL_DB_PASS', '');

// Thông số kết nối môi trường Hosting InfinityFree (sportbookln.wuaze.com)
define('HOSTING_DB_HOST', 'sql211.infinityfree.com');
define('HOSTING_DB_NAME', 'if0_43553257_sportbook1');
define('HOSTING_DB_USER', 'if0_43553257');
define('HOSTING_DB_PASS', 'IZOMQdGwb3');

define('DB_HOST',    $isLocalHost ? LOCAL_DB_HOST : HOSTING_DB_HOST);
define('DB_NAME',    $isLocalHost ? LOCAL_DB_NAME : HOSTING_DB_NAME);
define('DB_USER',    $isLocalHost ? LOCAL_DB_USER : HOSTING_DB_USER);
define('DB_PASS',    $isLocalHost ? LOCAL_DB_PASS : HOSTING_DB_PASS);
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME',   'SportBook');
define('SITE_SLOGAN', 'BOOK PLAY ENJOY');

if (!defined('BASE_URL')) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $scheme = $isHttps ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $root   = preg_replace('#/(owner|admin|api)$#', '', $script);
    $root   = ($root === '/' || $root === '\\') ? '' : rtrim($root, '/');
    define('BASE_URL', $scheme . '://' . $host . $root);
}

define('ROOT_PATH', dirname(__DIR__));
date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once ROOT_PATH . '/includes/mailer.php';

ini_set('display_errors', $isLocalHost ? '1' : '0');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn     = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(
                '<div style="font-family:Inter,Arial,sans-serif;max-width:640px;margin:80px auto;padding:32px;'
                . 'border-radius:12px;background:#fff;border:1px solid #E5E7EB;color:#111827">'
                . '<h2 style="margin:0 0 12px;color:#0B1320">Không kết nối được cơ sở dữ liệu</h2>'
                . '<p style="line-height:1.7;margin:0 0 12px">Vui lòng kiểm tra MySQL đã bật và đã import file '
                . '<code>database/sportbook_db.sql</code> vào phpMyAdmin.</p>'
                . '<p style="color:#6B7280;font-size:14px;margin:0">' . htmlspecialchars($e->getMessage()) . '</p>'
                . '</div>'
            );
        }
    }
    return $pdo;
}

function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

function get(string $key, string $default = ''): string
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function vnd($amount): string
{
    return number_format((float) $amount, 0, ',', '.') . ' đ';
}

function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    }
    exit;
}

function asset(string $path): string
{
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function media_url(?string $path, string $fallback = 'assets/images/courts/hero-arena.jpg'): string
{
    $p = trim((string) $path);
    if ($p === '') {
        $p = $fallback;
    }
    if (preg_match('#^https?://#i', $p)) {
        return $p;
    }
    return BASE_URL . '/' . ltrim($p, '/');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function current_user(): ?array
{
    static $cached = null;
    static $loaded = false;
    if ($loaded) return $cached;
    $loaded = true;

    if (empty($_SESSION['user_id'])) {
        $cached = null;
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = :id AND is_active = 1 LIMIT 1');
    $stmt->execute([':id' => (int) $_SESSION['user_id']]);
    $user   = $stmt->fetch();
    $cached = $user ?: null;
    if (!$user) {
        unset($_SESSION['user_id']);
    }
    return $cached;
}

function is_logged_in(): bool { return current_user() !== null; }

function has_role(string $role): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === $role;
}

function require_login(string $message = 'Vui lòng đăng nhập để tiếp tục thao tác.'): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['login_notice']         = $message;
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
    return $u;
}

function require_role(string $role): array
{
    $u = require_login();
    if ($u['role'] !== $role) {
        flash('error', 'Bạn không có quyền truy cập khu vực này.');
        redirect('index.php');
    }
    return $u;
}

function all_sports(): array
{
    return [
        'cau_long'    => 'Cầu lông',
        'pickleball'  => 'Pickleball',
        'tennis'      => 'Tennis',
        'bong_da'     => 'Bóng đá',
        'bong_ro'     => 'Bóng rổ',
        'bong_chuyen' => 'Bóng chuyền',
        'gym'         => 'Gym & Fitness',
        'boi_loi'     => 'Bơi lội',
    ];
}

function all_provinces(): array
{
    $rows = db()->query("SELECT DISTINCT province FROM courts WHERE status = 'active' ORDER BY province ASC")->fetchAll(PDO::FETCH_COLUMN);
    return $rows ?: ['TP. Hồ Chí Minh', 'Hà Nội', 'Đà Nẵng'];
}

/** Bản đồ Tỉnh/Thành -> Phường/Xã sinh động từ các sân đang hoạt động trong MySQL */
function province_ward_map(): array
{
    $hasWard = ensure_courts_ward_column();
    $col     = $hasWard ? 'ward' : 'district';
    $rows    = db()->query(
        "SELECT DISTINCT province, {$col} AS ward_name
         FROM courts
         WHERE status = 'active' AND province != ''
         ORDER BY province ASC, ward_name ASC"
    )->fetchAll();
    $map = [];
    foreach ($rows as $r) {
        $p = trim((string) $r['province']);
        $w = trim((string) $r['ward_name']);
        if ($p === '') continue;
        if (!isset($map[$p])) $map[$p] = [];
        if ($w !== '' && !in_array($w, $map[$p], true)) {
            $map[$p][] = $w;
        }
    }
    return $map;
}

/** Chuẩn hóa chuỗi tiếng Việt (bỏ dấu, chữ thường, bỏ tiền tố Phường/Xã/TP) để so sánh địa danh linh hoạt */
function normalize_vi_text(string $str): string
{
    $str = mb_strtolower(trim($str), 'UTF-8');
    $map = [
        'á'=>'a','à'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a','ă'=>'a','ắ'=>'a','ằ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a',
        'â'=>'a','ấ'=>'a','ầ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a',
        'đ'=>'d',
        'é'=>'e','è'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e','ê'=>'e','ế'=>'e','ề'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e',
        'í'=>'i','ì'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i',
        'ó'=>'o','ò'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o','ô'=>'o','ố'=>'o','ồ'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o',
        'ơ'=>'o','ớ'=>'o','ờ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o',
        'ú'=>'u','ù'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u','ư'=>'u','ứ'=>'u','ừ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u',
        'ý'=>'y','ỳ'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y',
    ];
    $str = strtr($str, $map);
    $str = preg_replace('/\s+/', ' ', $str);
    $str = str_replace(['tp. ', 'tp ', 'phuong ', 'xa ', 'dac khu ', 'quan ', 'huyen ', '(cu)'], '', $str);
    return trim($str);
}

/** Đảm bảo bảng courts có cột ward (tự đồng bộ nếu DB cũ chưa import lại) */
function ensure_courts_ward_column(): bool
{
    static $checked = null;
    if ($checked !== null) return $checked;
    try {
        $has = (bool) db()->query("SHOW COLUMNS FROM `courts` LIKE 'ward'")->fetch();
        if (!$has) {
            db()->exec("ALTER TABLE `courts` ADD COLUMN `ward` VARCHAR(100) NOT NULL DEFAULT '' AFTER `district`");
            db()->exec("UPDATE `courts` SET `ward` = `district` WHERE `ward` = ''");
            $has = true;
        }
        $checked = $has;
    } catch (Throwable $e) {
        $checked = false;
    }
    return $checked;
}

function sport_label(string $type): string
{
    return all_sports()[$type] ?? $type;
}

function sport_badge(string $type): string
{
    return '<span class="sport-tag">' . e(sport_label($type)) . '</span>';
}

function venue_category_label(string $category): string
{
    return $category === 'tournament' ? 'Địa điểm tổ chức giải' : 'Sân chơi thường ngày';
}

function booking_status_label(string $status): string
{
    return [
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ][$status] ?? $status;
}

function booking_status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(booking_status_label($status)) . '</span>';
}

function booking_type_label(string $type): string
{
    return [
        'hourly'    => 'Theo giờ',
        'half_day'  => 'Gói Nửa ngày',
        'full_day'  => 'Gói Nguyên ngày',
        'multi_day' => 'Gói Trọn giải (Nhiều ngày)',
    ][$type] ?? $type;
}

function tournament_status_label(string $status): string
{
    return [
        'open'      => 'Đang mở đăng ký',
        'ongoing'   => 'Đang diễn ra',
        'completed' => 'Đã kết thúc',
    ][$status] ?? $status;
}

function tournament_status_badge(string $status): string
{
    $cls = $status === 'open' ? 'completed' : ($status === 'ongoing' ? 'confirmed' : 'cancelled');
    return '<span class="badge badge-' . $cls . '">' . e(tournament_status_label($status)) . '</span>';
}

function role_label(string $role): string
{
    return [
        'customer' => 'Người chơi / Tổ chức',
        'owner'    => 'Chủ sân',
        'admin'    => 'Quản trị viên',
    ][$role] ?? $role;
}

function payment_label(string $method): string
{
    return [
        'tai_san'      => 'Thanh toán tại sân',
        'chuyen_khoan' => 'Chuyển khoản ngân hàng',
        'vi_dien_tu'   => 'Ví điện tử',
    ][$method] ?? $method;
}

function slot_price(array $court, string $startHour): int
{
    $h = (int) substr($startHour, 0, 2);
    if ($h >= 6  && $h < 11) return (int) $court['price_morning'];
    if ($h >= 11 && $h < 17) return (int) $court['price_afternoon'];
    if ($h >= 17 && $h < 22) return (int) $court['price_evening'];
    return 0;
}

function slot_session_name(string $startHour): string
{
    $h = (int) substr($startHour, 0, 2);
    if ($h >= 6  && $h < 11) return 'Sáng';
    if ($h >= 11 && $h < 17) return 'Chiều';
    return 'Tối';
}

function time_slots(): array
{
    $slots = [];
    for ($h = 6; $h < 22; $h++) {
        $slots[] = [
            'hour'    => $h,
            'start'   => sprintf('%02d:00:00', $h),
            'end'     => sprintf('%02d:00:00', $h + 1),
            'label'   => sprintf('%02d:00', $h),
            'range'   => sprintf('%02d:00 - %02d:00', $h, $h + 1),
            'session' => slot_session_name(sprintf('%02d:00:00', $h)),
        ];
    }
    return $slots;
}

function generate_booking_code(): string
{
    $count = (int) db()->query('SELECT COUNT(*) FROM bookings')->fetchColumn() + 1;
    for ($i = 0; $i < 30; $i++) {
        $code  = 'SB2026' . str_pad((string) ($count + $i), 3, '0', STR_PAD_LEFT);
        $check = db()->prepare('SELECT 1 FROM bookings WHERE booking_code = :c LIMIT 1');
        $check->execute([':c' => $code]);
        if (!$check->fetchColumn()) {
            return $code;
        }
    }
    return 'SB2026' . str_pad((string) random_int(1000, 99999), 5, '0', STR_PAD_LEFT);
}

function generate_invoice_code(): string
{
    $count = (int) db()->query('SELECT COUNT(*) FROM invoices')->fetchColumn() + 1;
    for ($i = 0; $i < 30; $i++) {
        $code  = 'INV2026' . str_pad((string) ($count + $i), 3, '0', STR_PAD_LEFT);
        $check = db()->prepare('SELECT 1 FROM invoices WHERE invoice_code = :c LIMIT 1');
        $check->execute([':c' => $code]);
        if (!$check->fetchColumn()) {
            return $code;
        }
    }
    return 'INV2026' . str_pad((string) random_int(1000, 99999), 5, '0', STR_PAD_LEFT);
}

/** Khoảng cách Haversine (km) giữa 2 tọa độ GPS */
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earth = 6371.0;
    $dLat  = deg2rad($lat2 - $lat1);
    $dLon  = deg2rad($lon2 - $lon1);
    $a     = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return round($earth * 2 * asin(min(1.0, sqrt($a))), 1);
}

/** Tạo thông báo trong hệ thống */
function create_notification(int $userId, ?int $courtId, string $type, string $title, string $message): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO notifications (user_id, court_id, type, title, message) VALUES (:uid, :cid, :type, :title, :msg)'
        );
        $stmt->execute([
            ':uid'   => $userId,
            ':cid'   => $courtId,
            ':type'  => $type,
            ':title' => $title,
            ':msg'   => $message,
        ]);
    } catch (Throwable $e) {
        // Không làm gián đoạn luồng chính nếu bảng chưa tồn tại
    }
}

/** Đảm bảo bảng courts và invoices có đầy đủ cột QR & trạng thái gửi email (tương thích DB cũ) */
function ensure_payment_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $pdo = db();
        if (!$pdo->query("SHOW COLUMNS FROM `courts` LIKE 'qr_bank_image'")->fetch()) {
            $pdo->exec("ALTER TABLE `courts`
                ADD COLUMN `qr_bank_image` VARCHAR(255) DEFAULT NULL,
                ADD COLUMN `qr_momo_image` VARCHAR(255) DEFAULT NULL,
                ADD COLUMN `bank_name` VARCHAR(120) DEFAULT 'Vietcombank',
                ADD COLUMN `bank_account_no` VARCHAR(50) DEFAULT '1029384756',
                ADD COLUMN `bank_account_name` VARCHAR(120) DEFAULT 'SPORTBOOK COURT',
                ADD COLUMN `momo_phone` VARCHAR(20) DEFAULT '0902000111',
                ADD COLUMN `momo_account_name` VARCHAR(120) DEFAULT 'SPORTBOOK MOMO'");
        }
        if (!$pdo->query("SHOW COLUMNS FROM `invoices` LIKE 'mail_status'")->fetch()) {
            $pdo->exec("ALTER TABLE `invoices`
                ADD COLUMN `payment_method` VARCHAR(30) NOT NULL DEFAULT 'tai_san' AFTER `amount`,
                ADD COLUMN `mail_status` ENUM('sent', 'saved_local') NOT NULL DEFAULT 'saved_local' AFTER `email_sent_to`");
        }
        if (!$pdo->query("SHOW COLUMNS FROM `invoices` LIKE 'transfer_content'")->fetch()) {
            $pdo->exec("ALTER TABLE `invoices`
                ADD COLUMN `transfer_content` VARCHAR(255) DEFAULT NULL AFTER `payment_method`,
                ADD COLUMN `confirmed_at` DATETIME DEFAULT NULL AFTER `status`");
        }
    } catch (Throwable $e) {
        // Bỏ qua nếu quyền ALTER bị giới hạn
    }
}

/** Xử lý upload ảnh mã QR ngân hàng / MoMo lên assets/images/qr/uploads/ */
function handle_qr_upload(string $fieldName, ?string $fallbackUrl): ?string
{
    if (empty($_FILES[$fieldName]['name']) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $fallbackUrl;
    }
    $tmp  = $_FILES[$fieldName]['tmp_name'];
    $info = @getimagesize($tmp);
    $extMap = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!$info || !isset($extMap[$info[2]])) {
        return $fallbackUrl;
    }
    $uploadDir = ROOT_PATH . '/assets/images/qr/uploads';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }
    $filename = 'qr_' . date('Ymd_His') . '_' . random_int(100, 999) . '.' . $extMap[$info[2]];
    if (@move_uploaded_file($tmp, $uploadDir . '/' . $filename)) {
        return 'assets/images/qr/uploads/' . $filename;
    }
    return $fallbackUrl;
}

/** Tự động tạo bảng disputes & dispute_messages nếu CSDL chưa có */
function ensure_disputes_schema(): void
{
    static $checked = false;
    if ($checked) return;
    $checked = true;

    try {
        $pdo = db();
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `disputes` (
              `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `ticket_code`     VARCHAR(32)  NOT NULL,
              `user_id`         INT UNSIGNED NOT NULL,
              `owner_id`        INT UNSIGNED DEFAULT NULL,
              `booking_id`      INT UNSIGNED DEFAULT NULL,
              `booking_code`    VARCHAR(32)  DEFAULT NULL,
              `category`        ENUM('payment_transfer', 'conflict_dispute', 'court_issue', 'other') NOT NULL DEFAULT 'other',
              `subject`         VARCHAR(200) NOT NULL,
              `description`     TEXT         NOT NULL,
              `proof_image`     VARCHAR(255) DEFAULT NULL,
              `status`          ENUM('open', 'in_review', 'resolved', 'closed') NOT NULL DEFAULT 'open',
              `resolution_note` TEXT         DEFAULT NULL,
              `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_disputes_ticket` (`ticket_code`),
              KEY `idx_disputes_user` (`user_id`),
              KEY `idx_disputes_owner` (`owner_id`),
              KEY `idx_disputes_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `dispute_messages` (
              `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `dispute_id`       INT UNSIGNED NOT NULL,
              `sender_id`        INT UNSIGNED NOT NULL,
              `sender_role`      ENUM('user', 'owner', 'admin') NOT NULL DEFAULT 'user',
              `message`          TEXT         NOT NULL,
              `attachment_image` VARCHAR(255) DEFAULT NULL,
              `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_dispute_messages_dispute` (`dispute_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
        // Không làm gián đoạn luồng nếu đã tồn tại
    }
}

/** Xử lý upload ảnh minh chứng khiếu nại lên assets/images/disputes/ */
function handle_dispute_upload(string $fieldName, ?string $fallbackUrl = null): ?string
{
    if (empty($_FILES[$fieldName]['name']) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $fallbackUrl;
    }
    $tmp  = $_FILES[$fieldName]['tmp_name'];
    $info = @getimagesize($tmp);
    $extMap = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!$info || !isset($extMap[$info[2]])) {
        return $fallbackUrl;
    }
    $uploadDir = ROOT_PATH . '/assets/images/disputes';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }
    $filename = 'proof_' . date('Ymd_His') . '_' . random_int(100, 999) . '.' . $extMap[$info[2]];
    if (@move_uploaded_file($tmp, $uploadDir . '/' . $filename)) {
        return 'assets/images/disputes/' . $filename;
    }
    return $fallbackUrl;
}

function dispute_categories(): array
{
    return [
        'payment_transfer' => 'Vấn đề chuyển khoản / Thanh toán',
        'conflict_dispute' => 'Mâu thuẫn / Tranh chấp',
        'court_issue'      => 'Vấn đề về sân & cơ sở vật chất',
        'other'            => 'Khác',
    ];
}

function dispute_category_label(string $cat): string
{
    $all = dispute_categories();
    return $all[$cat] ?? 'Khác';
}

function dispute_status_label(string $status): string
{
    switch ($status) {
        case 'open':      return 'Mới tiếp nhận';
        case 'in_review': return 'Đang xử lý';
        case 'resolved':  return 'Đã giải quyết';
        case 'closed':    return 'Đã đóng';
        default:          return $status;
    }
}

function dispute_status_badge(string $status): string
{
    switch ($status) {
        case 'open':      return '<span class="badge badge-pending">Mới tiếp nhận</span>';
        case 'in_review': return '<span class="badge badge-confirmed">Đang xử lý</span>';
        case 'resolved':  return '<span class="badge badge-completed">Đã giải quyết</span>';
        case 'closed':    return '<span class="badge badge-cancelled">Đã đóng</span>';
        default:          return '<span class="badge">' . e($status) . '</span>';
    }
}

function can_access_dispute(array $dispute, array $user): bool
{
    if (($user['role'] ?? '') === 'admin') {
        return true;
    }
    $uid = (int) ($user['id'] ?? 0);
    return (int) $dispute['user_id'] === $uid
        || (!empty($dispute['owner_id']) && (int) $dispute['owner_id'] === $uid);
}

/** Tạo nội dung chuyển khoản chuẩn từ thông tin giao dịch */
function build_transfer_content(string $userName, string $courtName, string $startTime, string $endTime, int $hours, string $date, string $bookingCode): string
{
    $sH = (int) substr($startTime, 0, 2);
    $eH = (int) substr($endTime, 0, 2);
    $d  = date('d/m/Y', strtotime($date));
    return "{$userName} - {$courtName} - {$sH}h-{$eH}h ({$hours}h) - {$d} - {$bookingCode}";
}

/** Tạo hóa đơn + Gửi email hóa đơn qua includes/mailer.php */
function create_invoice_and_send_email(int $bookingId, int $userId, array $court, string $bookingCode, string $date, string $startTime, string $endTime, int $amount, string $paymentMethod): string
{
    ensure_payment_schema();
    $userStmt = db()->prepare('SELECT name, email FROM users WHERE id = :id LIMIT 1');
    $userStmt->execute([':id' => $userId]);
    $u = $userStmt->fetch();
    if (!$u) return '';

    $invoiceCode     = generate_invoice_code();
    $status          = 'unpaid';
    $hrs             = max(1, (int) substr($endTime, 0, 2) - (int) substr($startTime, 0, 2));
    $transferContent = build_transfer_content($u['name'], $court['name'], $startTime, $endTime, $hrs, $date, $bookingCode);

    $subject = "[SportBook] Hóa đơn đặt sân {$invoiceCode} — Mã đơn {$bookingCode}";
    $html    = '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"></head><body style="font-family:Arial,sans-serif;color:#111827;background:#F8FAFC;padding:24px;">'
             . '<div style="max-width:560px;margin:0 auto;background:#FFFFFF;border:1px solid #E5E7EB;border-radius:10px;padding:28px;">'
             . '<h2 style="margin:0 0 8px;color:#0B1320;">HÓA ĐƠN ĐẶT SÂN SPORTBOOK</h2>'
             . '<p style="margin:0 0 18px;color:#4B5563;">Mã hóa đơn: <strong>' . e($invoiceCode) . '</strong> | Mã đơn: <strong>' . e($bookingCode) . '</strong></p>'
             . '<table style="width:100%;border-collapse:collapse;font-size:14px;">'
             . '<tr><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;">Khách hàng</td><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;text-align:right;"><strong>' . e($u['name']) . '</strong></td></tr>'
             . '<tr><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;">Địa điểm</td><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;text-align:right;"><strong>' . e($court['name']) . '</strong></td></tr>'
             . '<tr><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;">Ngày &amp; Giờ</td><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;text-align:right;">' . e(date('d/m/Y', strtotime($date))) . ' (' . e(substr($startTime, 0, 5)) . ' - ' . e(substr($endTime, 0, 5)) . ')</td></tr>'
             . '<tr><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;">Thanh toán</td><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;text-align:right;">' . e(payment_label($paymentMethod)) . '</td></tr>'
             . '<tr><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;">Nội dung CK</td><td style="padding:8px 0;border-bottom:1px solid #E5E7EB;text-align:right;">' . e($transferContent) . '</td></tr>'
             . '<tr><td style="padding:12px 0;font-size:16px;"><strong>Tổng tiền</strong></td><td style="padding:12px 0;text-align:right;font-size:16px;color:#B08A42;"><strong>' . vnd($amount) . '</strong></td></tr>'
             . '</table>'
             . '<p style="margin:20px 0 0;font-size:12px;color:#6B7280;">Cảm ơn bạn đã sử dụng dịch vụ đặt sân SportBook.</p>'
             . '</div></body></html>';

    $mailStatus = send_invoice_email_via_mailer($u['email'], $subject, $html, $invoiceCode);

    $ins = db()->prepare(
        'INSERT INTO invoices (invoice_code, booking_id, user_id, amount, payment_method, transfer_content, email_sent_to, mail_status, status)
         VALUES (:icode, :bid, :uid, :amt, :pm, :tc, :email, :mst, :st)'
    );
    $ins->execute([
        ':icode' => $invoiceCode,
        ':bid'   => $bookingId,
        ':uid'   => $userId,
        ':amt'   => $amount,
        ':pm'    => $paymentMethod,
        ':tc'    => $transferContent,
        ':email' => $u['email'],
        ':mst'   => $mailStatus,
        ':st'    => $status,
    ]);

    create_notification(
        $userId,
        (int) $court['id'],
        'invoice',
        "Hóa đơn {$invoiceCode} đã được lập cho đơn {$bookingCode}",
        "Đơn {$bookingCode} tại {$court['name']} tổng tiền " . vnd($amount) . '.'
    );

    return $invoiceCode;
}

/** Xử lý upload ảnh sân thực tế lên assets/images/courts/uploads/ */
function handle_court_image_upload(string $fieldName, string $fallbackUrl): string
{
    if (empty($_FILES[$fieldName]['name']) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $fallbackUrl;
    }

    $tmp  = $_FILES[$fieldName]['tmp_name'];
    $info = @getimagesize($tmp);
    $extMap = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!$info || !isset($extMap[$info[2]])) {
        return $fallbackUrl;
    }

    $uploadDir = ROOT_PATH . '/assets/images/courts/uploads';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }

    $filename = 'court_' . date('Ymd_His') . '_' . random_int(100, 999) . '.' . $extMap[$info[2]];
    if (@move_uploaded_file($tmp, $uploadDir . '/' . $filename)) {
        return 'assets/images/courts/uploads/' . $filename;
    }
    return $fallbackUrl;
}

/** Chuyển đổi link YouTube / TikTok / MP4 sang HTML hiển thị video gọn gàng */
function render_activity_video(?string $videoUrl): string
{
    $url = trim((string) $videoUrl);
    if ($url === '') return '';

    if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
        $embed = 'https://www.youtube.com/embed/' . e($m[1]);
        return '<div class="video-frame"><iframe src="' . $embed . '" title="Video hoạt động sân" allowfullscreen loading="lazy"></iframe></div>';
    }

    if (preg_match('~\.(mp4|webm|ogg)(\?.*)?$~i', $url)) {
        return '<div class="video-frame"><video controls preload="metadata" src="' . e(media_url($url)) . '"></video></div>';
    }

    return '<div class="card" style="background:var(--bg-ivory);"><a href="' . e($url) . '" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Xem video hoạt động thực tế &rarr;</a></div>';
}

function find_court(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT c.*, u.name AS owner_name, u.phone AS owner_phone
         FROM courts c
         JOIN users u ON u.id = c.owner_id
         WHERE c.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function all_active_courts(?string $sport = null, ?string $category = null): array
{
    $sql    = "SELECT c.*, u.name AS owner_name FROM courts c JOIN users u ON u.id = c.owner_id WHERE c.status = 'active'";
    $params = [];
    if ($sport && array_key_exists($sport, all_sports())) {
        $sql .= ' AND c.sport_type = :sport';
        $params[':sport'] = $sport;
    }
    if ($category && in_array($category, ['casual', 'tournament'], true)) {
        $sql .= ' AND c.venue_category = :cat';
        $params[':cat'] = $category;
    }
    $sql .= ' ORDER BY c.venue_category ASC, c.id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function booked_slots_for_date(string $date, array $courtIds): array
{
    if (!$courtIds) return [];
    $in   = implode(',', array_map('intval', $courtIds));
    $stmt = db()->prepare(
        "SELECT court_id, start_time, end_time
         FROM bookings
         WHERE booking_date = :d AND court_id IN ($in) AND status IN ('pending', 'confirmed')"
    );
    $stmt->execute([':d' => $date]);
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[(int) $row['court_id']][] = [
            'start_time' => $row['start_time'],
            'end_time'   => $row['end_time'],
        ];
    }
    return $result;
}

function slot_is_booked(array $bookings, string $startTime, string $endTime): bool
{
    foreach ($bookings as $b) {
        if ($startTime < $b['end_time'] && $endTime > $b['start_time']) {
            return true;
        }
    }
    return false;
}

function available_dates(int $days = 14): array
{
    $dates = [];
    for ($i = 0; $i <= $days; $i++) {
        $ts      = strtotime("+$i day");
        $dates[] = [
            'value'   => date('Y-m-d', $ts),
            'label'   => $i === 0 ? 'Hôm nay' : ($i === 1 ? 'Ngày mai' : date('d/m', $ts)),
            'weekday' => ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'][(int) date('w', $ts)],
        ];
    }
    return $dates;
}

function is_valid_booking_date(string $date, int $maxDays = 180): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return false;
    $today = date('Y-m-d');
    $max   = date('Y-m-d', strtotime("+$maxDays day"));
    return $date >= $today && $date <= $max;
}

function user_saved_ids(?int $userId, string $itemType): array
{
    if (!$userId) return [];
    $stmt = db()->prepare('SELECT item_id FROM saved_items WHERE user_id = :uid AND item_type = :type');
    $stmt->execute([':uid' => $userId, ':type' => $itemType]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function create_court_bookings(
    int $userId,
    array $court,
    string $date,
    array $hours,
    string $paymentMethod = 'tai_san',
    string $note = ''
): array {
    $hours = array_values(array_unique(array_map('intval', $hours)));
    sort($hours);

    $hours = array_values(array_filter($hours, static fn(int $h): bool => $h >= 6 && $h < 22));
    if (empty($hours)) {
        return ['ok' => false, 'error' => 'Vui lòng chọn ít nhất 1 khung giờ hợp lệ (06:00 - 22:00).'];
    }

    if (!is_valid_booking_date($date, 30)) {
        return ['ok' => false, 'error' => 'Ngày đặt sân không hợp lệ.'];
    }

    if ($court['status'] !== 'active') {
        return ['ok' => false, 'error' => 'Sân hiện đang bảo trì, không thể đặt lịch.'];
    }

    if ($date === date('Y-m-d')) {
        $currentHour = (int) date('G');
        foreach ($hours as $h) {
            if ($h <= $currentHour) {
                return ['ok' => false, 'error' => sprintf('Khung giờ %02d:00 hôm nay đã qua, vui lòng chọn giờ khác.', $h)];
            }
        }
    }

    $blocks = [];
    $cur    = null;
    foreach ($hours as $h) {
        $price = slot_price($court, sprintf('%02d:00:00', $h));
        if ($cur === null) {
            $cur = ['start_h' => $h, 'end_h' => $h + 1, 'hours' => 1, 'amount' => $price];
        } elseif ($h === $cur['end_h']) {
            $cur['end_h']  = $h + 1;
            $cur['hours'] += 1;
            $cur['amount'] += $price;
        } else {
            $blocks[] = $cur;
            $cur      = ['start_h' => $h, 'end_h' => $h + 1, 'hours' => 1, 'amount' => $price];
        }
    }
    if ($cur !== null) {
        $blocks[] = $cur;
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $checkStmt = $pdo->prepare(
            "SELECT id FROM bookings
             WHERE court_id = :court_id AND booking_date = :booking_date
               AND status IN ('pending', 'confirmed')
               AND start_time < :end_time AND end_time > :start_time
             LIMIT 1 FOR UPDATE"
        );

        $insertStmt = $pdo->prepare(
            "INSERT INTO bookings
             (booking_code, user_id, court_id, booking_type, booking_date, start_time, end_time, total_hours, total_amount, payment_method, status, note)
             VALUES
             (:code, :user_id, :court_id, 'hourly', :booking_date, :start_time, :end_time, :total_hours, :total_amount, :payment_method, :status, :note)"
        );

        $created = [];
        $pm      = in_array($paymentMethod, ['tai_san', 'chuyen_khoan', 'vi_dien_tu'], true) ? $paymentMethod : 'tai_san';

        foreach ($blocks as $block) {
            $startTime = sprintf('%02d:00:00', $block['start_h']);
            $endTime   = sprintf('%02d:00:00', $block['end_h']);

            $checkStmt->execute([
                ':court_id'     => (int) $court['id'],
                ':booking_date' => $date,
                ':start_time'   => $startTime,
                ':end_time'     => $endTime,
            ]);

            if ($checkStmt->fetch()) {
                $pdo->rollBack();
                return [
                    'ok'    => false,
                    'error' => sprintf(
                        'Khung giờ %s - %s ngày %s đã có người đặt trước. Vui lòng chọn lại.',
                        substr($startTime, 0, 5),
                        substr($endTime, 0, 5),
                        date('d/m/Y', strtotime($date))
                    ),
                ];
            }

            $code = generate_booking_code();
            $insertStmt->execute([
                ':code'           => $code,
                ':user_id'        => $userId,
                ':court_id'       => (int) $court['id'],
                ':booking_date'   => $date,
                ':start_time'     => $startTime,
                ':end_time'       => $endTime,
                ':total_hours'    => $block['hours'],
                ':total_amount'   => $block['amount'],
                ':payment_method' => $pm,
                ':status'         => 'pending',
                ':note'           => $note,
            ]);
            $created[] = [
                'id'     => (int) $pdo->lastInsertId(),
                'code'   => $code,
                'start'  => $startTime,
                'end'    => $endTime,
                'amount' => $block['amount'],
            ];
        }

        $pdo->commit();

        $codes = [];
        foreach ($created as $item) {
            $codes[] = $item['code'];
            create_invoice_and_send_email($item['id'], $userId, $court, $item['code'], $date, $item['start'], $item['end'], $item['amount'], $pm);
            create_notification(
                (int) $court['owner_id'],
                (int) $court['id'],
                'booking',
                "Đơn đặt sân mới {$item['code']}",
                "{$court['name']} ngày " . date('d/m/Y', strtotime($date)) . ' (' . substr($item['start'], 0, 5) . '-' . substr($item['end'], 0, 5) . ').'
            );
        }

        return ['ok' => true, 'codes' => $codes];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['ok' => false, 'error' => 'Có lỗi xảy ra khi lưu đơn đặt sân. Vui lòng thử lại.'];
    }
}

function create_tournament_venue_booking(
    int $userId,
    array $court,
    string $date,
    string $packageType,
    string $eventName,
    string $paymentMethod = 'chuyen_khoan',
    string $note = ''
): array {
    if (!is_valid_booking_date($date, 180)) {
        return ['ok' => false, 'error' => 'Ngày tổ chức không hợp lệ.'];
    }
    if ($eventName === '') {
        return ['ok' => false, 'error' => 'Vui lòng nhập tên giải đấu hoặc sự kiện.'];
    }

    $pkgMap = [
        'half_day'  => ['start' => '07:00:00', 'end' => '13:00:00', 'hours' => 6,  'amount' => (int) $court['price_morning']],
        'full_day'  => ['start' => '07:00:00', 'end' => '21:00:00', 'hours' => 14, 'amount' => (int) $court['price_afternoon']],
        'multi_day' => ['start' => '07:00:00', 'end' => '21:00:00', 'hours' => 24, 'amount' => (int) $court['price_evening']],
    ];
    if (!isset($pkgMap[$packageType])) {
        $packageType = 'full_day';
    }
    $pkg = $pkgMap[$packageType];
    $pm  = in_array($paymentMethod, ['tai_san', 'chuyen_khoan', 'vi_dien_tu'], true) ? $paymentMethod : 'chuyen_khoan';

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $checkStmt = $pdo->prepare(
            "SELECT id FROM bookings
             WHERE court_id = :cid AND booking_date = :d AND status IN ('pending', 'confirmed')
               AND start_time < :end_t AND end_time > :start_t
             LIMIT 1 FOR UPDATE"
        );
        $checkStmt->execute([
            ':cid'     => (int) $court['id'],
            ':d'       => $date,
            ':start_t' => $pkg['start'],
            ':end_t'   => $pkg['end'],
        ]);
        if ($checkStmt->fetch()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Địa điểm đã có lịch giữ chỗ trong khung thời gian này. Vui lòng chọn ngày khác.'];
        }

        $code = generate_booking_code();
        $ins  = $pdo->prepare(
            'INSERT INTO bookings
             (booking_code, user_id, court_id, booking_type, event_name, booking_date, start_time, end_time, total_hours, total_amount, payment_method, status, note)
             VALUES (:code, :uid, :cid, :btype, :ev, :d, :st, :et, :hrs, :amt, :pm, "pending", :note)'
        );
        $ins->execute([
            ':code'  => $code,
            ':uid'   => $userId,
            ':cid'   => (int) $court['id'],
            ':btype' => $packageType,
            ':ev'    => $eventName,
            ':d'     => $date,
            ':st'    => $pkg['start'],
            ':et'    => $pkg['end'],
            ':hrs'   => $pkg['hours'],
            ':amt'   => $pkg['amount'],
            ':pm'    => $pm,
            ':note'  => $note,
        ]);
        $bookingId = (int) $pdo->lastInsertId();
        $pdo->commit();

        create_invoice_and_send_email($bookingId, $userId, $court, $code, $date, $pkg['start'], $pkg['end'], $pkg['amount'], $pm);
        create_notification(
            (int) $court['owner_id'],
            (int) $court['id'],
            'booking',
            "Yêu cầu thuê địa điểm giải {$code}",
            "Sự kiện \"{$eventName}\" tại {$court['name']} ngày " . date('d/m/Y', strtotime($date)) . '.'
        );

        return ['ok' => true, 'code' => $code];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['ok' => false, 'error' => 'Không thể gửi yêu cầu đặt sân giải đấu.'];
    }
}
