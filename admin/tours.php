<?php
require __DIR__ . '/_layout.php';
$me = require_can('tours');

if (is_post()) {
    csrf_verify();
    $action = input('action');
    $id     = (int) input('id');
    $tour   = fetch_one('SELECT id, title, image, status, is_featured FROM tours WHERE id = ?', [$id]);

    if (!$tour) {
        flash('error', 'Không tìm thấy tour.');
    } elseif ($action === 'toggle_status') {
        $new = $tour['status'] === 'published' ? 'draft' : 'published';
        q('UPDATE tours SET status = ? WHERE id = ?', [$new, $id]);
        app_log('info', 'Đổi trạng thái tour', ['tour' => $id, 'status' => $new, 'user' => (int) $me['id']]);
        flash('success', $new === 'published' ? 'Đã đăng tour "' . $tour['title'] . '".' : 'Đã chuyển tour "' . $tour['title'] . '" về bản nháp.');
    } elseif ($action === 'toggle_featured') {
        q('UPDATE tours SET is_featured = ? WHERE id = ?', [$tour['is_featured'] ? 0 : 1, $id]);
        flash('success', 'Đã cập nhật mục nổi bật.');
    } elseif ($action === 'delete') {
        require_can('delete');
        try {
            q('DELETE FROM tours WHERE id = ?', [$id]);
            delete_upload($tour['image']);
            app_log('info', 'Xóa tour', ['tour' => $id, 'user' => (int) $me['id']]);
            flash('success', 'Đã xóa tour "' . $tour['title'] . '".');
        } catch (PDOException $ex) {
            if (!is_fk_error($ex)) {
                throw $ex;
            }
            flash('error', 'Tour này đã có đơn đặt chỗ nên không xóa được. Hãy chuyển sang bản nháp để ẩn khỏi trang khách.');
        }
    }
    redirect('admin/tours.php?' . http_build_query(array_filter(['q' => query_str('q'), 'status' => query_str('status'), 'dest' => query_int('dest') ?: null, 'page' => query_int('page') ?: null])));
}

$q      = query_str('q');
$status = query_str('status');
$dest   = query_int('dest');
$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(t.title LIKE ? OR dst.name LIKE ?)';
    array_push($params, "%{$q}%", "%{$q}%");
}
if (isset(PUBLISH_STATUS[$status])) {
    $where[]  = 't.status = ?';
    $params[] = $status;
}
if ($dest > 0) {
    $where[]  = 't.destination_id = ?';
    $params[] = $dest;
}
$whereSql = ' WHERE ' . implode(' AND ', $where);
$from     = ' FROM tours t JOIN destinations dst ON dst.id = t.destination_id';

$pg   = paginate((int) fetch_val('SELECT COUNT(*)' . $from . $whereSql, $params), (int) cfg('app.admin_per_page', 12), query_int('page', 1));
$rows = fetch_all(
    'SELECT t.*, dst.name AS dest_name,
        (SELECT COUNT(*) FROM departures d WHERE d.tour_id = t.id AND d.depart_date > CURDATE()) AS dep_count,
        (SELECT COUNT(*) FROM bookings b JOIN departures d ON d.id = b.departure_id WHERE d.tour_id = t.id AND b.status <> \'cancelled\') AS booking_count'
    . $from . $whereSql . ' ORDER BY t.created_at DESC, t.id DESC LIMIT ' . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'],
    $params
);
$dests = fetch_all('SELECT id, name FROM destinations ORDER BY name');

admin_header('Tour', 'tours');
page_title_bar('Tour', '<a class="btn btn-primary" href="' . e(url('admin/tour_form.php')) . '"><i class="bi bi-plus-lg me-1"></i>Thêm tour</a>');
?>
<form class="filter-bar" method="get">
    <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên tour hoặc điểm đến" aria-label="Tìm kiếm">
    <select class="form-select" name="dest" aria-label="Điểm đến">
        <option value="">Mọi điểm đến</option>
        <?php foreach ($dests as $d): ?><option value="<?= (int) $d['id'] ?>" <?= $dest === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
    </select>
    <select class="form-select" name="status" aria-label="Trạng thái">
        <option value="">Mọi trạng thái</option>
        <?php foreach (PUBLISH_STATUS as $k => [$label]): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline-dark" type="submit">Lọc</button>
</form>

<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Tour</th><th>Điểm đến</th><th class="text-end">Giá người lớn</th><th class="text-center">Lịch sắp tới</th><th class="text-center">Đơn</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $t): ?>
                <tr>
                    <td>
                        <a class="fw-semibold" href="<?= e(url('admin/tour_form.php?id=' . (int) $t['id'])) ?>"><?= e($t['title']) ?></a>
                        <?php if ($t['is_featured']): ?><span class="badge text-bg-light border ms-1">Nổi bật</span><?php endif; ?>
                        <div class="small text-secondary"><?= e(duration_label($t)) ?></div>
                    </td>
                    <td><?= e($t['dest_name']) ?></td>
                    <td class="text-end"><?= e(money($t['price_adult'])) ?></td>
                    <td class="text-center"><a href="<?= e(url('admin/departures.php?tour_id=' . (int) $t['id'])) ?>"><?= (int) $t['dep_count'] ?> ngày</a></td>
                    <td class="text-center"><?= (int) $t['booking_count'] ?></td>
                    <td><?= badge(PUBLISH_STATUS, $t['status']) ?></td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <a class="btn btn-outline-dark" href="<?= e(url('admin/tour_form.php?id=' . (int) $t['id'])) ?>" title="Sửa" aria-label="Sửa"><i class="bi bi-pencil"></i></a>
                            <a class="btn btn-outline-dark" href="<?= e(url('admin/departures.php?tour_id=' . (int) $t['id'])) ?>" title="Lịch khởi hành" aria-label="Lịch khởi hành"><i class="bi bi-calendar3"></i></a>
                            <a class="btn btn-outline-dark" href="<?= e(url('tour.php?slug=' . rawurlencode($t['slug']))) ?>" target="_blank" rel="noopener" title="Xem trên trang khách" aria-label="Xem trên trang khách"><i class="bi bi-box-arrow-up-right"></i></a>
                        </div>
                        <form class="d-inline" method="post">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <button class="btn btn-sm btn-outline-secondary" name="action" value="toggle_status" type="submit"><?= $t['status'] === 'published' ? 'Ẩn' : 'Đăng' ?></button>
                            <button class="btn btn-sm btn-outline-secondary" name="action" value="toggle_featured" type="submit" title="Bật/tắt nổi bật" aria-label="Bật hoặc tắt nổi bật"><i class="bi bi-<?= $t['is_featured'] ? 'star-fill' : 'star' ?>"></i></button>
                        </form>
                        <?php if (can('delete')) echo confirm_button('delete', (int) $t['id'], 'Xóa vĩnh viễn tour "' . $t['title'] . '" cùng toàn bộ lịch khởi hành? Tour đã có đơn đặt sẽ không xóa được.'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-secondary py-5">Không có tour nào khớp bộ lọc.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mt-3">
    <span class="small text-secondary"><?= (int) $pg['total'] ?> tour</span>
    <?= pagination_html($pg) ?>
</div>
<?php admin_footer(); ?>
