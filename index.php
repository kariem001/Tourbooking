<?php
require __DIR__ . '/includes/bootstrap.php';

$featured  = find_tours([], 5);
$soon      = upcoming_departures(5);
$tourCount = (int) fetch_val("SELECT COUNT(*) FROM tours WHERE status = 'published'");
$depCount  = (int) fetch_val("SELECT COUNT(*) FROM departures d JOIN tours t ON t.id = d.tour_id WHERE t.status = 'published' AND d.depart_date > CURDATE()");
$dests     = fetch_all("SELECT dst.*, (SELECT COUNT(*) FROM tours t WHERE t.destination_id = dst.id AND t.status = 'published') AS tour_count
                        FROM destinations dst ORDER BY tour_count DESC, dst.name ASC LIMIT 6");
$reviews   = fetch_all("SELECT r.*, COALESCE(u.display_name, u.full_name) AS full_name, t.title AS tour_title, t.slug AS tour_slug
                        FROM reviews r JOIN users u ON u.id = r.user_id JOIN tours t ON t.id = r.tour_id
                        WHERE r.status = 'approved' AND t.status = 'published' ORDER BY r.created_at DESC LIMIT 3");
$posts     = fetch_all("SELECT p.*, COALESCE(u.display_name, u.full_name) AS full_name FROM posts p JOIN users u ON u.id = p.author_id
                        WHERE p.status = 'published' ORDER BY p.published_at DESC LIMIT 3");

$months = [];
for ($i = 0; $i < 6; $i++) {
    $ts = strtotime("first day of +{$i} month");
    $months[date('Y-m', $ts)] = 'Tháng ' . date('n/Y', $ts);
}

function dest_tile(array $d, string $extra = ''): string
{
    $img   = upload_url($d['image']);
    $style = $img ? ' style="background-image:url(\'' . e($img) . '\')"' : '';
    return '<a class="dest-tile cover-' . e($d['region']) . ($img ? ' has-image' : '') . ' ' . $extra . '" href="' . e(url('destination.php?slug=' . rawurlencode($d['slug']))) . '"' . $style . '>'
        . '<span class="dest-tile__region">' . e(REGIONS[$d['region']]) . '</span>'
        . '<span class="dest-tile__name">' . e($d['name']) . '</span>'
        . '<span class="dest-tile__count">' . (int) $d['tour_count'] . ' tour</span></a>';
}

site_header('', '', 'Tour du lịch trong nước, nhóm nhỏ, lịch khởi hành và giá niêm yết rõ ràng.');
?>
<main id="main">
    <section class="hero">
        <div class="container">
            <div class="row g-4 g-lg-5 align-items-end">
                <div class="col-lg-7">
                    <h1 class="display-title">Đi đâu, ngày nào, giá bao nhiêu: nói rõ ngay từ đầu.</h1>
                    <p class="lead-text">Chọn tour, chọn ngày đi, đặt chỗ trực tuyến. Nhân viên gọi xác nhận trong giờ làm việc và chỉ thu tiền khi bạn đồng ý.</p>
                    <form class="search-bar" method="get" action="<?= e(url('tours.php')) ?>">
                        <div class="search-bar__field">
                            <label class="form-label" for="hq">Đi đâu</label>
                            <input class="form-control" id="hq" name="q" type="search" placeholder="Hà Giang, Đà Lạt, Phú Quốc…">
                        </div>
                        <div class="search-bar__field">
                            <label class="form-label" for="hm">Đi khi nào</label>
                            <select class="form-select" id="hm" name="month">
                                <option value="">Bất kỳ tháng nào</option>
                                <?php foreach ($months as $v => $label): ?>
                                    <option value="<?= e($v) ?>"><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn-primary search-bar__btn" type="submit">Tìm tour</button>
                    </form>
                    <p class="small text-secondary mt-3 mb-0"><?= $tourCount ?> tour đang mở bán, <?= $depCount ?> ngày khởi hành trong thời gian tới.</p>
                </div>
                <div class="col-lg-5">
                    <aside class="departures-panel" aria-labelledby="soon-title">
                        <h2 class="panel-title" id="soon-title">Sắp khởi hành</h2>
                        <?php if ($soon): ?>
                            <ul class="departure-list">
                                <?php foreach ($soon as $d): ?>
                                    <li>
                                        <div class="departure-date">
                                            <strong><?= e(date('d', strtotime($d['depart_date']))) ?></strong>
                                            <span>tháng <?= e(date('n', strtotime($d['depart_date']))) ?></span>
                                        </div>
                                        <div class="departure-info">
                                            <a href="<?= e(url('tour.php?slug=' . rawurlencode($d['slug']))) ?>"><?= e($d['title']) ?></a>
                                            <div class="small"><?= seats_label((int) $d['seats_left']) ?> <span class="text-secondary">&middot; <?= e(money($d['price_adult'])) ?>/người lớn</span></div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <a class="panel-link" href="<?= e(url('tours.php?sort=soon')) ?>">Xem tour theo ngày đi <i class="bi bi-arrow-right"></i></a>
                        <?php else: ?>
                            <p class="text-secondary mb-0">Chưa có lịch khởi hành mới. Vui lòng quay lại sau.</p>
                        <?php endif; ?>
                    </aside>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <h2 class="display-title display-title--sm">Điểm đến</h2>
                <a class="text-link" href="<?= e(url('destinations.php')) ?>">Tất cả điểm đến</a>
            </div>
            <?php if ($dests): ?>
                <div class="row g-3">
                    <div class="col-lg-7"><?= dest_tile($dests[0], 'dest-tile--tall') ?></div>
                    <div class="col-lg-5">
                        <div class="d-grid gap-3 h-100">
                            <?php if (isset($dests[1])) echo dest_tile($dests[1]); ?>
                            <?php if (isset($dests[2])) echo dest_tile($dests[2]); ?>
                        </div>
                    </div>
                    <?php if (isset($dests[3])): ?><div class="col-md-5"><?= dest_tile($dests[3], 'dest-tile--short') ?></div><?php endif; ?>
                    <?php if (isset($dests[4])): ?><div class="col-md-4"><?= dest_tile($dests[4], 'dest-tile--short') ?></div><?php endif; ?>
                    <?php if (isset($dests[5])): ?><div class="col-md-3"><?= dest_tile($dests[5], 'dest-tile--short') ?></div><?php endif; ?>
                </div>
            <?php else: ?>
                <?= empty_state('Chưa có điểm đến', 'Quản trị viên chưa thêm điểm đến nào.') ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="section section-tint">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-4">
                    <div class="sticky-lg-top sticky-offset">
                        <h2 class="display-title display-title--sm">Tour nổi bật</h2>
                        <p class="text-secondary">Mỗi tour ghi rõ số ngày, ngày khởi hành gần nhất và giá cho người lớn. Giá trẻ em và các khoản bao gồm, không bao gồm nằm ở trang chi tiết.</p>
                        <a class="btn btn-outline-dark" href="<?= e(url('tours.php')) ?>">Xem tất cả tour</a>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="tour-list">
                        <?php foreach ($featured as $t) echo tour_row($t); ?>
                        <?php if (!$featured) echo empty_state('Chưa có tour', 'Hiện chưa có tour nào được đăng.'); ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($reviews): ?>
    <section class="section">
        <div class="container">
            <h2 class="display-title display-title--sm mb-4">Khách đi xong nói gì</h2>
            <div class="row g-4">
                <div class="col-lg-7">
                    <figure class="quote quote--lead">
                        <blockquote><?= e($reviews[0]['comment']) ?></blockquote>
                        <figcaption><?= stars((float) $reviews[0]['rating']) ?> <strong><?= e($reviews[0]['full_name']) ?></strong>, tour <a href="<?= e(url('tour.php?slug=' . rawurlencode($reviews[0]['tour_slug']))) ?>"><?= e($reviews[0]['tour_title']) ?></a></figcaption>
                    </figure>
                </div>
                <div class="col-lg-5">
                    <?php foreach (array_slice($reviews, 1) as $r): ?>
                        <figure class="quote">
                            <blockquote><?= e(excerpt($r['comment'], 180)) ?></blockquote>
                            <figcaption><?= stars((float) $r['rating']) ?> <strong><?= e($r['full_name']) ?></strong>, <a href="<?= e(url('tour.php?slug=' . rawurlencode($r['tour_slug']))) ?>"><?= e($r['tour_title']) ?></a></figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($posts): ?>
    <section class="section section-tint">
        <div class="container">
            <div class="section-head">
                <h2 class="display-title display-title--sm">Cẩm nang</h2>
                <a class="text-link" href="<?= e(url('blog.php')) ?>">Tất cả bài viết</a>
            </div>
            <div class="row g-4">
                <div class="col-lg-7">
                    <a class="post-lead" href="<?= e(url('post.php?slug=' . rawurlencode($posts[0]['slug']))) ?>">
                        <?= cover($posts[0]['image'], $posts[0]['title'], 'trung', 'cover-wide') ?>
                        <h3 class="post-title"><?= e($posts[0]['title']) ?></h3>
                        <p class="text-secondary mb-1"><?= e($posts[0]['excerpt']) ?></p>
                        <span class="small text-secondary"><?= e(fmt_date($posts[0]['published_at'])) ?> &middot; <?= e($posts[0]['full_name']) ?></span>
                    </a>
                </div>
                <div class="col-lg-5">
                    <?php foreach (array_slice($posts, 1) as $p): ?>
                        <a class="post-item" href="<?= e(url('post.php?slug=' . rawurlencode($p['slug']))) ?>">
                            <span class="small text-secondary"><?= e(fmt_date($p['published_at'])) ?></span>
                            <h3 class="post-title post-title--sm"><?= e($p['title']) ?></h3>
                            <p class="text-secondary mb-0"><?= e(excerpt($p['excerpt'], 120)) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
</main>
<?php site_footer(); ?>
