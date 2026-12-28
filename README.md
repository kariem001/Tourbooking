# Tourbooking: web đặt tour du lịch (PHP + MySQL + Bootstrap 5)

## Cài đặt với XAMPP (cần PHP 8.1 trở lên)
1. Giải nén, chép thư mục `tourbooking` vào `C:\xampp\htdocs\`.
2. Bật Apache và MySQL trong XAMPP Control Panel.
3. Mở http://localhost/phpmyadmin, thẻ Import: nhập `database/schema.sql`, sau đó `database/seed.sql`.
4. Mở http://localhost/tourbooking/
   Nếu MySQL có mật khẩu hoặc cổng khác, sửa `config/config.php`.

Chạy để xem log mili giây ngay trên terminal: `php -S localhost:8000` trong thư mục `tourbooking`.
(Cách này bỏ qua .htaccess, chỉ dùng khi phát triển.) Log cũng ghi vào `storage/app.log`.

Lưu ý: `schema.sql` xoá và tạo lại các bảng. Cần internet để tải Bootstrap và phông chữ từ CDN.

## Tài khoản mẫu (đổi hoặc xoá trước khi đưa lên mạng)
| Email | Mật khẩu | Vai trò |
|---|---|---|
| staff@tourbooking.example | Staff@123 | Nhân viên: không xoá tour/điểm đến/bài/đánh giá, không quản lý người dùng |
| lan@tourbooking.example | Khach@123 | Khách |
| minh@tourbooking.example | Khach@123 | Khách |

### Tài khoản quản trị
Code không chứa tài khoản quản trị. Đăng ký một tài khoản trên web, rồi chạy trong phpMyAdmin:

    UPDATE users SET role = 'admin' WHERE username = 'ten_cua_ban';

Database cũ (chưa có cột `username`): chạy `database/add_username.sql` một lần.

Trước khi nộp: đặt `'debug' => false` và sửa tên, hotline, địa chỉ trong `config/config.php`.

## Cấu trúc
- `includes/`  kết nối DB, đăng nhập và phân quyền, hàm dùng chung, khung giao diện
- `admin/`     trang quản trị
- `*.php`      trang khách
- `database/`  cấu trúc bảng và dữ liệu mẫu
- `uploads/`   ảnh tải lên

## Điểm có thể trình bày khi bảo vệ
- Truy vấn dùng PDO prepared statements; dữ liệu in ra được escape; form có mã CSRF.
- Mật khẩu băm bằng `password_hash`; sai 5 lần thì khoá 10 phút.
- Đặt chỗ dùng transaction và `SELECT ... FOR UPDATE` để không bán quá số chỗ.
- Phân quyền kiểm tra ở máy chủ (`require_can`), không chỉ ẩn nút.

## Chưa có
Thanh toán trực tuyến, gửi email, quên mật khẩu.

## Đưa lên mạng (Oracle Cloud, Ubuntu)
    sudo git clone https://github.com/<tên-bạn>/<tên-repo>.git /var/www/tourbooking
    sudo bash /var/www/tourbooking/deploy/setup.sh
Cập nhật sau này: `cd /var/www/tourbooking && sudo git pull`
