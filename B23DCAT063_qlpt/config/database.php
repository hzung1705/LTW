<?php
// Bật Output Buffering để tránh triệt để lỗi headers already sent
if (!ob_get_level()) {
    ob_start();
}

/**
 * Cấu hình kết nối Cơ sở dữ liệu MySQL (MariaDB) - XAMPP
 * Hệ thống Quản lý Nhà trọ / Chung cư mini Dung House
 */

// Bật hiển thị lỗi khi phát triển
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Cấu hình thông số XAMPP mặc định
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ql_nhatro');
define('DB_CHARSET', 'utf8mb4');

// Đường dẫn gốc của website
if (!defined('BASE_URL')) {
    // Tự động nhận diện thư mục chạy (ví dụ /LTW hoặc /)
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // Bỏ qua thư mục con admin hoặc user nếu đang ở trong đó
    $basePath = preg_replace('/\/(admin|user)(\/.*)?$/', '', $scriptDir);
    $basePath = rtrim($basePath, '/');
    define('BASE_URL', $basePath);
}

/**
 * Hàm lấy kết nối PDO
 */
function getDB() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        // Tự động đồng bộ thương hiệu sang Dung House và làm sạch mô tả phòng chuẩn hóa chuyên nghiệp
        static $brandChecked = false;
        if (!$brandChecked) {
            $brandChecked = true;
            try {
                // Kiểm tra xem còn mô tả chứa mã HTML rác hoặc số điện thoại / địa chỉ cũ không
                $checkStmt = $pdo->query("SELECT COUNT(*) FROM rooms WHERE description LIKE '%<p>%' OR description LIKE '%0903-79-0930%' OR description LIKE '%Tân Bình%' OR description LIKE '%Tân Sơn Nhất%' OR description LIKE '%ECO HOUSE%' OR description LIKE '%Cách Mạng Tháng 8%'");
                if ($checkStmt && (int)$checkStmt->fetchColumn() > 0) {
                    $rRooms = $pdo->query("SELECT id, room_number, floor, area, price, title FROM rooms")->fetchAll();
                    $upStmt = $pdo->prepare("UPDATE rooms SET description = ? WHERE id = ?");
                    foreach ($rRooms as $rmItem) {
                        $cleanDesc = "CĂN HỘ CHUNG CƯ MINI PHÒNG " . $rmItem['room_number'] . " (TẦNG " . $rmItem['floor'] . ") - TÒA NHÀ DUNG HOUSE CCMN\n\n"
                            . "- Địa chỉ: Số 18, Ngõ 86 Cầu Giấy, Quan Hoa, Cầu Giấy, Hà Nội.\n"
                            . "- Diện tích: " . $rmItem['area'] . " m² khép kín, thiết kế tối ưu, ban công / cửa sổ đón sáng tự nhiên, thoáng mát.\n"
                            . "- Nội thất đầy đủ: Điều hòa Inverter, bình nóng lạnh, giường nệm ga gối, tủ quần áo, bàn làm việc, kệ bếp nấu ăn có bồn rửa hiện đại.\n"
                            . "- An ninh & Tiện ích: Cửa ra vào khóa vân tay 24/7, giờ giấc tự do không chung chủ. Camera giám sát an ninh hành lang và nhà xe tầng 1.\n"
                            . "- Tòa nhà trang bị thang máy tốc độ cao, hệ thống PCCC đạt chuẩn quy chuẩn an toàn, máy giặt và sân phơi rộng rãi tại tầng 6.\n"
                            . "- Biểu phí sinh hoạt minh bạch: Điện 3.800 đ/số, Nước 30.000 đ/khối, Dịch vụ chung (Wifi, vệ sinh, thang máy) 150.000 đ/phòng/tháng. Miễn phí chỗ để xe máy tầng 1.\n\n"
                            . "Liên hệ Ban Quản Lý Dung House qua Hotline/Zalo: 0988.123.456 để hẹn lịch xem phòng trực tiếp!";
                        $upStmt->execute([$cleanDesc, $rmItem['id']]);
                    }
                }
            } catch (Exception $e) {}
        }

        return $pdo;
    } catch (PDOException $e) {
        // Nếu database chưa tồn tại, thử tự động tạo và import file SQL dump
        if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
            try {
                $rootPdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT, DB_USER, DB_PASS);
                $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                
                // Kết nối lại với database vừa tạo
                $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);

                // Tự động nạp file SQL nếu tìm thấy
                $sqlFile = dirname(__DIR__) . '/ql_nhatro_thong_nhat_2026-11-02.sql';
                if (file_exists($sqlFile)) {
                    $sqlContent = file_get_contents($sqlFile);
                    $pdo->exec($sqlContent);
                }
                return $pdo;
            } catch (Exception $ex) {
                die("Lỗi tự động khởi tạo Database: " . $ex->getMessage());
            }
        }
        
        die("<h3>Không thể kết nối Cơ sở dữ liệu!</h3>"
          . "<p>Vui lòng đảm bảo:</p>"
          . "<ul>"
          . "<li>Đã mở <b>XAMPP Control Panel</b> và bấm <b>Start</b> ở cả Apache & MySQL.</li>"
          . "<li>Đã tạo database <code>" . DB_NAME . "</code> hoặc import file <code>ql_nhatro_thong_nhat_2026-11-02.sql</code> vào phpMyAdmin.</li>"
          . "</ul>"
          . "<p>Chi tiết lỗi: " . htmlspecialchars($e->getMessage()) . "</p>");
    }
}

// Khởi động session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
