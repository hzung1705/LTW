<?php
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

$admin = current_admin();
$currentAdminPage = basename($_SERVER['PHP_SELF']);
$db = getDB();

// Đếm số lịch hẹn đang chờ duyệt
$pendingBookingsCount = (int)$db->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();

// Đếm số sự cố đang chờ xử lý
$pendingMaintCount = (int)$db->query("SELECT COUNT(*) FROM maintenance_requests WHERE status = 'pending'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : '' ?>Bảng Quản Trị Dung House CCMN</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<div class="d-flex flex-grow-1">
    <!-- SIDEBAR QUẢN TRỊ -->
    <aside class="admin-sidebar d-flex flex-column py-3 shadow">
        <div class="px-4 py-2 mb-3 border-bottom border-secondary border-opacity-25 d-flex align-items-center gap-2">
            <span class="text-white p-2 rounded-3 d-inline-flex align-items-center justify-content-center shadow-sm fw-bold" style="width: 38px; height: 38px; background: linear-gradient(135deg, #2563eb, #06b6d4);">
                DH
            </span>
            <div>
                <strong class="text-white d-block tracking-tight">DUNG HOUSE</strong>
                <small class="text-info" style="font-size: 0.7rem; letter-spacing: 0.5px;">QUẢN LÝ PHÒNG TRỌ</small>
            </div>
        </div>

        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/admin/index.php" class="nav-link <?= in_array($currentAdminPage, ['index.php', '']) ? 'active' : '' ?>">
                    Tổng quan (Dashboard)
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/admin/rooms.php" class="nav-link <?= in_array($currentAdminPage, ['rooms.php', 'room-form.php']) ? 'active' : '' ?>">
                    Quản lý Phòng trọ
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/admin/tenants.php" class="nav-link <?= in_array($currentAdminPage, ['tenants.php', 'tenant-form.php']) ? 'active' : '' ?>">
                    Khách thuê & Hợp đồng
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/admin/invoices.php" class="nav-link <?= in_array($currentAdminPage, ['invoices.php', 'invoice-create.php', 'invoice-detail.php']) ? 'active' : '' ?>">
                    Hóa đơn & Điện nước
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/admin/bookings.php" class="nav-link <?= $currentAdminPage === 'bookings.php' ? 'active' : '' ?>">
                    Lịch hẹn xem phòng
                    <?php if ($pendingBookingsCount > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-auto"><?= $pendingBookingsCount ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/admin/maintenance.php" class="nav-link <?= $currentAdminPage === 'maintenance.php' ? 'active' : '' ?>">
                    Báo hỏng & Sửa chữa
                    <?php if ($pendingMaintCount > 0): ?>
                        <span class="badge bg-warning text-dark rounded-pill ms-auto"><?= $pendingMaintCount ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/admin/contacts.php" class="nav-link <?= $currentAdminPage === 'contacts.php' ? 'active' : '' ?>">
                    Tin nhắn tư vấn
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/admin/categories.php" class="nav-link <?= $currentAdminPage === 'categories.php' ? 'active' : '' ?>">
                    Phân loại phòng
                </a>
            </li>
        </ul>

        <div class="px-3 mt-4 pt-3 border-top border-secondary border-opacity-25">
            <a href="<?= BASE_URL ?>/user/index.php" target="_blank" class="btn btn-outline-secondary btn-sm w-100 rounded-pill mb-2 text-start text-white">
                Xem trang Người Dùng
            </a>
            <a href="<?= BASE_URL ?>/admin/logout.php" class="btn btn-danger btn-sm w-100 rounded-pill text-start">
                Đăng xuất
            </a>
        </div>
    </aside>

    <!-- NỘI DUNG CHÍNH (ADMIN CONTENT) -->
    <div class="admin-content d-flex flex-column">
        <!-- Topbar Admin -->
        <header class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom bg-white p-3 rounded-4 shadow-sm">
            <div>
                <h4 class="fw-bold text-dark mb-0"><?= $pageTitle ?? 'Bảng Điều Khiển Quản Trị' ?></h4>
                <small class="text-secondary">Tòa nhà Dung House • 18 Ngõ 86 Cầu Giấy, Hà Nội</small>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <strong class="d-block text-dark"><?= htmlspecialchars($admin['fullname'] ?? 'Quản Trị Viên') ?></strong>
                    <span class="badge bg-primary text-uppercase"><?= htmlspecialchars($admin['role'] ?? 'admin') ?></span>
                </div>
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 42px; height: 42px;">
                    AD
                </div>
            </div>
        </header>

        <!-- Flash Alert -->
        <?= get_flash() ?>
