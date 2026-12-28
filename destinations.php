<?php
require __DIR__ . '/includes/bootstrap.php';

$rows = fetch_all("SELECT dst.*, (SELECT COUNT(*) FROM tours t WHERE t.destination_id = dst.id AND t.status = 'published') AS tour_count
                   FROM destinations dst ORDER BY dst.region, dst.name");
$byRegion = [];
foreach ($rows as $r) {
    $byRegion[$r['region']][] = $r;
}

site_header('Điểm đến', 'destinations', 'Các điểm đến có tour khởi hành, chia theo miền.');
?>
<main id="main" class="container page">
    <div class="page-head">
        <h1 class="display-title display-title--sm">Điểm đến</h1>
        <p class="text-secondary mb-0">Chia theo miền, kèm số tour đang mở bán ở từng nơi.</p>
    </div>
    <?php foreach (REGIONS as $key => $label): if (empty($byRegion[$key])) continue; ?>
        <section class="mb-5">
            <h2 class="h4 mb-3"><?= e($label) ?></h2>
            <div class="row g-3">
                <?php foreach ($byRegion[$key] as $i => $d): ?>
                    <div class="col-sm-6 <?= $i % 3 === 0 ? 'col-lg-5' : ($i % 3 === 1 ? 'col-lg-4' : 'col-lg-3') ?>">
                        <a class="dest-tile dest-tile--short cover-<?= e($d['region']) ?>" href="<?= e(url('destination.php?slug=' . rawurlencode($d['slug']))) ?>"
                           <?php if ($d['image']): ?>style="background-image:url('<?= e(upload_url($d['image'])) ?>')"<?php endif; ?>>
                            <span class="dest-tile__region"><?= e($label) ?></span>
                            <span class="dest-tile__name"><?= e($d['name']) ?></span>
                            <span class="dest-tile__count"><?= (int) $d['tour_count'] ?> tour</span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <?php if (!$rows) echo empty_state('Chưa có điểm đến', 'Quản trị viên chưa thêm điểm đến nào.'); ?>
</main>
<?php site_footer(); ?>
