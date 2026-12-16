<?php
/**
 * Các hàm tiện ích hỗ trợ toàn hệ thống (Helper Functions)
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Định dạng tiền tệ VNĐ
 */
function format_money($amount) {
    if ($amount === null || $amount === '') return '0 đ';
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}

/**
 * Định dạng ngày tháng
 */
function format_date($date, $format = 'd/m/Y') {
    if (!$date || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return '---';
    }
    return date($format, strtotime($date));
}

/**
 * Định dạng ngày giờ
 */
function format_datetime($datetime, $format = 'd/m/Y H:i') {
    if (!$datetime) return '---';
    return date($format, strtotime($datetime));
}

/**
 * Làm sạch dữ liệu đầu vào
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Tạo URL thân thiện (Slug)
 */
function slugify($text) {
    // Chuyển ký tự tiếng Việt có dấu sang không dấu
    $vietnamese = [
        'a' => 'á|à|ả|ã|ạ|ă|ắ|ặ|ằ|ẳ|ẵ|â|ấ|ầ|ẩ|ẫ|ậ',
        'd' => 'đ',
        'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
        'i' => 'í|ì|ỉ|ĩ|ị',
        'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
        'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
        'y' => 'ý|ỳ|ỷ|ỹ|ỵ',
        'A' => 'Á|À|Ả|Ã|Ạ|Ă|Ắ|Ặ|Ằ|Ẳ|Ẵ|Â|Ấ|Ầ|Ẩ|Ẫ|Ậ',
        'D' => 'Đ',
        'E' => 'É|È|Ẻ|Ẽ|Ẹ|Ê|Ế|Ề|Ể|Ễ|Ệ',
        'I' => 'Í|Ì|Ỉ|Ĩ|Ị',
        'O' => 'Ó|Ò|Ỏ|Õ|Ọ|Ô|Ố|Ồ|Ổ|Ỗ|Ộ|Ơ|Ớ|Ờ|Ở|Ỡ|Ợ',
        'U' => 'Ú|Ù|Ủ|Ũ|Ụ|Ư|Ứ|Ừ|Ử|Ữ|Ự',
        'Y' => 'Ý|Ỳ|Ỷ|Ỹ|Ỵ'
    ];
    foreach ($vietnamese as $nonAccent => $accentRegex) {
        $text = preg_replace("/($accentRegex)/i", $nonAccent, $text);
    }
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}

/**
 * Lấy URL ảnh phòng, tự động dùng ảnh mẫu chất lượng cao nếu ảnh local chưa có
 */
function get_room_image($image_name = '', $room_id = 1) {
    if (!empty($image_name)) {
        // Kiểm tra xem file có trong uploads/rooms/ hoặc assets/images/
        $uploadPath = dirname(__DIR__) . '/uploads/rooms/' . $image_name;
        $assetsPath = dirname(__DIR__) . '/assets/images/' . $image_name;
        
        if (file_exists($uploadPath) && filesize($uploadPath) > 0) {
            return BASE_URL . '/uploads/rooms/' . $image_name;
        }
        if (file_exists($assetsPath) && filesize($assetsPath) > 0) {
            return BASE_URL . '/assets/images/' . $image_name;
        }
    }

    // Danh sách 12 ảnh căn hộ mini / studio nội thất thực tế từ Unsplash (Đã xác minh 100% hoạt động)
    $stockPhotos = [
        'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1502005229762-cf1b2da7c5d6?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1493809842364-78817add7ffb?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1540518614846-7eded433c457?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1505691938895-1758d7feb511?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1507089947368-19c1da9775ae?auto=format&fit=crop&w=800&q=80',
    ];

    $seed = abs((int)$room_id);
    if (!empty($image_name)) {
        $seed += abs(crc32((string)$image_name));
    }
    $idx = $seed % count($stockPhotos);
    return $stockPhotos[$idx];
}

/**
 * Huy hiệu trạng thái phòng
 */
function status_badge_room($status) {
    switch ($status) {
        case 'available':
            return '<span class="badge bg-success">Còn trống</span>';
        case 'rented':
            return '<span class="badge bg-danger">Đang thuê</span>';
        case 'maintenance':
            return '<span class="badge bg-warning text-dark">Đang sửa chữa</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Huy hiệu trạng thái hóa đơn
 */
function status_badge_invoice($status) {
    switch ($status) {
        case 'paid':
            return '<span class="badge bg-success">Đã thanh toán</span>';
        case 'partially_paid':
            return '<span class="badge bg-warning text-dark">Còn nợ</span>';
        case 'unpaid':
            return '<span class="badge bg-danger">Chưa thanh toán</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Huy hiệu trạng thái lịch hẹn xem phòng
 */
function status_badge_booking($status) {
    switch ($status) {
        case 'pending':
            return '<span class="badge bg-warning text-dark">Chờ xác nhận</span>';
        case 'contacted':
            return '<span class="badge bg-info text-dark">Đã liên hệ</span>';
        case 'approved':
            return '<span class="badge bg-success">Đã duyệt</span>';
        case 'cancelled':
            return '<span class="badge bg-secondary">Đã hủy</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Huy hiệu trạng thái bảo trì / sửa chữa
 */
function status_badge_maintenance($status) {
    switch ($status) {
        case 'pending':
            return '<span class="badge bg-danger">Chờ tiếp nhận</span>';
        case 'processing':
            return '<span class="badge bg-primary">Đang xử lý</span>';
        case 'completed':
            return '<span class="badge bg-success">Đã hoàn thành</span>';
        case 'cancelled':
            return '<span class="badge bg-secondary">Đã hủy</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Mức độ khẩn cấp phiếu sửa chữa
 */
function urgency_badge($urgency) {
    switch ($urgency) {
        case 'emergency':
            return '<span class="badge bg-danger text-uppercase fw-bold">Khẩn cấp</span>';
        case 'urgent':
            return '<span class="badge bg-warning text-dark fw-bold">Gấp</span>';
        default:
            return '<span class="badge bg-secondary">Bình thường</span>';
    }
}

/**
 * Flash message thông báo (Success / Error / Info)
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type, // success, danger, warning, info
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return '<div class="alert alert-' . $flash['type'] . ' alert-dismissible fade show" role="alert">
                    ' . $flash['message'] . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>';
    }
    return '';
}

/**
 * Các hàm xác thực Admin
 */
function is_admin_logged_in() {
    return isset($_SESSION['admin_user']) && !empty($_SESSION['admin_user']['id']);
}

function current_admin() {
    return $_SESSION['admin_user'] ?? null;
}

function require_admin() {
    if (!is_admin_logged_in()) {
        set_flash('danger', 'Vui lòng đăng nhập quyền Quản trị viên để tiếp tục!');
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

/**
 * Các hàm xác thực Khách thuê (User)
 */
function is_user_logged_in() {
    return isset($_SESSION['client_user']) && !empty($_SESSION['client_user']['id']);
}

function current_user() {
    return $_SESSION['client_user'] ?? null;
}

/**
 * Chuyển hướng trang
 */
function redirect($url) {
    if (!headers_sent()) {
        header("Location: " . $url);
        exit;
    }
    echo '<script type="text/javascript">window.location.href=' . json_encode($url) . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></noscript>';
    exit;
}
