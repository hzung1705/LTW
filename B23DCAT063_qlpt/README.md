# HỆ THỐNG QUẢN LÝ VẬN HÀNH NHÀ TRỌ & CHUNG CƯ MINI DUNG HOUSE

Mô hình thực tế: **Quản lý Tòa nhà Chung cư mini 6 tầng, 24 căn hộ khép kín tại Cầu Giấy, Hà Nội**  
Cơ sở dữ liệu: `ql_nhatro` (MariaDB / MySQL)  
Nền tảng công nghệ: **PHP 8.x • MySQL / MariaDB • Bootstrap 5 • XAMPP**

---

## Chạy nhanh trên máy khác (Windows)

Sau khi tải toàn bộ source từ GitHub về và giải nén, chỉ cần nhấp đúp **`CHAY_WEB.bat`** ở thư mục gốc dự án. File này tự tìm XAMPP, bật MySQL, mở PHP web server và mở trang web trong trình duyệt. Không cần chép source vào `htdocs`.

Máy chạy cần cài **XAMPP** ở đường dẫn mặc định `C:\xampp` (cài một lần). Lần mở đầu, database `ql_nhatro` được tạo và import từ file SQL tự động. Nếu máy phòng thi không cho chạy file `.bat`, hãy mở XAMPP Control Panel, Start MySQL rồi chạy lại file bằng chuột phải **Run as administrator** chỉ khi XAMPP của máy yêu cầu quyền đó.

---

## 1. CÁC TÍNH NĂNG CHÍNH CỦA HỆ THỐNG

### Phân hệ Khách hàng / Cư dân (Client Portal):
1. **Trang chủ (`index.php`)**:
   - Banner giới thiệu tòa nhà Dung House chuẩn PCCC, tiện ích (khóa vân tay, thang máy, máy giặt, camera 24/7).
   - Thống kê thời gian thực: Tổng số phòng, phòng còn trống, phòng đang thuê, giá thuê từ.
   - **Sơ đồ trực quan 6 tầng (Floor Map)**: Xem mặt bằng từng tầng từ tầng 1 đến tầng 6 với màu sắc trạng thái (Xanh: Còn trống, Đỏ: Đang thuê, Vàng: Bảo trì).
   - Danh sách phòng trống nổi bật & Form gửi yêu cầu tư vấn nhanh.
2. **Khám phá danh sách phòng (`rooms.php`)**:
   - Bộ lọc đa năng theo: Số phòng/Từ khóa, Tầng (1 - 6), Loại phòng (Phòng đơn, Gác lửng, Studio ban công, Tách bếp), Trạng thái phòng, Khoảng giá thuê.
3. **Chi tiết phòng (`room-detail.php`)**:
   - Album ảnh thực tế từng góc phòng.
   - Bảng thông số: Diện tích m², Tầng, Số người ở tối đa, Bảng tiện nghi.
   - Biểu phí cố định minh bạch: Điện 3.800đ/số, Nước 30.000đ/khối, Phí dịch vụ 150.000đ/phòng, Gửi xe miễn phí.
   - **Form đặt lịch hẹn xem phòng (`bookings`)**: Khách đặt lịch chọn ngày giờ hẹn, BQL nhận thông báo ngay.
4. **Tra cứu hóa đơn & Điện nước (`invoices.php`)**:
   - Cư dân tra cứu hóa đơn theo **Số phòng** (VD: `102`) hoặc **Số điện thoại**.
   - Bảng kê chi tiết chỉ số điện cũ/mới, chỉ số nước cũ/mới, tổng tiền, số tiền đã trả và công nợ.
   - Tích hợp **Mã VietQR thanh toán tự động** theo chuẩn ngân hàng (Vietcombank) kèm nút In hóa đơn.
5. **Cổng báo hỏng & Sửa chữa (`maintenance.php`)**:
   - Cư dân gửi phiếu báo hỏng kỹ thuật (điều hòa, điện, nước, khóa cửa), tự động sinh mã phiếu `SC-YYYY-[phòng]-XX`.
   - Tra cứu tiến độ xử lý và thợ phụ trách theo mã phiếu.
6. **Liên hệ BQL (`contact.php`)**:
   - Địa chỉ, số Hotline 24/7, form gửi thư góp ý và bản đồ vị trí.

---

### Phân hệ Quản trị viên (Admin Panel - `/admin/`):
1. **Bảng điều khiển (`admin/index.php`)**:
   - Các thẻ KPI: Tổng phòng, Công suất thuê %, Phòng trống, Doanh thu đã thu và Công nợ tháng.
   - **Sơ đồ quản trị 6 tầng**: Click vào từng phòng để xem nhanh thông tin khách đang thuê và **đổi nhanh trạng thái phòng**.
   - Danh sách lịch hẹn xem phòng mới và phiếu báo hỏng cần xử lý.
2. **Quản lý phòng (`admin/rooms.php` & `admin/room-form.php`)**:
   - Thêm, sửa, xóa phòng, upload ảnh đại diện, cấu hình đơn giá điện nước riêng.
3. **Quản lý khách thuê & Hợp đồng (`admin/tenants.php` & `admin/tenant-form.php`)**:
   - Lập hợp đồng mới (tự động chuyển phòng sang trạng thái Đang thuê).
   - Quản lý CCCD, quê quán, tiền cọc, số người ở, số lượng xe gửi tầng 1.
   - Chức năng **Trả phòng / Thanh lý hợp đồng** (tự động trả phòng về trạng thái Còn trống).
4. **Quản lý hóa đơn & Tính tiền điện nước (`admin/invoices.php`, `admin/invoice-create.php`, `admin/invoice-detail.php`)**:
   - Lập hóa đơn tháng mới: Chọn phòng (tự động nạp giá phòng và tên khách), nhập số điện mới/cũ, số nước mới/cũ -> Hệ thống tự động tính thành tiền.
   - Cập nhật số tiền khách đã đóng (tự động tính công nợ còn thiếu).
   - In hóa đơn biên lai khổ A4 / nhiệt chuyên nghiệp.
5. **Quản lý lịch hẹn (`admin/bookings.php`)**:
   - Duyệt lịch hẹn, đánh dấu đã liên hệ tư vấn, hủy hẹn.
6. **Quản lý báo hỏng (`admin/maintenance.php`)**:
   - Phân công thợ kỹ thuật, ghi chú xử lý, chuyển trạng thái hoàn thành.
7. **Tin nhắn tư vấn (`admin/contacts.php`)** & **Phân loại phòng (`admin/categories.php`)**.

---

## 2. HƯỚNG DẪN CÀI ĐẶT VÀ CHẠY VỚI XAMPP

### Bước 1: Khởi động XAMPP
1. Mở ứng dụng **XAMPP Control Panel**.
2. Bấm nút **Start** ở cả 2 dịch vụ:
   - **Apache** (Cổng 80, 443)
   - **MySQL** (Cổng 3306)

### Bước 2: Đặt thư mục dự án
* Dự án hiện tại đang nằm tại: `E:\LTW`.
* Để chạy qua Apache của XAMPP, bạn có 2 cách rất đơn giản:
  * **Cách 1 (Khuyên dùng)**: Copy hoặc Move toàn bộ thư mục `LTW` này vào bên trong thư mục `C:\xampp\htdocs\LTW`.
  * **Cách 2**: Hoặc tạo VirtualHost / Alias trỏ đến `E:\LTW`.
  * **Cách 3 (Nhanh nhất không cần copy)**: Mở CMD / Terminal tại thư mục `E:\LTW` và gõ lệnh:
    ```bash
    php -S localhost:8000
    ```
    Sau đó truy cập: `http://localhost:8000`

### Bước 3: Cơ sở dữ liệu (Database)
Hệ thống có cơ chế **Tự động kết nối và Tự động Import file SQL** nếu database chưa tồn tại!
Hoặc nếu muốn import thủ công:
1. Mở trình duyệt vào: `http://localhost/phpmyadmin`
2. Tạo mới Database tên: `ql_nhatro` (Bảng mã: `utf8mb4_unicode_ci`).
3. Chọn tab **Import** (Nhập) -> Chọn file `ql_nhatro_thong_nhat_2026-11-02.sql` trong thư mục dự án -> Bấm **Import**.

---

## 3. TÀI KHOẢN ĐĂNG NHẬP HỆ THỐNG

* **Đường dẫn trang Quản trị**: `http://localhost/LTW/admin/login.php` (hoặc `http://localhost:8000/admin/login.php`)
* **Tên đăng nhập**: `admin`
* **Mật khẩu**: `admin123` (hoặc `admin`)
* **Vai trò**: Super Admin (Toàn quyền quản trị)

---

## 4. CẤU TRÚC THƯ MỤC DỰ ÁN

```
E:\LTW\
├── admin\                    # Phân hệ Quản trị viên
│   ├── includes\             # Header & Footer cho Admin
│   ├── bookings.php          # Quản lý lịch hẹn xem phòng
│   ├── categories.php        # Quản lý phân loại phòng
│   ├── contacts.php          # Quản lý tin nhắn tư vấn
│   ├── index.php             # Dashboard thống kê & Sơ đồ 6 tầng
│   ├── invoice-create.php    # Chốt số điện nước & lập hóa đơn mới
│   ├── invoice-detail.php    # Chi tiết hóa đơn, thu tiền & in ấn
│   ├── invoices.php          # Danh sách hóa đơn & công nợ
│   ├── login.php             # Đăng nhập Admin
│   ├── logout.php            # Đăng xuất
│   ├── maintenance.php       # Quản lý sửa chữa, báo hỏng
│   ├── room-form.php         # Thêm / Sửa phòng
│   ├── rooms.php             # Danh sách phòng
│   ├── tenant-form.php       # Lập hợp đồng khách thuê
│   └── tenants.php           # Quản lý khách thuê & trả phòng
├── assets\                   # Tài nguyên giao diện
│   └── css\style.css         # CSS giao diện hiện đại, responsive
├── config\
│   └── database.php          # Kết nối PDO MySQL & tự động import SQL
├── includes\
│   ├── footer.php            # Footer cho người dùng
│   ├── functions.php         # Các hàm tiện ích (tiền tệ, ngày tháng, badge, ảnh...)
│   └── header.php            # Header & Menu cho người dùng
├── uploads\                  # Thư mục lưu ảnh phòng upload
│   └── rooms\
├── .htaccess                 # Cấu hình Apache UTF-8
├── contact.php               # Trang liên hệ
├── index.php                 # Trang chủ & Sơ đồ tầng khách xem
├── invoices.php              # Tra cứu hóa đơn điện nước & QR thanh toán
├── maintenance.php           # Cổng cư dân báo hỏng & theo dõi tiến độ
├── ql_nhatro_thong_nhat_2026-11-02.sql # File dump Database MariaDB
├── README.md                 # Hướng dẫn chi tiết
├── room-detail.php           # Chi tiết phòng & đặt lịch xem phòng
└── rooms.php                 # Danh sách & bộ lọc phòng trọ
```
