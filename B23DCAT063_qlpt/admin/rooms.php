<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();

// Xử lý Xóa phòng TRƯỚC KHI GỬI HTML
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        $delStmt = $db->prepare("DELETE FROM rooms WHERE id = ?");
        $delStmt->execute([$delId]);
        set_flash('success', 'Đã xóa phòng khỏi hệ thống thành công!');
        redirect(BASE_URL . '/admin/rooms.php');
    }
}

// Xử lý bộ lọc
$floor = isset($_GET['floor']) && $_GET['floor'] !== '' ? (int)$_GET['floor'] : null;
$status = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : null;
$catId = isset($_GET['cat_id']) && $_GET['cat_id'] !== '' ? (int)$_GET['cat_id'] : null;

$where = ["1=1"];
$params = [];

if ($floor !== null) {
    $where[] = "r.floor = ?";
    $params[] = $floor;
}
if ($status !== null) {
    $where[] = "r.status = ?";
    $params[] = $status;
}
if ($catId !== null) {
    $where[] = "r.category_id = ?";
    $params[] = $catId;
}

$whereClause = implode(" AND ", $where);
$stmt = $db->prepare("
    SELECT r.*, c.name as category_name, t.fullname as tenant_name 
    FROM rooms r 
    JOIN categories c ON r.category_id = c.id 
    LEFT JOIN tenants t ON r.id = t.room_id AND t.status = 'active'
    WHERE $whereClause
    ORDER BY r.floor ASC, r.room_number ASC
");
$stmt->execute($params);
$rooms = $stmt->fetchAll();

$categories = $db->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();

$pageTitle = "Quản Lý Danh Sách Phòng Trọ";
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h5 class="fw-bold text-dark mb-1">Danh Sách Tất Cả Phòng (<?= count($rooms) ?> phòng)</h5>
            <small class="text-secondary">Quản lý giá thuê, phân loại, hiện trạng và chỉnh sửa nội dung phòng</small>
        </div>
        <a href="<?= BASE_URL ?>/admin/room-form.php" class="btn btn-primary rounded-pill px-3 fw-bold">
            Thêm phòng mới
        </a>
    </div>

    <!-- Thanh lọc nhanh -->
    <form action="<?= BASE_URL ?>/admin/rooms.php" method="GET" class="row g-2 mb-4 p-3 bg-light rounded-3 border">
        <div class="col-md-3">
            <select name="floor" class="form-select form-select-sm">
                <option value="">-- Tất cả các tầng --</option>
                <?php for ($i = 1; $i <= 6; $i++): ?>
                    <option value="<?= $i ?>" <?= $floor === $i ? 'selected' : '' ?>>Tầng <?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Còn trống</option>
                <option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Đang thuê</option>
                <option value="maintenance" <?= $status === 'maintenance' ? 'selected' : '' ?>>Đang bảo trì</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="cat_id" class="form-select form-select-sm">
                <option value="">-- Tất cả loại phòng --</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $catId === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold flex-grow-1">Lọc</button>
            <a href="<?= BASE_URL ?>/admin/rooms.php" class="btn btn-outline-secondary btn-sm" title="Đặt lại">Đặt lại</a>
        </div>
    </form>

    <!-- Bảng danh sách phòng -->
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 80px;">Ảnh</th>
                    <th>Phòng</th>
                    <th>Tầng</th>
                    <th>Loại phòng</th>
                    <th>Giá thuê</th>
                    <th>Diện tích</th>
                    <th>Trạng thái</th>
                    <th>Khách thuê</th>
                    <th>Lượt xem</th>
                    <th class="text-end" style="width: 150px;">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rooms)): ?>
                    <?php foreach ($rooms as $r): ?>
                        <tr>
                            <td>
                                <img src="<?= get_room_image($r['image'], $r['id']) ?>" class="rounded-3 border" style="width: 55px; height: 42px; object-fit: cover;" alt="Room" onerror="this.onerror=null; this.src='<?= BASE_URL ?>/assets/images/room-placeholder.svg';">
                            </td>
                            <td>
                                <strong class="fs-6 text-dark">P.<?= htmlspecialchars($r['room_number']) ?></strong>
                            </td>
                            <td>Tầng <?= $r['floor'] ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($r['category_name']) ?></span></td>
                            <td class="fw-bold text-primary"><?= format_money($r['price']) ?></td>
                            <td><?= $r['area'] ?> m²</td>
                            <td><?= status_badge_room($r['status']) ?></td>
                            <td>
                                <?php if ($r['tenant_name']): ?>
                                    <span class="text-dark fw-semibold"><?= htmlspecialchars($r['tenant_name']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">---</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $r['views'] ?></td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/user/room-detail.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-outline-info btn-sm py-0 px-2" title="Xem trên web">
                                    Xem
                                </a>
                                <a href="<?= BASE_URL ?>/admin/room-form.php?id=<?= $r['id'] ?>" class="btn btn-outline-primary btn-sm py-0 px-2" title="Sửa">
                                    Sửa
                                </a>
                                <a href="<?= BASE_URL ?>/admin/rooms.php?delete=<?= $r['id'] ?>" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="return confirm('Bạn có chắc chắn muốn xóa phòng này?');" title="Xóa">
                                    Xóa
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="10" class="text-center py-4 text-muted">Không tìm thấy phòng nào phù hợp</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
