<?php

/*
|--------------------------------------------------------------------------
| Phân quyền theo vai trò (RBAC) - NGUỒN SỰ THẬT DUY NHẤT về "ai được làm gì"
|--------------------------------------------------------------------------
| Mô hình:  User --(cột users.role)--> Role --(file này)--> Permission
|
| - Tên quyền theo quy ước "tài_nguyên.hành_động" (ví dụ tickets.update).
| - Muốn thêm/bớt quyền của một vai trò: chỉ sửa file này, không sửa code.
| - Một quyền chỉ trả lời "vai trò này CÓ THỂ làm hành động này hay không".
|   Các ràng buộc theo từng bản ghi (chủ ticket? ticket đã đóng?) nằm ở
|   App\Policies\TicketPolicy (kiểm soát mức hàng - row-level).
| - Tên vai trò phải khớp với config('helpdesk.roles') (nhãn tiếng Việt).
| - Luôn kiểm tra ở server (route middleware "can:", Policy, FormRequest);
|   @can trong Blade chỉ để ẩn/hiện giao diện.
*/

return [

    // Danh mục quyền: "tên quyền" => mô tả. Quyền chưa khai báo ở đây sẽ không dùng được.
    'permissions' => [
        'tickets.create'         => 'Tạo ticket mới',
        'tickets.view_own'       => 'Xem ticket của chính mình',
        'tickets.view_any'       => 'Xem mọi ticket và vào danh sách xử lý ticket',
        'tickets.reply_own'      => 'Phản hồi ticket của chính mình',
        'tickets.reply_any'      => 'Phản hồi ticket của bất kỳ khách hàng nào',
        'tickets.update'         => 'Đổi trạng thái / mức ưu tiên của ticket',
        'tickets.update_content' => 'Sửa tiêu đề và nội dung ticket',
        'tickets.rate_own'       => 'Đánh giá ticket của chính mình',
        'tickets.delete_own'     => 'Xóa ticket của chính mình',
        'tickets.delete_any'     => 'Xóa ticket của bất kỳ khách hàng nào',
        'stats.view'             => 'Xem thống kê và xuất báo cáo',
        'users.manage'           => 'Quản lý người dùng (sửa, đổi vai trò, chặn, xóa)',
        'activities.manage'      => 'Xem và xóa lịch sử hoạt động',
    ],

    // Vai trò => danh sách quyền. "extends": kế thừa toàn bộ quyền của vai trò khác (phân cấp).
    'roles' => [

        'customer' => [
            'permissions' => [
                'tickets.create',
                'tickets.view_own',
                'tickets.reply_own',
                'tickets.rate_own',
                'tickets.delete_own',
            ],
        ],

        'staff' => [
            'permissions' => [
                'tickets.view_any',
                'tickets.reply_any',
                'tickets.update',
                'tickets.delete_any',
                'stats.view',
            ],
        ],

        // Admin = mọi quyền của staff + các quyền quản trị. (Không có quyền của customer:
        // admin không tạo / đánh giá ticket.)
        'admin' => [
            'extends' => ['staff'],
            'permissions' => [
                'tickets.update_content',
                'users.manage',
                'activities.manage',
            ],
        ],
    ],
];
