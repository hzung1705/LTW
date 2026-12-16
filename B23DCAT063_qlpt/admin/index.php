<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();

// Xử lý đổi nhanh trạng thái phòng từ dashboard TRƯỚC KHI XUẤT HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_change_status') {
    $roomId    = (int)($_POST['room_id'] ?? 0);
    $newStatus = sanitize($_POST['new_status'] ?? '');
    if ($roomId > 0 && in_array($newStatus, ['available', 'rented', 'maintenance'])) {
        $db->prepare("UPDATE rooms SET status = ? WHERE id = ?")->execute([$newStatus, $roomId]);
        set_flash('success', 'Đã cập nhật trạng thái phòng thành công!');
        redirect(BASE_URL . '/admin/index.php');
    }
}

// 1. Thống kê tình trạng phòng
$roomStats = $db->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
        SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) as rented,
        SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance
    FROM rooms
")->fetch();

// 2. Thống kê tài chính hóa đơn tháng gần nhất (Tháng 10/2026)
$invoiceStats = $db->query("
    SELECT 
        COUNT(*) as invoice_count,
        SUM(total_amount) as total_revenue,
        SUM(paid_amount) as total_paid,
        SUM(debt_amount) as total_debt
    FROM invoices 
    WHERE month = 10 AND year = 2026
")->fetch();

// 3. Lấy tất cả phòng kèm tên khách thuê đang ở để vẽ Sơ đồ tòa nhà (Floor Map)
$floorMapRooms = $db->query("
    SELECT r.*, c.name as category_name, t.fullname as tenant_name, t.phone as tenant_phone
    FROM rooms r
    JOIN categories c ON r.category_id = c.id
    LEFT JOIN tenants t ON r.id = t.room_id AND t.status = 'active'
    ORDER BY r.floor DESC, r.room_number ASC
")->fetchAll();

$floors = [];
foreach ($floorMapRooms as $rm) {
    $floors[$rm['floor']][] = $rm;
}

// 4. Lấy 5 lịch hẹn xem phòng mới nhất
$recentBookings = $db->query("
    SELECT b.*, r.room_number 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    ORDER BY b.id DESC 
    LIMIT 5
")->fetchAll();

// 5. Lấy 5 yêu cầu sửa chữa gần nhất
$recentRequests = $db->query("
    SELECT * FROM maintenance_requests 
    ORDER BY id DESC 
    LIMIT 5
")->fetchAll();

$pageTitle = "Tổng Quan Hệ Thống (Dashboard)";
require_once __DIR__ . '/includes/header.php';
?>

<!-- HÀNG 1: CÁC THẺ CHỈ SỐ KPI -->
<div class="row g-3 mb-4">
    <!-- Tổng phòng -->
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-secondary small text-uppercase fw-semibold">Tổng số phòng</span>
                    <h3 class="fw-bold text-dark mb-0 mt-1"><?= $roomStats['total'] ?></h3>
                    <small class="text-muted">6 tầng • Tòa Dung House</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Phòng đang thuê -->
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-secondary small text-uppercase fw-semibold">Đang cho thuê</span>
                    <h3 class="fw-bold text-danger mb-0 mt-1"><?= $roomStats['rented'] ?> <small class="fs-6 fw-normal text-muted">(<?= round(($roomStats['rented'] / $roomStats['total']) * 100) ?>%)</small></h3>
                    <small class="text-danger fw-semibold">Công suất phòng cao</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Phòng còn trống -->
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-secondary small text-uppercase fw-semibold">Phòng còn trống</span>
                    <h3 class="fw-bold text-success mb-0 mt-1"><?= $roomStats['available'] ?></h3>
                    <small class="text-success">Sẵn sàng đón khách</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Doanh thu đã thu tháng 10 -->
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-secondary small text-uppercase fw-semibold">Đã thu (Tháng 10/2026)</span>
                    <h4 class="fw-bold text-primary mb-0 mt-1"><?= format_money($invoiceStats['total_paid'] ?? 0) ?></h4>
                    <small class="text-warning fw-semibold">Còn nợ: <?= format_money($invoiceStats['total_debt'] ?? 0) ?></small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- HÀNG 2: SƠ ĐỒ 6 TẦNG TRỰC QUAN (FLOOR MAP) CHO ADMIN -->
<div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <div>
            <h5 class="fw-bold text-dark mb-0">Sơ đồ Quản lý 6 Tầng Phòng Trọ</h5>
            <small class="text-secondary">Click trực tiếp vào phòng để xem nhanh thông tin khách thuê hoặc đổi trạng thái</small>
        </div>
        <div class="d-flex gap-3 small fw-semibold">
            <span class="d-flex align-items-center"><span class="badge bg-success me-1">&nbsp;</span> Còn trống (<?= $roomStats['available'] ?>)</span>
            <span class="d-flex align-items-center"><span class="badge bg-danger me-1">&nbsp;</span> Đang thuê (<?= $roomStats['rented'] ?>)</span>
            <span class="d-flex align-items-center"><span class="badge bg-warning me-1">&nbsp;</span> Đang sửa (<?= $roomStats['maintenance'] ?>)</span>
        </div>
    </div>

    <?php foreach ($floors as $floorNum => $floorRooms): ?>
        <div class="row align-items-center py-2 border-bottom border-light">
            <div class="col-md-2 col-12">
                <span class="badge bg-dark px-3 py-2 fs-6 rounded-3">TẦNG <?= $floorNum ?></span>
            </div>
            <div class="col-md-10 col-12">
                <div class="row g-2">
                    <?php foreach ($floorRooms as $rm): ?>
                        <div class="col-lg-3 col-6">
                            <div class="room-box-map status-<?= $rm['status'] ?>" data-bs-toggle="modal" data-bs-target="#roomModal<?= $rm['id'] ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="fs-5">P.<?= $rm['room_number'] ?></strong>
                                    <small class="badge bg-white text-dark border"><?= $rm['area'] ?> m²</small>
                                </div>
                                <div class="small text-truncate fw-semibold mt-1">
                                    <?php if ($rm['status'] === 'rented'): ?>
                                        <?= htmlspecialchars($rm['tenant_name'] ?: 'Khách thuê') ?>
                                    <?php elseif ($rm['status'] === 'available'): ?>
                                        Trống (<?= format_money($rm['price']) ?>)
                                    <?php else: ?>
                                        Đang bảo trì
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Modal Chi tiết nhanh của phòng -->
                            <div class="modal fade" id="roomModal<?= $rm['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content rounded-4 border-0">
                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title fw-bold">Phòng <?= $rm['room_number'] ?> (Tầng <?= $rm['floor'] ?>)</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="mb-2"><strong>Tiêu đề:</strong> <?= htmlspecialchars($rm['title']) ?></p>
                                            <p class="mb-2"><strong>Loại phòng:</strong> <?= htmlspecialchars($rm['category_name']) ?></p>
                                            <p class="mb-2"><strong>Giá thuê:</strong> <?= format_money($rm['price']) ?> / tháng</p>
                                            <p class="mb-2"><strong>Trạng thái hiện tại:</strong> <?= status_badge_room($rm['status']) ?></p>
                                            
                                            <?php if ($rm['status'] === 'rented' && $rm['tenant_name']): ?>
                                                <div class="p-3 bg-light rounded-3 border mb-3">
                                                    <strong class="text-dark d-block mb-1">Khách đang thuê:</strong>
                                                    <div>Họ tên: <strong><?= htmlspecialchars($rm['tenant_name']) ?></strong></div>
                                                    <div>Điện thoại: <strong><?= htmlspecialchars($rm['tenant_phone']) ?></strong></div>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Form Đổi nhanh trạng thái -->
                                            <form action="<?= BASE_URL ?>/admin/index.php" method="POST" class="mt-3 pt-3 border-top">
                                                <input type="hidden" name="action" value="quick_change_status">
                                                <input type="hidden" name="room_id" value="<?= $rm['id'] ?>">
                                                <label class="form-label small fw-bold">Đổi trạng thái phòng:</label>
                                                <div class="input-group">
                                                    <select name="new_status" class="form-select">
                                                        <option value="available" <?= $rm['status'] === 'available' ? 'selected' : '' ?>>Còn trống (Available)</option>
                                                        <option value="rented" <?= $rm['status'] === 'rented' ? 'selected' : '' ?>>Đang thuê (Rented)</option>
                                                        <option value="maintenance" <?= $rm['status'] === 'maintenance' ? 'selected' : '' ?>>Đang bảo trì (Maintenance)</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-primary fw-bold">Lưu</button>
                                                </div>
                                            </form>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <a href="<?= BASE_URL ?>/admin/room-form.php?id=<?= $rm['id'] ?>" class="btn btn-outline-secondary btn-sm">Chỉnh sửa đầy đủ</a>
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- HÀNG 3: LỊCH HẸN VÀ BÁO HỎNG CẦN XỬ LÝ -->
<div class="row g-4">
    <!-- Cột Trái: Lịch hẹn xem phòng gần nhất -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h5 class="fw-bold text-dark mb-0">
                    Lịch Hẹn Xem Phòng Gần Nhất
                </h5>
                <a href="<?= BASE_URL ?>/admin/bookings.php" class="btn btn-outline-primary btn-sm rounded-pill">Xem tất cả</a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Phòng</th>
                            <th>Khách hẹn</th>
                            <th>Ngày hẹn</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentBookings)): ?>
                            <?php foreach ($recentBookings as $bk): ?>
                                <tr>
                                    <td><span class="badge bg-primary">P.<?= $bk['room_number'] ?></span></td>
                                    <td>
                                        <strong class="d-block text-dark"><?= htmlspecialchars($bk['customer_name']) ?></strong>
                                        <span class="text-secondary"><?= htmlspecialchars($bk['customer_phone']) ?></span>
                                    </td>
                                    <td><?= format_date($bk['appointment_date']) ?></td>
                                    <td><?= status_badge_booking($bk['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Chưa có lịch hẹn nào</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Cột Phải: Sự cố báo sửa chữa gần nhất -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h5 class="fw-bold text-dark mb-0">
                    Sự Cố Báo Sửa Chữa Mới
                </h5>
                <a href="<?= BASE_URL ?>/admin/maintenance.php" class="btn btn-outline-warning btn-sm rounded-pill text-dark">Xem tất cả</a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Phòng</th>
                            <th>Khách hẹn</th>
                            <th>Ngày hẹn</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentBookings)): ?>
                            <?php foreach ($recentBookings as $bk): ?>
                                <tr>
                                    <td><span class="badge bg-primary">P.<?= $bk['room_number'] ?></span></td>
                                    <td>
                                        <strong class="d-block text-dark"><?= htmlspecialchars($bk['customer_name']) ?></strong>
                                        <span class="text-secondary"><?= htmlspecialchars($bk['customer_phone']) ?></span>
                                    </td>
                                    <td><?= format_date($bk['appointment_date']) ?></td>
                                    <td><?= status_badge_booking($bk['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Chưa có lịch hẹn nào</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Cột Phải: Sự cố báo sửa chữa gần nhất -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h5 class="fw-bold text-dark mb-0">
                    Sự Cố Báo Sửa Chữa Mới
                </h5>
                <a href="<?= BASE_URL ?>/admin/maintenance.php" class="btn btn-outline-warning btn-sm rounded-pill text-dark">Xem tất cả</a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Mã & Phòng</th>
                            <th>Nội dung sự cố</th>
                            <th>Mức độ</th>
                            <th>Tiến độ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentRequests)): ?>
                            <?php foreach ($recentRequests as $rq): ?>
                                <tr>
                                    <td>
                                        <strong class="text-primary font-monospace d-block"><?= htmlspecialchars($rq['ticket_code']) ?></strong>
                                        <span class="badge bg-dark">P.<?= htmlspecialchars($rq['room_number']) ?></span>
                                    </td>
                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 180px;" title="<?= htmlspecialchars($rq['description']) ?>">
                                            <?= htmlspecialchars($rq['description']) ?>
                                        </span>
                                    </td>
                                    <td><?= urgency_badge($rq['urgency']) ?></td>
                                    <td><?= status_badge_maintenance($rq['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Không có sự cố nào</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
