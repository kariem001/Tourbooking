<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('account.php');
}

$errors = [];
if (is_post()) {
    csrf_verify();
    $name  = input('full_name');
    $email = mb_strtolower(input('email'));
    $phone = input('phone');
    $username = mb_strtolower(input('username'));
    $pass  = (string) ($_POST['password'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Họ tên cần từ 2 đến 120 ký tự.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 160) {
        $errors[] = 'Email chưa hợp lệ.';
    } elseif ((int) fetch_val('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0) {
        $errors[] = 'Email này đã được đăng ký. Hãy đăng nhập hoặc dùng email khác.';
    }
    if ($err = username_error($username)) {
        $errors[] = $err;
    }
    if ($phone !== '' && !valid_phone($phone)) {
        $errors[] = 'Số điện thoại chưa đúng định dạng.';
    }
    if (mb_strlen($pass) < 8) {
        $errors[] = 'Mật khẩu cần ít nhất 8 ký tự.';
    } elseif ($pass !== (string) ($_POST['confirm_password'] ?? '')) {
        $errors[] = 'Mật khẩu nhập lại không khớp.';
    }

    if (!$errors) {
        q("INSERT INTO users (full_name, username, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?, 'customer')",
            [$name, $username !== '' ? $username : null, $email, $phone !== '' ? $phone : null, password_hash($pass, PASSWORD_DEFAULT)]);
        $u = fetch_one('SELECT * FROM users WHERE id = ?', [last_id()]);
        app_log('info', 'Đăng ký tài khoản', ['user' => (int) $u['id']]);
        login_user($u);
        flash('success', 'Tạo tài khoản thành công.');
        redirect('account.php');
    }
}

site_header('Tạo tài khoản', '');
?>
<main id="main" class="container page">
    <div class="row">
        <div class="col-md-8 col-lg-5">
            <h1 class="display-title display-title--sm mb-4">Tạo tài khoản</h1>
            <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="full_name">Họ và tên</label>
                    <input class="form-control" id="full_name" name="full_name" value="<?= e(val('full_name')) ?>" autocomplete="name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="username">Username <span class="text-secondary">(không bắt buộc)</span></label>
                    <input class="form-control" id="username" name="username" value="<?= e(val('username')) ?>" maxlength="30" autocapitalize="none" spellcheck="false">
                    <div class="form-text"><?= e(USERNAME_HINT) ?></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" value="<?= e(val('email')) ?>" autocomplete="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Số điện thoại <span class="text-secondary">(không bắt buộc)</span></label>
                    <input class="form-control" id="phone" name="phone" type="tel" value="<?= e(val('phone')) ?>" autocomplete="tel">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Mật khẩu</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                    <div class="form-text">Ít nhất 8 ký tự.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="confirm_password">Nhập lại mật khẩu</label>
                    <input class="form-control" id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Tạo tài khoản</button>
            </form>
            <p class="mt-4 mb-0 text-secondary">Đã có tài khoản? <a href="<?= e(url('login.php')) ?>">Đăng nhập</a></p>
        </div>
    </div>
</main>
<?php site_footer(); ?>
