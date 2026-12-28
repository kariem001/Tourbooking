<?php
require __DIR__ . '/_layout.php';
$me = require_can('users');

if (is_post()) {
    csrf_verify();
    $id     = (int) input('id');
    $action = input('action');
    $u      = fetch_one('SELECT id, full_name, role, is_active FROM users WHERE id = ?', [$id]);

    if (!$u) {
        flash('error', 'Không tìm thấy người dùng.');
    } elseif ($id === (int) $me['id']) {
        flash('error', 'Bạn không thể tự khóa hoặc xóa tài khoản của chính mình.');
    } elseif ($action === 'toggle_active') {
        $otherAdmins = (int) fetch_val("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id <> ?", [$id]);
        if ($u['role'] === 'admin' && $u['is_active'] && $otherAdmins === 0) {
            flash('error', 'Phải còn ít nhất một quản trị viên đang hoạt động.');
        } else {
            $new = $u['is_active'] ? 0 : 1;
            q('UPDATE users SET is_active = ?, failed_logins = 0, locked_until = NULL WHERE id = ?', [$new, $id]);
            app_log('info', $new ? 'Mở khóa tài khoản' : 'Khóa tài khoản', ['target' => $id, 'user' => (int) $me['id']]);
            flash('success', ($new ? 'Đã mở khóa ' : 'Đã khóa ') . $u['full_name'] . '.');
        }
    } elseif ($action === 'delete') {
        try {
            q('DELETE FROM users WHERE id = ?', [$id]);
            app_log('info', 'Xóa người dùng', ['target' => $id, 'user' => (int) $me['id']]);
            flash('success', 'Đã xóa người dùng ' . $u['full_name'] . '.');
        } catch (PDOException $ex) {
            if (!is_fk_error($ex)) {
                throw $ex;
            }
            flash('error', 'Người dùng này đã có đơn đặt tour hoặc bài viết nên không xóa được. Hãy khóa tài khoản thay vì xóa.');
        }
    }
    redirect('admin/users.php?' . http_build_query(array_filter(['q' => query_str('q'), 'role' => query_str('role'), 'page' => query_int('page') ?: null])));
}

$q      = query_str('q');
$role   = query_str('role');
$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.username LIKE ?)';
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%");
}
if (isset(ROLES[$role])) {
    $where[]  = 'u.role = ?';
    $params[] = $role;
}
$whereSql = ' WHERE ' . implode(' AND ', $where);
$pg   = paginate((int) fetch_val('SELECT COUNT(*) FROM users u' . $whereSql, $params), (int) cfg('app.admin_per_page', 12), query_int('page', 1));
$rows = fetch_all(
    'SELECT u.*, (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS booking_count FROM users u' . $whereSql
    . ' ORDER BY FIELD(u.role, \'admin\', \'staff\', \'customer\'), u.created_at DESC LIMIT ' . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'],
    $params
);

admin_header('Người dùng', 'users');
page_title_bar('Người dùng', '<a class="btn btn-primary" href="' . e(url('admin/user_form.php')) . '"><i class="bi bi-plus-lg me-1"></i>Thêm người dùng</a>');
?>
<form class="filter-bar" method="get">
    <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Tên, email hoặc số điện thoại" aria-label="Tìm kiếm">
    <select class="form-select" name="role" aria-label="Vai trò">
        <option value="">Mọi vai trò</option>
        <?php foreach (ROLES as $k => $label): ?><option value="<?= e($k) ?>" <?= $role === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline-dark" type="submit">Lọc</button>
</form>
<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Họ tên</th><th>Email</th><th>Vai trò</th><th class="text-center">Đơn</th><th>Đăng nhập gần nhất</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $u): $self = (int) $u['id'] === (int) $me['id']; ?>
                <tr>
                    <td class="fw-semibold"><a href="<?= e(url('admin/user_form.php?id=' . (int) $u['id'])) ?>"><?= e($u['full_name']) ?></a><?= $self ? ' <span class="badge text-bg-light border">Bạn</span>' : '' ?></td>
                    <td><?= e($u['email']) ?><?php if ($u['username']): ?><div class="small">@<?= e($u['username']) ?></div><?php endif; ?><?php if ($u['phone']): ?><div class="small text-secondary"><?= e($u['phone']) ?></div><?php endif; ?></td>
                    <td><?= e(ROLES[$u['role']]) ?></td>
                    <td class="text-center"><?= (int) $u['booking_count'] ?></td>
                    <td class="text-secondary"><?= $u['last_login_at'] ? e(fmt_datetime($u['last_login_at'])) : 'Chưa đăng nhập' ?></td>
                    <td><?= $u['is_active'] ? '<span class="badge text-bg-success">Hoạt động</span>' : '<span class="badge text-bg-secondary">Đã khóa</span>' ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-dark" href="<?= e(url('admin/user_form.php?id=' . (int) $u['id'])) ?>" aria-label="Sửa"><i class="bi bi-pencil"></i></a>
                        <?php if (!$self): ?>
                            <form class="d-inline" method="post">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <button class="btn btn-sm btn-outline-secondary" name="action" value="toggle_active" type="submit"><?= $u['is_active'] ? 'Khóa' : 'Mở khóa' ?></button>
                            </form>
                            <?= confirm_button('delete', (int) $u['id'], 'Xóa người dùng "' . $u['full_name'] . '"? Người đã có đơn đặt tour sẽ không xóa được, hãy khóa tài khoản thay vì xóa.') ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-secondary py-5">Không có người dùng nào khớp bộ lọc.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mt-3">
    <span class="small text-secondary"><?= (int) $pg['total'] ?> người dùng</span>
    <?= pagination_html($pg) ?>
</div>
<?php admin_footer(); ?>
