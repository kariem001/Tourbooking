<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$code = query_str('code');
$b    = fetch_one(
    'SELECT b.*, d.depart_date, t.title, t.slug, t.duration_days, t.duration_nights, t.price_adult, t.price_child, dst.name AS dest_name
     FROM bookings b JOIN departures d ON d.id = b.departure_id JOIN tours t ON t.id = d.tour_id JOIN destinations dst ON dst.id = t.destination_id
     WHERE b.code = ?',
    [$code]
);
if (!$b || ((int) $b['user_id'] !== (int) $user['id'] && !is_staff())) {
    abort(404, 'Không tìm thấy đơn đặt chỗ này.');
}
$cancelable = in_array($b['status'], ['pending', 'confirmed'], true)
    && strtotime($b['depart_date']) >= strtotime('+' . (int) cfg('app.cancel_before_days', 3) . ' days midnight');

site_header('Đơn ' . $b['code'], '');
?>
<main id="main" class="container page">
    <div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <p class="text-secondary mb-1">Mã đơn</p>
            <h1 class="display-title display-title--sm mb-0"><?= e($b['code']) ?></h1>
        </div>
        <div class="fs-5"><?= badge(BOOKING_STATUS, $b['status']) ?></div>
    </div>
    <div class="row g-4 g-lg-5">
        <div class="col-lg-7">
            <dl class="summary-list summary-list--wide">
                <dt>Tour</dt><dd><a href="<?= e(url('tour.php?slug=' . rawurlencode($b['slug']))) ?>"><?= e($b['title']) ?></a> (<?= e($b['dest_name']) ?>)</dd>
                <dt>Khởi hành</dt><dd><?= e(fmt_date_long($b['depart_date'])) ?>, <?= e(duration_label($b)) ?></dd>
                <dt>Số khách</dt><dd><?= (int) $b['adults'] ?> người lớn, <?= (int) $b['children'] ?> trẻ em</dd>
                <dt>Người liên hệ</dt><dd><?= e($b['contact_name']) ?>, <?= e($b['contact_phone']) ?>, <?= e($b['contact_email']) ?></dd>
                <?php if ($b['note']): ?><dt>Ghi chú</dt><dd><?= e($b['note']) ?></dd><?php endif; ?>
                <dt>Đặt lúc</dt><dd><?= e(fmt_datetime($b['created_at'])) ?></dd>
                <dt>Tổng tiền</dt><dd class="fw-semibold"><?= e(money($b['total_price'])) ?></dd>
            </dl>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-dark" href="<?= e(url('account.php')) ?>">Tất cả đơn của tôi</a>
                <button class="btn btn-outline-secondary" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> In đơn</button>
                <?php if ($cancelable && (int) $b['user_id'] === (int) $user['id']): ?>
                    <form method="post" action="<?= e(url('account.php')) ?>" onsubmit="return confirm('Hủy đơn này?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="code" value="<?= e($b['code']) ?>">
                        <button class="btn btn-outline-danger" type="submit">Hủy đơn</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <aside class="summary-box">
                <h2 class="h6">Bước tiếp theo</h2>
                <?php if ($b['status'] === 'pending'): ?>
                    <p class="mb-0">Nhân viên sẽ gọi vào số <?= e($b['contact_phone']) ?> trong giờ làm việc (<?= e(cfg('app.office_hours')) ?>) để xác nhận chỗ và hướng dẫn thanh toán.</p>
                <?php elseif ($b['status'] === 'confirmed'): ?>
                    <p class="mb-0">Đơn đã được xác nhận. Hãy mang theo giấy tờ tùy thân khi đi tour và giữ liên lạc qua số <?= e(cfg('app.hotline')) ?>.</p>
                <?php elseif ($b['status'] === 'completed'): ?>
                    <p class="mb-0">Chuyến đi đã hoàn thành. Bạn có thể viết đánh giá ở trang tour.</p>
                <?php else: ?>
                    <p class="mb-0">Đơn này đã hủy, các chỗ đã được trả lại cho ngày khởi hành.</p>
                <?php endif; ?>
                <?php if (!$cancelable && in_array($b['status'], ['pending', 'confirmed'], true)): ?>
                    <p class="small text-secondary mt-3 mb-0">Đơn chỉ tự hủy được khi còn ít nhất <?= (int) cfg('app.cancel_before_days', 3) ?> ngày trước ngày đi. Gần hơn vui lòng gọi <?= e(cfg('app.hotline')) ?>.</p>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</main>
<?php site_footer(); ?>
