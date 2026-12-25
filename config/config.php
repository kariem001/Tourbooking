<?php
// Cấu hình chung. Sửa thông tin kết nối database cho khớp với máy của bạn.
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'neviet',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'               => 'Nẻo Việt',
        // null = tự nhận đường dẫn thư mục (XAMPP: /neviet). Điền tay nếu bị sai, ví dụ '/neviet'.
        'base_path'          => null,
        'debug'              => true,   // đặt false khi nộp / chạy thật
        'timezone'           => 'Asia/Ho_Chi_Minh',
        'per_page'           => 8,      // số tour mỗi trang ở phía khách
        'admin_per_page'     => 12,     // số dòng mỗi trang ở trang quản trị
        'cancel_before_days' => 3,      // khách chỉ tự hủy được khi còn ít nhất ngần này ngày trước ngày đi
        'max_upload_mb'      => 3,
        'max_per_booking'    => 10,     // tối đa khách người lớn / trẻ em trong một đơn
        'hotline'            => '0900 000 000',
        'email'              => 'hello@neviet.example',
        'address'            => '123 Đường Mẫu, Quận 1, TP. Hồ Chí Minh',
        'office_hours'       => '8:00 – 17:30, thứ Hai đến thứ Bảy',
    ],
];
