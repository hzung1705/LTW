<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $db->prepare("
    SELECT i.*, r.room_number, r.floor, r.address, t.fullname as tenant_name, t.phone as tenant_phone, t.id_card
    FROM invoices i
    JOIN rooms r ON i.room_id = r.id
    LEFT JOIN tenants t ON i.tenant_id = t.id
    WHERE i.id = ?
");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    set_flash('danger', 'Hóa đơn không tồn tại!');
    redirect(BASE_URL . '/admin/invoices.php');
}

// Xử lý Cập nhật Thanh Toán TRƯỚC KHI GỬI HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_payment') {
    $paid_amount  = (float)($_POST['paid_amount'] ?? 0);
    $payment_date = !empty($_POST['payment_date']) ? sanitize($_POST['payment_date']) : null;
    $note         = sanitize($_POST['note'] ?? '');

    $total_amount = (float)$invoice['total_amount'];
    $debt_amount  = max(0, $total_amount - $paid_amount);

    $payment_status = 'unpaid';
    if ($paid_amount >= $total_amount) {
        $payment_status = 'paid';
    } elseif ($paid_amount > 0) {
        $payment_status = 'partially_paid';
    }

    $upStmt = $db->prepare("
        UPDATE invoices SET 
            paid_amount = ?, debt_amount = ?, payment_status = ?, payment_date = ?, note = ?
        WHERE id = ?
    ");
    $upStmt->execute([$paid_amount, $debt_amount, $payment_status, $payment_date, $note, $id]);

    set_flash('success', 'Đã cập nhật tình trạng thanh toán của hóa đơn thành công!');
    redirect(BASE_URL . '/admin/invoice-detail.php?id=' . $id);
}

$pageTitle = "Chi Tiết Hóa Đơn " . htmlspecialchars($invoice['invoice_code']);
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-4">
    <!-- Cột Trái: Bản in hóa đơn chuyên nghiệp (Printable Receipt) -->
    <div class="col-lg-8">
        <div id="printable-invoice" class="invoice-box">
            <!-- Header Hóa đơn -->
            <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
                <div>
                    <h3 class="fw-extrabold text-primary mb-1">DUNG HOUSE CCMN</h3>
                    <p class="text-secondary small mb-1">Số 18, Ngõ 86 Cầu Giấy, Quan Hoa, Cầu Giấy, Hà Nội</p>
                    <p class="text-secondary small mb-0">Hotline: 0988.123.456 • Email: admin@ccmn.vn</p>
                </div>
                <div class="text-end">
                    <span class="badge bg-light text-dark border fs-6 font-monospace mb-1 d-block"><?= htmlspecialchars($invoice['invoice_code']) ?></span>
                    <strong class="d-block text-dark">Tháng <?= $invoice['month'] ?> / <?= $invoice['year'] ?></strong>
                    <div class="mt-2"><?= status_badge_invoice($invoice['payment_status']) ?></div>
                </div>
            </div>

            <!-- Thông tin khách thuê & phòng -->
            <div class="row g-3 mb-4 p-3 bg-light rounded-3">
                <div class="col-6">
                    <span class="text-secondary small d-block">Phòng thuê:</span>
                    <strong class="fs-5 text-dark">Phòng <?= htmlspecialchars($invoice['room_number']) ?> (Tầng <?= $invoice['floor'] ?>)</strong>
                </div>
                <div class="col-6">
                    <span class="text-secondary small d-block">Khách thuê đại diện:</span>
                    <strong class="fs-5 text-dark"><?= htmlspecialchars($invoice['tenant_name'] ?: '---') ?></strong>
                    <small class="text-muted d-block"><?= htmlspecialchars($invoice['tenant_phone'] ?: '') ?></small>
                </div>
            </div>

            <!-- Bảng kê chi tiết -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>STT</th>
                            <th>Khoản mục thu</th>
                            <th class="text-center">Số lượng / Chỉ số</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-end">Thành tiền (VNĐ)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="text-center">1</td>
                            <td><strong>Tiền thuê phòng tháng <?= $invoice['month'] ?>/<?= $invoice['year'] ?></strong></td>
                            <td class="text-center">1 tháng</td>
                            <td class="text-end"><?= format_money($invoice['room_price']) ?></td>
                            <td class="text-end fw-bold"><?= format_money($invoice['room_price']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-center">2</td>
                            <td>
                                <strong>Tiền điện sinh hoạt</strong>
                                <small class="d-block text-secondary">Chỉ số cũ: <?= $invoice['old_electricity'] ?> • Chỉ số mới: <?= $invoice['new_electricity'] ?></small>
                            </td>
                            <td class="text-center"><?= $invoice['electricity_usage'] ?> số</td>
                            <td class="text-end"><?= format_money($invoice['electricity_rate']) ?></td>
                            <td class="text-end fw-bold"><?= format_money($invoice['electricity_amount']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-center">3</td>
                            <td>
                                <strong>Tiền nước sạch</strong>
                                <small class="d-block text-secondary">Chỉ số cũ: <?= $invoice['old_water'] ?> • Chỉ số mới: <?= $invoice['new_water'] ?></small>
                            </td>
                            <td class="text-center"><?= $invoice['water_usage'] ?> khối</td>
                            <td class="text-end"><?= format_money($invoice['water_rate']) ?></td>
                            <td class="text-end fw-bold"><?= format_money($invoice['water_amount']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-center">4</td>
                            <td><strong>Phí dịch vụ chung</strong> (Wifi, thang máy, rác, vệ sinh)</td>
                            <td class="text-center">1 phòng</td>
                            <td class="text-end"><?= format_money($invoice['service_amount']) ?></td>
                            <td class="text-end fw-bold"><?= format_money($invoice['service_amount']) ?></td>
                        </tr>
                        <?php if ((float)$invoice['other_amount'] > 0): ?>
                            <tr>
                                <td class="text-center">5</td>
                                <td><strong>Phụ phí phát sinh</strong></td>
                                <td class="text-center">---</td>
                                <td class="text-end">---</td>
                                <td class="text-end fw-bold"><?= format_money($invoice['other_amount']) ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-end fs-6">TỔNG CỘNG TIỀN PHẢI THU:</th>
                            <th class="text-end text-primary fs-5 fw-bold"><?= format_money($invoice['total_amount']) ?></th>
                        </tr>
                        <tr>
                            <th colspan="4" class="text-end text-success">Số tiền khách đã thanh toán:</th>
                            <th class="text-end text-success fs-6 fw-bold"><?= format_money($invoice['paid_amount']) ?></th>
                        </tr>
                        <tr class="table-warning">
                            <th colspan="4" class="text-end text-danger">Số tiền còn nợ lại:</th>
                            <th class="text-end text-danger fs-6 fw-bold"><?= format_money($invoice['debt_amount']) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Ghi chú & Ký tên -->
            <?php if ($invoice['note']): ?>
                <p class="small text-secondary mb-4">
                    <em>* Ghi chú BQL: <?= htmlspecialchars($invoice['note']) ?></em>
                </p>
            <?php endif; ?>

            <div class="row text-center mt-5 pt-3">
                <div class="col-6">
                    <span class="d-block fw-bold text-dark">Người thuê phòng</span>
                    <small class="text-secondary">(Ký và ghi rõ họ tên)</small>
                </div>
                <div class="col-6">
                    <span class="d-block fw-bold text-dark">Đại diện Ban Quản Lý</span>
                    <small class="text-secondary">(Ký và xác nhận đã thu)</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Cột Phải: Form Thu Tiền & Tác Vụ -->
    <div class="col-lg-4 no-print">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
            <h5 class="fw-bold text-dark mb-3">Cập Nhật Thu Tiền</h5>
            
            <form action="" method="POST">
                <input type="hidden" name="action" value="update_payment">

                <div class="mb-3">
                    <label class="form-label small fw-bold">Tổng tiền hóa đơn:</label>
                    <input type="text" class="form-control fw-bold" readonly value="<?= format_money($invoice['total_amount']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Số tiền khách nộp (VNĐ): *</label>
                    <input type="number" name="paid_amount" class="form-control fw-bold text-success" value="<?= $invoice['paid_amount'] ?>" required>
                    <small class="text-muted">Nhập <?= $invoice['total_amount'] ?> nếu khách thanh toán đủ 100%.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Ngày thanh toán:</label>
                    <input type="date" name="payment_date" class="form-control" value="<?= $invoice['payment_date'] ?? date('Y-m-d') ?>">
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold">Ghi chú thu tiền:</label>
                    <textarea name="note" class="form-control" rows="2" placeholder="Chuyển khoản VCB lúc 15h30..."><?= htmlspecialchars($invoice['note'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-success w-100 py-2 fw-bold rounded-pill mb-3">
                    Lưu thanh toán
                </button>
            </form>

            <button type="button" class="btn btn-primary w-100 py-2 fw-bold rounded-pill mb-2" onclick="window.print()">
                In hóa đơn (A4 / Biên lai)
            </button>

            <a href="<?= BASE_URL ?>/admin/invoices.php" class="btn btn-outline-secondary w-100 py-2 rounded-pill">
                Quay lại danh sách
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
