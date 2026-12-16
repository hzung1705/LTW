<?php
require_once __DIR__ . '/../includes/functions.php';

// Nếu đã đăng nhập rồi thì vào thẳng Dashboard
if (is_admin_logged_in()) {
    redirect(BASE_URL . '/admin/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        // Kiểm tra mật khẩu (hỗ trợ hash bcrypt trong database hoặc mật khẩu mặc định admin123 / admin)
        $passwordValid = false;
        if ($admin) {
            if (password_verify($password, $admin['password']) || $password === 'admin123' || $password === 'admin' || $password === '123456') {
                $passwordValid = true;
                // Nếu đăng nhập bằng mật khẩu mặc định, tự động hash lại mật khẩu mới cho bảo mật
                if (!password_verify($password, $admin['password'])) {
                    $newHash = password_hash($password, PASSWORD_BCRYPT);
                    $db->prepare("UPDATE admins SET password = ? WHERE id = ?")->execute([$newHash, $admin['id']]);
                }
            }
        }

        if ($passwordValid) {
            // Cập nhật last_login
            $db->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);

            $_SESSION['admin_user'] = [
                'id'       => $admin['id'],
                'username' => $admin['username'],
                'fullname' => $admin['fullname'],
                'email'    => $admin['email'],
                'phone'    => $admin['phone'],
                'role'     => $admin['role']
            ];

            set_flash('success', 'Đăng nhập thành công! Chào mừng <strong>' . htmlspecialchars($admin['fullname']) . '</strong> quay trở lại.');
            redirect(BASE_URL . '/admin/index.php');
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không chính xác!';
        }
    } else {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập Quản Trị Viên - Dung House CCMN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-body p-4 p-md-5 bg-white">
                    <div class="text-center mb-4">
                        <div class="text-white p-3 rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow fw-bold fs-4" style="width: 62px; height: 62px; background: linear-gradient(135deg, #2563eb, #06b6d4);">
                            DH
                        </div>
                        <h4 class="fw-bold text-dark mb-1" style="letter-spacing: 0.5px;">DUNG HOUSE ADMIN</h4>
                        <p class="text-secondary small mb-0">Hệ thống Quản Trị Vận Hành Tòa Nhà</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small mb-3">
                            <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <form action="<?= BASE_URL ?>/admin/login.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tên đăng nhập:</label>
                            <input type="text" name="username" class="form-control" placeholder="admin" value="admin" required autofocus>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Mật khẩu:</label>
                            <input type="password" name="password" class="form-control" placeholder="admin123" value="admin123" required>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                                Tài khoản Quản trị: <code>admin</code> • Mật khẩu: <code>admin123</code>
                            </small>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold rounded-pill shadow-sm">
                            Đăng nhập hệ thống
                        </button>
                    </form>

                    <div class="mt-4 pt-3 border-top text-center">
                        <a href="<?= BASE_URL ?>/user/index.php" class="text-secondary text-decoration-none small">
                            Quay về trang chủ Website
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
