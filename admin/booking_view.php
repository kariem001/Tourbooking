<?php
require __DIR__ . '/_layout.php';
$me = require_can('bookings');

$id = query_int('id');
$b  = fetch_one(
    'SELECT b.*, d.depart_date, d.seats_total, t.id AS tour_id, t.title, t.price_adult, t.price_child, t.duration_days, t.duration_nights,
            u.full_name AS account_name, u.email AS account_email
     FROM bookings b JOIN departures d ON d.id = b.departure_id JOIN tours t ON t.id = d.tour_id JOIN users u ON u.id = b.user_id
     WHERE b.id = ?',
    [$id]
);
if (!$b) {
    abort(404, 'Không tìm thấy đơn.');
}

if (is_post()) {
    csrf_verify();
    [$ok, $msg] = set_booking_status($id, input('status'), $me);
    flash($ok ? 'success' : 'error', $msg);
    redirect('admin/booking_view.php?id=' . $id);
}

$allowed = array_keys(BOOKING_STATUS);
admin_header('Đơn ' . $b['code'], 'bookings');
page_title_bar('Đơn ' . $b['code'], '<a class="btn btn-outline-dark" href="' . e(url('admin/bookings.php')) . '"><i class="bi bi-arrow-left me-1"></i>Danh sách đơn</a>');
?>
<div class="row g-4">
    <div class="col-xl-8">
        <section class="panel panel--pad">
            <h2 class="panel-h">Chi tiết đơn</h2>
            <dl class="detail-list">
                <dt>Tour</dt><dd><a href="<?= e(url('admin/tour_form.php?id=' . (int) $b['tour_id'])) ?>"><?= e($b['title']) ?></a> (<?= e(duration_label($b)) ?>)</dd>
                <dt>Ngày khởi hành</dt><dd><?= e(fmt_date_long($b['depart_date'])) ?></dd>
                <dt>Người lớn</dt><dd><?= (int) $b['adults'] ?> × <?= e(money($b['price_adult'])) ?> (giá hiện tại của tour)</dd>
                <dt>Trẻ em</dt><dd><?= (int) $b['children'] ?> × <?= e(money($b['price_child'])) ?> (giá hiện tại của tour)</dd>
                <dt>Tổng tiền đã chốt</dt><dd class="fw-semibold"><?= e(money($b['total_price'])) ?></dd>
                <dt>Đặt lúc</dt><dd><?= e(fmt_datetime($b['created_at'])) ?></dd>
                <dt>Cập nhật cuối</dt><dd><?= e(fmt_datetime($b['updated_at'])) ?></dd>
            </dl>
        </section>
        <section class="panel panel--pad mt-4">
            <h2 class="panel-h">Liên hệ</h2>
            <dl class="detail-list">
                <dt>Người liên hệ</dt><dd><?= e($b['contact_name']) ?></dd>
                <dt>Điện thoại</dt><dd><a href="tel:<?= e(preg_replace('/\s+/', '', $b['contact_phone'])) ?>"><?= e($b['contact_phone']) ?></a></dd>
                <dt>Email</dt><dd><a href="mailto:<?= e($b['contact_email']) ?>"><?= e($b['contact_email']) ?></a></dd>
                <dt>Tài khoản đặt</dt><dd><?= e($b['account_name']) ?> (<?= e($b['account_email']) ?>)</dd>
                <dt>Ghi chú của khách</dt><dd><?= $b['note'] ? e($b['note']) : '<span class="text-secondary">Không có</span>' ?></dd>
            </dl>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel panel--pad">
            <h2 class="panel-h">Trạng thái</h2>
            <p class="fs-5"><?= badge(BOOKING_STATUS, $b['status']) ?></p>
            <form method="post">
                <?= csrf_field() ?>
                <label class="form-label" for="status">Chuyển sang</label>
                <select class="form-select mb-3" id="status" name="status">
                    <?php foreach ($allowed as $k): if ($k === $b['status']) continue; ?>
                        <option value="<?= e($k) ?>"><?= e(BOOKING_STATUS[$k][0]) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary w-100" type="submit">Cập nhật trạng thái</button>
            </form>
            <hr>
            <ul class="small text-secondary ps-3 mb-0">
                <li>Đơn hủy sẽ trả chỗ lại cho chuyến.</li>
                <li>Chỉ đánh dấu hoàn thành từ ngày khởi hành trở đi.</li>
                <li>Khôi phục đơn đã hủy chỉ được khi chuyến còn đủ chỗ.</li>
            </ul>
        </section>
    </div>
</div>
<?php admin_footer(); ?>
