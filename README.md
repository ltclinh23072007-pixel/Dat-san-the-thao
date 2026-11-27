# SportBook — Nền tảng Đặt sân Thể thao & Quản lý Giải đấu

Website đặt sân thể thao trực tuyến và quản lý lịch/giải đấu xây dựng bằng **PHP (PDO)**, **MySQL**, **HTML/CSS/JavaScript**, thiết kế giao diện tối chủ đạo Xanh đen (`#0B1320`) kết hợp điểm nhấn Vàng đồng (`#C5A059`) cùng các hiệu ứng chuyển động mượt mà.

## Tính năng chính

* **Tìm kiếm và lọc sân theo tỉnh/thành phố:** Hỗ trợ lọc nhanh theo loại địa điểm, tỉnh/thành phố, bộ môn (Cầu lông, Pickleball, Tennis, Bóng đá, Bóng rổ, Bóng chuyền...) và tên sân/địa chỉ.
* **Đặt sân theo khung giờ & chống trùng lịch:** Chọn ngày và khung giờ linh hoạt, tự động tính tổng tiền theo thời lượng và kiểm tra chống trùng giờ trên cơ sở dữ liệu.
* **Thanh toán QR, thông báo chủ sân và xuất hóa đơn:** Hỗ trợ thanh toán chuyển khoản ngân hàng hoặc ví điện tử/MoMo kèm mã QR, nội dung chuyển khoản tự động, bước xác nhận chuyển khoản, thông báo tới chủ sân (`owner_id`) và trang xem/in hóa đơn (`invoice.php`).
* **Khiếu nại và giải quyết tranh chấp (`disputes.php`):** Cho phép người dùng gửi yêu cầu đối soát chuyển khoản, phản ánh sự cố hoặc trao đổi giải quyết mâu thuẫn hai chiều với chủ sân và quản trị viên.
* **Phân quyền đa chủ sân và quản trị viên:** Mỗi chủ sân quản lý riêng sân và đơn đặt thuộc quyền sở hữu của mình; khu vực quản trị điều phối toàn hệ thống.

## Cấu trúc thư mục

* `index.php` — Trang chủ giới thiệu sân chơi, địa điểm tổ chức giải và giải đấu đang mở đăng ký.
* `courts.php` & `court-detail.php` — Danh sách sân và trang chi tiết, chọn khung giờ, đặt sân.
* `my-bookings.php` & `invoice.php` — Lịch sử đặt sân của người dùng và trang hóa đơn.
* `disputes.php` — Trung tâm khiếu nại, đối soát và giải quyết tranh chấp.
* `owner/` & `admin/` — Cổng quản lý dành cho chủ sân và quản trị viên.
* `api/` — Các điểm xử lý dữ liệu và thao tác phía máy chủ.
* `assets/` — File giao diện (`css/`, `js/`, `images/`).
* `config/` & `includes/` — Cấu hình kết nối CSDL và các hàm dùng chung.
* `database/sportbook_db.sql` — File khởi tạo cấu trúc bảng và dữ liệu mẫu MySQL.

## Hướng dẫn chạy dự án trên local (XAMPP)

1. Sao chép thư mục dự án vào thư mục web của XAMPP (`htdocs/dat_san_the_thao` hoặc đường dẫn tương ứng trên máy bạn).
2. Khởi động **Apache** và **MySQL** trong XAMPP Control Panel.
3. Mở `http://localhost/phpmyadmin`, tạo database (ví dụ `sportbook_db`) và **Import** file `database/sportbook_db.sql`.
4. Kiểm tra thông tin kết nối database trong thư mục `config/` cho khớp với cấu hình MySQL local của bạn.
5. Truy cập `http://localhost/dat_san_the_thao/` trên trình duyệt để sử dụng.
```[cite: 11]

### Mẹo nhỏ trên GitHub
* Trong ảnh đang có file `.DS_Store` nằm trong danh sách file của repo — sau khi commit xong `README.md`, bạn có thể xóa `.DS_Store` (hoặc đảm bảo `.gitignore` có dòng `.DS_Store`) để thư mục trên GitHub sạch sẽ hơn[cite: 11].
