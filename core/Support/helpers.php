<?php
// Hàm tiện ích bảo mật dùng chung

// Thoát HTML để chống XSS: luôn dùng khi in dữ liệu ra trang. Ví dụ: echo e($ten);
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Đặt trong mọi form method="post" bằng: echo csrf_field();
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Gọi đầu mọi xử lý POST; sai token thì dừng
function csrf_check(): void
{
    $gui = $_POST['csrf'] ?? '';
    $luu = $_SESSION['csrf'] ?? '';
    if (!is_string($gui) || $gui === '' || !is_string($luu) || $luu === '' || !hash_equals($luu, $gui)) {
        http_response_code(403);
        exit('Phiên làm việc không hợp lệ hoặc đã hết hạn. Hãy tải lại trang.');
    }
}