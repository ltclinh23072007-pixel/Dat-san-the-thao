# Import Guide - Vietnam Sports Venues Dataset v1.0

Dataset: 76 địa điểm, nguồn thứ cấp, **0 bản ghi `verified`**. Hãy đọc `data_quality_report.md` trước khi đưa lên production.

## 1. Quy tắc hiển thị khuyến nghị

| `verification_status` | Cách dùng trên website |
|---|---|
| `partially_verified` | Hiển thị, kèm nhãn "Thông tin tham khảo - vui lòng liên hệ sân để xác nhận" |
| `unverified` | Chỉ hiển thị ở admin, hoặc ẩn mặc định cho đến khi đã gọi/kiểm tra |
| `inactive` | **Không** hiển thị công khai |
| `verified` | (chưa có) bản ghi đã được bạn tự kiểm tra |

## 2. Đọc JSON bằng PHP

```php
<?php
$data = json_decode(file_get_contents(__DIR__ . '/data/sports_venues/venues.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($data['venues'] as $v) {
    if ($v['verification_status'] === 'inactive') continue;
    echo $v['venue_name'], ' - ', $v['address'] ?? 'Chưa có địa chỉ', PHP_EOL;
}
```

## 3. Đọc JSON bằng JavaScript

```js
// Node.js
import { readFile } from 'node:fs/promises';
const data = JSON.parse(await readFile('data/sports_venues/venues.json', 'utf8'));
const active = data.venues.filter(v => v.verification_status !== 'inactive');

// Trình duyệt
const res = await fetch('/data/sports_venues/venues.json');
const { venues } = await res.json();
```

## 4. Import vào MySQL

`venue_import.sql` không có `DROP`/`TRUNCATE`; dùng `CREATE TABLE IF NOT EXISTS` và `INSERT ... ON DUPLICATE KEY UPDATE`.

```bash
# 1) Thử trên DB staging
mysql -u USER -p --default-character-set=utf8mb4 staging_db < data/sports_venues/venue_import.sql
# 2) Kiểm tra
mysql -u USER -p staging_db -e "SELECT verification_status, COUNT(*) FROM venues GROUP BY 1;"
```

Nếu database của bạn đã có bảng `venues`/`sports` với cấu trúc khác, `CREATE TABLE IF NOT EXISTS` sẽ bỏ qua và phần INSERT có thể lỗi. Khi đó đổi tên bảng trong file (ví dụ tiền tố `dv_`) hoặc ánh xạ cột thủ công.

## 5. Dùng `venue_id`

- Dạng `VN001`... là khóa chính ổn định trong dataset này. Không đánh số lại khi cập nhật; sân mới nhận ID tiếp theo.
- Dùng `slug` cho URL (`/san/qv-badminton`), `venue_id` cho khóa ngoại và đặt sân.

## 6. Google Maps URL

- `google_maps_url` là **link tìm kiếm** tạo từ tên + địa chỉ, không phải place link đã xác minh. `latitude`/`longitude` đều `null`.
- Hãy bấm thử từng link trước khi công khai. Khi bạn có tọa độ hoặc `place_id` chính xác, điền vào và đặt `location_verified = 1`.
- Dùng `google_maps_url` làm nút "Xem bản đồ"; chỉ vẽ marker khi `latitude IS NOT NULL`.

## 7. `image_urls`

- Tất cả `image_urls` đang **rỗng**. Một số bản ghi có `image_source_url` (trang Toplist có ảnh) nhưng bản quyền không rõ nên dataset không hotlink.
- Hiển thị ảnh placeholder theo môn thể thao. Xin ảnh từ chủ sân (ưu tiên) hoặc dùng ảnh của chính bạn, rồi nạp vào `venue_images` kèm `source_url` và `license_notes`.

## 8. Phân loại theo môn

```sql
SELECT v.* FROM venues v
JOIN venue_sports vs ON vs.venue_id = v.venue_id
WHERE vs.sport_code = 'badminton' AND v.verification_status <> 'inactive';
```

Hoặc dùng `venues_by_sport.json` (map môn -> danh sách `venue_id`) và `venues_by_province.json`. Một sân nhiều môn xuất hiện ở nhiều danh mục.

Mã môn: `football`, `mini_football`, `badminton`, `volleyball`, `basketball`, `tennis`, `pickleball`, `other`.

## 9. Xử lý `null`

| Trường null | Gợi ý |
|---|---|
| `rental_price_*` | Hiển thị "Liên hệ", không lọc giá loại bỏ sân null |
| `phone` | Ẩn nút gọi |
| `address` | Chỉ hiển thị tên + tỉnh, đánh dấu cần bổ sung (hiện 2 sân: Kỳ Đồng, SWANBAY) |
| `latitude/longitude` | Dùng `google_maps_url` |
| `image_urls` rỗng | Placeholder |

Giá `rental_price_min/max` là VND/giờ (theo `rental_price_unit`); với cầu lông thường là giá mỗi sân mỗi giờ. Đây là mức tham khảo.

## 10. Tránh duplicate

- Khóa upsert: `venue_id`. Ràng buộc phụ: `UNIQUE(slug)`.
- Trước khi thêm sân mới, so khớp: `slug`, địa chỉ chuẩn hóa, `phone` (chỉ chữ số).
- Cảnh báo: cùng tên nhưng khác địa chỉ có thể là chi nhánh khác nhau (ví dụ TADA có thêm cơ sở 59 Ung Văn Khiêm) - đừng gộp nhầm.

## 11. Cập nhật dữ liệu

1. Sửa `venues.json` (nguồn chân lý), sinh lại CSV/SQL.
2. Khi gọi điện/kiểm tra một sân, đổi `verification_status` sang `verified`, điền `last_verified_at`, ghi chú vào `verification_notes`.
3. Sân đóng cửa: đặt `inactive`, không xóa (tránh bị nhập lại).
4. Rà soát định kỳ (gợi ý mỗi 3 tháng); pickleball đóng/mở nhanh.

## 12. Script import mẫu (PHP + PDO)

```php
<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=staging_db;charset=utf8mb4', 'USER', 'PASS',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$data = json_decode(file_get_contents('data/sports_venues/venues.json'), true, 512, JSON_THROW_ON_ERROR);

$upsert = $pdo->prepare("INSERT INTO venues
  (venue_id, venue_name, slug, address, province, province_current, district, ward, latitude, longitude,
   google_maps_url, phone, website, facebook_url, rental_price_min, rental_price_max, rental_price_unit,
   currency, opening_hours, court_count, data_status, verification_status, verification_notes)
  VALUES (:venue_id,:venue_name,:slug,:address,:province,:province_current,:district,:ward,:latitude,:longitude,
          :google_maps_url,:phone,:website,:facebook_url,:rental_price_min,:rental_price_max,:rental_price_unit,
          :currency,:opening_hours,:court_count,:data_status,:verification_status,:verification_notes)
  ON DUPLICATE KEY UPDATE venue_name=VALUES(venue_name), address=VALUES(address), phone=VALUES(phone),
    rental_price_min=VALUES(rental_price_min), rental_price_max=VALUES(rental_price_max),
    verification_status=VALUES(verification_status), verification_notes=VALUES(verification_notes)");
$vs = $pdo->prepare("INSERT IGNORE INTO venue_sports (venue_id, sport_code) VALUES (?, ?)");

$keys = ['venue_id','venue_name','slug','address','province','province_current','district','ward','latitude','longitude',
         'google_maps_url','phone','website','facebook_url','rental_price_min','rental_price_max','rental_price_unit',
         'currency','opening_hours','court_count','data_status','verification_status','verification_notes'];

$pdo->beginTransaction();
foreach ($data['venues'] as $v) {
    $upsert->execute(array_intersect_key($v, array_flip($keys)));
    foreach ($v['sports'] as $s) $vs->execute([$v['venue_id'], $s]);
}
$pdo->commit();
```
