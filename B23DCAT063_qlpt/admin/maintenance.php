<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();

// Xử lý Cập nhật xử lý sự cố TRƯỚC KHI GỬI HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_request') {
    $rId        = (int)$_POST['id'];
    $status     = sanitize($_POST['status'] ?? 'pending');
    $technician = sanitize($_POST['assigned_technician'] ?? '');
    $notes      = sanitize($_POST['admin_notes'] ?? '');

    $upStmt = $db->prepare("
        UPDATE maintenance_requests 
        SET status = ?, assigned_technician = ?, admin_notes = ? 
        WHERE id = ?
    ");
    $upStmt->execute([$status, $technician, $notes, $rId]);

    set_flash('success', 'Đã cập nhật tiến độ xử lý sự cố thành công!');
    redirect(BASE_URL . '/admin/maintenance.php');
}

// Xử lý Xóa
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        $db->prepare("DELETE FROM maintenance_requests WHERE id = ?")->execute([$delId]);
        set_flash('success', 'Đã xóa phiếu yêu cầu sửa chữa!');
        redirect(BASE_URL . '/admin/maintenance.php');
    }
}

// Xử lý bộ lọc
$filterStatus = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$where = ["1=1"];
$params = [];

if ($filterStatus !== '') {
    $where[] = "status = ?";
    $params[] = $filterStatus;
}

$whereClause = implode(" AND ", $where);
$stmt = $db->prepare("SELECT * FROM maintenance_requests WHERE $whereClause ORDER BY id DESC");
$stmt->execute($params);
$requests = $stmt->fetchAll();

$pageTitle = "Quản Lý Báo Hỏng & Sửa Chữa Tòa Nhà";
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h5 class="fw-bold text-dark mb-1">Danh Sách Sự Cố Báo Sửa Chữa (<?= count($requests) ?> phiếu)</h5>
            <small class="text-secondary">Tiếp nhận báo hỏng điều hòa, điện nước, phân công thợ và nghiệm thu</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/admin/maintenance.php" class="btn btn-<?= empty($filterStatus) ? 'primary' : 'outline-secondary' ?> btn-sm rounded-pill">Tất cả</a>
            <a href="<?= BASE_URL ?>/admin/maintenance.php?status=pending" class="btn btn-<?= $filterStatus === 'pending' ? 'danger' : 'outline-danger' ?> btn-sm rounded-pill">Chờ tiếp nhận</a>
            <a href="<?= BASE_URL ?>/admin/maintenance.php?status=processing" class="btn btn-<?= $filterStatus === 'processing' ? 'primary' : 'outline-primary' ?> btn-sm rounded-pill">Đang xử lý</a>
            <a href="<?= BASE_URL ?>/admin/maintenance.php?status=completed" class="btn btn-<?= $filterStatus === 'completed' ? 'success' : 'outline-success' ?> btn-sm rounded-pill">Đã xong</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã phiếu</th>
                    <th>Phòng</th>
                    <th>Khách báo</th>
                    <th>Hạng mục & Mô tả</th>
                    <th>Mức độ</th>
                    <th>Khung giờ hẹn</th>
                    <th>Thợ phụ trách</th>
                    <th>Tiến độ</th>
                    <th class="text-end" style="width: 130px;">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($requests)): ?>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td>
                                <strong class="font-monospace text-primary d-block"><?= htmlspecialchars($r['ticket_code']) ?></strong>
                                <small class="text-muted"><?= format_datetime($r['created_at']) ?></small>
                            </td>
                            <td><span class="badge bg-dark fs-6">P.<?= htmlspecialchars($r['room_number']) ?></span></td>
                            <td>
                                <strong class="text-dark d-block"><?= htmlspecialchars($r['tenant_name']) ?></strong>
                                <a href="tel:<?= $r['tenant_phone'] ?>" class="text-decoration-none text-success small">
                                    <?= htmlspecialchars($r['tenant_phone']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border mb-1"><?= htmlspecialchars($r['category']) ?></span>
                                <p class="mb-0 text-dark" style="max-width: 250px;"><?= htmlspecialchars($r['description']) ?></p>
                            </td>
                            <td><?= urgency_badge($r['urgency']) ?></td>
                            <td><?= htmlspecialchars($r['preferred_time'] ?: 'Bất kỳ lúc nào') ?></td>
                            <td>
                                <?php if ($r['assigned_technician']): ?>
                                    <span class="text-primary fw-semibold d-block"><?= htmlspecialchars($r['assigned_technician']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted fst-italic">Chưa phân công</span>
                                <?php endif; ?>
                            </td>
                            <td><?= status_badge_maintenance($r['status']) ?></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#editModal<?= $r['id'] ?>" title="Phân công / Cập nhật">
                                    Xử lý
                                </button>
                                <a href="<?= BASE_URL ?>/admin/maintenance.php?delete=<?= $r['id'] ?>" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="return confirm('Bạn có chắc muốn xóa phiếu sửa chữa này?');" title="Xóa">
                                    Xóa
                                </a>
                            </td>
                        </tr>

                        <!-- Modal Cập nhật tiến độ xử lý sự cố -->
                        <div class="modal fade" id="editModal<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0">
                                    <form action="<?= BASE_URL ?>/admin/maintenance.php" method="POST">
                                        <input type="hidden" name="action" value="update_request">
                                        <input type="hidden" name="id" value="<?= $r['id'] ?>">

                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title fw-bold">Xử Lý Phiếu <?= htmlspecialchars($r['ticket_code']) ?> (P.<?= $r['room_number'] ?>)</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="p-3 bg-light rounded-3 mb-3 small">
                                                <strong>Mô tả sự cố của khách:</strong>
                                                <p class="mb-0 text-secondary"><?= htmlspecialchars($r['description']) ?></p>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Trạng thái xử lý: *</label>
                                                <select name="status" class="form-select">
                                                    <option value="pending" <?= $r['status'] === 'pending' ? 'selected' : '' ?>>Chờ tiếp nhận (Pending)</option>
                                                    <option value="processing" <?= $r['status'] === 'processing' ? 'selected' : '' ?>>Đang xử lý / Đã hẹn thợ (Processing)</option>
                                                    <option value="completed" <?= $r['status'] === 'completed' ? 'selected' : '' ?>>Đã hoàn thành / Nghiệm thu (Completed)</option>
                                                    <option value="cancelled" <?= $r['status'] === 'cancelled' ? 'selected' : '' ?>>Đã hủy (Cancelled)</option>
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Thợ / Kỹ thuật viên phụ trách:</label>
                                                <input type="text" name="assigned_technician" class="form-control" placeholder="Ví dụ: Kỹ thuật viên Tuấn (0912 345 678)" value="<?= htmlspecialchars($r['assigned_technician'] ?? '') ?>">
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Ghi chú của BQL (Cư dân có thể xem):</label>
                                                <textarea name="admin_notes" class="form-control" rows="3" placeholder="Đã kiểm tra, thay thế linh kiện..."><?= htmlspecialchars($r['admin_notes'] ?? '') ?></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="submit" class="btn btn-primary fw-bold rounded-pill px-4">Lưu cập nhật</button>
                                            <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Đóng</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center py-4 text-muted">Không có phiếu báo hỏng nào</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
