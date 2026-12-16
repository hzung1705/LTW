<?php
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

// Lấy danh mục để hiển thị bộ lọc
$categories = $db->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();

// Xử lý bộ lọc
$floor    = isset($_GET['floor']) && $_GET['floor'] !== '' ? (int)$_GET['floor'] : null;
$category = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;
$status   = isset($_GET['status']) && in_array($_GET['status'], ['available', 'rented', 'maintenance']) ? $_GET['status'] : null;
$priceRange = $_GET['price_range'] ?? '';
$search   = trim($_GET['search'] ?? '');
$sort     = $_GET['sort'] ?? 'room_asc';

// Xây dựng câu truy vấn
$where = ["1=1"];
$params = [];

if ($floor !== null) {
    $where[] = "r.floor = ?";
    $params[] = $floor;
}

if ($category !== null) {
    $where[] = "r.category_id = ?";
    $params[] = $category;
}

if ($status !== null) {
    $where[] = "r.status = ?";
    $params[] = $status;
}

if ($search !== '') {
    $where[] = "(r.room_number LIKE ? OR r.title LIKE ? OR r.description LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($priceRange === 'under_3m') {
    $where[] = "r.price < 3000000";
} elseif ($priceRange === '3m_35m') {
    $where[] = "r.price >= 3000000 AND r.price <= 3500000";
} elseif ($priceRange === 'over_35m') {
    $where[] = "r.price > 3500000";
}

// Xử lý sắp xếp
$orderBy = "r.floor ASC, r.room_number ASC";
if ($sort === 'price_asc') {
    $orderBy = "r.price ASC";
} elseif ($sort === 'price_desc') {
    $orderBy = "r.price DESC";
} elseif ($sort === 'area_desc') {
    $orderBy = "r.area DESC";
} elseif ($sort === 'views_desc') {
    $orderBy = "r.views DESC";
}

$whereClause = implode(" AND ", $where);
$stmt = $db->prepare("
    SELECT r.*, c.name as category_name 
    FROM rooms r 
    JOIN categories c ON r.category_id = c.id 
    WHERE $whereClause 
    ORDER BY $orderBy
");
$stmt->execute($params);
$rooms = $stmt->fetchAll();

$pageTitle = "Danh Sách Phòng Trọ - Dung House Cầu Giấy";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mb-5">
    <!-- Tiêu đề trang & Breadcrumb -->
    <div class="row align-items-center mb-4">
        <div class="col-md-6">
            <h2 class="fw-bold text-dark mb-1">Khám Phá Phòng Trọ Dung House</h2>
            <p class="text-secondary small mb-0">Tìm căn hộ mini / phòng trọ phù hợp nhất với nhu cầu của bạn</p>
        </div>
        <div class="col-md-6 text-md-end mt-3 mt-md-0">
            <span class="badge bg-light text-dark border p-2">
                Tìm thấy <strong><?= count($rooms) ?></strong> căn phòng
            </span>
        </div>
    </div>

    <!-- KHỐI BỘ LỌC ĐA NĂNG -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <form action="<?= BASE_URL ?>/user/rooms.php" method="GET" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-bold">Từ khóa / Số phòng:</label>
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="VD: 101, ban công, gác lửng..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-bold">Tầng:</label>
                    <select name="floor" class="form-select">
                        <option value="">-- Tất cả tầng --</option>
                        <?php for ($i = 1; $i <= 6; $i++): ?>
                            <option value="<?= $i ?>" <?= $floor === $i ? 'selected' : '' ?>>Tầng <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-bold">Loại phòng:</label>
                    <select name="category" class="form-select">
                        <option value="">-- Tất cả loại --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-bold">Trạng thái:</label>
                    <select name="status" class="form-select">
                        <option value="">-- Tất cả --</option>
                        <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Còn trống</option>
                        <option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Đang thuê</option>
                        <option value="maintenance" <?= $status === 'maintenance' ? 'selected' : '' ?>>Bảo trì</option>
                    </select>
                </div>

                <div class="col-lg-3 col-md-12">
                    <label class="form-label small fw-bold">Khoảng giá thuê:</label>
                    <div class="d-flex gap-2">
                        <select name="price_range" class="form-select">
                            <option value="">-- Tất cả giá --</option>
                            <option value="under_3m" <?= $priceRange === 'under_3m' ? 'selected' : '' ?>>Dưới 3 triệu</option>
                            <option value="3m_35m" <?= $priceRange === '3m_35m' ? 'selected' : '' ?>>Từ 3 - 3.5 triệu</option>
                            <option value="over_35m" <?= $priceRange === 'over_35m' ? 'selected' : '' ?>>Trên 3.5 triệu</option>
                        </select>
                        <button type="submit" class="btn btn-primary px-3 fw-bold">
                            Lọc
                        </button>
                        <a href="<?= BASE_URL ?>/user/rooms.php" class="btn btn-outline-secondary" title="Xóa bộ lọc">
                            Xóa lọc
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- DANH SÁCH CÁC PHÒNG -->
    <?php if (!empty($rooms)): ?>
        <div class="row g-4">
            <?php foreach ($rooms as $room): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="room-card h-100 d-flex flex-column">
                        <div class="room-card-img-wrapper">
                            <img src="<?= get_room_image($room['image'], $room['id']) ?>" alt="<?= htmlspecialchars($room['title']) ?>" loading="lazy" onerror="this.onerror=null; this.src='<?= BASE_URL ?>/assets/images/room-placeholder.svg';">
                            <span class="room-badge-status">
                                <?= status_badge_room($room['status']) ?>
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

                            <p class="text-secondary small mb-3" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 38px;">
                                <?= strip_tags($room['description']) ?>
                            </p>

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
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm p-5 text-center">
            <h4 class="fw-bold">Không tìm thấy phòng phù hợp!</h4>
            <p class="text-secondary">Vui lòng thử thay đổi điều kiện lọc (tầng, khoảng giá hoặc loại phòng) để tìm kiếm thêm.</p>
            <div>
                <a href="<?= BASE_URL ?>/user/rooms.php" class="btn btn-primary rounded-pill px-4">
                    Xóa tất cả bộ lọc
                </a>
            </div>
        </div>
    <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
