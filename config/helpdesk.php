<?php

return [
    'support_email' => env('SUPPORT_EMAIL', '*@gmail.com'),

    'roles' => [
        'customer' => 'Khách hàng',
        'staff' => 'Nhân viên',
        'admin' => 'Quản trị viên',
    ],

    // Giá trị cột tickets.status
    'status' => [
        'new' => 'Chờ giải quyết',
        'in_progress' => 'Đang giải quyết',
        'solved' => 'Đã giải quyết',
        'closed' => 'Đã đóng',
    ],

    // Giá trị cột users.is_blocked
    'user_status' => [
        0 => 'Hoạt động',
        1 => 'Đã chặn',
    ],

    // Giá trị cột tickets.priority
    'priority' => [
        'low' => 'Thấp',
        'medium' => 'Trung bình',
        'high' => 'Cao',
    ],

    // Mục "Gần đây" trên dashboard của customer: ticket đã đóng có đánh giá từ N sao trở lên
    'recent' => [
        'min_stars' => 3,
        'limit' => 5,
    ],

    // Giá trị cột activities.action
    'activities' => [
        'register' => 'Đăng ký',
        'login' => 'Đăng nhập',
        'logout' => 'Đăng xuất',
        'create_ticket' => 'Tạo Ticket',
        'update_ticket' => 'Cập nhật Ticket',
        'delete_ticket' => 'Xóa Ticket',
        'reply_ticket' => 'Phản hồi',
        'rate_ticket' => 'Đánh giá',
        'update_account' => 'Cập nhật tài khoản',
        'change_role' => 'Đổi vai trò',
        'change_password' => 'Đổi mật khẩu',
        'block_user' => 'Ban',
        'unblock_user' => 'Bỏ ban',
        'delete_user' => 'Xóa tài khoản',
    ],
];
