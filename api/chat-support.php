<?php
/**
 * SportBook — API Hỗ trợ trực tuyến (kết nối thật MySQL)
 * Xử lý đa dạng câu hỏi: đặt sân, chống trùng giờ, giá, thuê sân giải đấu,
 * đội bóng, bản đồ/360°, hóa đơn/thanh toán, đổi/hủy lịch & bảo vệ dữ liệu cá nhân.
 */
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

function normalize_vi(string $str): string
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
    return strtr($str, $map);
}

function format_court_reply(string $title, array $courts, bool $isTournament = false): string
{
    if (empty($courts)) {
        return 'Hiện chưa có địa điểm phù hợp đang hoạt động.';
    }
    $lines = ["<strong>{$title}</strong>"];
    foreach (array_slice($courts, 0, 5) as $c) {
        $link = url('court-detail.php?id=' . (int) $c['id']);
        $unit = $isTournament ? '/gói' : '/giờ';
        $lines[] = sprintf(
            '• <a href="%s">%s</a> (%s)<br>  Từ <strong>%s</strong>%s',
            e($link),
            e($c['name']),
            e($c['province']),
            vnd($c['price_morning']),
            $unit
        );
    }
    return implode("\n", $lines);
}

$raw     = file_get_contents('php://input');
$payload = json_decode((string) $raw, true);
$message = trim((string) ($payload['message'] ?? post('message')));

if ($message === '') {
    echo json_encode(['reply' => 'Bạn cần hỗ trợ về vấn đề gì? (Ví dụ: cách đặt sân, thuê sân tổ chức giải, hóa đơn, bảo vệ dữ liệu cá nhân)'], JSON_UNESCAPED_UNICODE);
    exit;
}

$norm = normalize_vi($message);

// 1. Bảo vệ dữ liệu cá nhân / quyền riêng tư
if (strpos($norm, 'du lieu') !== false || strpos($norm, 'bao mat') !== false || strpos($norm, 'quyen rieng tu') !== false || strpos($norm, 'xoa tai khoan') !== false) {
    echo json_encode([
        'reply' => 'SportBook thu thập họ tên, email, số điện thoại và vị trí GPS (khi bạn cho phép) chỉ để xác nhận đặt sân và gửi hóa đơn. Bạn có thể xem chi tiết tại <a href="' . e(url('privacy.php')) . '">Chính sách bảo vệ dữ liệu cá nhân</a> hoặc xóa tài khoản trong mục Hồ sơ cá nhân.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Hóa đơn & thanh toán
if (strpos($norm, 'hoa don') !== false || strpos($norm, 'thanh toan') !== false || strpos($norm, 'email') !== false) {
    echo json_encode([
        'reply' => 'Sau khi đặt sân thành công, hệ thống tự động tạo hóa đơn điện tử (mã INV2026xxx) và gửi về email của bạn. Bạn có thể xem hoặc in hóa đơn bất kỳ lúc nào tại mục <a href="' . e(url('my-bookings.php')) . '">Lịch của tôi</a>.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 3. Đổi / hủy lịch
if (strpos($norm, 'huy lich') !== false || strpos($norm, 'doi lich') !== false || strpos($norm, 'huy don') !== false) {
    echo json_encode([
        'reply' => 'Bạn có thể hủy lịch đặt sân miễn phí khi đơn đang ở trạng thái <strong>Chờ xác nhận</strong> hoặc <strong>Đã xác nhận</strong> tại trang <a href="' . e(url('my-bookings.php')) . '">Lịch của tôi</a>. Khung giờ sẽ tự động mở lại ngay lập tức.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 4. Chống trùng giờ & Cách đặt sân
if (strpos($norm, 'cach dat') !== false || strpos($norm, 'trung gio') !== false || strpos($norm, 'huong dan') !== false) {
    echo json_encode([
        'reply' => 'Để đặt sân: Chọn địa điểm tại <a href="' . e(url('courts.php?category=casual')) . '">Đặt sân chơi</a>, chọn ngày và bấm vào các khung giờ còn trống (06:00–22:00). Hệ thống kiểm tra trùng lịch tự động trong MySQL nên không bao giờ bị trùng 2 người cùng 1 giờ.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 5. Bản đồ / 360° / GPS
if (strpos($norm, 'ban do') !== false || strpos($norm, 'vi tri') !== false || strpos($norm, '360') !== false || strpos($norm, '3d') !== false || strpos($norm, 'gps') !== false) {
    echo json_encode([
        'reply' => 'Tại trang <a href="' . e(url('courts.php')) . '">Tìm sân</a>, bạn có thể bấm <strong>Dùng vị trí hiện tại (GPS)</strong> để tìm sân gần nhất. Trong chi tiết mỗi sân đều có tab <strong>Vị trí &amp; Bản đồ Google Maps</strong> và <strong>Xem không gian 360° / 3D</strong>.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 6. Đội bóng
if (strpos($norm, 'doi bong') !== false || strpos($norm, 'cau lac bo') !== false || strpos($norm, 'lap doi') !== false) {
    echo json_encode([
        'reply' => 'Bạn có thể tạo và quản lý hồ sơ đội bóng / câu lạc bộ tại trang <a href="' . e(url('teams.php')) . '">Đội bóng</a>, sau đó dùng đội của mình đăng ký tham gia các giải đấu trên SportBook.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 7. Thuê sân tổ chức giải
if (strpos($norm, 'to chuc giai') !== false || strpos($norm, 'nha thi dau') !== false || strpos($norm, 'san giai') !== false || strpos($norm, 'thue san giai') !== false) {
    $venues = all_active_courts(null, 'tournament');
    echo json_encode(['reply' => format_court_reply('Địa điểm & Nhà thi đấu tổ chức giải:', $venues, true)], JSON_UNESCAPED_UNICODE);
    exit;
}

// 8. Theo 6 bộ môn
$sportKeywords = [
    'cau_long'    => ['cau long', 'badminton'],
    'pickleball'  => ['pickleball', 'pickle'],
    'tennis'      => ['tennis', 'quan vot'],
    'bong_da'     => ['bong da', 'da banh', 'football'],
    'bong_ro'     => ['bong ro', 'basketball'],
    'bong_chuyen' => ['bong chuyen', 'volleyball'],
    'gym'         => ['gym', 'fitness', 'tap ta'],
    'boi_loi'     => ['boi loi', 'ho boi', 'swimming'],
];

foreach ($sportKeywords as $sportKey => $kws) {
    foreach ($kws as $kw) {
        if (strpos($norm, $kw) !== false) {
            $courts = all_active_courts($sportKey);
            echo json_encode([
                'reply' => format_court_reply('Danh sách sân ' . sport_label($sportKey) . ':', $courts, false)
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}

// 9. Giải đấu
if (strpos($norm, 'giai dau') !== false || strpos($norm, 'giai') !== false) {
    $tours = db()->query("SELECT id, name, sport_type, start_date FROM tournaments WHERE status IN ('open', 'ongoing') ORDER BY start_date ASC LIMIT 5")->fetchAll();
    if (empty($tours)) {
        $reply = 'Hiện chưa có giải đấu nào đang mở đăng ký.';
    } else {
        $lines = ['<strong>Các giải đấu đang mở đăng ký:</strong>'];
        foreach ($tours as $t) {
            $lines[] = sprintf(
                '• <a href="%s">%s</a> (%s — %s)',
                e(url('tournament-detail.php?id=' . (int) $t['id'])),
                e($t['name']),
                e(sport_label($t['sport_type'])),
                date('d/m/Y', strtotime($t['start_date']))
            );
        }
        $reply = implode("\n", $lines);
    }
    echo json_encode(['reply' => $reply], JSON_UNESCAPED_UNICODE);
    exit;
}

// 10. Giá thuê
if (strpos($norm, 'gia') !== false) {
    $courts = all_active_courts(null, 'casual');
    echo json_encode(['reply' => format_court_reply('Bảng giá sân chơi thường ngày:', $courts, false)], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'reply' => "SportBook hỗ trợ giải đáp:\n• Cách đặt sân, chống trùng giờ &amp; bảng giá\n• Thuê sân tổ chức giải đấu &amp; quản lý đội bóng\n• Hóa đơn điện tử qua email, đổi/hủy lịch\n• Định vị GPS, bản đồ 360° &amp; bảo vệ dữ liệu cá nhân."
], JSON_UNESCAPED_UNICODE);
