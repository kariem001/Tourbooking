<?php
require __DIR__ . '/includes/bootstrap.php';

$user   = require_login();
$maxPer = (int) cfg('app.max_per_booking', 10);
$src    = is_post() ? $_POST : $_GET;

$depId    = (int) ($src['departure_id'] ?? 0);
$adults   = (int) ($src['adults'] ?? 2);
$children = (int) ($src['children'] ?? 0);

$dep = fetch_one(
    'SELECT d.*, t.title, t.slug, t.price_adult, t.price_child, t.status AS tour_status, t.duration_days, t.duration_nights, dst.name AS dest_name
     FROM departures d JOIN tours t ON t.id = d.tour_id JOIN destinations dst ON dst.id = t.destination_id WHERE d.id = ?',
    [$depId]
);
if (!$dep || $dep['tour_status'] !== 'published') {
    abort(404, 'Ngày khởi hành này không còn tồn tại.');
}
$tourUrl = url('tour.php?slug=' . rawurlencode($dep['slug']));

$errors = [];
$total  = $adults * (int) $dep['price_adult'] + $children * (int) $dep['price_child'];

if (is_post()) {
    csrf_verify();
    $name  = input('contact_name');
    $phone = input('contact_phone');
    $email = input('contact_email');
    $note  = input('note');

    if ($adults < 1 || $adults > $maxPer || $children < 0 || $children > $maxPer) {
        $errors[] = "Số khách mỗi đơn: ít nhất 1 người lớn, tối đa {$maxPer} người lớn và {$maxPer} trẻ em.";
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Vui lòng nhập họ tên người liên hệ.';
    }
    if (!valid_phone($phone)) {
        $errors[] = 'Số điện thoại chưa đúng định dạng (ví dụ 0901 234 567).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email chưa hợp lệ.';
    }
    if (mb_strlen($note) > 500) {
        $errors[] = 'Ghi chú tối đa 500 ký tự.';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            // Khóa dòng ngày khởi hành để hai người đặt cùng lúc không vượt quá số chỗ.
            $locked = fetch_one('SELECT id, depart_date, seats_total FROM departures WHERE id = ? FOR UPDATE', [$depId]);
            if (!$locked || strtotime($locked['depart_date']) <= strtotime('today')) {
                throw new DomainException('Ngày khởi hành này đã đóng đặt chỗ.');
            }
            $taken = (int) fetch_val("SELECT COALESCE(SUM(adults + children), 0) FROM bookings WHERE departure_id = ? AND status <> 'cancelled'", [$depId]);
            $left  = (int) $locked['seats_total'] - $taken;
            if ($adults + $children > $left) {
                throw new DomainException($left > 0 ? "Chỉ còn {$left} chỗ cho ngày này, vui lòng giảm số khách." : 'Ngày này đã hết chỗ.');
            }
            $code = '';
            for ($try = 0; $try < 5; $try++) {
                $code = booking_code();
                if ((int) fetch_val('SELECT COUNT(*) FROM bookings WHERE code = ?', [$code]) === 0) {
                    break;
                }
            }
            q('INSERT INTO bookings (code, user_id, departure_id, adults, children, contact_name, contact_phone, contact_email, note, total_price, status)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $user['id'], $depId, $adults, $children, $name, $phone, $email, $note !== '' ? $note : null, $total, 'pending']);
            $pdo->commit();
            app_log('info', 'Đặt tour mới', ['code' => $code, 'user' => (int) $user['id'], 'khach' => $adults + $children, 'tong' => $total]);
            flash('success', 'Đã ghi nhận đơn ' . $code . '. Nhân viên sẽ gọi xác nhận trong giờ làm việc.');
            redirect('booking.php?code=' . urlencode($code));
        } catch (DomainException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}

$contact = [
    'contact_name'  => val('contact_name', null, $user['full_name']),
    'contact_phone' => val('contact_phone', null, (string) $user['phone']),
    'contact_email' => val('contact_email', null, $user['email']),
    'note'          => val('note'),
];

site_header('Xác nhận đặt chỗ', 'tours');
?>
<main id="main" class="container page">
    <div class="page-head">
        <h1 class="display-title display-title--sm">Xác nhận đặt chỗ</h1>
    </div>
    <div class="row g-4 g-lg-5">
        <div class="col-lg-7">
            <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
            <form method="post" action="<?= e(url('book.php')) ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="departure_id" value="<?= $depId ?>">
                <h2 class="h5 mb-3">Số khách</h2>
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-4">
                        <label class="form-label" for="adults">Người lớn</label>
                        <input class="form-control" type="number" id="adults" name="adults" min="1" max="<?= $maxPer ?>" value="<?= $adults ?>" required>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label" for="children">Trẻ em</label>
                        <input class="form-control" type="number" id="children" name="children" min="0" max="<?= $maxPer ?>" value="<?= $children ?>">
                    </div>
                </div>
                <h2 class="h5 mb-3">Người liên hệ</h2>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="contact_name">Họ và tên</label>
                        <input class="form-control" id="contact_name" name="contact_name" value="<?= e($contact['contact_name']) ?>" required maxlength="120" autocomplete="name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact_phone">Số điện thoại</label>
                        <input class="form-control" id="contact_phone" name="contact_phone" type="tel" value="<?= e($contact['contact_phone']) ?>" required autocomplete="tel">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="contact_email">Email</label>
                        <input class="form-control" id="contact_email" name="contact_email" type="email" value="<?= e($contact['contact_email']) ?>" required autocomplete="email">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="note">Ghi chú <span class="text-secondary">(không bắt buộc)</span></label>
                        <textarea class="form-control" id="note" name="note" rows="3" maxlength="500" placeholder="Ăn chay, có người lớn tuổi, cần đón tại điểm riêng…"><?= e($contact['note']) ?></textarea>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" type="submit">Gửi đơn đặt chỗ</button>
                    <a class="btn btn-outline-secondary" href="<?= e($tourUrl) ?>">Quay lại tour</a>
                </div>
                <p class="small text-secondary mt-3">Gửi đơn chưa phát sinh khoản thanh toán nào. Nhân viên sẽ gọi để xác nhận chỗ và hướng dẫn thanh toán.</p>
            </form>
        </div>
        <div class="col-lg-5">
            <aside class="summary-box">
                <h2 class="h6 text-secondary mb-2"><?= e($dep['dest_name']) ?></h2>
                <p class="h5 mb-3"><a href="<?= e($tourUrl) ?>"><?= e($dep['title']) ?></a></p>
                <dl class="summary-list">
                    <dt>Khởi hành</dt><dd><?= e(fmt_date_long($dep['depart_date'])) ?></dd>
                    <dt>Thời lượng</dt><dd><?= e(duration_label($dep)) ?></dd>
                    <dt>Người lớn</dt><dd><?= $adults ?> × <?= e(money($dep['price_adult'])) ?></dd>
                    <dt>Trẻ em</dt><dd><?= $children ?> × <?= e(money($dep['price_child'])) ?></dd>
                </dl>
                <div class="booking-total mb-0"><span>Tổng cộng</span><strong><?= e(money($total)) ?></strong></div>
            </aside>
        </div>
    </div>
</main>
<?php site_footer(); ?>
