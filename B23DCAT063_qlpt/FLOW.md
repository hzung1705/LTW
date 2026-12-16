# Luồng hoạt động hệ thống Eco House

Tài liệu này mô tả luồng thực tế của project `E:/LTW` theo các file PHP hiện có.

## 1. Luồng tổng quát

```mermaid
flowchart TD
    A([Người dùng truy cập website]) --> B{Khu vực nào?}

    B -->|Cư dân / khách| C[index.php - Trang chủ]
    B -->|Quản trị| L[admin/login.php]

    C --> D[rooms.php - Danh sách phòng]
    C --> E[contact.php - Liên hệ]
    C --> F[invoices.php - Tra cứu hóa đơn]
    C --> G[maintenance.php - Báo hỏng]
    D --> H[room-detail.php?id=...]
    H --> I{Gửi lịch xem phòng?}
    I -->|Có| J[(bookings)]
    I -->|Không| H
    C --> K{Gửi tư vấn nhanh?}
    K -->|Có| M[(contact_messages)]
    E --> M
    G --> N{Tạo phiếu sửa chữa?}
    N -->|Có| O[(maintenance_requests)]
    G -->|Tra mã phiếu| P[Hiển thị tiến độ xử lý]
    F --> Q[(invoices)]
    F -->|Tìm theo phòng / SĐT| Q

    L --> R{Đăng nhập hợp lệ?}
    R -->|Không| L
    R -->|Có| S[admin/index.php - Dashboard]
    S --> T[Quản lý phòng]
    S --> U[Quản lý khách thuê]
    S --> V[Quản lý hóa đơn]
    S --> W[Quản lý lịch hẹn]
    S --> X[Quản lý báo hỏng]
    S --> Y[Quản lý tin nhắn]
    S --> Z[Quản lý loại phòng]

    T --> AA[(rooms / room_images)]
    U --> AB[(tenants)]
    V --> Q
    W --> J
    X --> O
    Y --> M
    Z --> AC[(categories)]

    AD[includes/functions.php] -. dùng chung .-> C
    AD -. dùng chung .-> L
    AD -. require_admin / session .-> S
    AE[config/database.php] -. PDO .-> AD
    AE --> AF[(MySQL / MariaDB: ql_nhatro)]
    AA --> AF
    AB --> AF
    Q --> AF
    J --> AF
    O --> AF
    M --> AF
    AC --> AF
```

## 2. Luồng cư dân / khách thuê

```mermaid
flowchart LR
    A([Bắt đầu]) --> B[index.php]
    B --> C{Chọn chức năng}

    C -->|Xem phòng| D[rooms.php]
    D --> D1[GET: floor, category, status, price_range, search, sort]
    D1 --> E[room-detail.php?id]
    E --> F{POST book_appointment}
    F -->|Dữ liệu hợp lệ| G[INSERT bookings, status=pending]
    G --> H[Redirect về room-detail.php]
    F -->|Thiếu dữ liệu| E

    C -->|Tư vấn nhanh| I[POST index.php: quick_contact]
    I --> J[INSERT contact_messages]
    J --> K[Flash message + redirect về #contact-section]

    C -->|Liên hệ| L[POST contact.php]
    L --> M[INSERT contact_messages]
    M --> N[Flash message + redirect contact.php]

    C -->|Tra hóa đơn| O[invoices.php]
    O --> P[GET q: phòng hoặc số điện thoại]
    P --> Q[SELECT invoices + tenant / room]
    Q --> R[Hiển thị chi tiết, công nợ, VietQR, in hóa đơn]

    C -->|Báo hỏng| S[POST maintenance.php: create_ticket]
    S --> T[Sinh mã SC-YYYY-phòng-XX]
    T --> U[INSERT maintenance_requests]
    U --> V[Redirect maintenance.php?track= mã phiếu]
    V --> W[SELECT và hiển thị trạng thái xử lý]
```

## 3. Luồng quản trị

```mermaid
flowchart TD
    A([Truy cập /admin]) --> B[admin/login.php]
    B --> C{POST username/password}
    C -->|Sai| D[Flash lỗi + ở lại trang đăng nhập]
    C -->|Đúng| E[Session admin_id + redirect]
    E --> F[admin/index.php - Dashboard]

    F --> G{Chọn phân hệ}
    G -->|Phòng| H[admin/rooms.php]
    H --> H1[admin/room-form.php]
    H1 --> H2[INSERT / UPDATE rooms + upload ảnh]

    G -->|Khách thuê| I[admin/tenants.php]
    I --> I1[admin/tenant-form.php]
    I1 --> I2[INSERT / UPDATE tenants]
    I2 --> I3[UPDATE rooms.status = rented]
    I --> I4[Trả phòng]
    I4 --> I5[tenant.status = ended và rooms.status = available]

    G -->|Hóa đơn| J[admin/invoices.php]
    J --> J1[admin/invoice-create.php]
    J1 --> J2[Tính tiền phòng + điện + nước + dịch vụ]
    J2 --> J3[INSERT invoices]
    J --> J4[admin/invoice-detail.php]
    J4 --> J5[UPDATE paid_amount + debt_amount]

    G -->|Lịch hẹn| K[admin/bookings.php]
    K --> K1[Đổi pending / contacted / cancelled]

    G -->|Báo hỏng| L[admin/maintenance.php]
    L --> L1[Phân công kỹ thuật + ghi chú + trạng thái]
    L1 --> L2[UPDATE maintenance_requests]

    G -->|Tin nhắn| M[admin/contacts.php]
    M --> M1[Đổi trạng thái / xóa]

    G -->|Loại phòng| N[admin/categories.php]
    N --> N1[INSERT / UPDATE / DELETE categories]

    O[admin/logout.php] --> P[Hủy session + về login]
    F --> O
```

## 4. Luồng dùng chung và bảo vệ truy cập

```mermaid
flowchart LR
    A[PHP page] --> B[includes/functions.php]
    B --> C[config/database.php]
    C --> D[getDB(): PDO]
    D --> E[(ql_nhatro)]
    B --> F[session_start]
    B --> G[sanitize / redirect / flash]
    B --> H[require_admin]
    H -->|Chưa có admin_id| I[Redirect admin/login.php]
    H -->|Đã xác thực| J[Cho phép xử lý trang admin]
```

## 5. Bảng ánh xạ file và chức năng

| Nhóm | File | Vai trò |
|---|---|---|
| Cổng cư dân | `index.php` | Trang chủ, thống kê phòng, tư vấn nhanh |
| Cổng cư dân | `rooms.php` | Lọc và sắp xếp danh sách phòng |
| Cổng cư dân | `room-detail.php` | Chi tiết phòng, tăng lượt xem, đặt lịch |
| Cổng cư dân | `invoices.php` | Tra cứu hóa đơn theo phòng / số điện thoại |
| Cổng cư dân | `maintenance.php` | Tạo và tra cứu phiếu báo hỏng |
| Cổng cư dân | `contact.php` | Gửi tin nhắn liên hệ |
| Admin | `admin/login.php` | Xác thực quản trị viên |
| Admin | `admin/index.php` | Dashboard và đổi nhanh trạng thái phòng |
| Admin | `admin/rooms.php`, `admin/room-form.php` | CRUD phòng và ảnh |
| Admin | `admin/tenants.php`, `admin/tenant-form.php` | Hợp đồng, khách thuê, trả phòng |
| Admin | `admin/invoices.php`, `admin/invoice-create.php`, `admin/invoice-detail.php` | Lập, thu và theo dõi hóa đơn |
| Admin | `admin/bookings.php` | Duyệt và cập nhật lịch hẹn |
| Admin | `admin/maintenance.php` | Phân công và cập nhật báo hỏng |
| Admin | `admin/contacts.php` | Xử lý tin nhắn tư vấn |
| Admin | `admin/categories.php` | CRUD loại phòng |
| Dùng chung | `includes/functions.php` | Kết nối hàm, session, auth, flash, redirect |
| Dùng chung | `config/database.php` | PDO, tạo database và import SQL tự động |

