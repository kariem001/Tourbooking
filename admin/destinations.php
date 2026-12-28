<?php
require __DIR__ . '/_layout.php';
$me = require_can('destinations');

if (is_post()) {
    csrf_verify();
    if (input('action') === 'delete') {
        require_can('delete');
        $id  = (int) input('id');
        $row = fetch_one('SELECT id, name, image FROM destinations WHERE id = ?', [$id]);
        if ($row) {
            try {
                q('DELETE FROM destinations WHERE id = ?', [$id]);
                delete_upload($row['image']);
                app_log('info', 'Xóa điểm đến', ['dest' => $id, 'user' => (int) $me['id']]);
                flash('success', 'Đã xóa điểm đến "' . $row['name'] . '".');
            } catch (PDOException $ex) {
                if (!is_fk_error($ex)) {
                    throw $ex;
                }
                flash('error', 'Điểm đến "' . $row['name'] . '" còn tour thuộc về nó. Hãy chuyển hoặc xóa các tour đó trước.');
            }
        }
    }
    redirect('admin/destinations.php');
}

$q      = query_str('q');
$region = query_str('region');
$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = 'dst.name LIKE ?';
    $params[] = "%{$q}%";
}
if (isset(REGIONS[$region])) {
    $where[]  = 'dst.region = ?';
    $params[] = $region;
}
$whereSql = ' WHERE ' . implode(' AND ', $where);
$pg   = paginate((int) fetch_val('SELECT COUNT(*) FROM destinations dst' . $whereSql, $params), (int) cfg('app.admin_per_page', 12), query_int('page', 1));
$rows = fetch_all(
    'SELECT dst.*, (SELECT COUNT(*) FROM tours t WHERE t.destination_id = dst.id) AS tour_count FROM destinations dst'
    . $whereSql . ' ORDER BY dst.region, dst.name LIMIT ' . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'],
    $params
);

admin_header('Điểm đến', 'destinations');
page_title_bar('Điểm đến', '<a class="btn btn-primary" href="' . e(url('admin/destination_form.php')) . '"><i class="bi bi-plus-lg me-1"></i>Thêm điểm đến</a>');
?>
<form class="filter-bar" method="get">
    <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên điểm đến" aria-label="Tìm kiếm">
    <select class="form-select" name="region" aria-label="Miền">
        <option value="">Mọi miền</option>
        <?php foreach (REGIONS as $k => $label): ?><option value="<?= e($k) ?>" <?= $region === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline-dark" type="submit">Lọc</button>
</form>
<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Điểm đến</th><th>Miền</th><th>Giới thiệu</th><th class="text-center">Số tour</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $d): ?>
                <tr>
                    <td class="fw-semibold"><a href="<?= e(url('admin/destination_form.php?id=' . (int) $d['id'])) ?>"><?= e($d['name']) ?></a></td>
                    <td><?= e(REGIONS[$d['region']]) ?></td>
                    <td class="text-secondary"><?= e(excerpt($d['summary'], 90)) ?></td>
                    <td class="text-center"><?= (int) $d['tour_count'] ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-dark" href="<?= e(url('admin/destination_form.php?id=' . (int) $d['id'])) ?>" aria-label="Sửa"><i class="bi bi-pencil"></i></a>
                        <?php if (can('delete')) echo confirm_button('delete', (int) $d['id'], 'Xóa điểm đến "' . $d['name'] . '"? Điểm đến còn tour sẽ không xóa được.'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-secondary py-5">Không có điểm đến nào.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mt-3">
    <span class="small text-secondary"><?= (int) $pg['total'] ?> điểm đến</span>
    <?= pagination_html($pg) ?>
</div>
<?php admin_footer(); ?>
