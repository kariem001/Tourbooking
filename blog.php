<?php
require __DIR__ . '/includes/bootstrap.php';

$per   = 6;
$pg    = paginate((int) fetch_val("SELECT COUNT(*) FROM posts WHERE status = 'published'"), $per, query_int('page', 1));
$posts = fetch_all(
    "SELECT p.*, COALESCE(u.display_name, u.full_name) AS full_name FROM posts p JOIN users u ON u.id = p.author_id
     WHERE p.status = 'published' ORDER BY p.published_at DESC LIMIT {$per} OFFSET " . (int) $pg['offset']
);

site_header('Cẩm nang', 'blog', 'Kinh nghiệm chọn mùa đi, chuẩn bị hành lý và những điều cần biết trước chuyến đi.');
?>
<main id="main" class="container page">
    <div class="page-head">
        <h1 class="display-title display-title--sm">Cẩm nang</h1>
        <p class="text-secondary mb-0">Chọn mùa đi, chuẩn bị gì, đi đâu trước.</p>
    </div>
    <?php if ($posts): ?>
        <div class="row g-4 g-lg-5">
            <?php foreach ($posts as $i => $p): ?>
                <div class="<?= $i === 0 ? 'col-lg-12' : 'col-md-6' ?>">
                    <a class="post-lead<?= $i === 0 ? ' post-lead--wide' : '' ?>" href="<?= e(url('post.php?slug=' . rawurlencode($p['slug']))) ?>">
                        <?= cover($p['image'], $p['title'], 'trung', 'cover-wide') ?>
                        <div>
                            <span class="small text-secondary"><?= e(fmt_date($p['published_at'])) ?> &middot; <?= e($p['full_name']) ?></span>
                            <h2 class="post-title"><?= e($p['title']) ?></h2>
                            <p class="text-secondary mb-0"><?= e($p['excerpt']) ?></p>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-5 d-flex justify-content-center"><?= pagination_html($pg) ?></div>
    <?php else: ?>
        <?= empty_state('Chưa có bài viết', 'Các bài cẩm nang sẽ xuất hiện ở đây.') ?>
    <?php endif; ?>
</main>
<?php site_footer(); ?>
