<?php
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

// Xử lý gửi tin nhắn tư vấn nhanh từ trang chủ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_contact') {
    $fullname = sanitize($_POST['fullname'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $message  = sanitize($_POST['message'] ?? 'Khách yêu cầu tư vấn phòng trọ từ trang chủ.');

    if ($fullname && $phone) {
        $insStmt = $db->prepare("INSERT INTO contact_messages (fullname, phone, subject, message) VALUES (?, ?, 'Tư vấn thuê phòng', ?)");
        $insStmt->execute([$fullname, $phone, $message]);
        set_flash('success', 'Cảm ơn bạn! Ban Quản Lý Dung House đã nhận thông tin và sẽ gọi lại tư vấn trong ít phút.');
        redirect(BASE_URL . '/user/index.php#contact-section');
    } else {
        set_flash('danger', 'Vui lòng nhập họ tên và số điện thoại liên hệ!');
    }
}

// Lấy thống kê số lượng phòng
$statStmt = $db->query("
    SELECT 
        COUNT(*) as total_rooms,
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available_rooms,
        SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) as rented_rooms,
        MIN(price) as min_price
    FROM rooms
");
$stats = $statStmt->fetch();

// Lấy tất cả các phòng để dựng sơ đồ tầng (Floor Map)
$allRoomsStmt = $db->query("
    SELECT r.*, c.name as category_name 
    FROM rooms r 
    JOIN categories c ON r.category_id = c.id 
    ORDER BY r.floor DESC, r.room_number ASC
");
$allRooms = $allRoomsStmt->fetchAll();

// Gom nhóm phòng theo tầng
$floors = [];
foreach ($allRooms as $rm) {
    $floors[$rm['floor']][] = $rm;
}

// Lấy 6 phòng trống tiêu biểu
$availableRoomsStmt = $db->query("
    SELECT r.*, c.name as category_name 
    FROM rooms r 
    JOIN categories c ON r.category_id = c.id 
    WHERE r.status = 'available'
    ORDER BY r.floor ASC, r.room_number ASC 
    LIMIT 6
");
$availableRooms = $availableRoomsStmt->fetchAll();

$pageTitle = "Trang Chủ - Hệ Thống Chung Cư Mini Dung House Cầu Giấy";
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Hero Banner -->
<section class="hero-section text-white mb-5">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge bg-primary px-3 py-2 text-uppercase fw-bold rounded-pill mb-3">
                    An ninh vân tay 24/7 - PCCC chuẩn 100%
                </span>
                <h1 class="display-4 fw-extrabold mb-3 text-white">
                    Chung Cư Mini Cao Cấp <br><span class="text-info">Dung House Cầu Giấy</span>
                </h1>
                <p class="lead text-light mb-4 text-opacity-75">
                    Tòa nhà 6 tầng khang trang với 24 căn hộ mini khép kín, full nội thất xách vali vào ở, thang máy tốc độ cao, ra vào khóa vân tay tự do, không chung chủ.
                </p>

                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= BASE_URL ?>/user/rooms.php" class="btn btn-primary btn-lg px-4 rounded-pill fw-semibold shadow">
                        Xem tất cả phòng
                    </a>
                    <a href="#floor-map" class="btn btn-outline-light btn-lg px-4 rounded-pill fw-semibold">
                        Sơ đồ 6 tầng
                    </a>
                </div>
            </div>

            <!-- Khối Thống kê nhanh -->
            <div class="col-lg-5">
                <div class="hero-stats-box">
                    <h5 class="fw-bold mb-3 text-white border-bottom border-light border-opacity-25 pb-2">
                        Tình trạng phòng hôm nay
                    </h5>
                    <div class="row g-3 text-center">
                        <div class="col-6">
                            <div class="bg-dark bg-opacity-50 p-3 rounded-3 border border-secondary border-opacity-25">
                                <span class="d-block text-secondary small text-uppercase">Tổng số phòng</span>
                                <h3 class="fw-bold text-white mb-0"><?= $stats['total_rooms'] ?></h3>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-success bg-opacity-25 p-3 rounded-3 border border-success border-opacity-50">
                                <span class="d-block text-success-emphasis small text-uppercase fw-semibold">Đang còn trống</span>
                                <h3 class="fw-bold text-success mb-0"><?= $stats['available_rooms'] ?></h3>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-danger bg-opacity-25 p-3 rounded-3 border border-danger border-opacity-50">
                                <span class="d-block text-danger-emphasis small text-uppercase fw-semibold">Đang cho thuê</span>
                                <h3 class="fw-bold text-danger mb-0"><?= $stats['rented_rooms'] ?></h3>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-info bg-opacity-25 p-3 rounded-3 border border-info border-opacity-50">
                                <span class="d-block text-info-emphasis small text-uppercase fw-semibold">Giá chỉ từ</span>
                                <h3 class="fw-bold text-info mb-0"><?= format_money($stats['min_price']) ?></h3>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top border-light border-opacity-25 small text-light text-opacity-75">
                        Địa chỉ: Số 18, Ngõ 86 Cầu Giấy (Cách ĐH Quốc Gia, Thương Mại, Giao Thông 5-10p).
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tiện ích tòa nhà -->
<section class="container mb-5">
    <div class="text-center mb-4">
        <h6 class="text-primary text-uppercase fw-bold small">Trải nghiệm sống tiện nghi</h6>
        <h3 class="fw-bold text-dark">Tiện ích đẳng cấp tại Dung House</h3>
    </div>

    <div class="row g-4 text-center">
        <div class="col-md-3 col-6">
            <div class="p-3 bg-white rounded-3 shadow-sm border h-100">
                <span class="badge bg-primary mb-2">01</span>
                <h6 class="fw-bold mb-1">Khóa Cửa Vân Tay</h6>
                <p class="text-secondary small mb-0">Ra vào tự do 24/7, không chung chủ, thẻ từ phân tầng.</p>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-3 bg-white rounded-3 shadow-sm border h-100">
                <span class="badge bg-info text-dark mb-2">02</span>
                <h6 class="fw-bold mb-1">Thang Máy Tốc Độ Cao</h6>
                <p class="text-secondary small mb-0">Thang máy êm ái di chuyển nhanh chóng từ tầng 1 đến tầng 6.</p>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-3 bg-white rounded-3 shadow-sm border h-100">
                <span class="badge bg-danger mb-2">03</span>
                <h6 class="fw-bold mb-1">Chuẩn An Toàn PCCC</h6>
                <p class="text-secondary small mb-0">Hệ thống báo cháy tự động, thang thoát hiểm, bình bọt từng tầng.</p>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-3 bg-white rounded-3 shadow-sm border h-100">
                <span class="badge bg-success mb-2">04</span>
                <h6 class="fw-bold mb-1">Sân Phơi & Máy Giặt</h6>
                <p class="text-secondary small mb-0">Sân thượng tầng 6 lộng gió có máy giặt chung miễn phí.</p>
            </div>
        </div>
    </div>
</section>

<!-- SƠ ĐỒ TRỰC QUAN 6 TẦNG (FLOOR MAP) -->
<section id="floor-map" class="container mb-5">
    <div class="floor-map-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom">
            <div>
                <span class="badge bg-secondary mb-1">Sơ đồ tòa nhà</span>
                <h3 class="fw-bold text-dark mb-0">Sơ đồ 6 Tầng Phòng Trọ</h3>
            </div>
            <!-- Chú thích trạng thái -->
            <div class="d-flex gap-3 small fw-semibold mt-2 mt-md-0">
                <span class="d-flex align-items-center"><span class="badge bg-success me-1">&nbsp;</span> Còn trống</span>
                <span class="d-flex align-items-center"><span class="badge bg-danger me-1">&nbsp;</span> Đang thuê</span>
                <span class="d-flex align-items-center"><span class="badge bg-warning me-1">&nbsp;</span> Bảo trì</span>
            </div>
        </div>

        <p class="text-secondary small mb-4">
            Bấm vào bất kỳ phòng nào để xem chi tiết ảnh thực tế, tiện nghi và đặt lịch hẹn xem phòng ngay:
        </p>

        <!-- Danh sách các tầng từ Tầng 6 xuống Tầng 1 -->
        <?php foreach ($floors as $floorNum => $floorRooms): ?>
            <div class="floor-row">
                <div class="row align-items-center g-3">
                    <div class="col-md-2 col-12">
                        <div class="bg-dark text-white text-center py-2 px-3 rounded-3">
                            <span class="text-uppercase small text-secondary d-block">Mặt bằng</span>
                            <strong class="fs-5">TẦNG <?= $floorNum ?></strong>
                        </div>
                    </div>
                    <div class="col-md-10 col-12">
                        <div class="row g-2">
                            <?php foreach ($floorRooms as $rm): ?>
                                <div class="col-lg-3 col-6">
                                    <a href="<?= BASE_URL ?>/user/room-detail.php?id=<?= $rm['id'] ?>" class="text-decoration-none">
                                        <div class="room-box-map status-<?= $rm['status'] ?>">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="fs-5">P.<?= $rm['room_number'] ?></strong>
                                                <small class="fw-bold"><?= $rm['area'] ?> m²</small>
                                            </div>
                                            <div class="small text-truncate mb-1" title="<?= htmlspecialchars($rm['category_name']) ?>">
                                                <?= htmlspecialchars($rm['category_name']) ?>
                                            </div>
                                            <div class="fw-bold">
                                                <?= format_money($rm['price']) ?>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- CÁC PHÒNG ĐANG CÒN TRỐNG TIÊU BIỂU -->
<section class="container mb-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h6 class="text-success text-uppercase fw-bold small">Sẵn sàng dọn vào ở</h6>
            <h3 class="fw-bold text-dark mb-0">Các phòng đang còn trống</h3>
        </div>
        <a href="<?= BASE_URL ?>/user/rooms.php?status=available" class="btn btn-outline-primary btn-sm rounded-pill fw-semibold">
            Xem tất cả phòng trống
        </a>
    </div>

    <div class="row g-4">
        <?php if (!empty($availableRooms)): ?>
            <?php foreach ($availableRooms as $room): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="room-card h-100 d-flex flex-direction-column">
                        <div class="room-card-img-wrapper">
                            <img src="<?= get_room_image($room['image'], $room['id']) ?>" alt="<?= htmlspecialchars($room['title']) ?>" loading="lazy" onerror="this.onerror=null; this.src='<?= BASE_URL ?>/assets/images/room-placeholder.svg';">
                            <span class="room-badge-status bg-success text-white">
                                Còn trống
                            </span>
                            <span class="room-badge-floor">
                                Tầng <?= $room['floor'] ?> • P.<?= $room['room_number'] ?>
                            </span>
                        </div>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <span class="badge bg-light text-primary border mb-2 align-self-start">
                                <?= htmlspecialchars($room['category_name']) ?>
                            </span>
                            <h5 class="fw-bold text-dark mb-2 text-truncate" title="<?= htmlspecialchars($room['title']) ?>">
                                <a href="<?= BASE_URL ?>/user/room-detail.php?id=<?= $room['id'] ?>" class="text-dark text-decoration-none hover-primary">
                                    <?= htmlspecialchars($room['title']) ?>
                                </a>
                            </h5>

                            <div class="d-flex justify-content-between small text-secondary mb-3">
                                <span><?= $room['area'] ?> m²</span>
                                <span>Tối đa <?= $room['max_occupants'] ?> người</span>
                                <span><?= $room['views'] ?> lượt xem</span>
                            </div>

                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-secondary small d-block">Giá thuê:</span>
                                    <span class="room-price-tag"><?= format_money($room['price']) ?><small class="text-secondary fw-normal fs-6">/tháng</small></span>
                                </div>
                                <a href="<?= BASE_URL ?>/user/room-detail.php?id=<?= $room['id'] ?>" class="btn btn-primary btn-sm px-3 rounded-pill fw-semibold">
                                    Xem chi tiết
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <h5>Hiện tại toàn bộ 24 phòng đều đã kín khách thuê!</h5>
                <p class="text-secondary">Bạn hãy gửi lại thông tin để khi có phòng trống BQL sẽ gọi báo cho bạn đầu tiên.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Form Tư vấn & Hẹn xem phòng -->
<section id="contact-section" class="container mb-5">
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
        <div class="card-body p-4 p-md-5 text-white">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <span class="badge bg-info text-dark fw-bold px-3 py-1 rounded-pill mb-2">Hỗ trợ 24/7</span>
                    <h2 class="fw-bold mb-3">Bạn cần tìm phòng trọ tại Cầu Giấy?</h2>
                    <p class="text-light text-opacity-75 mb-4">
                        Để lại số điện thoại, Ban Quản Lý Dung House sẽ chủ động liên hệ gửi video phòng thực tế và đón bạn xem phòng trực tiếp miễn phí!
                    </p>
                    <div class="d-flex flex-column gap-2 small text-light text-opacity-75">
                        <div>Hotline: <strong>0988.123.456</strong></div>
                        <div>Địa chỉ: Số 18, Ngõ 86 Cầu Giấy, Hà Nội</div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="bg-white text-dark p-4 rounded-3 shadow">
                        <h5 class="fw-bold mb-3 text-dark">Gửi yêu cầu tư vấn nhanh</h5>
                        <form action="<?= BASE_URL ?>/user/index.php" method="POST">
                            <input type="hidden" name="action" value="quick_contact">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Họ và tên của bạn:</label>
                                <input type="text" name="fullname" class="form-control" placeholder="Ví dụ: Nguyễn Văn A" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Số điện thoại / Zalo:</label>
                                <input type="tel" name="phone" class="form-control" placeholder="Ví dụ: 0912 345 678" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nhu cầu (Loại phòng / Tầng mong muốn):</label>
                                <textarea name="message" class="form-control" rows="2" placeholder="Tôi muốn tìm phòng có gác lửng / ban công dọn vào đầu tháng..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold rounded-pill">
                                Gửi thông tin ngay
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
