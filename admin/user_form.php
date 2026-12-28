<?php
require __DIR__ . '/_layout.php';
$me = require_can('users');

$id  = query_int('id');
$row = $id ? fetch_one('SELECT * FROM users WHERE id = ?', [$id]) : null;
if ($id && !$row) {
    abort(404, 'Không tìm thấy người dùng.');
}
$isSelf = $row && (int) $row['id'] === (int) $me['id'];
$errors = [];

if (is_post()) {
    csrf_verify();
    $name   = input('full_name');
    $email  = mb_strtolower(input('email'));
    $phone  = input('phone');
    $username = mb_strtolower(input('username'));
    $role   = isset(ROLES[input('role')]) ? input('role') : 'customer';
    $active = input('is_active') === '1' ? 1 : 0;
    $pass   = (string) ($_POST['password'] ?? '');
    if ($isSelf) { // không cho tự hạ quyền hoặc tự khóa
        $role   = $row['role'];
        $active = 1;
    }

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Họ tên cần từ 2 đến 120 ký tự.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 160) {
        $errors[] = 'Email chưa hợp lệ.';
    } elseif ((int) fetch_val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, (int) ($row['id'] ?? 0)]) > 0) {
        $errors[] = 'Email này đã thuộc về tài khoản khác.';
    }
    if ($err = username_error($username, (int) ($row['id'] ?? 0))) $errors[] = $err;
    if ($phone !== '' && !valid_phone($phone)) $errors[] = 'Số điện thoại chưa đúng định dạng.';
    if (!$row && mb_strlen($pass) < 8) {
        $errors[] = 'Mật khẩu cần ít nhất 8 ký tự.';
    } elseif ($row && $pass !== '' && mb_strlen($pass) < 8) {
        $errors[] = 'Mật khẩu mới cần ít nhất 8 ký tự (để trống nếu không đổi).';
    }
    if ($row && $row['role'] === 'admin' && $row['is_active'] && ($role !== 'admin' || !$active)) {
        $others = (int) fetch_val("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id <> ?", [$row['id']]);
        if ($others === 0) $errors[] = 'Phải còn ít nhất một quản trị viên đang hoạt động.';
    }

    if (!$errors) {
        $phoneVal = $phone !== '' ? $phone : null;
        $usernameVal = $username !== '' ? $username : null;
        if ($row) {
            q('UPDATE users SET full_name = ?, username = ?, email = ?, phone = ?, role = ?, is_active = ? WHERE id = ?', [$name, $usernameVal, $email, $phoneVal, $role, $active, $row['id']]);
            if ($pass !== '') {
                q('UPDATE users SET password_hash = ?, failed_logins = 0, locked_until = NULL WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
            }
            app_log('info', 'Sửa người dùng', ['target' => (int) $row['id'], 'role' => $role, 'user' => (int) $me['id']]);
            flash('success', 'Đã lưu người dùng.');
        } else {
            q('INSERT INTO users (full_name, username, email, phone, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$name, $usernameVal, $email, $phoneVal, password_hash($pass, PASSWORD_DEFAULT), $role, $active]);
            app_log('info', 'Thêm người dùng', ['target' => last_id(), 'role' => $role, 'user' => (int) $me['id']]);
            flash('success', 'Đã tạo người dùng.');
        }
        redirect('admin/users.php');
    }
}

$isEdit = (bool) $row;
admin_header($isEdit ? 'Sửa người dùng' : 'Thêm người dùng', 'users');
page_title_bar($isEdit ? 'Sửa người dùng' : 'Thêm người dùng', '<a class="btn btn-outline-dark" href="' . e(url('admin/users.php')) . '"><i class="bi bi-arrow-left me-1"></i>Danh sách</a>');
form_errors($errors);
?>
<div class="row">
    <div class="col-xl-7">
        <form class="panel panel--pad" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="full_name">Họ và tên</label>
                    <input class="form-control" id="full_name" name="full_name" value="<?= e(val('full_name', $row)) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Số điện thoại</label>
                    <input class="form-control" id="phone" name="phone" type="tel" value="<?= e(val('phone', $row)) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="username">Username <span class="text-secondary">(không bắt buộc)</span></label>
                    <input class="form-control" id="username" name="username" value="<?= e(val('username', $row)) ?>" maxlength="30" autocapitalize="none" spellcheck="false">
                    <div class="form-text"><?= e(USERNAME_HINT) ?></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="email">Email đăng nhập</label>
                    <input class="form-control" id="email" name="email" type="email" value="<?= e(val('email', $row)) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="role">Vai trò</label>
                    <select class="form-select" id="role" name="role" <?= $isSelf ? 'disabled' : '' ?>>
                        <?php foreach (ROLES as $k => $label): ?><option value="<?= e($k) ?>" <?= val('role', $row, 'customer') === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                    <div class="form-text">
                        <?= $isSelf ? 'Bạn không thể tự đổi vai trò của mình.' : 'Nhân viên quản lý tour, đơn, bài viết, đánh giá nhưng không xóa dữ liệu và không quản lý người dùng.' ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password"><?= $isEdit ? 'Mật khẩu mới' : 'Mật khẩu' ?></label>
                    <input class="form-control" id="password" name="password" type="password" minlength="8" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>>
                    <div class="form-text"><?= $isEdit ? 'Để trống nếu không đổi.' : 'Ít nhất 8 ký tự.' ?></div>
                </div>
            </div>
            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= (($isSelf || !is_post()) ? (!$isEdit || (int) $row['is_active'] === 1) : input('is_active') === '1') ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
                <label class="form-check-label" for="is_active">Tài khoản đang hoạt động</label>
            </div>
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo người dùng' ?></button>
        </form>
    </div>
</div>
<?php admin_footer(); ?>
