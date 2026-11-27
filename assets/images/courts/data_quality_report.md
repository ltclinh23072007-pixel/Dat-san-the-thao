# Data Quality Report - Vietnam Sports Venues Dataset v1.0

Ngày thu thập: 2026-11-27. Đây là bản dữ liệu thu thập từ nguồn thứ cấp, **không có bản ghi nào đạt `verified`**.

## Tổng quan

- Tổng số địa điểm: **76** (mục tiêu ban đầu 100 -> chưa đạt; không thêm dữ liệu giả để đủ chỉ tiêu)
- Chưa thấy bằng chứng ngừng hoạt động (KHÔNG có nghĩa đã xác nhận đang hoạt động): 75; `inactive`: 1

## Theo môn (một sân có thể thuộc nhiều môn)

| Môn | Số sân |
|---|---|
| football | 1 |
| mini_football | 24 |
| badminton | 31 |
| volleyball | 1 |
| basketball | 0 |
| tennis | 2 |
| pickleball | 20 |
| other | 0 |

## Theo tỉnh/thành (theo nguồn, trước sáp nhập 07/2025)

| Tỉnh/thành | Số sân |
|---|---|
| TP. Hồ Chí Minh | 35 |
| Hà Nội | 14 |
| Đà Nẵng | 10 |
| Đồng Nai | 6 |
| Bình Dương | 5 |
| Bà Rịa - Vũng Tàu | 3 |
| Cần Thơ | 2 |
| Tây Ninh | 1 |

## Độ đầy đủ

| Chỉ số | Số bản ghi |
|---|---|
| Có tọa độ (lat/lng) | 0 |
| Có Google Maps URL | 76 (tất cả là link tìm kiếm tự tạo từ tên + địa chỉ, KHÔNG phải place link đã xác minh) |
| Có số điện thoại | 39 |
| Có ảnh (image_urls) | 0 |
| Có trang nguồn chứa ảnh (chưa dùng được) | 14 |
| Có giá thuê | 34 |
| Có website | 1 |
| Có Facebook | 18 |
| Có địa chỉ | 74 |

## Mức xác minh

| Trạng thái | Số bản ghi |
|---|---|
| verified | 0 |
| partially_verified | 35 |
| unverified | 40 |
| inactive | 1 |

**Tiêu chí tôi dùng:** `partially_verified` = có trong >=2 nguồn độc lập, hoặc nguồn có dấu hiệu mới (ngày 2026 / dùng đơn vị hành chính sau 07/2025). `unverified` = 1 nguồn không rõ ngày, hoặc có mâu thuẫn. `verified` = 0 vì chưa đối chiếu được website/Facebook/Google Maps chính thức của từng sân.

## Duplicate

- Bản ghi trùng còn sót sau khi gộp (kiểm tra slug, địa chỉ, SĐT, tên+tỉnh): **0** 
- Các lượt nhắc trùng đã gộp trong lúc nhập: 6 (QV Badminton x2 bài; Long Viên bị liệt kê ở cả bài Q7 và bài Hà Nội; Cung Văn hóa Lao động ở bài cầu lông và bài pickleball; Pickleball Đỉnh Cao x2 nguồn; Sân Pickleball Đồng Nai x3 nguồn).
- Nghi trùng chưa giải quyết: `Pickleball Double T` (53/1 KP Nhất Hòa) vs `Sân Pickleball Hiệp Hòa` (Chiaki, không địa chỉ) vs mô tả `Pickleball 234`.

## Lỗi / mâu thuẫn dữ liệu đã phát hiện

- VN004 Đức Lợi: cùng bài MIA có 2 địa chỉ ở gần mục này (611 Lê Văn Thọ và 16 đường 53, An Hội Tây) -> giữ 611 Lê Văn Thọ, đặt `unverified`.
- VN007 Lavie Quận 2: giá 120k/giờ (bài TP.HCM) vs 50-80k (bài Quận 2) -> lưu khoảng 50-120k.
- VN001 QV Badminton: giờ mở cửa 5h-22h vs 5h-23h; giá 50-150k / 70-150k / 80k tùy bài.
- VN009 Long Viên: bài MIA Hà Nội liệt kê nhầm sân TP.HCM này vào Hà Nội, và ghi giá 60-100k (bài Quận 7: 55-70k) -> giữ số liệu bài Quận 7.
- VN071 Sân Pickleball Đồng Nai (NTĐ tỉnh): Chiaki ghi 6 sân, Pickleheads ghi 2 sân và yêu cầu thành viên.
- VN073 Pickleball Double T: tên và địa chỉ có thể bị ghép sai trong nguồn (mô tả 'Pickleball 234' nằm ngay trước địa chỉ), có thể trùng 'Sân Pickleball Hiệp Hòa' của Chiaki.
- VN047 Sportbase Arena (Quang Liệt, Hà Nội): bị tháo dỡ hoàn toàn 15/04/2026 (Soha, Dân trí, CafeF) -> `inactive`. Dân trí cũng ghi nhận pickleball Hà Nội đang thoái trào nên rủi ro đóng cửa cao hơn bình thường.
- Các sân pickleball Tân Bình (VN022-VN029) lấy từ bài MIA còn dùng đơn vị hành chính cũ (Phường, Quận Tân Bình) -> có thể đã cũ, đặt `unverified`.
- SĐT cố định Đà Nẵng/Tây Ninh trong nguồn ở dạng cũ (023 6xxx, 027 6xxx); đã chuẩn hóa sang 0236.../0276... và ghi dạng gốc trong `verification_notes`. Cần gọi thử.

## Thông tin còn thiếu (số bản ghi thiếu)

| Trường | Thiếu |
|---|---|
| latitude/longitude | 76/76 |
| phone | 37/76 |
| rental price | 42/76 |
| address | 2/76 |
| opening_hours | 41/76 |
| image_urls | 76/76 |
| website | 75/76 |
| facebook_url | 58/76 |

## Khoảng trống lớn

- **Bóng rổ: 0 sân**; **Bóng chuyền: 1**; **Tennis: 2**; **Bóng đá 11 người: 1** - các tìm kiếm chưa trả về địa điểm cho thuê có thông tin đủ tin cậy.
- Chưa có sân nào ở Bình Phước/Đồng Nai ngoài Biên Hòa, và chưa có Hải Phòng, Huế, Nha Trang... 
- Không có tọa độ, place_id, ảnh có quyền sử dụng, link đặt sân (booking_url).
