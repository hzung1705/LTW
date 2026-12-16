<?php
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Xử lý gửi Form Đặt lịch xem phòng (Bookings) TRƯỚC KHI GỬI HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book_appointment') {
    $customer_name  = sanitize($_POST['customer_name'] ?? '');
    $customer_phone = sanitize($_POST['customer_phone'] ?? '');
    $customer_email = sanitize($_POST['customer_email'] ?? '');
    $appointment_date = sanitize($_POST['appointment_date'] ?? '');
    $note           = sanitize($_POST['note'] ?? '');

    if ($customer_name && $customer_phone && $appointment_date) {
        $insStmt = $db->prepare("
            INSERT INTO bookings (room_id, customer_name, customer_phone, customer_email, appointment_date, note, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'pending')
        ");
        $insStmt->execute([$id, $customer_name, $customer_phone, $customer_email, $appointment_date, $note]);
        set_flash('success', '<strong>Đặt lịch xem phòng thành công!</strong> Ban Quản Lý Dung House sẽ gọi điện cho bạn qua số <b>' . htmlspecialchars($customer_phone) . '</b> để xác nhận giờ hẹn.');
        redirect(BASE_URL . '/user/room-detail.php?id=' . $id);
    } else {
        set_flash('danger', 'Vui lòng điền đầy đủ Họ tên, Số điện thoại và Ngày hẹn xem phòng!');
    }
}

// Lấy thông tin phòng
$stmt = $db->prepare("
    SELECT r.*, c.name as category_name 
    FROM rooms r 
    JOIN categories c ON r.category_id = c.id 
    WHERE r.id = ?
");
$stmt->execute([$id]);
$room = $stmt->fetch();

if (!$room) {
    require_once __DIR__ . '/../includes/header.php';
    echo "<div class='container py-5 text-center'>
            <div class='alert alert-danger'>Phòng không tồn tại hoặc đã bị xóa!</div>
            <a href='" . BASE_URL . "/user/rooms.php' class='btn btn-primary'>Quay lại danh sách phòng</a>
          </div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Tăng lượt xem
$db->prepare("UPDATE rooms SET views = views + 1 WHERE id = ?")->execute([$id]);

// Lấy album ảnh của phòng từ bảng room_images
$imgStmt = $db->prepare("SELECT * FROM room_images WHERE room_id = ? ORDER BY id ASC");
$imgStmt->execute([$id]);
$roomImages = $imgStmt->fetchAll();

// Tiện ích phòng
$amenitiesList = array_map('trim', explode(',', $room['amenities'] ?? ''));

// Phòng tương tự
$relatedStmt = $db->prepare("
    SELECT r.*, c.name as category_name 
    FROM rooms r 
    JOIN categories c ON r.category_id = c.id 
    WHERE r.id != ? AND (r.category_id = ? OR r.floor = ?)
    ORDER BY r.status = 'available' DESC, r.id ASC 
    LIMIT 3
");
$relatedStmt->execute([$id, $room['category_id'], $room['floor']]);
$relatedRooms = $relatedStmt->fetchAll();

$pageTitle = htmlspecialchars($room['title']);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mb-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/user/index.php" class="text-decoration-none">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/user/rooms.php" class="text-decoration-none">Danh sách phòng</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/user/rooms.php?floor=<?= $room['floor'] ?>" class="text-decoration-none">Tầng <?= $room['floor'] ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Phòng <?= htmlspecialchars($room['room_number']) ?></li>
        </ol>
    </nav>

    <!-- Header Thông tin phòng -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge bg-primary text-uppercase"><?= htmlspecialchars($room['category_name']) ?></span>
                <span class="badge bg-dark">Tầng <?= $room['floor'] ?></span>
                <?= status_badge_room($room['status']) ?>
            </div>
            <h2 class="fw-bold text-dark mb-1"><?= htmlspecialchars($room['title']) ?></h2>
            <p class="text-secondary small mb-0">
                Địa chỉ: Số 18, Ngõ 86 Cầu Giấy, Quan Hoa, Cầu Giấy, Hà Nội
                <span class="mx-2">•</span>
                <?= $room['views'] ?> lượt xem
            </p>
        </div>
        <div class="text-md-end">
            <span class="text-secondary small d-block">Giá thuê trọn gói:</span>
            <h2 class="fw-bold text-primary mb-0"><?= format_money($room['price']) ?><small class="text-secondary fw-normal fs-6">/tháng</small></h2>
        </div>
    </div>

    <!-- GALLERY ẢNH & FORM ĐẶT PHÒNG -->
    <div class="row g-4 mb-5">
        <!-- Cột Ảnh chi tiết -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-3">
                <div class="position-relative" style="height: 420px; background: #0f172a;">
                    <img id="mainGalleryImg" src="<?= get_room_image($room['image'], $room['id']) ?>" class="w-100 h-100 object-fit-cover" alt="<?= htmlspecialchars($room['title']) ?>" onerror="this.onerror=null; this.src='<?= BASE_URL ?>/assets/images/room-placeholder.svg';">
                    <div class="position-absolute bottom-0 start-0 w-100 p-3 bg-gradient bg-dark bg-opacity-75 text-white">
                        <small class="fw-semibold" id="imgCaptionText">Hình ảnh thực tế căn hộ mini Phòng <?= htmlspecialchars($room['room_number']) ?> • Dung House</small>
                    </div>
                </div>
            </div>

            <!-- Ảnh Thumbnail -->
            <?php if (!empty($roomImages)): ?>
                <div class="d-flex gap-2 overflow-x-auto pb-2" style="scrollbar-width: thin;">
                    <img src="<?= get_room_image($room['image'], $room['id']) ?>" class="rounded-3 border border-2 border-primary thumbnail-item" style="width: 90px; height: 65px; object-fit: cover; cursor: pointer;" onclick="changeMainImage(this.src, 'Ảnh đại diện', this)" onerror="this.onerror=null; this.src='<?= BASE_URL ?>/assets/images/room-placeholder.svg';" alt="Ảnh đại diện">
                    <?php foreach ($roomImages as $imgIdx => $img): ?>
                        <img src="<?= get_room_image($img['image_url'], $room['id'] * 10 + $imgIdx) ?>" class="rounded-3 border thumbnail-item" style="width: 90px; height: 65px; object-fit: cover; cursor: pointer;" onclick="changeMainImage(this.src, '<?= htmlspecialchars($img['caption'] ?? ('Ảnh chi tiết ' . ($imgIdx + 1))) ?>', this)" onerror="this.onerror=null; this.src='<?= BASE_URL ?>/assets/images/room-placeholder.svg';" alt="<?= htmlspecialchars($img['caption'] ?? 'Ảnh chi tiết') ?>">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- BẢNG THÔNG SỐ VÀ TIỆN ÍCH -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mt-4">
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-3">Thông số căn phòng</h5>
                <div class="row g-3 text-secondary mb-4">
                    <div class="col-sm-4 col-6">
                        <div class="p-3 bg-light rounded-3 text-center">
                            <span class="d-block small text-muted">Diện tích</span>
                            <strong class="text-dark fs-5"><?= $room['area'] ?> m²</strong>
                        </div>
                    </div>
                    <div class="col-sm-4 col-6">
                        <div class="p-3 bg-light rounded-3 text-center">
                            <span class="d-block small text-muted">Vị trí</span>
                            <strong class="text-dark fs-5">Tầng <?= $room['floor'] ?></strong>
                        </div>
                    </div>
                    <div class="col-sm-4 col-12">
                        <div class="p-3 bg-light rounded-3 text-center">
                            <span class="d-block small text-muted">Số người ở tối đa</span>
                            <strong class="text-dark fs-5"><?= $room['max_occupants'] ?> người</strong>
                        </div>
                    </div>
                </div>

                <h5 class="fw-bold text-dark border-bottom pb-3 mb-3">Trang thiết bị & Tiện nghi</h5>
                <div class="mb-4">
                    <?php if (!empty($amenitiesList)): ?>
                        <?php foreach ($amenitiesList as $amenity): ?>
                            <?php if ($amenity): ?>
                                <span class="amenity-pill py-2 px-3 fw-medium">
                                    <?= htmlspecialchars($amenity) ?>
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="text-muted small">Đầy đủ nội thất cơ bản</span>
                    <?php endif; ?>
                </div>

                <h5 class="fw-bold text-dark border-bottom pb-3 mb-3">Mô tả chi tiết</h5>
                <div class="text-secondary leading-relaxed mb-3" style="white-space: pre-line;">
                    <?= (strpos($room['description'], '<p>') !== false || strpos($room['description'], '<br') !== false) ? $room['description'] : htmlspecialchars($room['description']) ?>
                </div>
            </div>
        </div>

        <!-- Cột Phải: Biểu phí & Form Đặt lịch hẹn xem phòng -->
        <div class="col-lg-4">
            <!-- Card Biểu phí minh bạch -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="background: #f1f5f9;">
                <h5 class="fw-bold text-dark mb-3">Biểu phí cố định</h5>
                <ul class="list-unstyled mb-0 small">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span>Tiền điện sinh hoạt:</span>
                        <strong class="text-dark"><?= format_money($room['electricity_price'] ?? 3800) ?> / số</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span>Tiền nước sạch:</span>
                        <strong class="text-dark"><?= format_money($room['water_price'] ?? 30000) ?> / khối</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span>Dịch vụ chung (Wifi, rác, thang máy):</span>
                        <strong class="text-dark">150.000 đ / phòng</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2">
                        <span>Chỗ để xe máy:</span>
                        <strong class="text-success fw-bold">Miễn phí tầng 1</strong>
                    </li>
                </ul>
            </div>

            <!-- Card Form Đặt lịch hẹn xem phòng -->
            <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 90px;">
                <h5 class="fw-bold text-dark mb-2">Đặt lịch xem phòng này</h5>
                <p class="text-secondary small mb-3">BQL sẽ gọi điện xác nhận trong 15 phút và đón tiếp bạn trực tiếp.</p>

                <?php if ($room['status'] === 'rented'): ?>
                    <div class="alert alert-warning small mb-3">
                        Phòng này hiện đang có khách thuê, bạn có thể hẹn xem trước khi hết hợp đồng.
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/user/room-detail.php?id=<?= $room['id'] ?>" method="POST">
                    <input type="hidden" name="action" value="book_appointment">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Họ và tên của bạn: *</label>
                        <input type="text" name="customer_name" class="form-control" placeholder="Nguyễn Văn A" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Số điện thoại liên hệ: *</label>
                        <input type="tel" name="customer_phone" class="form-control" placeholder="0912 345 678" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email (nếu có):</label>
                        <input type="email" name="customer_email" class="form-control" placeholder="example@gmail.com">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ngày dự kiến qua xem: *</label>
                        <input type="date" name="appointment_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ghi chú giờ hẹn:</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Ví dụ: Khoảng 17h30 chiều nay sau giờ tan làm..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm">
                        Xác nhận đặt lịch ngay
                    </button>
                </form>

                <div class="mt-3 text-center">
                    <small class="text-secondary">Hoặc gọi trực tiếp Hotline BQL:</small>
                    <a href="tel:0988123456" class="d-block fw-bold text-success fs-5 text-decoration-none mt-1">
                        0988.123.456
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- PHÒNG TƯƠNG TỰ -->
    <?php if (!empty($relatedRooms)): ?>
        <div class="mt-5 pt-4 border-top">
            <h4 class="fw-bold text-dark mb-4">Có thể bạn cũng quan tâm</h4>
            <div class="row g-4">
                <?php foreach ($relatedRooms as $rel): ?>
                    <div class="col-md-4">
                        <div class="room-card h-100 d-flex flex-column">
                            <div class="room-card-img-wrapper" style="height: 180px;">
                                <img src="<?= get_room_image($rel['image'], $rel['id']) ?>" alt="<?= htmlspecialchars($rel['title']) ?>" loading="lazy">
                                <span class="room-badge-status">
                                    <?= status_badge_room($rel['status']) ?>
                                </span>
                                <span class="room-badge-floor">
                                    Tầng <?= $rel['floor'] ?> • P.<?= $rel['room_number'] ?>
                                </span>
                            </div>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <h6 class="fw-bold text-dark mb-1 text-truncate">
                                    <a href="<?= BASE_URL ?>/user/room-detail.php?id=<?= $rel['id'] ?>" class="text-dark text-decoration-none hover-primary">
                                        <?= htmlspecialchars($rel['title']) ?>
                                    </a>
                                </h6>
                                <div class="mt-auto d-flex justify-content-between align-items-center pt-2">
                                    <span class="fw-bold text-primary"><?= format_money($rel['price']) ?></span>
                                    <a href="<?= BASE_URL ?>/user/room-detail.php?id=<?= $rel['id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill">
                                        Xem phòng
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function changeMainImage(src, caption, el) {
    const mainImg = document.getElementById('mainGalleryImg');
    const captionEl = document.getElementById('imgCaptionText');
    if (mainImg) mainImg.src = src;
    if (captionEl) captionEl.innerText = caption;
    
    document.querySelectorAll('.thumbnail-item').forEach(item => item.classList.remove('border-primary', 'border-2'));
    if (el) {
        el.classList.add('border-primary', 'border-2');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
