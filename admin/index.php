<?php
require __DIR__ . '/_layout.php';
$me = require_can('dashboard');

$stats = [
    'pending'   => (int) fetch_val("SELECT COUNT(*) FROM bookings WHERE status = 'pending'"),
    'reviews'   => (int) fetch_val("SELECT COUNT(*) FROM reviews WHERE status = 'pending'"),
    'tours'     => (int) fetch_val("SELECT COUNT(*) FROM tours WHERE status = 'published'"),
    'drafts'    => (int) fetch_val("SELECT COUNT(*) FROM tours WHERE status = 'draft'"),
    'upcoming'  => (int) fetch_val("SELECT COUNT(*) FROM departures WHERE depart_date > CURDATE() AND depart_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)"),
    'revenue'   => (int) fetch_val("SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE status IN ('confirmed', 'completed')"),
    'customers' => (int) fetch_val("SELECT COUNT(*) FROM users WHERE role = 'customer'"),
    'new30'     => (int) fetch_val("SELECT COUNT(*) FROM bookings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
];

$recent = fetch_all(
    'SELECT b.id, b.code, b.contact_name, b.total_price, b.status, b.created_at, t.title
     FROM bookings b JOIN departures d ON d.id = b.departure_id JOIN tours t ON t.id = d.tour_id
     ORDER BY b.created_at DESC LIMIT 6'
);
$soon = fetch_all(
    'SELECT d.id, d.depart_date, d.seats_total, t.title, t.id AS tour_id, ' . SEATS_TAKEN_SQL . ' AS seats_taken
     FROM departures d JOIN tours t ON t.id = d.tour_id
     WHERE d.depart_date > CURDATE() ORDER BY d.depart_date ASC, t.title ASC LIMIT 6'
);

$byMonth = [];
for ($i = 5; $i >= 0; $i--) {
    $byMonth[date('Y-m', strtotime("first day of -{$i} month"))] = 0;
}
$rows = fetch_all(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, SUM(total_price) AS total
     FROM bookings WHERE status IN ('confirmed', 'completed') GROUP BY DATE_FORMAT(created_at, '%Y-%m')"
);
foreach ($rows as $r) {
    if (isset($byMonth[$r['ym']])) {
        $byMonth[$r['ym']] = (int) $r['total'];
    }
}
$maxMonth = max(1, max($byMonth));

admin_header('Tổng quan', 'dashboard');
page_title_bar('Tổng quan');
?>
<div class="stat-strip">
    <a class="stat stat--lead" href="<?= e(url('admin/bookings.php?status=pending')) ?>">
        <span class="stat__num"><?= $stats['pending'] ?></span>
        <span class="stat__label">Đơn chờ xác nhận</span>
    </a>
    <a class="stat" href="<?= e(url('admin/reviews.php?status=pending')) ?>">
        <span class="stat__num"><?= $stats['reviews'] ?></span>
        <span class="stat__label">Đánh giá chờ duyệt</span>
    </a>
    <div class="stat">
        <span class="stat__num"><?= $stats['tours'] ?></span>
        <span class="stat__label">Tour đang bán<?= $stats['drafts'] ? ', ' . $stats['drafts'] . ' bản nháp' : '' ?></span>
    </div>
    <div class="stat">
        <span class="stat__num"><?= $stats['upcoming'] ?></span>
        <span class="stat__label">Chuyến đi trong 30 ngày tới</span>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-xxl-8">
        <section class="panel">
            <div class="panel__head"><h2>Đơn mới nhất</h2><a href="<?= e(url('admin/bookings.php')) ?>">Xem tất cả</a></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Mã</th><th>Khách</th><th>Tour</th><th class="text-end">Tổng</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $b): ?>
                        <tr>
                            <td><a class="fw-semibold" href="<?= e(url('admin/booking_view.php?id=' . (int) $b['id'])) ?>"><?= e($b['code']) ?></a></td>
                            <td><?= e($b['contact_name']) ?></td>
                            <td class="text-truncate" style="max-width: 14rem"><?= e($b['title']) ?></td>
                            <td class="text-end"><?= e(money($b['total_price'])) ?></td>
                            <td><?= badge(BOOKING_STATUS, $b['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recent): ?><tr><td colspan="5" class="text-secondary text-center py-4">Chưa có đơn nào.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-xxl-4">
        <section class="panel">
            <div class="panel__head"><h2>Doanh thu theo tháng đặt</h2></div>
            <p class="small text-secondary px-3 mb-2">Chỉ tính đơn đã xác nhận và đã hoàn thành. Tổng cộng <?= e(money($stats['revenue'])) ?>.</p>
            <ul class="bar-list">
                <?php foreach ($byMonth as $ym => $total): ?>
                    <li>
                        <span class="bar-list__label"><?= e(date('m/Y', strtotime($ym . '-01'))) ?></span>
                        <div class="progress" role="progressbar" aria-valuenow="<?= $total ?>" aria-valuemin="0" aria-valuemax="<?= $maxMonth ?>" aria-label="Doanh thu tháng <?= e($ym) ?>">
                            <div class="progress-bar" style="width: <?= round($total / $maxMonth * 100) ?>%"></div>
                        </div>
                        <span class="bar-list__value"><?= e(money($total)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
    <div class="col-12">
        <section class="panel">
            <div class="panel__head"><h2>Chuyến sắp khởi hành</h2><a href="<?= e(url('admin/tours.php')) ?>">Quản lý tour</a></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Ngày đi</th><th>Tour</th><th style="width: 30%">Lấp đầy</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($soon as $d):
                        $pct = $d['seats_total'] > 0 ? (int) round($d['seats_taken'] / $d['seats_total'] * 100) : 0; ?>
                        <tr>
                            <td><?= e(fmt_date_long($d['depart_date'])) ?></td>
                            <td><?= e($d['title']) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Đã giữ <?= $pct ?>%">
                                        <div class="progress-bar<?= $pct >= 100 ? ' bg-danger' : '' ?>" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <span class="small text-nowrap"><?= (int) $d['seats_taken'] ?>/<?= (int) $d['seats_total'] ?></span>
                                </div>
                            </td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-dark" href="<?= e(url('admin/departures.php?tour_id=' . (int) $d['tour_id'])) ?>">Lịch</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$soon): ?><tr><td colspan="4" class="text-secondary text-center py-4">Chưa có ngày khởi hành nào sắp tới.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
<?php admin_footer(); ?>
