<?php
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

// Xử lý gửi phiếu yêu cầu sửa chữa TRƯỚC KHI GỬI HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_ticket') {
    $room_number    = sanitize($_POST['room_number'] ?? '');
    $tenant_name    = sanitize($_POST['tenant_name'] ?? '');
    $tenant_phone   = sanitize($_POST['tenant_phone'] ?? '');
    $category       = sanitize($_POST['category'] ?? 'khac');
    $urgency        = sanitize($_POST['urgency'] ?? 'normal');
    $description    = sanitize($_POST['description'] ?? '');
    $preferred_time = sanitize($_POST['preferred_time'] ?? '');

    if ($room_number && $tenant_name && $tenant_phone && $description) {
        $countStmt = $db->prepare("SELECT COUNT(*) FROM maintenance_requests WHERE room_number = ?");
        $countStmt->execute([$room_number]);
        $seq = $countStmt->fetchColumn() + 1;
        $ticket_code = 'SC-' . date('Y') . '-' . $room_number . '-' . str_pad($seq, 2, '0', STR_PAD_LEFT);

        $insStmt = $db->prepare("
            INSERT INTO maintenance_requests 
            (ticket_code, room_number, tenant_name, tenant_phone, category, urgency, description, preferred_time, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $insStmt->execute([$ticket_code, $room_number, $tenant_name, $tenant_phone, $category, $urgency, $description, $preferred_time]);
        
        set_flash('success', '<strong>Đã gửi yêu cầu sửa chữa thành công!</strong> Mã phiếu của bạn là: <span class="badge bg-dark font-monospace fs-6">' . $ticket_code . '</span>. Kỹ thuật viên tòa nhà sẽ liên hệ xử lý ngay.');
        redirect(BASE_URL . '/user/maintenance.php?track=' . $ticket_code);
    } else {
        set_flash('danger', 'Vui lòng điền đầy đủ Số phòng, Họ tên, SĐT và Mô tả sự cố!');
    }
}

// Xử lý tra cứu tiến độ phiếu sửa chữa
$trackCode = trim($_GET['track'] ?? '');
$trackingList = [];

if ($trackCode !== '') {
    $trackStmt = $db->prepare("
        SELECT * FROM maintenance_requests 
        WHERE ticket_code = ? OR room_number = ? OR tenant_phone = ? 
        ORDER BY id DESC
    ");
    $trackStmt->execute([$trackCode, $trackCode, $trackCode]);
    $trackingList = $trackStmt->fetchAll();
} else {
    $trackStmt = $db->query("SELECT * FROM maintenance_requests ORDER BY id DESC LIMIT 5");
    $trackingList = $trackStmt->fetchAll();
}

$pageTitle = "Cổng Báo Hỏng & Sửa Chữa Căn Hộ - Dung House";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mb-5">
    <div class="row align-items-center mb-4">
        <div class="col-md-7">
            <h2 class="fw-bold text-dark mb-1">Cổng Tiếp Nhận Báo Hỏng & Sửa Chữa</h2>
            <p class="text-secondary small mb-0">Hỗ trợ kỹ thuật điện nước, điều hòa, khóa cửa thông minh 24/7 cho toàn bộ cư dân Dung House</p>
        </div>
        <div class="col-md-5">
            <form action="<?= BASE_URL ?>/user/maintenance.php" method="GET" class="d-flex gap-2">
                <input type="text" name="track" class="form-control" placeholder="Nhập Mã phiếu (SC-...) hoặc Số phòng..." value="<?= htmlspecialchars($trackCode) ?>" required>
                <button type="submit" class="btn btn-outline-primary px-3 fw-bold">
                    Tra tiến độ
                </button>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <!-- Cột Trái: Form tạo phiếu báo sự cố -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h5 class="fw-bold text-dark mb-3">Tạo phiếu yêu cầu sửa chữa mới</h5>
                
                <form action="<?= BASE_URL ?>/user/maintenance.php" method="POST">
                    <input type="hidden" name="action" value="create_ticket">

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Số phòng: *</label>
                            <input type="text" name="room_number" class="form-control" placeholder="VD: 102" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Họ tên người thuê: *</label>
                            <input type="text" name="tenant_name" class="form-control" placeholder="Nguyễn Văn A" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Số điện thoại liên hệ: *</label>
                            <input type="tel" name="tenant_phone" class="form-control" placeholder="0912 345 678" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Hạng mục sự cố:</label>
                            <select name="category" class="form-select">
                                <option value="dieuhoa">Điều hòa / Máy lạnh</option>
                                <option value="dien">Hệ thống điện / Bóng đèn</option>
                                <option value="nuoc">Hệ thống nước / Vòi sen / Bồn cầu</option>
                                <option value="khoacua">Khóa cửa vân tay / Cửa sổ</option>
                                <option value="thangmay">Thang máy / Cửa chung</option>
                                <option value="khac">Hạng mục khác</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mức độ khẩn cấp:</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="urgency" id="urg1" value="normal" checked>
                                <label class="form-check-label small" for="urg1">Bình thường</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="urgency" id="urg2" value="urgent">
                                <label class="form-check-label small text-warning fw-bold" for="urg2">Gấp</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="urgency" id="urg3" value="emergency">
                                <label class="form-check-label small text-danger fw-bold" for="urg3">Khẩn cấp (Rò rỉ nước, mất điện)</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mô tả chi tiết sự cố: *</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Mô tả hiện tượng sự cố để kỹ thuật viên chuẩn bị dụng cụ phù hợp..." required></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Khung giờ kỹ thuật viên có thể qua sửa:</label>
                        <input type="text" name="preferred_time" class="form-control" placeholder="VD: Sau 17h30 các ngày trong tuần hoặc sáng thứ 7...">
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold rounded-pill shadow-sm">
                        Gửi yêu cầu sửa chữa
                    </button>
                </form>
            </div>
        </div>

        <!-- Cột Phải: Danh sách phiếu tra cứu & tiến độ -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0">Tiến độ phiếu sửa chữa</h5>
                    <span class="badge bg-light text-secondary border"><?= count($trackingList) ?> phiếu</span>
                </div>

                <?php if (!empty($trackingList)): ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($trackingList as $req): ?>
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <span class="font-monospace fw-bold text-primary"><?= htmlspecialchars($req['ticket_code']) ?></span>
                                        <span class="badge bg-dark ms-1">P.<?= htmlspecialchars($req['room_number']) ?></span>
                                        <?= urgency_badge($req['urgency']) ?>
                                    </div>
                                    <div>
                                        <?= status_badge_maintenance($req['status']) ?>
                                    </div>
                                </div>

                                <p class="small text-dark mb-2 fw-medium">
                                    <?= htmlspecialchars($req['description']) ?>
                                </p>

                                <div class="small text-secondary mb-2">
                                    Khung giờ hẹn: <?= htmlspecialchars($req['preferred_time'] ?: 'Bất kỳ lúc nào') ?>
                                </div>

                                <?php if ($req['assigned_technician']): ?>
                                    <div class="small text-primary mb-1">
                                        Thợ xử lý: <strong><?= htmlspecialchars($req['assigned_technician']) ?></strong>
                                    </div>
                                <?php endif; ?>

                                <?php if ($req['admin_notes']): ?>
                                    <div class="p-2 bg-white rounded border small text-success fst-italic">
                                        Ghi chú BQL: <?= htmlspecialchars($req['admin_notes']) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top border-secondary border-opacity-10 small text-secondary">
                                    <span>Người gửi: <?= htmlspecialchars($req['tenant_name']) ?></span>
                                    <span><?= format_datetime($req['created_at']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-secondary">
                        <h6>Không tìm thấy phiếu yêu cầu sửa chữa nào!</h6>
                        <p class="small">Vui lòng kiểm tra lại Mã phiếu hoặc Số phòng.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
