<?php
require_once __DIR__ . '/../includes/functions.php';

unset($_SESSION['admin_user']);
set_flash('info', 'Bạn đã đăng xuất khỏi hệ thống quản trị an toàn.');
redirect(BASE_URL . '/admin/login.php');
