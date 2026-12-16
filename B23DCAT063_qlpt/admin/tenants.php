<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();

// Xử lý Trả phòng / Kết thúc hợp đồng TRƯỚC KHI GỬI HTML
if (isset($_GET['end_contract'])) {
    $tenantId = (int)$_GET['end_contract'];
    if ($tenantId > 0) {
        // Lấy thông tin phòng của khách này
        $tStmt = $db->prepare("SELECT room_id, fullname FROM tenants WHERE id = ?");
        $tStmt->execute([$tenantId]);
        $t = $tStmt->fetch();

        if ($t) {
            // Cập nhật trạng thái khách thuê thành ended
            $db->prepare("UPDATE tenants SET status = 'ended' WHERE id = ?")->execute([$tenantId]);
            // Chuyển trạng thái phòng sang available
            $db->prepare("UPDATE rooms SET status = 'available' WHERE id = ?")->execute([$t['room_id']]);

            set_flash('success', 'Đã hoàn tất thủ tục trả phòng cho khách <strong>' . htmlspecialchars($t['fullname']) . '</strong>! Phòng đã tự động chuyển sang trạng thái <strong>Còn trống</strong>.');
            redirect(BASE_URL . '/admin/tenants.php');
        }
    }
}

// Xử lý Xóa hợp đồng
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        $db->prepare("DELETE FROM tenants WHERE id = ?")->execute([$delId]);
        set_flash('success', 'Đã xóa hồ sơ khách thuê khỏi hệ thống!');
        redirect(BASE_URL . '/admin/tenants.php');
    }
}

// Xử lý bộ lọc & tìm kiếm
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filterStatus = isset($_GET['status']) ? trim($_GET['status']) : 'active';

$where = ["1=1"];
$params = [];

if ($filterStatus !== '') {
    $where[] = "t.status = ?";
    $params[] = $filterStatus;
}

if ($search !== '') {
    $where[] = "(t.fullname LIKE ? OR t.phone LIKE ? OR t.id_card LIKE ? OR r.room_number LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$whereClause = implode(" AND ", $where);
$stmt = $db->prepare("
    SELECT t.*, r.room_number, r.floor, r.price as room_price 
    FROM tenants t 
    JOIN rooms r ON t.room_id = r.id 
    WHERE $whereClause
    ORDER BY t.status ASC, r.floor ASC, r.room_number ASC
");
$stmt->execute($params);
$tenants = $stmt->fetchAll();

$pageTitle = "Quản Lý Khách Thuê & Hợp Đồng";
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h5 class="fw-bold text-dark mb-1">Danh Sách Cư Dân & Hợp Đồng Thuê (<?= count($tenants) ?> người)</h5>
            <small class="text-secondary">Theo dõi tiền đặt cọc, thời hạn hợp đồng, số lượng người ở và phương tiện</small>
        </div>
        <a href="<?= BASE_URL ?>/admin/tenant-form.php" class="btn btn-primary rounded-pill px-3 fw-bold">
            Lập hợp đồng mới
        </a>
    </div>

    <!-- Thanh tìm kiếm & Lọc -->
    <form action="<?= BASE_URL ?>/admin/tenants.php" method="GET" class="row g-2 mb-4 p-3 bg-light rounded-3 border">
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <input type="text" name="search" class="form-control" placeholder="Tìm theo tên, SĐT, CCCD hoặc số phòng..." value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        <div class="col-md-4">
            <select name="status" class="form-select form-select-sm">
                <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Đang thuê (Active)</option>
                <option value="ended" <?= $filterStatus === 'ended' ? 'selected' : '' ?>>Đã trả phòng (Ended)</option>
                <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>-- Tất cả hồ sơ --</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold flex-grow-1">Tìm kiếm</button>
            <a href="<?= BASE_URL ?>/admin/tenants.php" class="btn btn-outline-secondary btn-sm" title="Đặt lại">Đặt lại</a>
        </div>
    </form>

    <!-- Bảng khách thuê -->
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Phòng</th>
                    <th>Khách thuê đại diện</th>
                    <th>CCCD & Quê quán</th>
                    <th>Tiền đặt cọc</th>
                    <th>Thời hạn hợp đồng</th>
                    <th>Ở / Xe</th>
                    <th>Trạng thái</th>
                    <th class="text-end" style="width: 170px;">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($tenants)): ?>
                    <?php foreach ($tenants as $t): ?>
                        <tr>
                            <td>
                                <span class="badge bg-primary fs-6">P.<?= htmlspecialchars($t['room_number']) ?></span>
                                <small class="d-block text-secondary">Tầng <?= $t['floor'] ?></small>
                            </td>
                            <td>
                                <strong class="text-dark d-block"><?= htmlspecialchars($t['fullname']) ?></strong>
                                <a href="tel:<?= $t['phone'] ?>" class="text-decoration-none text-success small">
                                    <?= htmlspecialchars($t['phone']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="d-block font-monospace"><?= htmlspecialchars($t['id_card'] ?: 'Chưa cập nhật') ?></span>
                                <small class="text-muted"><?= htmlspecialchars($t['hometown'] ?: '---') ?></small>
                            </td>
                            <td class="fw-bold text-dark"><?= format_money($t['deposit_amount']) ?></td>
                            <td>
                                <span class="d-block">Từ: <?= format_date($t['contract_start']) ?></span>
                                <span class="d-block">Đến: <?= format_date($t['contract_end']) ?></span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border d-block mb-1"><?= $t['occupant_count'] ?> người</span>
                                <span class="badge bg-light text-dark border d-block"><?= $t['vehicle_count'] ?> xe</span>
                            </td>
                            <td>
                                <?php if ($t['status'] === 'active'): ?>
                                    <span class="badge bg-success">Đang ở</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Đã trả phòng</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/admin/tenant-form.php?id=<?= $t['id'] ?>" class="btn btn-outline-primary btn-sm py-0 px-2" title="Sửa hợp đồng">
                                    Sửa
                                </a>
                                <?php if ($t['status'] === 'active'): ?>
                                    <a href="<?= BASE_URL ?>/admin/tenants.php?end_contract=<?= $t['id'] ?>" class="btn btn-outline-warning btn-sm py-0 px-2 text-dark" onclick="return confirm('Xác nhận khách trả phòng và thanh lý hợp đồng? Phòng sẽ tự động chuyển sang trạng thái Còn trống.');" title="Trả phòng">
                                        Trả phòng
                                    </a>
                                <?php endif; ?>
                                <a href="<?= BASE_URL ?>/admin/tenants.php?delete=<?= $t['id'] ?>" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="return confirm('Bạn có chắc muốn xóa hồ sơ khách thuê này?');" title="Xóa">
                                    Xóa
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">Không có hồ sơ khách thuê nào</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
