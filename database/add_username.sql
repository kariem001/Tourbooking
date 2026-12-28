-- Chạy MỘT lần trên database đang dùng (phpMyAdmin > thẻ SQL). Không xoá dữ liệu.
ALTER TABLE users
    ADD COLUMN username VARCHAR(30) NULL AFTER full_name,
    ADD UNIQUE KEY uq_users_username (username);
