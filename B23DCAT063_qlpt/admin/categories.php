<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$db = getDB();

// Xử lý Thêm mới hoặc Cập nhật loại phòng TRƯỚC KHI GỬI HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catId = (int)($_POST['id'] ?? 0);
    $name  = sanitize($_POST['name'] ?? '');
    $desc  = sanitize($_POST['description'] ?? '');
    $slug  = slugify($name);

    if ($name) {
        if ($catId > 0) {
            $db->prepare("UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?")
               ->execute([$name, $slug, $desc, $catId]);
            set_flash('success', 'Đã cập nhật phân loại phòng!');
        } else {
            $db->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)")
               ->execute([$name, $slug, $desc]);
            set_flash('success', 'Đã thêm mới phân loại phòng!');
        }
        redirect(BASE_URL . '/admin/categories.php');
    }
}

// Xử lý Xóa
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        // Kiểm tra xem có phòng nào đang thuộc loại này không
        $count = (int)$db->prepare("SELECT COUNT(*) FROM rooms WHERE category_id = ?")->execute([$delId]);
        $db->prepare("DELETE FROM categories WHERE id = ?")->execute([$delId]);
        set_flash('success', 'Đã xóa phân loại phòng!');
        redirect(BASE_URL . '/admin/categories.php');
    }
}

$categories = $db->query("
    SELECT c.*, COUNT(r.id) as room_count 
    FROM categories c 
    LEFT JOIN rooms r ON c.id = r.category_id 
    GROUP BY c.id 
    ORDER BY c.id ASC
")->fetchAll();

$pageTitle = "Quản Lý Phân Loại Phòng";
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-4">
    <!-- Cột Trái: Danh sách phân loại -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h5 class="fw-bold text-dark mb-3">Danh Sách Loại Phòng Trọ</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tên loại phòng</th>
                            <th>Mô tả</th>
                            <th class="text-center">Số phòng</th>
                            <th class="text-end">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <strong class="text-dark d-block"><?= htmlspecialchars($cat['name']) ?></strong>
                                    <small class="text-muted font-monospace"><?= htmlspecialchars($cat['slug']) ?></small>
                                </td>
                                <td>
                                    <span class="d-inline-block text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($cat['description'] ?? '') ?>">
                                        <?= htmlspecialchars($cat['description'] ?: '---') ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary rounded-pill"><?= $cat['room_count'] ?> phòng</span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="editCategory(<?= htmlspecialchars(json_encode($cat)) ?>)">
                                        Sửa
                                    </button>
                                    <a href="<?= BASE_URL ?>/admin/categories.php?delete=<?= $cat['id'] ?>" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="return confirm('Bạn có chắc muốn xóa loại phòng này?');">
                                        Xóa
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Cột Phải: Form Thêm / Sửa -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h5 class="fw-bold text-dark mb-3" id="formTitle">Thêm Loại Phòng Mới</h5>
            
            <form action="<?= BASE_URL ?>/admin/categories.php" method="POST">
                <input type="hidden" name="id" id="catIdInput" value="0">

                <div class="mb-3">
                    <label class="form-label small fw-bold">Tên loại phòng: *</label>
                    <input type="text" name="name" id="catNameInput" class="form-control" placeholder="Ví dụ: Căn hộ Duplex gác lửng..." required>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold">Mô tả đặc điểm loại phòng:</label>
                    <textarea name="description" id="catDescInput" class="form-control" rows="4" placeholder="Đặc điểm thiết kế, ban công, diện tích phù hợp ai..."></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold rounded-pill px-4" id="submitBtn">
                        Lưu loại phòng
                    </button>
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" onclick="resetCatForm()">Làm mới</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCategory(cat) {
    document.getElementById('formTitle').innerText = 'Chỉnh Sửa: ' + cat.name;
    document.getElementById('catIdInput').value = cat.id;
    document.getElementById('catNameInput').value = cat.name;
    document.getElementById('catDescInput').value = cat.description || '';
    document.getElementById('submitBtn').innerText = 'Cập nhật thay đổi';
}

function resetCatForm() {
    document.getElementById('formTitle').innerText = 'Thêm Loại Phòng Mới';
    document.getElementById('catIdInput').value = 0;
    document.getElementById('catNameInput').value = '';
    document.getElementById('catDescInput').value = '';
    document.getElementById('submitBtn').innerText = 'Lưu loại phòng';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
