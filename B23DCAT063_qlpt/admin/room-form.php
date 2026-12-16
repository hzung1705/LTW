<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$room = null;

if ($id > 0) {
    $stmt = $db->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->execute([$id]);
    $room = $stmt->fetch();
    if (!$room) {
        set_flash('danger', 'Phòng không tồn tại!');
        redirect(BASE_URL . '/admin/rooms.php');
    }
    $pageTitle = "Chỉnh Sửa Phòng " . htmlspecialchars($room['room_number']);
} else {
    $pageTitle = "Thêm Phòng Mới";
}

$categories = $db->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$locations  = $db->query("SELECT * FROM locations ORDER BY id ASC")->fetchAll();

// Xử lý Lưu form TRƯỚC KHI GỬI HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title         = sanitize($_POST['title'] ?? '');
    $room_number   = sanitize($_POST['room_number'] ?? '');
    $floor         = (int)($_POST['floor'] ?? 1);
    $category_id   = (int)($_POST['category_id'] ?? 1);
    $location_id   = (int)($_POST['location_id'] ?? 1);
    $address       = sanitize($_POST['address'] ?? 'Số 18, Ngõ 86 Cầu Giấy');
    $price         = (float)($_POST['price'] ?? 0);
    $area          = (float)($_POST['area'] ?? 20);
    $electricity_price = (float)($_POST['electricity_price'] ?? 3800);
    $water_price   = (float)($_POST['water_price'] ?? 30000);
    $max_occupants = (int)($_POST['max_occupants'] ?? 2);
    $status        = sanitize($_POST['status'] ?? 'available');
    $amenities     = sanitize($_POST['amenities'] ?? '');
    $description   = $_POST['description'] ?? '';

    // Xử lý Upload ảnh đại diện nếu có
    $imageName = $room ? $room['image'] : 'default-room.jpg';
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = dirname(__DIR__) . '/uploads/rooms/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $newFileName = 'room_' . $room_number . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newFileName)) {
                $imageName = $newFileName;
            }
        }
    }

    // Slug URL
    $slug = slugify($title ?: "phong-" . $room_number);

    if ($id > 0) {
        // Cập nhật
        $upStmt = $db->prepare("
            UPDATE rooms SET 
                title = ?, floor = ?, room_number = ?, slug = ?, category_id = ?, location_id = ?, 
                address = ?, price = ?, area = ?, electricity_price = ?, water_price = ?, 
                max_occupants = ?, image = ?, description = ?, amenities = ?, status = ?
            WHERE id = ?
        ");
        $upStmt->execute([
            $title, $floor, $room_number, $slug, $category_id, $location_id,
            $address, $price, $area, $electricity_price, $water_price,
            $max_occupants, $imageName, $description, $amenities, $status, $id
        ]);
        set_flash('success', 'Đã cập nhật thông tin Phòng ' . htmlspecialchars($room_number) . ' thành công!');
    } else {
        // Thêm mới
        $insStmt = $db->prepare("
            INSERT INTO rooms 
                (title, floor, room_number, slug, category_id, location_id, address, price, area, electricity_price, water_price, max_occupants, image, description, amenities, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insStmt->execute([
            $title, $floor, $room_number, $slug, $category_id, $location_id,
            $address, $price, $area, $electricity_price, $water_price,
            $max_occupants, $imageName, $description, $amenities, $status
        ]);
        set_flash('success', 'Đã thêm mới Phòng ' . htmlspecialchars($room_number) . ' thành công!');
    }

    redirect(BASE_URL . '/admin/rooms.php');
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <h5 class="fw-bold text-dark mb-0"><?= $pageTitle ?></h5>
        <a href="<?= BASE_URL ?>/admin/rooms.php" class="btn btn-outline-secondary btn-sm rounded-pill">
            <i class="fas fa-arrow-left me-1"></i> Quay lại
        </a>
    </div>

    <form action="" method="POST" enctype="multipart/form-data">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Số phòng: *</label>
                <input type="text" name="room_number" class="form-control" placeholder="101" value="<?= htmlspecialchars($room['room_number'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Tầng: *</label>
                <select name="floor" class="form-select" required>
                    <?php for ($i = 1; $i <= 6; $i++): ?>
                        <option value="<?= $i ?>" <?= (isset($room['floor']) && $room['floor'] == $i) ? 'selected' : '' ?>>Tầng <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Loại phòng: *</label>
                <select name="category_id" class="form-select" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (isset($room['category_id']) && $room['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Trạng thái phòng:</label>
                <select name="status" class="form-select">
                    <option value="available" <?= (isset($room['status']) && $room['status'] === 'available') ? 'selected' : '' ?>>Còn trống (Available)</option>
                    <option value="rented" <?= (isset($room['status']) && $room['status'] === 'rented') ? 'selected' : '' ?>>Đang thuê (Rented)</option>
                    <option value="maintenance" <?= (isset($room['status']) && $room['status'] === 'maintenance') ? 'selected' : '' ?>>Đang bảo trì (Maintenance)</option>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-bold">Tiêu đề hiển thị phòng: *</label>
            <input type="text" name="title" class="form-control" placeholder="Phòng 101 - Căn hộ Studio 25m² ban công thoáng mát..." value="<?= htmlspecialchars($room['title'] ?? '') ?>" required>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Giá thuê (VNĐ/tháng): *</label>
                <input type="number" name="price" class="form-control" placeholder="3200000" value="<?= $room['price'] ?? 3000000 ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Diện tích (m²): *</label>
                <input type="number" step="0.1" name="area" class="form-control" placeholder="25" value="<?= $room['area'] ?? 25 ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Đơn giá điện (VNĐ/số):</label>
                <input type="number" name="electricity_price" class="form-control" value="<?= $room['electricity_price'] ?? 3800 ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Đơn giá nước (VNĐ/khối):</label>
                <input type="number" name="water_price" class="form-control" value="<?= $room['water_price'] ?? 30000 ?>">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Số người ở tối đa:</label>
                <input type="number" name="max_occupants" class="form-control" value="<?= $room['max_occupants'] ?? 2 ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Khu vực tòa nhà:</label>
                <select name="location_id" class="form-select">
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= $loc['id'] ?>" <?= (isset($room['location_id']) && $room['location_id'] == $loc['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($loc['name']) ?> (<?= htmlspecialchars($loc['city']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-bold">Địa chỉ chi tiết:</label>
                <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($room['address'] ?? 'Số 18, Ngõ 86 Cầu Giấy') ?>">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label small fw-bold">Ảnh đại diện phòng:</label>
                <input type="file" name="image" class="form-control" accept="image/*">
                <?php if (!empty($room['image'])): ?>
                    <div class="mt-2">
                        <small class="text-muted d-block mb-1">Ảnh hiện tại:</small>
                        <img src="<?= get_room_image($room['image'], $room['id']) ?>" class="rounded border" style="width: 120px; height: 80px; object-fit: cover;" alt="Preview" onerror="this.onerror=null; this.src='<?= BASE_URL ?>/assets/images/room-placeholder.svg';">
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold">Tiện nghi (ngăn cách bằng dấu phẩy):</label>
                <textarea name="amenities" class="form-control" rows="3" placeholder="Điều hòa Inverter, Bình nóng lạnh, Giường nệm, Tủ quần áo..."><?= htmlspecialchars($room['amenities'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-bold">Mô tả chi tiết phòng:</label>
            <textarea name="description" class="form-control" rows="8" placeholder="Nhập mô tả căn hộ, tiện ích, vị trí..."><?= htmlspecialchars($room['description'] ?? '') ?></textarea>
            <small class="text-secondary"><i class="fas fa-info-circle me-1"></i>Nhập văn bản thông thường, xuống dòng tự nhiên (không cần nhập thẻ HTML &lt;p&gt;, &lt;br&gt;).</small>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4 fw-bold rounded-pill">
                <i class="fas fa-save me-1"></i> Lưu thông tin phòng
            </button>
            <a href="<?= BASE_URL ?>/admin/rooms.php" class="btn btn-outline-secondary px-4 rounded-pill">Hủy</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
