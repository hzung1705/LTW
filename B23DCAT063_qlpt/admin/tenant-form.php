<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tenant = null;

if ($id > 0) {
    $stmt = $db->prepare("SELECT * FROM tenants WHERE id = ?");
    $stmt->execute([$id]);
    $tenant = $stmt->fetch();
    if (!$tenant) {
        set_flash('danger', 'Hồ sơ khách thuê không tồn tại!');
        redirect(BASE_URL . '/admin/tenants.php');
    }
    $pageTitle = "Chỉnh Sửa Hợp Đồng Khách Thuê: " . htmlspecialchars($tenant['fullname']);
} else {
    $pageTitle = "Lập Hợp Đồng Khách Thuê Mới";
}

// Lấy danh sách các phòng còn trống (và phòng hiện tại nếu đang sửa)
$roomSql = "SELECT id, room_number, floor, price FROM rooms WHERE status = 'available'";
if ($tenant) {
    $roomSql .= " OR id = " . (int)$tenant['room_id'];
}
$roomSql .= " ORDER BY floor ASC, room_number ASC";
$availableRooms = $db->query($roomSql)->fetchAll();

// Xử lý Lưu form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id        = (int)($_POST['room_id'] ?? 0);
    $fullname       = sanitize($_POST['fullname'] ?? '');
    $phone          = sanitize($_POST['phone'] ?? '');
    $id_card        = sanitize($_POST['id_card'] ?? '');
    $hometown       = sanitize($_POST['hometown'] ?? '');
    $deposit_amount = (float)($_POST['deposit_amount'] ?? 0);
    $contract_start = sanitize($_POST['contract_start'] ?? date('Y-m-d'));
    $contract_end   = sanitize($_POST['contract_end'] ?? date('Y-m-d', strtotime('+1 year')));
    $occupant_count = (int)($_POST['occupant_count'] ?? 1);
    $vehicle_count  = (int)($_POST['vehicle_count'] ?? 1);
    $status         = sanitize($_POST['status'] ?? 'active');
    $note           = sanitize($_POST['note'] ?? '');

    if ($room_id > 0 && $fullname && $phone) {
        if ($id > 0) {
            // Cập nhật
            $upStmt = $db->prepare("
                UPDATE tenants SET 
                    room_id = ?, fullname = ?, phone = ?, id_card = ?, hometown = ?, 
                    deposit_amount = ?, contract_start = ?, contract_end = ?, 
                    occupant_count = ?, vehicle_count = ?, status = ?, note = ?
                WHERE id = ?
            ");
            $upStmt->execute([
                $room_id, $fullname, $phone, $id_card, $hometown,
                $deposit_amount, $contract_start, $contract_end,
                $occupant_count, $vehicle_count, $status, $note, $id
            ]);

            // Cập nhật trạng thái phòng tương ứng
            if ($status === 'active') {
                $db->prepare("UPDATE rooms SET status = 'rented' WHERE id = ?")->execute([$room_id]);
            }
            set_flash('success', 'Đã cập nhật hợp đồng của khách <strong>' . htmlspecialchars($fullname) . '</strong> thành công!');
        } else {
            // Thêm mới
            $insStmt = $db->prepare("
                INSERT INTO tenants 
                    (room_id, fullname, phone, id_card, hometown, deposit_amount, contract_start, contract_end, occupant_count, vehicle_count, status, note)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insStmt->execute([
                $room_id, $fullname, $phone, $id_card, $hometown,
                $deposit_amount, $contract_start, $contract_end,
                $occupant_count, $vehicle_count, $status, $note
            ]);

            // Chuyển phòng sang trạng thái rented
            $db->prepare("UPDATE rooms SET status = 'rented' WHERE id = ?")->execute([$room_id]);
            set_flash('success', 'Đã lập hợp đồng cho khách <strong>' . htmlspecialchars($fullname) . '</strong> và tự động đổi phòng sang Đang thuê!');
        }

        redirect(BASE_URL . '/admin/tenants.php');
    } else {
        set_flash('danger', 'Vui lòng chọn phòng và điền Họ tên, Số điện thoại khách thuê!');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <h5 class="fw-bold text-dark mb-0"><?= $pageTitle ?></h5>
        <a href="<?= BASE_URL ?>/admin/tenants.php" class="btn btn-outline-secondary btn-sm rounded-pill">
            <i class="fas fa-arrow-left me-1"></i> Quay lại
        </a>
    </div>

    <form action="" method="POST">
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label small fw-bold">Chọn phòng cho thuê: *</label>
                <select name="room_id" class="form-select" required>
                    <option value="">-- Chọn phòng --</option>
                    <?php foreach ($availableRooms as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= (isset($tenant['room_id']) && $tenant['room_id'] == $r['id']) ? 'selected' : '' ?>>
                            Phòng <?= $r['room_number'] ?> (Tầng <?= $r['floor'] ?>) - <?= format_money($r['price']) ?>/tháng
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Chỉ hiển thị các phòng hiện đang còn trống.</small>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold">Trạng thái hợp đồng:</label>
                <select name="status" class="form-select">
                    <option value="active" <?= (isset($tenant['status']) && $tenant['status'] === 'active') ? 'selected' : '' ?>>Đang thuê (Active)</option>
                    <option value="ended" <?= (isset($tenant['status']) && $tenant['status'] === 'ended') ? 'selected' : '' ?>>Đã trả phòng (Ended)</option>
                </select>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label small fw-bold">Họ và tên khách thuê: *</label>
                <input type="text" name="fullname" class="form-control" placeholder="Nguyễn Văn A" value="<?= htmlspecialchars($tenant['fullname'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Số điện thoại: *</label>
                <input type="tel" name="phone" class="form-control" placeholder="0912 345 678" value="<?= htmlspecialchars($tenant['phone'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Số Căn Cước Công Dân (CCCD):</label>
                <input type="text" name="id_card" class="form-control" placeholder="001201012345" value="<?= htmlspecialchars($tenant['id_card'] ?? '') ?>">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label small fw-bold">Quê quán (Tỉnh / Thành):</label>
                <input type="text" name="hometown" class="form-control" placeholder="Nam Định, Thái Bình..." value="<?= htmlspecialchars($tenant['hometown'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Tiền đặt cọc phòng (VNĐ):</label>
                <input type="number" name="deposit_amount" class="form-control" placeholder="3000000" value="<?= $tenant['deposit_amount'] ?? 3000000 ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Số người ở:</label>
                <input type="number" name="occupant_count" class="form-control" min="1" max="10" value="<?= $tenant['occupant_count'] ?? 1 ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Số lượng xe gửi:</label>
                <input type="number" name="vehicle_count" class="form-control" min="0" max="5" value="<?= $tenant['vehicle_count'] ?? 1 ?>">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label small fw-bold">Ngày bắt đầu thuê: *</label>
                <input type="date" name="contract_start" class="form-control" value="<?= $tenant['contract_start'] ?? date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold">Ngày kết thúc hợp đồng:</label>
                <input type="date" name="contract_end" class="form-control" value="<?= $tenant['contract_end'] ?? date('Y-m-d', strtotime('+1 year')) ?>">
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-bold">Ghi chú thêm về khách thuê:</label>
            <textarea name="note" class="form-control" rows="3" placeholder="Sinh viên trường nào, nơi làm việc, các yêu cầu đặc biệt..."><?= htmlspecialchars($tenant['note'] ?? '') ?></textarea>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4 fw-bold rounded-pill">
                <i class="fas fa-save me-1"></i> Lưu hợp đồng
            </button>
            <a href="<?= BASE_URL ?>/admin/tenants.php" class="btn btn-outline-secondary px-4 rounded-pill">Hủy</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
