<?php
require __DIR__ . '/includes/bootstrap.php';

$user   = require_login();
$tab    = query_str('tab') === 'profile' ? 'profile' : 'bookings';
$errors = [];

if (is_post()) {
    csrf_verify();
    $action = input('action');

    if ($action === 'cancel') {
        $b = fetch_one(
            'SELECT b.id, b.code, b.status, d.depart_date FROM bookings b JOIN departures d ON d.id = b.departure_id WHERE b.code = ? AND b.user_id = ?',
            [input('code'), $user['id']]
        );
        $limit = strtotime('+' . (int) cfg('app.cancel_before_days', 3) . ' days midnight');
        if (!$b || !in_array($b['status'], ['pending', 'confirmed'], true)) {
            flash('error', 'Đơn này không thể hủy.');
        } elseif (strtotime($b['depart_date']) < $limit) {
            flash('error', 'Đơn chỉ tự hủy được khi còn ít nhất ' . (int) cfg('app.cancel_before_days', 3) . ' ngày trước ngày đi. Vui lòng gọi ' . cfg('app.hotline') . '.');
        } else {
            q("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$b['id']]);
            app_log('info', 'Khách hủy đơn', ['code' => $b['code'], 'user' => (int) $user['id']]);
            flash('success', 'Đã hủy đơn ' . $b['code'] . '.');
        }
        redirect('account.php');
    }

    if ($action === 'profile') {
        $tab   = 'profile';
        $name  = input('full_name');
        $phone = input('phone');
        $username = mb_strtolower(input('username'));
        $display  = input('display_name');
        if ($err = username_error($username, (int) $user['id'])) {
            $errors[] = $err;
        }
        if ($display !== '' && (mb_strlen($display) < 2 || mb_strlen($display) > 60)) {
            $errors[] = 'Tên hiển thị cần từ 2 đến 60 ký tự.';
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Họ tên cần từ 2 đến 120 ký tự.';
        }
        if ($phone !== '' && !valid_phone($phone)) {
            $errors[] = 'Số điện thoại chưa đúng định dạng.';
        }
        if (!$errors) {
            q('UPDATE users SET full_name = ?, username = ?, display_name = ?, phone = ? WHERE id = ?',
                [$name, $username !== '' ? $username : null, $display !== '' ? $display : null, $phone !== '' ? $phone : null, $user['id']]);
            flash('success', 'Đã cập nhật thông tin.');
            redirect('account.php?tab=profile');
        }
    }

    if ($action === 'password') {
        $tab = 'profile';
        $row = fetch_one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $row['password_hash'])) {
            $errors[] = 'Mật khẩu hiện tại chưa đúng.';
        } elseif (mb_strlen($new) < 8) {
            $errors[] = 'Mật khẩu mới cần ít nhất 8 ký tự.';
        } elseif ($new !== (string) ($_POST['confirm_password'] ?? '')) {
            $errors[] = 'Mật khẩu nhập lại không khớp.';
        } else {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            app_log('info', 'Đổi mật khẩu', ['user' => (int) $user['id']]);
            flash('success', 'Đã đổi mật khẩu.');
            redirect('account.php?tab=profile');
        }
    }
}

$bookings = fetch_all(
    'SELECT b.*, d.depart_date, t.title, t.slug FROM bookings b
     JOIN departures d ON d.id = b.departure_id JOIN tours t ON t.id = d.tour_id
     WHERE b.user_id = ? ORDER BY b.created_at DESC',
    [$user['id']]
);
$me = fetch_one('SELECT * FROM users WHERE id = ?', [$user['id']]);

site_header('Tài khoản', '');
?>
<main id="main" class="container page">
    <div class="page-head">
        <h1 class="display-title display-title--sm">Xin chào, <?= e(shown_name($user)) ?></h1>
    </div>
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item"><a class="nav-link<?= $tab === 'bookings' ? ' active' : '' ?>" href="<?= e(url('account.php')) ?>">Đơn đặt tour (<?= count($bookings) ?>)</a></li>
        <li class="nav-item"><a class="nav-link<?= $tab === 'profile' ? ' active' : '' ?>" href="<?= e(url('account.php?tab=profile')) ?>">Thông tin tài khoản</a></li>
    </ul>

    <?php if ($tab === 'bookings'): ?>
        <?php if ($bookings): ?>
            <div class="table-responsive">
                <table class="table align-middle table-flat">
                    <thead><tr><th>Mã đơn</th><th>Tour</th><th>Ngày đi</th><th class="text-end">Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($b['code']) ?></td>
                            <td><a href="<?= e(url('tour.php?slug=' . rawurlencode($b['slug']))) ?>"><?= e($b['title']) ?></a></td>
                            <td><?= e(fmt_date($b['depart_date'])) ?></td>
                            <td class="text-end"><?= e(money($b['total_price'])) ?></td>
                            <td><?= badge(BOOKING_STATUS, $b['status']) ?></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-dark" href="<?= e(url('booking.php?code=' . urlencode($b['code']))) ?>">Chi tiết</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <?= empty_state('Bạn chưa đặt tour nào', 'Chọn một tour và ngày đi để bắt đầu.', 'Xem các tour', url('tours.php')) ?>
        <?php endif; ?>
    <?php else: ?>
        <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
        <div class="row g-4 g-lg-5">
            <div class="col-lg-5">
                <h2 class="h5 mb-3">Thông tin cá nhân</h2>
                <form method="post" novalidate>
                    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                    <div class="mb-3">
                        <label class="form-label" for="email">Email đăng nhập</label>
                        <input class="form-control" id="email" value="<?= e($me['email']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control" id="username" name="username" value="<?= e(val('username', $me)) ?>" maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false">
                        <div class="form-text">Dùng để đăng nhập. <?= e(USERNAME_HINT) ?></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="display_name">Tên hiển thị</label>
                        <input class="form-control" id="display_name" name="display_name" value="<?= e(val('display_name', $me)) ?>" maxlength="60">
                        <div class="form-text">Hiện trên web và đánh giá. Để trống thì dùng họ và tên.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="full_name">Họ và tên</label>
                        <input class="form-control" id="full_name" name="full_name" value="<?= e(val('full_name', $me)) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="phone">Số điện thoại</label>
                        <input class="form-control" id="phone" name="phone" type="tel" value="<?= e(val('phone', $me)) ?>">
                    </div>
                    <button class="btn btn-primary" type="submit">Lưu thông tin</button>
                </form>
            </div>
            <div class="col-lg-5 offset-lg-1">
                <h2 class="h5 mb-3">Đổi mật khẩu</h2>
                <form method="post" novalidate>
                    <?= csrf_field() ?><input type="hidden" name="action" value="password">
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Mật khẩu hiện tại</label>
                        <input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="new_password">Mật khẩu mới</label>
                        <input class="form-control" id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password" required>
                        <div class="form-text">Ít nhất 8 ký tự.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="confirm_password">Nhập lại mật khẩu mới</label>
                        <input class="form-control" id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-outline-dark" type="submit">Đổi mật khẩu</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</main>
<?php site_footer(); ?>
