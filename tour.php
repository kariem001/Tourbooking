<?php
require __DIR__ . '/includes/bootstrap.php';

$slug = query_str('slug');
$t    = $slug !== '' ? fetch_one(tour_select_sql() . ' WHERE t.slug = ?', [$slug]) : null;
if (!$t || ($t['status'] !== 'published' && !is_staff())) {
    abort(404, 'Tour này không tồn tại hoặc đã ngừng bán.');
}

$deps      = departures_for_tour((int) $t['id']);
$reviews   = approved_reviews((int) $t['id']);
$itinerary = parse_itinerary($t['itinerary']);
$includes  = text_lines($t['includes']);
$excludes  = text_lines($t['excludes']);
$user      = current_user();
$maxPer    = (int) cfg('app.max_per_booking', 10);

$canReview = false;
$myReview  = null;
if ($user) {
    $canReview = (int) fetch_val(
        "SELECT COUNT(*) FROM bookings b JOIN departures d ON d.id = b.departure_id
         WHERE b.user_id = ? AND d.tour_id = ? AND b.status = 'completed'",
        [$user['id'], $t['id']]
    ) > 0;
    $myReview = fetch_one('SELECT * FROM reviews WHERE tour_id = ? AND user_id = ?', [$t['id'], $user['id']]);
}
$hasOpenSeat = (bool) array_filter($deps, fn($d) => (int) $d['seats_left'] > 0);

site_header($t['title'], 'tours', $t['summary']);
?>
<main id="main" class="container page">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= e(url('tours.php')) ?>">Tour</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('destination.php?slug=' . rawurlencode($t['dest_slug']))) ?>"><?= e($t['dest_name']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($t['title']) ?></li>
        </ol>
    </nav>

    <?php if ($t['status'] !== 'published'): ?>
        <div class="alert alert-warning">Tour này đang ở trạng thái bản nháp, chỉ nhân viên nhìn thấy.</div>
    <?php endif; ?>

    <div class="row g-4 g-lg-5">
        <div class="col-lg-8">
            <h1 class="display-title display-title--md"><?= e($t['title']) ?></h1>
            <ul class="fact-row list-unstyled">
                <li><i class="bi bi-geo-alt"></i> <?= e($t['dest_name']) ?></li>
                <li><i class="bi bi-clock"></i> <?= e(duration_label($t)) ?></li>
                <?php if ($t['transport']): ?><li><i class="bi bi-bus-front"></i> <?= e($t['transport']) ?></li><?php endif; ?>
                <li>
                    <?php if ($t['avg_rating'] !== null): ?>
                        <?= stars((float) $t['avg_rating']) ?> <?= e($t['avg_rating']) ?> (<?= (int) $t['review_count'] ?> đánh giá)
                    <?php else: ?>
                        <i class="bi bi-star"></i> Chưa có đánh giá
                    <?php endif; ?>
                </li>
            </ul>

            <?= cover($t['image'], $t['title'], $t['region'], 'cover-hero') ?>

            <section class="detail-block">
                <h2 class="h4">Tổng quan</h2>
                <p class="lead-text mb-0"><?= e($t['summary']) ?></p>
            </section>

            <?php if ($itinerary): ?>
            <section class="detail-block">
                <h2 class="h4">Lịch trình</h2>
                <div class="accordion" id="itinerary">
                    <?php foreach ($itinerary as $i => $day): ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button<?= $i > 0 ? ' collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#day<?= $i ?>" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="day<?= $i ?>">
                                    <span class="day-no">Ngày <?= $i + 1 ?></span> <?= e($day['title']) ?>
                                </button>
                            </h3>
                            <div id="day<?= $i ?>" class="accordion-collapse collapse<?= $i === 0 ? ' show' : '' ?>" data-bs-parent="#itinerary">
                                <div class="accordion-body"><?= e($day['body']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($includes || $excludes): ?>
            <section class="detail-block">
                <div class="row g-4">
                    <div class="col-md-7">
                        <h2 class="h5">Giá đã bao gồm</h2>
                        <ul class="check-list">
                            <?php foreach ($includes as $line): ?><li><i class="bi bi-check2"></i><?= e($line) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="col-md-5">
                        <h2 class="h5">Chưa bao gồm</h2>
                        <ul class="check-list check-list--no">
                            <?php foreach ($excludes as $line): ?><li><i class="bi bi-x"></i><?= e($line) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <section class="detail-block" id="reviews">
                <h2 class="h4">Đánh giá từ khách đã đi</h2>
                <?php if ($reviews): ?>
                    <?php foreach ($reviews as $r): ?>
                        <article class="review">
                            <div class="d-flex justify-content-between flex-wrap gap-1">
                                <strong><?= e($r['full_name']) ?></strong>
                                <span class="text-secondary small"><?= e(fmt_date($r['created_at'])) ?></span>
                            </div>
                            <div class="mb-1"><?= stars((float) $r['rating']) ?></div>
                            <p class="mb-0"><?= e($r['comment']) ?></p>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-secondary">Chưa có đánh giá nào. Chỉ khách đã hoàn thành chuyến đi mới có thể đánh giá.</p>
                <?php endif; ?>

                <?php if ($canReview): ?>
                    <form class="review-form" method="post" action="<?= e(url('review.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="tour_id" value="<?= (int) $t['id'] ?>">
                        <h3 class="h6"><?= $myReview ? 'Sửa đánh giá của bạn' : 'Viết đánh giá của bạn' ?></h3>
                        <?php if ($myReview && $myReview['status'] === 'pending'): ?><p class="small text-secondary">Đánh giá này đang chờ duyệt.</p><?php endif; ?>
                        <div class="mb-3" style="max-width: 12rem">
                            <label class="form-label" for="rv-rating">Số sao</label>
                            <select class="form-select" id="rv-rating" name="rating" required>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?= $i ?>" <?= (int) ($myReview['rating'] ?? 5) === $i ? 'selected' : '' ?>><?= $i ?> sao</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="rv-comment">Nhận xét</label>
                            <textarea class="form-control" id="rv-comment" name="comment" rows="4" minlength="10" maxlength="1000" required><?= e($myReview['comment'] ?? '') ?></textarea>
                        </div>
                        <button class="btn btn-primary" type="submit">Gửi đánh giá</button>
                    </form>
                <?php endif; ?>
            </section>
        </div>

        <div class="col-lg-4">
            <div class="booking-box sticky-lg-top sticky-offset">
                <p class="booking-box__price"><span>Từ</span> <?= e(money($t['price_adult'])) ?> <small>/ người lớn</small></p>
                <p class="small text-secondary">Trẻ em <?= e(money($t['price_child'])) ?> / người.</p>

                <?php if ($deps): ?>
                    <form id="booking-form" method="get" action="<?= e(url('book.php')) ?>" data-price-adult="<?= (int) $t['price_adult'] ?>" data-price-child="<?= (int) $t['price_child'] ?>">
                        <fieldset class="mb-3">
                            <legend class="form-label">Chọn ngày đi</legend>
                            <div class="dep-options">
                                <?php foreach ($deps as $d): $full = (int) $d['seats_left'] <= 0; ?>
                                    <div class="dep-option">
                                        <input class="form-check-input" type="radio" name="departure_id" id="dep<?= (int) $d['id'] ?>" value="<?= (int) $d['id'] ?>" data-left="<?= (int) $d['seats_left'] ?>" <?= $full ? 'disabled' : 'required' ?>>
                                        <label for="dep<?= (int) $d['id'] ?>">
                                            <span><?= e(fmt_date_long($d['depart_date'])) ?></span>
                                            <?= seats_label((int) $d['seats_left']) ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="adults">Người lớn</label>
                                <input class="form-control" type="number" id="adults" name="adults" min="1" max="<?= $maxPer ?>" value="2" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="children">Trẻ em</label>
                                <input class="form-control" type="number" id="children" name="children" min="0" max="<?= $maxPer ?>" value="0">
                            </div>
                        </div>
                        <div class="booking-total">
                            <span>Tạm tính</span>
                            <strong id="booking-total"><?= e(money($t['price_adult'] * 2)) ?></strong>
                        </div>
                        <button class="btn btn-primary w-100" type="submit" <?= $hasOpenSeat ? '' : 'disabled' ?>>
                            <?= $hasOpenSeat ? 'Tiếp tục đặt chỗ' : 'Các ngày đều đã hết chỗ' ?>
                        </button>
                        <p class="small text-secondary mt-2 mb-0">Chưa thu tiền ở bước này. <?= $user ? '' : 'Bạn sẽ được yêu cầu đăng nhập.' ?></p>
                    </form>
                <?php else: ?>
                    <p class="mb-2">Tour chưa mở lịch khởi hành mới.</p>
                    <p class="small text-secondary mb-0">Gọi <?= e(cfg('app.hotline')) ?> để được báo khi có lịch.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
<?php site_footer(); ?>
