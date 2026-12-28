<?php
require __DIR__ . '/_layout.php';
$me = require_can('posts');

if (is_post()) {
    csrf_verify();
    $action = input('action');
    $id     = (int) input('id');
    $post   = fetch_one('SELECT id, title, image, status FROM posts WHERE id = ?', [$id]);
    if ($post && $action === 'toggle_status') {
        if ($post['status'] === 'published') {
            q("UPDATE posts SET status = 'draft' WHERE id = ?", [$id]);
            flash('success', 'Đã chuyển bài về bản nháp.');
        } else {
            q("UPDATE posts SET status = 'published', published_at = COALESCE(published_at, NOW()) WHERE id = ?", [$id]);
            flash('success', 'Đã đăng bài "' . $post['title'] . '".');
        }
        app_log('info', 'Đổi trạng thái bài viết', ['post' => $id, 'user' => (int) $me['id']]);
    } elseif ($post && $action === 'delete') {
        require_can('delete');
        q('DELETE FROM posts WHERE id = ?', [$id]);
        delete_upload($post['image']);
        app_log('info', 'Xóa bài viết', ['post' => $id, 'user' => (int) $me['id']]);
        flash('success', 'Đã xóa bài "' . $post['title'] . '".');
    }
    redirect('admin/posts.php?' . http_build_query(array_filter(['q' => query_str('q'), 'status' => query_str('status'), 'page' => query_int('page') ?: null])));
}

$q      = query_str('q');
$status = query_str('status');
$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[]  = 'p.title LIKE ?';
    $params[] = "%{$q}%";
}
if (isset(PUBLISH_STATUS[$status])) {
    $where[]  = 'p.status = ?';
    $params[] = $status;
}
$whereSql = ' WHERE ' . implode(' AND ', $where);
$pg   = paginate((int) fetch_val('SELECT COUNT(*) FROM posts p' . $whereSql, $params), (int) cfg('app.admin_per_page', 12), query_int('page', 1));
$rows = fetch_all(
    'SELECT p.*, u.full_name FROM posts p JOIN users u ON u.id = p.author_id' . $whereSql
    . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ' . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'],
    $params
);

admin_header('Bài viết', 'posts');
page_title_bar('Bài viết', '<a class="btn btn-primary" href="' . e(url('admin/post_form.php')) . '"><i class="bi bi-plus-lg me-1"></i>Viết bài mới</a>');
?>
<form class="filter-bar" method="get">
    <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tiêu đề" aria-label="Tìm kiếm">
    <select class="form-select" name="status" aria-label="Trạng thái">
        <option value="">Mọi trạng thái</option>
        <?php foreach (PUBLISH_STATUS as $k => [$label]): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline-dark" type="submit">Lọc</button>
</form>
<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Tiêu đề</th><th>Tác giả</th><th>Ngày đăng</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $p): ?>
                <tr>
                    <td class="fw-semibold"><a href="<?= e(url('admin/post_form.php?id=' . (int) $p['id'])) ?>"><?= e($p['title']) ?></a></td>
                    <td><?= e($p['full_name']) ?></td>
                    <td><?= $p['published_at'] ? e(fmt_date($p['published_at'])) : '<span class="text-secondary">Chưa đăng</span>' ?></td>
                    <td><?= badge(PUBLISH_STATUS, $p['status']) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-dark" href="<?= e(url('admin/post_form.php?id=' . (int) $p['id'])) ?>" aria-label="Sửa"><i class="bi bi-pencil"></i></a>
                        <form class="d-inline" method="post">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button class="btn btn-sm btn-outline-secondary" name="action" value="toggle_status" type="submit"><?= $p['status'] === 'published' ? 'Gỡ bài' : 'Đăng' ?></button>
                        </form>
                        <?php if (can('delete')) echo confirm_button('delete', (int) $p['id'], 'Xóa vĩnh viễn bài "' . $p['title'] . '"?'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-secondary py-5">Chưa có bài viết nào.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mt-3">
    <span class="small text-secondary"><?= (int) $pg['total'] ?> bài viết</span>
    <?= pagination_html($pg) ?>
</div>
<?php admin_footer(); ?>
