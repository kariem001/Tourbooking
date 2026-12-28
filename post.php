<?php
require __DIR__ . '/includes/bootstrap.php';

$slug = query_str('slug');
$p    = $slug !== '' ? fetch_one('SELECT p.*, COALESCE(u.display_name, u.full_name) AS full_name FROM posts p JOIN users u ON u.id = p.author_id WHERE p.slug = ?', [$slug]) : null;
if (!$p || ($p['status'] !== 'published' && !is_staff())) {
    abort(404, 'Bài viết không tồn tại.');
}
$more = fetch_all("SELECT slug, title, published_at FROM posts WHERE status = 'published' AND id <> ? ORDER BY published_at DESC LIMIT 3", [$p['id']]);

site_header($p['title'], 'blog', $p['excerpt']);
?>
<main id="main" class="container page">
    <div class="row g-4 g-lg-5">
        <article class="col-lg-8">
            <?php if ($p['status'] !== 'published'): ?><div class="alert alert-warning">Bài viết đang ở trạng thái bản nháp, chỉ nhân viên nhìn thấy.</div><?php endif; ?>
            <p class="text-secondary mb-2"><a href="<?= e(url('blog.php')) ?>">Cẩm nang</a> &middot; <?= e(fmt_date($p['published_at'] ?: $p['created_at'])) ?> &middot; <?= e($p['full_name']) ?></p>
            <h1 class="display-title display-title--md"><?= e($p['title']) ?></h1>
            <p class="lead-text"><?= e($p['excerpt']) ?></p>
            <?php if ($p['image']): ?><?= cover($p['image'], $p['title'], 'trung', 'cover-hero') ?><?php endif; ?>
            <div class="prose mt-4"><?= paragraphs((string) $p['content']) ?></div>
        </article>
        <aside class="col-lg-4">
            <?php if ($more): ?>
                <div class="sticky-lg-top sticky-offset">
                    <h2 class="h6 text-secondary">Bài khác</h2>
                    <?php foreach ($more as $m): ?>
                        <a class="post-item" href="<?= e(url('post.php?slug=' . rawurlencode($m['slug']))) ?>">
                            <span class="small text-secondary"><?= e(fmt_date($m['published_at'])) ?></span>
                            <h3 class="post-title post-title--sm"><?= e($m['title']) ?></h3>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</main>
<?php site_footer(); ?>
