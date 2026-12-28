<?php
require __DIR__ . '/_layout.php';
$me = require_can('tours');

$tourId = query_int('tour_id');
$tour   = fetch_one('SELECT id, title, slug FROM tours WHERE id = ?', [$tourId]);
if (!$tour) {
    abort(404, 'Không tìm thấy tour.');
}
$self   = 'admin/departures.php?tour_id=' . $tourId;
$errors = [];

if (is_post()) {
    csrf_verify();
    $action = input('action');

    if ($action === 'add') {
        $date  = input('depart_date');
        $seats = (int) input('seats_total');
        $ok    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false;
        if (!$ok || strtotime($date) <= strtotime('today')) {
            $errors[] = 'Ngày khởi hành phải là một ngày trong tương lai.';
        } elseif ($seats < 1 || $seats > 200) {
            $errors[] = 'Số chỗ từ 1 đến 200.';
        } elseif (fetch_val('SELECT COUNT(*) FROM departures WHERE tour_id = ? AND depart_date = ?', [$tourId, $date])) {
            $errors[] = 'Tour này đã có chuyến khởi hành vào ngày ' . fmt_date($date) . '.';
        } else {
            q('INSERT INTO departures (tour_id, depart_date, seats_total) VALUES (?, ?, ?)', [$tourId, $date, $seats]);
            app_log('info', 'Thêm ngày khởi hành', ['tour' => $tourId, 'ngay' => $date, 'cho' => $seats, 'user' => (int) $me['id']]);
            flash('success', 'Đã thêm chuyến ngày ' . fmt_date($date) . '.');
            redirect($self);
        }
    } elseif ($action === 'update') {
        $depId = (int) input('id');
        $seats = (int) input('seats_total');
        $taken = (int) fetch_val("SELECT COALESCE(SUM(adults + children), 0) FROM bookings WHERE departure_id = ? AND status <> 'cancelled'", [$depId]);
        if (!fetch_val('SELECT COUNT(*) FROM departures WHERE id = ? AND tour_id = ?', [$depId, $tourId])) {
            $errors[] = 'Không tìm thấy chuyến khởi hành.';
        } elseif ($seats < max(1, $taken) || $seats > 200) {
            $errors[] = "Số chỗ phải từ {$taken} (đã giữ) đến 200.";
        } else {
            q('UPDATE departures SET seats_total = ? WHERE id = ?', [$seats, $depId]);
            flash('success', 'Đã cập nhật số chỗ.');
            redirect($self);
        }
    } elseif ($action === 'delete') {
        $depId = (int) input('id');
        try {
            q('DELETE FROM departures WHERE id = ? AND tour_id = ?', [$depId, $tourId]);
            app_log('info', 'Xóa ngày khởi hành', ['dep' => $depId, 'user' => (int) $me['id']]);
            flash('success', 'Đã xóa chuyến khởi hành.');
        } catch (PDOException $ex) {
            if (!is_fk_error($ex)) {
                throw $ex;
            }
            flash('error', 'Chuyến này đã có đơn đặt chỗ nên không xóa được. Hãy hủy các đơn liên quan trước.');
        }
        redirect($self);
    }
}

$deps = departures_for_tour($tourId, false);
$next = date('Y-m-d', strtotime('next saturday'));

admin_header('Lịch khởi hành', 'tours');
page_title_bar('Lịch khởi hành', '<a class="btn btn-outline-dark" href="' . e(url('admin/tours.php')) . '"><i class="bi bi-arrow-left me-1"></i>Danh sách tour</a>');
form_errors($errors);
?>
<p class="lead-sm"><?= e($tour['title']) ?></p>
<div class="row g-4">
    <div class="col-xl-8">
        <section class="panel">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Ngày đi</th><th style="width: 14rem">Tổng chỗ</th><th>Đã giữ</th><th>Còn lại</th><th class="text-end">Xóa</th></tr></thead>
                    <tbody>
                    <?php foreach ($deps as $d):
                        $past = strtotime($d['depart_date']) <= strtotime('today'); ?>
                        <tr class="<?= $past ? 'text-secondary' : '' ?>">
                            <td><?= e(fmt_date_long($d['depart_date'])) ?><?= $past ? ' <span class="badge text-bg-light border">Đã qua</span>' : '' ?></td>
                            <td>
                                <form class="d-flex gap-2" method="post">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                    <input class="form-control form-control-sm" type="number" name="seats_total" min="1" max="200" value="<?= (int) $d['seats_total'] ?>" aria-label="Tổng chỗ">
                                    <button class="btn btn-sm btn-outline-dark" type="submit">Lưu</button>
                                </form>
                            </td>
                            <td><?= (int) $d['seats_taken'] ?></td>
                            <td><?= (int) $d['seats_left'] ?></td>
                            <td class="text-end"><?= confirm_button('delete', (int) $d['id'], 'Xóa chuyến khởi hành ngày ' . fmt_date($d['depart_date']) . '? Chuyến đã có đơn đặt sẽ không xóa được.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$deps): ?><tr><td colspan="5" class="text-center text-secondary py-5">Tour này chưa có ngày khởi hành nào.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel panel--pad">
            <h2 class="panel-h">Thêm ngày khởi hành</h2>
            <form method="post" novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="add">
                <div class="mb-3">
                    <label class="form-label" for="depart_date">Ngày đi</label>
                    <input class="form-control" type="date" id="depart_date" name="depart_date" min="<?= e(date('Y-m-d', strtotime('tomorrow'))) ?>" value="<?= e(val('depart_date', null, $next)) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="seats_total">Số chỗ</label>
                    <input class="form-control" type="number" id="seats_total" name="seats_total" min="1" max="200" value="<?= e(val('seats_total', null, '16')) ?>" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Thêm chuyến</button>
            </form>
        </section>
    </div>
</div>
<?php admin_footer(); ?>
