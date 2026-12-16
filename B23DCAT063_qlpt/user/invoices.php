<?php
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

$searchQuery = trim($_GET['q'] ?? '');
$invoices = [];

if ($searchQuery !== '') {
    $stmt = $db->prepare("
        SELECT i.*, r.room_number, r.floor, t.fullname as tenant_name, t.phone as tenant_phone
        FROM invoices i
        JOIN rooms r ON i.room_id = r.id
        LEFT JOIN tenants t ON i.tenant_id = t.id
        WHERE r.room_number = ? 
           OR t.phone = ? 
           OR i.invoice_code = ?
        ORDER BY i.year DESC, i.month DESC
    ");
    $stmt->execute([$searchQuery, $searchQuery, $searchQuery]);
    $invoices = $stmt->fetchAll();
} else {
    $stmt = $db->query("
        SELECT i.*, r.room_number, r.floor, t.fullname as tenant_name, t.phone as tenant_phone
        FROM invoices i
        JOIN rooms r ON i.room_id = r.id
        LEFT JOIN tenants t ON i.tenant_id = t.id
        ORDER BY i.id DESC
        LIMIT 12
    ");
    $invoices = $stmt->fetchAll();
}

$pageTitle = "Tra Cứu Hóa Đơn Tiền Phòng & Điện Nước - Dung House";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mb-5">
    <div class="row align-items-center mb-4">
        <div class="col-md-7">
            <h2 class="fw-bold text-dark mb-1">Tra Cứu Hóa Đơn Điện Nước & Tiền Phòng</h2>
            <p class="text-secondary small mb-0">Cư dân có thể tra cứu chi tiết chỉ số điện, nước và trạng thái nộp tiền hàng tháng</p>
        </div>
        <div class="col-md-5">
            <form action="<?= BASE_URL ?>/user/invoices.php" method="GET" class="d-flex gap-2">
                <input type="text" name="q" class="form-control" placeholder="Nhập Số phòng (VD: 102) hoặc SĐT..." value="<?= htmlspecialchars($searchQuery) ?>" required>
                <button type="submit" class="btn btn-primary px-3 fw-bold">
                    Tra cứu
                </button>
                <?php if ($searchQuery !== ''): ?>
                    <a href="<?= BASE_URL ?>/user/invoices.php" class="btn btn-outline-secondary" title="Đặt lại">
                        Đặt lại
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Thông báo hướng dẫn chuyển khoản -->
    <div class="alert alert-info border-0 shadow-sm rounded-4 p-3 mb-4">
        <div class="small">
            <strong>Thông tin thanh toán qua ngân hàng:</strong> Ngân hàng <strong>Vietcombank</strong> • Số TK: <strong>0988123456</strong> • Chủ TK: <strong>QUẢN TRỊ VIÊN CHUNG CƯ MINI</strong>. Cú pháp chuyển khoản: <code>[Mã hóa đơn] - [Số phòng]</code>.
        </div>
    </div>

    <!-- DANH SÁCH HÓA ĐƠN -->
    <?php if (!empty($invoices)): ?>
        <div class="row g-4">
            <?php foreach ($invoices as $inv): ?>
                <div class="col-lg-6 col-12">
                    <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                        <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-primary fs-6 me-2">Phòng <?= htmlspecialchars($inv['room_number']) ?></span>
                                <strong class="text-dark">Hóa đơn Tháng <?= $inv['month'] ?>/<?= $inv['year'] ?></strong>
                                <small class="d-block text-secondary font-monospace">Mã: <?= htmlspecialchars($inv['invoice_code']) ?></small>
                            </div>
                            <div>
                                <?= status_badge_invoice($inv['payment_status']) ?>
                            </div>
                        </div>

                        <div class="card-body p-3">
                            <div class="row g-2 mb-3 small">
                                <div class="col-6">
                                    <span class="text-secondary d-block">Khách đại diện:</span>
                                    <strong class="text-dark"><?= htmlspecialchars($inv['tenant_name'] ?? 'Khách thuê phòng') ?></strong>
                                </div>
                                <div class="col-6">
                                    <span class="text-secondary d-block">Số điện thoại:</span>
                                    <strong class="text-dark"><?= htmlspecialchars($inv['tenant_phone'] ?? '---') ?></strong>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle small mb-2">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Khoản mục</th>
                                            <th class="text-center">Chỉ số / Số lượng</th>
                                            <th class="text-end">Đơn giá</th>
                                            <th class="text-end">Thành tiền</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>Tiền phòng</td>
                                            <td class="text-center">1 tháng</td>
                                            <td class="text-end"><?= format_money($inv['room_price']) ?></td>
                                            <td class="text-end fw-bold"><?= format_money($inv['room_price']) ?></td>
                                        </tr>
                                        <tr>
                                            <td>
                                                Tiền điện
                                                <small class="d-block text-secondary">(Từ <?= $inv['old_electricity'] ?> đến <?= $inv['new_electricity'] ?>)</small>
                                            </td>
                                            <td class="text-center"><?= $inv['electricity_usage'] ?> số</td>
                                            <td class="text-end"><?= format_money($inv['electricity_rate']) ?></td>
                                            <td class="text-end fw-bold"><?= format_money($inv['electricity_amount']) ?></td>
                                        </tr>
                                        <tr>
                                            <td>
                                                Tiền nước
                                                <small class="d-block text-secondary">(Từ <?= $inv['old_water'] ?> đến <?= $inv['new_water'] ?>)</small>
                                            </td>
                                            <td class="text-center"><?= $inv['water_usage'] ?> khối</td>
                                            <td class="text-end"><?= format_money($inv['water_rate']) ?></td>
                                            <td class="text-end fw-bold"><?= format_money($inv['water_amount']) ?></td>
                                        </tr>
                                        <tr>
                                            <td>Dịch vụ chung (Wifi, rác, thang máy)</td>
                                            <td class="text-center">1 phòng</td>
                                            <td class="text-end"><?= format_money($inv['service_amount']) ?></td>
                                            <td class="text-end fw-bold"><?= format_money($inv['service_amount']) ?></td>
                                        </tr>
                                        <?php if ((float)$inv['other_amount'] > 0): ?>
                                            <tr>
                                                <td>Phụ phí khác</td>
                                                <td class="text-center">---</td>
                                                <td class="text-end">---</td>
                                                <td class="text-end fw-bold"><?= format_money($inv['other_amount']) ?></td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th colspan="3" class="text-end">TỔNG CỘNG:</th>
                                            <th class="text-end text-primary fs-6"><?= format_money($inv['total_amount']) ?></th>
                                        </tr>
                                        <tr>
                                            <th colspan="3" class="text-end text-success">Đã thanh toán:</th>
                                            <th class="text-end text-success"><?= format_money($inv['paid_amount']) ?></th>
                                        </tr>
                                        <?php if ((float)$inv['debt_amount'] > 0): ?>
                                            <tr class="table-warning">
                                                <th colspan="3" class="text-end text-danger">Còn nợ lại:</th>
                                                <th class="text-end text-danger fw-bold"><?= format_money($inv['debt_amount']) ?></th>
                                            </tr>
                                        <?php endif; ?>
                                    </tfoot>
                                </table>
                            </div>

                            <?php if ($inv['note']): ?>
                                <p class="text-secondary small mb-2 fst-italic">
                                    Ghi chú BQL: <?= htmlspecialchars($inv['note']) ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($inv['payment_date']): ?>
                                <small class="text-success d-block mb-3">
                                    Ngày đóng tiền: <?= format_date($inv['payment_date']) ?>
                                </small>
                            <?php endif; ?>
                        </div>

                        <div class="card-footer bg-light p-3 d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" onclick="window.print()">
                                In hóa đơn
                            </button>
                            <a href="https://img.vietqr.io/image/970436-0988123456-compact2.png?amount=<?= (int)$inv['debt_amount'] > 0 ? (int)$inv['debt_amount'] : (int)$inv['total_amount'] ?>&addInfo=<?= urlencode($inv['invoice_code']) ?>&accountName=<?= urlencode('QUAN TRI VIEN CCMN') ?>" target="_blank" class="btn btn-success btn-sm rounded-pill">
                                Quét mã VietQR thanh toán
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm p-5 text-center">
            <h4 class="fw-bold">Không tìm thấy hóa đơn nào phù hợp!</h4>
            <p class="text-secondary">Vui lòng kiểm tra lại Số phòng (ví dụ: 102, 201) hoặc Số điện thoại bạn đã đăng ký với BQL.</p>
            <div>
                <a href="<?= BASE_URL ?>/user/invoices.php" class="btn btn-primary rounded-pill px-4">Xem tất cả hóa đơn</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
