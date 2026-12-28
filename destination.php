<?php
require __DIR__ . '/includes/bootstrap.php';

$slug = query_str('slug');
$d    = $slug !== '' ? fetch_one('SELECT * FROM destinations WHERE slug = ?', [$slug]) : null;
if (!$d) {
    abort(404, 'Không tìm thấy điểm đến này.');
}
$tours = find_tours(['dest' => $d['slug']], 50);

site_header($d['name'], 'destinations', $d['summary']);
?>
<main id="main" class="container page">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= e(url('destinations.php')) ?>">Điểm đến</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($d['name']) ?></li>
        </ol>
    </nav>
    <div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <p class="text-secondary mb-1"><?= e(REGIONS[$d['region']]) ?></p>
            <h1 class="display-title display-title--md"><?= e($d['name']) ?></h1>
            <p class="lead-text"><?= e($d['summary']) ?></p>
            <?= cover($d['image'], $d['name'], $d['region'], 'cover-hero') ?>
            <div class="prose mt-4"><?= paragraphs((string) $d['description']) ?></div>
        </div>
        <div class="col-lg-7">
            <h2 class="h4 mb-3">Tour đến <?= e($d['name']) ?> <span class="text-secondary fs-6">(<?= count($tours) ?>)</span></h2>
            <?php if ($tours): ?>
                <div class="tour-list"><?php foreach ($tours as $t) echo tour_row($t); ?></div>
            <?php else: ?>
                <?= empty_state('Chưa có tour', 'Hiện chưa có tour nào đến ' . $d['name'] . '.', 'Xem tất cả tour', url('tours.php')) ?>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php site_footer(); ?>
