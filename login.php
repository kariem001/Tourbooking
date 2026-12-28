<?php
require __DIR__ . '/includes/bootstrap.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if (current_user()) {
    redirect($next);
}

$error = null;
$login = '';
if (is_post()) {
    csrf_verify();
    $login = mb_strtolower(input('login'));
    [$u, $error] = attempt_login($login, (string) ($_POST['password'] ?? ''));
    if ($u) {
        login_user($u);
        redirect($next);
    }
}

site_header('Đăng nhập', '');
?>
<main id="main" class="container page">
    <div class="row">
        <div class="col-md-8 col-lg-5">
            <h1 class="display-title display-title--sm mb-4">Đăng nhập</h1>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="mb-3">
                    <label class="form-label" for="login">Email hoặc username</label>
                    <input class="form-control" id="login" name="login" type="text" value="<?= e($login) ?>" autocapitalize="none" spellcheck="false" autocomplete="username" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Mật khẩu</label>
                    <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Đăng nhập</button>
            </form>
            <p class="mt-4 mb-0 text-secondary">Chưa có tài khoản? <a href="<?= e(url('register.php')) ?>">Tạo tài khoản</a></p>
        </div>
    </div>
</main>
<?php site_footer(); ?>
