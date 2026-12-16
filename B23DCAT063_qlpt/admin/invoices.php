<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();

// Xử lý Xóa hóa đơn TRƯỚC KHI GỬI HTML
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        $db->prepare("DELETE FROM invoices WHERE id = ?")->execute([$delId]);
        set_flash('success', 'Đã xóa hóa đơn thành công!');
        redirect(BASE_URL . '/admin/invoices.php');
    }
}

// Xử lý bộ lọc
$month  = isset($_GET['month']) && $_GET['month'] !== '' ? (int)$_GET['month'] : null;
$year   = isset($_GET['year']) && $_GET['year'] !== '' ? (int)$_GET['year'] : 2026;
$status = isset($_GET['status']) && $_GET['status'] !== '' ? sanitize($_GET['status']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where = ["1=1"];
$params = [];

if ($month !== null) {
    $where[] = "i.month = ?";
    $params[] = $month;
}
if ($year !== null) {
    $where[] = "i.year = ?";
    $params[] = $year;
}
if ($status !== '') {
    $where[] = "i.payment_status = ?";
    $params[] = $status;
}
if ($search !== '') {
    $where[] = "(r.room_number LIKE ? OR t.fullname LIKE ? OR i.invoice_code LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$whereClause = implode(" AND ", $where);
$stmt = $db->prepare("
    SELECT i.*, r.room_number, r.floor, t.fullname as tenant_name, t.phone as tenant_phone
    FROM invoices i
    JOIN rooms r ON i.room_id = r.id
    LEFT JOIN tenants t ON i.tenant_id = t.id
    WHERE $whereClause
    ORDER BY i.year DESC, i.month DESC, r.room_number ASC
");
$stmt->execute($params);
$invoices = $stmt->fetchAll();

$sumTotal = 0;
$sumPaid  = 0;
$sumDebt  = 0;
foreach ($invoices as $inv) {
    $sumTotal += (float)$inv['total_amount'];
    $sumPaid  += (float)$inv['paid_amount'];
    $sumDebt  += (float)$inv['debt_amount'];
}

$pageTitle = "Quản Lý Hóa Đơn & Điện Nước Hàng Tháng";
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h5 class="fw-bold text-dark mb-1">Danh Sách Hóa Đơn & Tiền Điện Nước</h5>
            <small class="text-secondary">Chốt chỉ số công tơ điện nước, lập hóa đơn và theo dõi công nợ cư dân</small>
        </div>
        <a href="<?= BASE_URL ?>/admin/invoice-create.php" class="btn btn-primary rounded-pill px-3 fw-bold">
            Lập hóa đơn mới
        </a>
    </div>

    <!-- Hàng Thống kê nhanh của kỳ lọc -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-4">
            <div class="p-3 bg-light rounded-3 border">
                <span class="text-secondary small d-block">Tổng tiền phải thu:</span>
                <strong class="fs-5 text-dark"><?= format_money($sumTotal) ?></strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-3 bg-success bg-opacity-10 rounded-3 border border-success border-opacity-25">
                <span class="text-success small d-block fw-semibold">Đã thu thực tế:</span>
                <strong class="fs-5 text-success"><?= format_money($sumPaid) ?></strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-3 bg-danger bg-opacity-10 rounded-3 border border-danger border-opacity-25">
                <span class="text-danger small d-block fw-semibold">Công nợ còn thiếu:</span>
                <strong class="fs-5 text-danger"><?= format_money($sumDebt) ?></strong>
            </div>
        </div>
    </div>

    <!-- Bộ lọc -->
    <form action="<?= BASE_URL ?>/admin/invoices.php" method="GET" class="row g-2 mb-4 p-3 bg-light rounded-3 border">
        <div class="col-md-2">
            <select name="month" class="form-select form-select-sm">
                <option value="">-- Tất cả tháng --</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>>Tháng <?= $m ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="year" class="form-select form-select-sm">
                <option value="2026" <?= $year === 2026 ? 'selected' : '' ?>>Năm 2026</option>
                <option value="2027" <?= $year === 2027 ? 'selected' : '' ?>>Năm 2027</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Đã thanh toán (Paid)</option>
                <option value="partially_paid" <?= $status === 'partially_paid' ? 'selected' : '' ?>>Còn nợ (Partially Paid)</option>
                <option value="unpaid" <?= $status === 'unpaid' ? 'selected' : '' ?>>Chưa đóng (Unpaid)</option>
            </select>
        </div>
        <div class="col-md-3">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Tìm số phòng, tên khách..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold flex-grow-1">Lọc</button>
            <a href="<?= BASE_URL ?>/admin/invoices.php" class="btn btn-outline-secondary btn-sm" title="Đặt lại">Đặt lại</a>
        </div>
    </form>

    <!-- Bảng danh sách hóa đơn -->
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã HĐ</th>
                    <th>Phòng</th>
                    <th>Khách thuê</th>
                    <th>Điện (số)</th>
                    <th>Nước (khối)</th>
                    <th>Tiền phòng</th>
                    <th>Tổng tiền</th>
                    <th>Đã thu</th>
                    <th>Còn nợ</th>
                    <th>Trạng thái</th>
                    <th class="text-end" style="width: 140px;">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($invoices)): ?>
                    <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/invoice-detail.php?id=<?= $inv['id'] ?>" class="font-monospace fw-bold text-primary text-decoration-none">
                                    <?= htmlspecialchars($inv['invoice_code']) ?>
                                </a>
                            </td>
                            <td><span class="badge bg-primary">P.<?= htmlspecialchars($inv['room_number']) ?></span></td>
                            <td>
                                <strong class="text-dark d-block"><?= htmlspecialchars($inv['tenant_name'] ?: '---') ?></strong>
                            </td>
                            <td><?= $inv['electricity_usage'] ?> số</td>
                            <td><?= $inv['water_usage'] ?> khối</td>
                            <td><?= format_money($inv['room_price']) ?></td>
                            <td class="fw-bold text-dark"><?= format_money($inv['total_amount']) ?></td>
                            <td class="text-success fw-bold"><?= format_money($inv['paid_amount']) ?></td>
                            <td class="text-danger fw-bold"><?= format_money($inv['debt_amount']) ?></td>
                            <td><?= status_badge_invoice($inv['payment_status']) ?></td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/admin/invoice-detail.php?id=<?= $inv['id'] ?>" class="btn btn-outline-primary btn-sm py-0 px-2" title="Xem & Thu tiền">
                                    Xem
                                </a>
                                <a href="<?= BASE_URL ?>/admin/invoices.php?delete=<?= $inv['id'] ?>" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="return confirm('Bạn có chắc chắn muốn xóa hóa đơn này?');" title="Xóa">
                                    Xóa
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="11" class="text-center py-4 text-muted">Không có hóa đơn nào phù hợp với bộ lọc</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
