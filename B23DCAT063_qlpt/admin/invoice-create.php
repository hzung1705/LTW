<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();

// Lấy danh sách các phòng kèm thông tin khách thuê đang ở
$rooms = $db->query("
    SELECT r.id, r.room_number, r.floor, r.price, t.id as tenant_id, t.fullname as tenant_name
    FROM rooms r
    LEFT JOIN tenants t ON r.id = t.room_id AND t.status = 'active'
    ORDER BY r.floor ASC, r.room_number ASC
")->fetchAll();

// Xử lý Lưu Hóa Đơn TRƯỚC KHI GỬI HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id         = (int)($_POST['room_id'] ?? 0);
    $tenant_id       = !empty($_POST['tenant_id']) ? (int)$_POST['tenant_id'] : null;
    $month           = (int)($_POST['month'] ?? date('n'));
    $year            = (int)($_POST['year'] ?? date('Y'));
    $room_price      = (float)($_POST['room_price'] ?? 0);
    
    $old_electricity = (int)($_POST['old_electricity'] ?? 0);
    $new_electricity = (int)($_POST['new_electricity'] ?? 0);
    $electricity_rate= (float)($_POST['electricity_rate'] ?? 3800);
    $electricity_usage = max(0, $new_electricity - $old_electricity);
    $electricity_amount= $electricity_usage * $electricity_rate;

    $old_water       = (int)($_POST['old_water'] ?? 0);
    $new_water       = (int)($_POST['new_water'] ?? 0);
    $water_rate      = (float)($_POST['water_rate'] ?? 30000);
    $water_usage     = max(0, $new_water - $old_water);
    $water_amount    = $water_usage * $water_rate;

    $service_amount  = (float)($_POST['service_amount'] ?? 150000);
    $other_amount    = (float)($_POST['other_amount'] ?? 0);
    $total_amount    = $room_price + $electricity_amount + $water_amount + $service_amount + $other_amount;
    
    $paid_amount     = (float)($_POST['paid_amount'] ?? 0);
    $debt_amount     = max(0, $total_amount - $paid_amount);
    
    $payment_status  = 'unpaid';
    if ($paid_amount >= $total_amount) {
        $payment_status = 'paid';
    } elseif ($paid_amount > 0) {
        $payment_status = 'partially_paid';
    }

    $payment_date    = !empty($_POST['payment_date']) ? sanitize($_POST['payment_date']) : null;
    $note            = sanitize($_POST['note'] ?? '');

    // Tìm số phòng để sinh mã hóa đơn
    $rStmt = $db->prepare("SELECT room_number FROM rooms WHERE id = ?");
    $rStmt->execute([$room_id]);
    $roomNumber = $rStmt->fetchColumn() ?: '101';

    $invoice_code    = 'HD-' . $year . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . $roomNumber;

    if ($room_id > 0) {
        $insStmt = $db->prepare("
            INSERT INTO invoices 
                (invoice_code, room_id, tenant_id, month, year, room_price, 
                 old_electricity, new_electricity, electricity_usage, electricity_rate, electricity_amount, 
                 old_water, new_water, water_usage, water_rate, water_amount, 
                 service_amount, other_amount, total_amount, paid_amount, debt_amount, payment_status, payment_date, note)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insStmt->execute([
            $invoice_code, $room_id, $tenant_id, $month, $year, $room_price,
            $old_electricity, $new_electricity, $electricity_usage, $electricity_rate, $electricity_amount,
            $old_water, $new_water, $water_usage, $water_rate, $water_amount,
            $service_amount, $other_amount, $total_amount, $paid_amount, $debt_amount, $payment_status, $payment_date, $note
        ]);

        set_flash('success', 'Đã lập hóa đơn <strong>' . $invoice_code . '</strong> thành công! Tổng tiền: <strong>' . format_money($total_amount) . '</strong>.');
        redirect(BASE_URL . '/admin/invoices.php');
    } else {
        set_flash('danger', 'Vui lòng chọn phòng để lập hóa đơn!');
    }
}

$pageTitle = "Lập Hóa Đơn Điện Nước & Tiền Phòng Mới";
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h5 class="fw-bold text-dark mb-0">Lập Hóa Đơn Tiền Phòng & Điện Nước</h5>
            <small class="text-secondary">Hệ thống tự động tính thành tiền dựa trên số điện và số nước tiêu thụ</small>
        </div>
        <a href="<?= BASE_URL ?>/admin/invoices.php" class="btn btn-outline-secondary btn-sm rounded-pill">
            <i class="fas fa-arrow-left me-1"></i> Quay lại
        </a>
    </div>

    <form action="" method="POST" id="invoiceForm">
        <!-- Hàng 1: Chọn phòng, tháng, năm -->
        <div class="row g-3 mb-4 p-3 bg-light rounded-3 border">
            <div class="col-md-4">
                <label class="form-label small fw-bold">Chọn phòng: *</label>
                <select name="room_id" id="roomSelect" class="form-select" required onchange="handleRoomChange(this)">
                    <option value="">-- Chọn phòng cần tính tiền --</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= $r['id'] ?>" 
                                data-price="<?= $r['price'] ?>" 
                                data-tenant-id="<?= $r['tenant_id'] ?? '' ?>" 
                                data-tenant-name="<?= htmlspecialchars($r['tenant_name'] ?? 'Chưa có khách đăng ký') ?>"
                                data-room-num="<?= $r['room_number'] ?>">
                            Phòng <?= $r['room_number'] ?> (Tầng <?= $r['floor'] ?>) - <?= htmlspecialchars($r['tenant_name'] ?: 'Chưa gán khách') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Khách thuê nhận hóa đơn:</label>
                <input type="hidden" name="tenant_id" id="tenantIdInput">
                <input type="text" id="tenantNameDisplay" class="form-control" readonly placeholder="Chọn phòng để xem tên khách">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Tháng thu:</label>
                <select name="month" class="form-select">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == 10 ? 'selected' : '' ?>>Tháng <?= $m ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Năm thu:</label>
                <input type="number" name="year" class="form-control" value="2026">
            </div>
        </div>

        <!-- Hàng 2: Chi tiết tính tiền điện -->
        <div class="card border-0 shadow-sm rounded-3 p-3 mb-3 bg-warning bg-opacity-10 border border-warning border-opacity-25">
            <h6 class="fw-bold text-dark mb-3"><i class="fas fa-bolt text-warning me-2"></i>Tính tiền điện sinh hoạt (3.800 đ/số)</h6>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Chỉ số cũ (kWh):</label>
                    <input type="number" name="old_electricity" id="oldElec" class="form-control" value="100" oninput="calculateTotal()">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Chỉ số mới (kWh):</label>
                    <input type="number" name="new_electricity" id="newElec" class="form-control" value="220" oninput="calculateTotal()">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Số điện dùng:</label>
                    <input type="text" id="elecUsage" class="form-control text-center fw-bold" readonly value="120">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Đơn giá:</label>
                    <input type="number" name="electricity_rate" id="elecRate" class="form-control" value="3800" oninput="calculateTotal()">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Thành tiền điện:</label>
                    <input type="text" id="elecAmount" class="form-control text-end fw-bold text-primary" readonly value="456.000 đ">
                </div>
            </div>
        </div>

        <!-- Hàng 3: Chi tiết tính tiền nước -->
        <div class="card border-0 shadow-sm rounded-3 p-3 mb-3 bg-info bg-opacity-10 border border-info border-opacity-25">
            <h6 class="fw-bold text-dark mb-3"><i class="fas fa-tint text-info me-2"></i>Tính tiền nước sinh hoạt (30.000 đ/khối)</h6>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Chỉ số cũ (khối):</label>
                    <input type="number" name="old_water" id="oldWater" class="form-control" value="20" oninput="calculateTotal()">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Chỉ số mới (khối):</label>
                    <input type="number" name="new_water" id="newWater" class="form-control" value="25" oninput="calculateTotal()">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Số khối dùng:</label>
                    <input type="text" id="waterUsage" class="form-control text-center fw-bold" readonly value="5">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Đơn giá:</label>
                    <input type="number" name="water_rate" id="waterRate" class="form-control" value="30000" oninput="calculateTotal()">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Thành tiền nước:</label>
                    <input type="text" id="waterAmount" class="form-control text-end fw-bold text-primary" readonly value="150.000 đ">
                </div>
            </div>
        </div>

        <!-- Hàng 4: Tiền phòng & Phí dịch vụ khác -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label small fw-bold">Tiền thuê phòng (VNĐ):</label>
                <input type="number" name="room_price" id="roomPriceInput" class="form-control" value="3000000" oninput="calculateTotal()">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Phí dịch vụ chung (Wifi, rác, thang máy):</label>
                <input type="number" name="service_amount" id="serviceAmountInput" class="form-control" value="150000" oninput="calculateTotal()">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Phụ phí phát sinh khác (nếu có):</label>
                <input type="number" name="other_amount" id="otherAmountInput" class="form-control" value="0" oninput="calculateTotal()">
            </div>
        </div>

        <!-- Hàng 5: Tổng cộng & Trạng thái thanh toán -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-light">
            <div class="row align-items-center g-3">
                <div class="col-md-6">
                    <span class="text-secondary small d-block">TỔNG TIỀN PHẢI THU:</span>
                    <h2 class="fw-bold text-primary mb-0" id="grandTotalDisplay">3.756.000 đ</h2>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Khách đã đóng trước (VNĐ):</label>
                    <input type="number" name="paid_amount" id="paidAmountInput" class="form-control" value="0" oninput="calculateTotal()">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Ngày thanh toán:</label>
                    <input type="date" name="payment_date" class="form-control">
                </div>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-bold">Ghi chú hóa đơn:</label>
            <input type="text" name="note" class="form-control" placeholder="Đã nhắc khách nộp tiền qua Zalo...">
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4 fw-bold rounded-pill">
                <i class="fas fa-check-circle me-1"></i> Lưu & Xuất hóa đơn
            </button>
            <a href="<?= BASE_URL ?>/admin/invoices.php" class="btn btn-outline-secondary px-4 rounded-pill">Hủy</a>
        </div>
    </form>
</div>

<script>
function handleRoomChange(selectEl) {
    const selected = selectEl.options[selectEl.selectedIndex];
    if (selected && selected.value) {
        const price = selected.getAttribute('data-price') || 0;
        const tenantId = selected.getAttribute('data-tenant-id') || '';
        const tenantName = selected.getAttribute('data-tenant-name') || '';

        document.getElementById('roomPriceInput').value = price;
        document.getElementById('tenantIdInput').value = tenantId;
        document.getElementById('tenantNameDisplay').value = tenantName;

        calculateTotal();
    }
}

function calculateTotal() {
    const oldElec = parseFloat(document.getElementById('oldElec').value) || 0;
    const newElec = parseFloat(document.getElementById('newElec').value) || 0;
    const elecRate = parseFloat(document.getElementById('elecRate').value) || 3800;
    const elecUsage = Math.max(0, newElec - oldElec);
    const elecAmount = elecUsage * elecRate;
    document.getElementById('elecUsage').value = elecUsage + ' số';
    document.getElementById('elecAmount').value = elecAmount.toLocaleString('vi-VN') + ' đ';

    const oldWater = parseFloat(document.getElementById('oldWater').value) || 0;
    const newWater = parseFloat(document.getElementById('newWater').value) || 0;
    const waterRate = parseFloat(document.getElementById('waterRate').value) || 30000;
    const waterUsage = Math.max(0, newWater - oldWater);
    const waterAmount = waterUsage * waterRate;
    document.getElementById('waterUsage').value = waterUsage + ' khối';
    document.getElementById('waterAmount').value = waterAmount.toLocaleString('vi-VN') + ' đ';

    const roomPrice = parseFloat(document.getElementById('roomPriceInput').value) || 0;
    const service = parseFloat(document.getElementById('serviceAmountInput').value) || 0;
    const other = parseFloat(document.getElementById('otherAmountInput').value) || 0;

    const total = roomPrice + elecAmount + waterAmount + service + other;
    document.getElementById('grandTotalDisplay').innerText = total.toLocaleString('vi-VN') + ' đ';
}

// Chạy tính toán ban đầu
calculateTotal();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
