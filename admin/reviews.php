<?php
require __DIR__ . '/_layout.php';
$me = require_can('reviews');

if (is_post()) {
    csrf_verify();
    $id     = (int) input('id');
    $action = input('action');
    $r      = fetch_one('SELECT id, status FROM reviews WHERE id = ?', [$id]);
    if ($r && in_array($action, ['approve', 'hide'], true)) {
        $new = $action === 'approve' ? 'approved' : 'hidden';
        q('UPDATE reviews SET status = ? WHERE id = ?', [$new, $id]);
        app_log('info', 'Kiểm duyệt đánh giá', ['review' => $id, 'status' => $new, 'user' => (int) $me['id']]);
        flash('success', $new === 'approved' ? 'Đã duyệt đánh giá.' : 'Đã ẩn đánh giá.');
    } elseif ($r && $action === 'delete') {
        require_can('delete');
        q('DELETE FROM reviews WHERE id = ?', [$id]);
        app_log('info', 'Xóa đánh giá', ['review' => $id, 'user' => (int) $me['id']]);
        flash('success', 'Đã xóa đánh giá.');
    }
    redirect('admin/reviews.php?' . http_build_query(array_filter(['status' => query_str('status'), 'page' => query_int('page') ?: null])));
}

$status = query_str('status');
$where  = ['1 = 1'];
$params = [];
if (isset(REVIEW_STATUS[$status])) {
    $where[]  = 'r.status = ?';
    $params[] = $status;
}
$whereSql = ' WHERE ' . implode(' AND ', $where);
$from     = ' FROM reviews r JOIN users u ON u.id = r.user_id JOIN tours t ON t.id = r.tour_id';
$counts   = [];
foreach (fetch_all('SELECT status, COUNT(*) AS n FROM reviews GROUP BY status') as $c) {
    $counts[$c['status']] = (int) $c['n'];
}

$pg   = paginate((int) fetch_val('SELECT COUNT(*)' . $from . $whereSql, $params), (int) cfg('app.admin_per_page', 12), query_int('page', 1));
$rows = fetch_all(
    'SELECT r.*, u.full_name, t.title, t.slug' . $from . $whereSql . ' ORDER BY (r.status = \'pending\') DESC, r.created_at DESC LIMIT ' . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'],
    $params
);

admin_header('Đánh giá', 'reviews');
page_title_bar('Đánh giá');
?>
<ul class="nav nav-pills status-pills mb-3">
    <li class="nav-item"><a class="nav-link<?= $status === '' ? ' active' : '' ?>" href="<?= e(url('admin/reviews.php')) ?>">Tất cả (<?= array_sum($counts) ?>)</a></li>
    <?php foreach (REVIEW_STATUS as $k => [$label]): ?>
        <li class="nav-item"><a class="nav-link<?= $status === $k ? ' active' : '' ?>" href="<?= e(url('admin/reviews.php?status=' . $k)) ?>"><?= e($label) ?> (<?= $counts[$k] ?? 0 ?>)</a></li>
    <?php endforeach; ?>
</ul>
<div class="panel">
    <?php foreach ($rows as $r): ?>
        <article class="review-admin">
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                <div>
                    <strong><?= e($r['full_name']) ?></strong>
                    <span class="text-secondary">về tour</span>
                    <a href="<?= e(url('tour.php?slug=' . rawurlencode($r['slug']))) ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a>
                    <div class="small text-secondary"><?= e(fmt_datetime($r['created_at'])) ?></div>
                </div>
                <div class="text-end"><?= stars((float) $r['rating']) ?> <?= badge(REVIEW_STATUS, $r['status']) ?></div>
            </div>
            <p class="my-2"><?= e($r['comment']) ?></p>
            <div class="d-flex gap-2 flex-wrap">
                <form method="post" class="d-flex gap-2">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <?php if ($r['status'] !== 'approved'): ?><button class="btn btn-sm btn-success" name="action" value="approve" type="submit"><i class="bi bi-check2 me-1"></i>Duyệt</button><?php endif; ?>
                    <?php if ($r['status'] !== 'hidden'): ?><button class="btn btn-sm btn-outline-secondary" name="action" value="hide" type="submit"><i class="bi bi-eye-slash me-1"></i>Ẩn</button><?php endif; ?>
                </form>
                <?php if (can('delete')) echo confirm_button('delete', (int) $r['id'], 'Xóa vĩnh viễn đánh giá này?'); ?>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$rows): ?><p class="text-center text-secondary py-5 mb-0">Không có đánh giá nào.</p><?php endif; ?>
</div>
<div class="d-flex justify-content-between align-items-center mt-3">
    <span class="small text-secondary"><?= (int) $pg['total'] ?> đánh giá</span>
    <?= pagination_html($pg) ?>
</div>
<?php admin_footer(); ?>
