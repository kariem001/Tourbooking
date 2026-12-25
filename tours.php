<?php
require __DIR__ . '/includes/bootstrap.php';

$filters = [
    'q'         => query_str('q'),
    'region'    => query_str('region'),
    'dest'      => query_str('dest'),
    'days'      => query_str('days'),
    'max_price' => query_int('max_price'),
    'month'     => query_str('month'),
];
$sort = query_str('sort');
if (!in_array($sort, ['soon', 'price_asc', 'price_desc', 'rating'], true)) {
    $sort = '';
}

$per   = (int) cfg('app.per_page', 8);
$pg    = paginate(count_tours($filters), $per, query_int('page', 1));
$tours = find_tours($filters, $per, $pg['offset'], $sort);
$dests = fetch_all("SELECT id, name, slug FROM destinations ORDER BY name");

$months = [];
for ($i = 0; $i < 8; $i++) {
    $ts = strtotime("first day of +{$i} month");
    $months[date('Y-m', $ts)] = 'Tháng ' . date('n/Y', $ts);
}
$prices = [2000000, 3000000, 4000000, 6000000, 8000000];
$active = array_filter($filters, fn($v) => $v !== '' && $v !== 0);

site_header('Tất cả tour', 'tours', 'Danh sách tour du lịch trong nước, lọc theo điểm đến, số ngày, giá và tháng khởi hành.');
?>
<main id="main" class="container page">
    <div class="page-head">
        <h1 class="display-title display-title--sm">Tất cả tour</h1>
        <p class="text-secondary mb-0"><?= (int) $pg['total'] ?> tour phù hợp<?= $active ? ' với bộ lọc hiện tại' : '' ?>.</p>
    </div>

    <div class="row g-4 g-lg-5">
        <div class="col-lg-3">
            <button class="btn btn-outline-dark d-lg-none w-100 mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#filters" aria-expanded="false" aria-controls="filters">
                <i class="bi bi-sliders me-1"></i> Bộ lọc<?= $active ? ' (' . count($active) . ')' : '' ?>
            </button>
            <form class="filters collapse d-lg-block" id="filters" method="get">
                <div class="mb-3">
                    <label class="form-label" for="f-q">Từ khóa</label>
                    <input class="form-control" id="f-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Tên tour, địa danh">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="f-region">Miền</label>
                    <select class="form-select" id="f-region" name="region">
                        <option value="">Tất cả</option>
                        <?php foreach (REGIONS as $k => $label): ?>
                            <option value="<?= e($k) ?>" <?= $filters['region'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="f-dest">Điểm đến</label>
                    <select class="form-select" id="f-dest" name="dest">
                        <option value="">Tất cả</option>
                        <?php foreach ($dests as $d): ?>
                            <option value="<?= e($d['slug']) ?>" <?= $filters['dest'] === $d['slug'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="f-days">Thời lượng</label>
                    <select class="form-select" id="f-days" name="days">
                        <option value="">Bất kỳ</option>
                        <option value="1" <?= $filters['days'] === '1' ? 'selected' : '' ?>>Trong ngày</option>
                        <option value="2-3" <?= $filters['days'] === '2-3' ? 'selected' : '' ?>>2 đến 3 ngày</option>
                        <option value="4+" <?= $filters['days'] === '4+' ? 'selected' : '' ?>>Từ 4 ngày</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="f-month">Tháng khởi hành</label>
                    <select class="form-select" id="f-month" name="month">
                        <option value="">Bất kỳ</option>
                        <?php foreach ($months as $v => $label): ?>
                            <option value="<?= e($v) ?>" <?= $filters['month'] === $v ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="f-price">Giá người lớn tối đa</label>
                    <select class="form-select" id="f-price" name="max_price">
                        <option value="">Không giới hạn</option>
                        <?php foreach ($prices as $p): ?>
                            <option value="<?= $p ?>" <?= (int) $filters['max_price'] === $p ? 'selected' : '' ?>>Đến <?= e(money($p)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="f-sort">Sắp xếp</label>
                    <select class="form-select" id="f-sort" name="sort">
                        <option value="">Nổi bật</option>
                        <option value="soon" <?= $sort === 'soon' ? 'selected' : '' ?>>Khởi hành sớm nhất</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Đánh giá cao nhất</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1" type="submit">Áp dụng</button>
                    <?php if ($active || $sort): ?><a class="btn btn-outline-secondary" href="<?= e(url('tours.php')) ?>">Xóa lọc</a><?php endif; ?>
                </div>
            </form>
        </div>
        <div class="col-lg-9">
            <?php if ($tours): ?>
                <div class="tour-list">
                    <?php foreach ($tours as $t) echo tour_row($t); ?>
                </div>
                <div class="mt-4 d-flex justify-content-center"><?= pagination_html($pg) ?></div>
            <?php else: ?>
                <?= empty_state('Không có tour phù hợp', 'Thử bỏ bớt bộ lọc hoặc đổi tháng khởi hành.', 'Xóa bộ lọc', url('tours.php')) ?>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php site_footer(); ?>
