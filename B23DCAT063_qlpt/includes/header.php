<?php
require_once __DIR__ . '/functions.php';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : '' ?>Dung House | Hệ Thống Căn Hộ Mini & Phòng Trọ Cao Cấp Cầu Giấy</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body>

<!-- Topbar thông tin nhanh -->
<div class="bg-dark text-light py-1 border-bottom border-secondary small d-none d-md-block">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <span class="me-3">Địa chỉ: Số 18, Ngõ 86 Cầu Giấy, Hà Nội</span>
            <span>Giờ mở cửa: 24/7 (Khóa vân tay)</span>
        </div>
        <div>
            <a href="tel:0988123456" class="text-light text-decoration-none me-3">
                Hotline BQL: <strong>0988.123.456</strong>
            </a>
            <?php if (is_admin_logged_in()): ?>
                <a href="<?= BASE_URL ?>/admin/index.php" class="badge bg-primary text-decoration-none py-1 px-2">
                    Trang Quản Trị
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/admin/login.php" class="text-light text-decoration-none">
                    Đăng nhập Quản trị
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Header Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top shadow-sm" style="background-color: #0f172a;">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center text-white" href="<?= BASE_URL ?>/user/index.php">
            <span class="text-white p-2 rounded-3 me-2 d-inline-flex align-items-center justify-content-center shadow-sm fw-bold" style="width: 40px; height: 40px; background: linear-gradient(135deg, #2563eb, #06b6d4);">
                DH
            </span>
            <div>
                <span class="fw-bold tracking-tight d-block text-white" style="letter-spacing: 0.5px;">DUNG HOUSE</span>
                <small class="text-info d-block fw-semibold" style="font-size: 0.65rem; margin-top: -3px; letter-spacing: 0.8px;">CHUNG CƯ MINI CAO CẤP</small>
            </div>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-dismiss="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['index.php', '']) ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/index.php">
                        Trang chủ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage === 'rooms.php' || $currentPage === 'room-detail.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/rooms.php">
                        Danh sách phòng
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage === 'invoices.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/invoices.php">
                        Tra cứu hóa đơn
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage === 'maintenance.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/maintenance.php">
                        Báo sửa chữa
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($currentPage === 'contact.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/contact.php">
                        Liên hệ
                    </a>
                </li>
            </ul>

            <div class="ms-lg-3 d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/user/rooms.php?status=available" class="btn btn-primary btn-sm px-3 py-2 rounded-pill fw-semibold shadow-sm">
                    Tìm phòng trống
                </a>
            </div>
        </div>
    </div>
</nav>

<main class="py-4">
    <div class="container">
        <?= get_flash() ?>
    </div>
