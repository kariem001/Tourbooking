<?php
require __DIR__ . '/_layout.php';
$me = require_can('bookings');

if (is_post()) {
    csrf_verify();
    [$ok, $msg] = set_booking_status((int) input('id'), input('status'), $me);
    flash($ok ? 'success' : 'error', $msg);
    redirect('admin/bookings.php?' . http_build_query(array_filter(['q' => query_str('q'), 'status' => query_str('status'), 'month' => query_str('month'), 'page' => query_int('page') ?: null])));
}

$q      = query_str('q');
$status = query_str('status');
$month  = query_str('month');
$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(b.code LIKE ? OR b.contact_name LIKE ? OR b.contact_phone LIKE ? OR b.contact_email LIKE ?)';
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%");
}
if (isset(BOOKING_STATUS[$status])) {
    $where[]  = 'b.status = ?';
    $params[] = $status;
}
if (preg_match('/^\d{4}-\d{2}$/', $month)) {
    $where[]  = "DATE_FORMAT(d.depart_date, '%Y-%m') = ?";
    $params[] = $month;
}
$whereSql = ' WHERE ' . implode(' AND ', $where);
$from     = ' FROM bookings b JOIN departures d ON d.id = b.departure_id JOIN tours t ON t.id = d.tour_id';

$pg   = paginate((int) fetch_val('SELECT COUNT(*)' . $from . $whereSql, $params), (int) cfg('app.admin_per_page', 12), query_int('page', 1));
$rows = fetch_all(
    'SELECT b.*, d.depart_date, t.title' . $from . $whereSql . ' ORDER BY b.created_at DESC, b.id DESC LIMIT ' . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'],
    $params
);
$sum = (int) fetch_val('SELECT COALESCE(SUM(b.total_price), 0)' . $from . $whereSql . " AND b.status <> 'cancelled'", $params);

$months = [];
for ($i = -2; $i < 8; $i++) {
    $ts = strtotime("first day of {$i} month");
    $months[date('Y-m', $ts)] = 'Tháng ' . date('n/Y', $ts);
}

admin_header('Đơn đặt tour', 'bookings');
page_title_bar('Đơn đặt tour');
?>
<form class="filter-bar" method="get">
    <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Mã đơn, tên, số điện thoại, email" aria-label="Tìm kiếm">
    <select class="form-select" name="status" aria-label="Trạng thái">
        <option value="">Mọi trạng thái</option>
        <?php foreach (BOOKING_STATUS as $k => [$label]): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <select class="form-select" name="month" aria-label="Tháng khởi hành">
        <option value="">Mọi tháng đi</option>
        <?php foreach ($months as $v => $label): ?><option value="<?= e($v) ?>" <?= $month === $v ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline-dark" type="submit">Lọc</button>
</form>

<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Mã đơn</th><th>Khách</th><th>Tour</th><th>Ngày đi</th><th class="text-center">Khách</th><th class="text-end">Tổng tiền</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $b): ?>
                <tr>
                    <td>
                        <a class="fw-semibold" href="<?= e(url('admin/booking_view.php?id=' . (int) $b['id'])) ?>"><?= e($b['code']) ?></a>
                        <div class="small text-secondary"><?= e(fmt_datetime($b['created_at'])) ?></div>
                    </td>
                    <td><?= e($b['contact_name']) ?><div class="small text-secondary"><?= e($b['contact_phone']) ?></div></td>
                    <td class="text-truncate" style="max-width: 15rem"><?= e($b['title']) ?></td>
                    <td><?= e(fmt_date($b['depart_date'])) ?></td>
                    <td class="text-center"><?= (int) $b['adults'] ?> + <?= (int) $b['children'] ?></td>
                    <td class="text-end"><?= e(money($b['total_price'])) ?></td>
                    <td><?= badge(BOOKING_STATUS, $b['status']) ?></td>
                    <td class="text-end">
                        <form class="d-inline" method="post">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                            <?php if ($b['status'] === 'pending'): ?>
                                <button class="btn btn-sm btn-success" name="status" value="confirmed" type="submit">Xác nhận</button>
                            <?php elseif ($b['status'] === 'confirmed' && strtotime($b['depart_date']) <= strtotime('today')): ?>
                                <button class="btn btn-sm btn-primary" name="status" value="completed" type="submit">Hoàn thành</button>
                            <?php endif; ?>
                        </form>
                        <a class="btn btn-sm btn-outline-dark" href="<?= e(url('admin/booking_view.php?id=' . (int) $b['id'])) ?>" aria-label="Chi tiết"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-secondary py-5">Không có đơn nào khớp bộ lọc.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mt-3">
    <span class="small text-secondary"><?= (int) $pg['total'] ?> đơn, tổng giá trị (không tính đơn hủy) <?= e(money($sum)) ?></span>
    <?= pagination_html($pg) ?>
</div>
<?php admin_footer(); ?>
