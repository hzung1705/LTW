<?php
// Tự động chuyển hướng vào giao diện người dùng
require_once __DIR__ . '/config/database.php';
header('Location: ' . BASE_URL . '/user/index.php');
exit;
