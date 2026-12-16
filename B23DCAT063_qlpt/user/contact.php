<?php
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = sanitize($_POST['fullname'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $subject  = sanitize($_POST['subject'] ?? 'Tư vấn thuê phòng');
    $message  = sanitize($_POST['message'] ?? '');

    if ($fullname && $phone && $message) {
        $ins = $db->prepare("INSERT INTO contact_messages (fullname, phone, email, subject, message) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$fullname, $phone, $email, $subject, $message]);
        set_flash('success', '<strong>Đã gửi tin nhắn liên hệ thành công!</strong> Ban Quản Lý Dung House sẽ phản hồi lại cho bạn sớm nhất.');
        redirect(BASE_URL . '/user/contact.php');
    } else {
        set_flash('danger', 'Vui lòng điền Họ tên, Số điện thoại và Nội dung tin nhắn!');
    }
}

$pageTitle = "Liên Hệ Ban Quản Lý Tòa Nhà - Dung House";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mb-5">
    <div class="text-center mb-5">
        <h6 class="text-primary text-uppercase fw-bold small">Kết nối với chúng tôi</h6>
        <h2 class="fw-bold text-dark">Liên Hệ Ban Quản Lý Dung House</h2>
        <p class="text-secondary small">Chúng tôi luôn sẵn sàng hỗ trợ quý khách xem phòng và cư dân giải quyết mọi thắc mắc 24/7</p>
    </div>

    <div class="row g-4">
        <!-- Thông tin liên hệ -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <h5 class="fw-bold text-dark mb-4">Chung Cư Mini Dung House</h5>
                
                <div class="mb-3">
                    <strong class="d-block text-dark">Địa chỉ tòa nhà:</strong>
                    <span class="text-secondary small">Số 18, Ngõ 86 Cầu Giấy, Phường Quan Hoa, Quận Cầu Giấy, Hà Nội</span>
                </div>

                <div class="mb-3">
                    <strong class="d-block text-dark">Hotline / Zalo tiếp đón:</strong>
                    <a href="tel:0988123456" class="text-decoration-none fw-bold text-success fs-5">0988.123.456</a>
                    <span class="d-block text-secondary small">(Hỗ trợ xem phòng trực tiếp 24/7)</span>
                </div>

                <div class="mb-3">
                    <strong class="d-block text-dark">Email liên hệ:</strong>
                    <span class="text-secondary small">admin@ccmn.vn</span>
                </div>

                <div class="mb-3">
                    <strong class="d-block text-dark">Thời gian làm việc:</strong>
                    <span class="text-secondary small">Ban Quản lý thường trực tại tầng 1 từ 07:30 - 21:30 hàng ngày. Cổng khóa vân tay ra vào 24/24.</span>
                </div>

                <div class="mt-auto p-3 bg-light rounded-3 border">
                    <strong class="text-dark d-block small mb-1">Chính sách thuê phòng:</strong>
                    <p class="text-secondary small mb-0">Hợp đồng linh hoạt từ 6 tháng đến 1 năm. Đặt cọc 1 tháng tiền phòng. Hoàn cọc 100% khi thanh lý hợp đồng đúng hạn.</p>
                </div>
            </div>
        </div>

        <!-- Form gửi tin nhắn liên hệ -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <h5 class="fw-bold text-dark mb-3">Gửi tin nhắn cho Ban Quản Lý</h5>
                <form action="<?= BASE_URL ?>/user/contact.php" method="POST">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Họ và tên của bạn: *</label>
                            <input type="text" name="fullname" class="form-control" placeholder="Nguyễn Văn A" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Số điện thoại liên hệ: *</label>
                            <input type="tel" name="phone" class="form-control" placeholder="0912 345 678" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Địa chỉ Email:</label>
                            <input type="email" name="email" class="form-control" placeholder="email@gmail.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tiêu đề liên hệ:</label>
                            <select name="subject" class="form-select">
                                <option value="Tư vấn thuê phòng">Tư vấn thuê phòng</option>
                                <option value="Hỏi về hợp đồng">Hỏi về hợp đồng & Cọc</option>
                                <option value="Góp ý dịch vụ">Góp ý dịch vụ tòa nhà</option>
                                <option value="Khác">Nội dung khác</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Nội dung tin nhắn: *</label>
                        <textarea name="message" class="form-control" rows="5" placeholder="Nhập nội dung cần hỗ trợ hoặc câu hỏi của bạn..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary px-4 py-2 fw-bold rounded-pill shadow-sm">
                        Gửi tin nhắn ngay
                    </button>
                </form>

                <!-- Bản đồ vị trí -->
                <div class="mt-4 pt-3 border-top">
                    <h6 class="fw-bold text-dark mb-2">Vị trí bản đồ</h6>
                    <div class="rounded-3 overflow-hidden border" style="height: 220px;">
                        <iframe src="https://maps.google.com/maps?q=18+Ngo+86+Cau+Giay,+Quan+Hoa,+Cau+Giay,+Ha+Noi&t=m&z=16&hl=vi&output=embed" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
