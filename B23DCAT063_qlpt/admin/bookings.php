<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();

// Xử lý Cập nhật trạng thái lịch hẹn TRƯỚC KHI GỬI HTML
if (isset($_GET['status_change']) && isset($_GET['id'])) {
    $bId = (int)$_GET['id'];
    $newStatus = sanitize($_GET['status_change']);
    if ($bId > 0 && in_array($newStatus, ['pending', 'contacted', 'approved', 'cancelled'])) {
        $db->prepare("UPDATE bookings SET status = ? WHERE id = ?")->execute([$newStatus, $bId]);
        set_flash('success', 'Đã cập nhật trạng thái lịch hẹn thành công!');
        redirect(BASE_URL . '/admin/bookings.php');
    }
}

// Xử lý Xóa lịch hẹn
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        $db->prepare("DELETE FROM bookings WHERE id = ?")->execute([$delId]);
        set_flash('success', 'Đã xóa lịch hẹn xem phòng!');
        redirect(BASE_URL . '/admin/bookings.php');
    }
}

// Xử lý bộ lọc
$filterStatus = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$where = ["1=1"];
$params = [];

if ($filterStatus !== '') {
    $where[] = "b.status = ?";
    $params[] = $filterStatus;
}

$whereClause = implode(" AND ", $where);
$stmt = $db->prepare("
    SELECT b.*, r.room_number, r.floor, r.price, c.name as category_name
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN categories c ON r.category_id = c.id
    WHERE $whereClause
    ORDER BY b.id DESC
");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = "Quản Lý Lịch Hẹn Xem Phòng";
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h5 class="fw-bold text-dark mb-1">Danh Sách Lịch Hẹn Xem Phòng (<?= count($bookings) ?> lịch hẹn)</h5>
            <small class="text-secondary">Khách hàng đặt lịch xem phòng trực tiếp từ website</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/admin/bookings.php" class="btn btn-<?= empty($filterStatus) ? 'primary' : 'outline-secondary' ?> btn-sm rounded-pill">Tất cả</a>
            <a href="<?= BASE_URL ?>/admin/bookings.php?status=pending" class="btn btn-<?= $filterStatus === 'pending' ? 'primary' : 'outline-warning text-dark' ?> btn-sm rounded-pill">Chờ xác nhận</a>
            <a href="<?= BASE_URL ?>/admin/bookings.php?status=contacted" class="btn btn-<?= $filterStatus === 'contacted' ? 'primary' : 'outline-info text-dark' ?> btn-sm rounded-pill">Đã gọi điện</a>
            <a href="<?= BASE_URL ?>/admin/bookings.php?status=approved" class="btn btn-<?= $filterStatus === 'approved' ? 'primary' : 'outline-success' ?> btn-sm rounded-pill">Đã chốt hẹn</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Phòng</th>
                    <th>Khách hàng</th>
                    <th>Liên hệ</th>
                    <th>Ngày hẹn xem</th>
                    <th>Ghi chú của khách</th>
                    <th>Trạng thái</th>
                    <th>Ngày gửi</th>
                    <th class="text-end" style="width: 180px;">Xử lý</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($bookings)): ?>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>/user/room-detail.php?id=<?= $b['room_id'] ?>" target="_blank" class="fw-bold text-primary text-decoration-none d-block">
                                    P.<?= htmlspecialchars($b['room_number']) ?>
                                </a>
                                <small class="text-muted">Tầng <?= $b['floor'] ?> • <?= format_money($b['price']) ?></small>
                            </td>
                            <td><strong class="text-dark"><?= htmlspecialchars($b['customer_name']) ?></strong></td>
                            <td>
                                <a href="tel:<?= $b['customer_phone'] ?>" class="text-decoration-none text-success fw-bold d-block">
                                    <?= htmlspecialchars($b['customer_phone']) ?>
                                </a>
                                <?php if ($b['customer_email']): ?>
                                    <small class="text-muted"><?= htmlspecialchars($b['customer_email']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border fs-6">
                                    <?= format_date($b['appointment_date']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="d-inline-block text-truncate" style="max-width: 220px;" title="<?= htmlspecialchars($b['note'] ?? '') ?>">
                                    <?= htmlspecialchars($b['note'] ?: '---') ?>
                                </span>
                            </td>
                            <td><?= status_badge_booking($b['status']) ?></td>
                            <td><?= format_datetime($b['created_at']) ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <?php if ($b['status'] === 'pending'): ?>
                                        <a href="<?= BASE_URL ?>/admin/bookings.php?status_change=contacted&id=<?= $b['id'] ?>" class="btn btn-outline-info" title="Đánh dấu đã liên hệ">
                                            Liên hệ
                                        </a>
                                        <a href="<?= BASE_URL ?>/admin/bookings.php?status_change=approved&id=<?= $b['id'] ?>" class="btn btn-outline-success" title="Duyệt lịch hẹn">
                                            Duyệt
                                        </a>
                                    <?php elseif ($b['status'] === 'contacted'): ?>
                                        <a href="<?= BASE_URL ?>/admin/bookings.php?status_change=approved&id=<?= $b['id'] ?>" class="btn btn-outline-success" title="Chốt giờ đón khách">
                                            Duyệt
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= BASE_URL ?>/admin/bookings.php?status_change=cancelled&id=<?= $b['id'] ?>" class="btn btn-outline-secondary" title="Hủy hẹn">
                                        Hủy
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/bookings.php?delete=<?= $b['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Bạn có chắc muốn xóa lịch hẹn này?');" title="Xóa">
                                        Xóa
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">Không có lịch hẹn xem phòng nào</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
