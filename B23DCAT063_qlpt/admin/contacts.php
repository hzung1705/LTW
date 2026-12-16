<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();

// Xử lý Cập nhật trạng thái tin nhắn TRƯỚC KHI GỬI HTML
if (isset($_GET['status_change']) && isset($_GET['id'])) {
    $cId = (int)$_GET['id'];
    $newStatus = sanitize($_GET['status_change']);
    if ($cId > 0 && in_array($newStatus, ['new', 'read', 'contacted'])) {
        $db->prepare("UPDATE contact_messages SET status = ? WHERE id = ?")->execute([$newStatus, $cId]);
        set_flash('success', 'Đã cập nhật trạng thái tin nhắn!');
        redirect(BASE_URL . '/admin/contacts.php');
    }
}

// Xử lý Xóa
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        $db->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$delId]);
        set_flash('success', 'Đã xóa tin nhắn liên hệ!');
        redirect(BASE_URL . '/admin/contacts.php');
    }
}

$messages = $db->query("SELECT * FROM contact_messages ORDER BY id DESC")->fetchAll();

$pageTitle = "Hộp Thư Tin Nhắn Tư Vấn";
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h5 class="fw-bold text-dark mb-0">Tin Nhắn Liên Hệ & Tư Vấn (<?= count($messages) ?> tin nhắn)</h5>
            <small class="text-secondary">Khách hàng gửi yêu cầu tư vấn thuê phòng từ trang chủ và trang liên hệ</small>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Khách gửi</th>
                    <th>Số điện thoại / Email</th>
                    <th>Chủ đề</th>
                    <th>Nội dung tin nhắn</th>
                    <th>Trạng thái</th>
                    <th>Ngày gửi</th>
                    <th class="text-end" style="width: 140px;">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($messages)): ?>
                    <?php foreach ($messages as $m): ?>
                        <tr class="<?= $m['status'] === 'new' ? 'table-warning' : '' ?>">
                            <td>
                                <strong class="text-dark d-block"><?= htmlspecialchars($m['fullname']) ?></strong>
                            </td>
                            <td>
                                <a href="tel:<?= $m['phone'] ?>" class="text-decoration-none text-success fw-bold d-block">
                                    <?= htmlspecialchars($m['phone']) ?>
                                </a>
                                <?php if ($m['email']): ?>
                                    <small class="text-muted"><?= htmlspecialchars($m['email']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($m['subject'] ?: 'Tư vấn thuê phòng') ?></span></td>
                            <td>
                                <p class="mb-0 text-dark" style="max-width: 300px;"><?= htmlspecialchars($m['message']) ?></p>
                            </td>
                            <td>
                                <?php if ($m['status'] === 'new'): ?>
                                    <span class="badge bg-danger">Mới</span>
                                <?php elseif ($m['status'] === 'contacted'): ?>
                                    <span class="badge bg-success">Đã gọi điện</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Đã xem</span>
                                <?php endif; ?>
                            </td>
                            <td><?= format_datetime($m['created_at']) ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <?php if ($m['status'] !== 'contacted'): ?>
                                        <a href="<?= BASE_URL ?>/admin/contacts.php?status_change=contacted&id=<?= $m['id'] ?>" class="btn btn-outline-success" title="Đã gọi điện tư vấn">
                                            Đã gọi
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= BASE_URL ?>/admin/contacts.php?delete=<?= $m['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Bạn có chắc muốn xóa tin nhắn này?');" title="Xóa">
                                        Xóa
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">Chưa có tin nhắn liên hệ nào</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
