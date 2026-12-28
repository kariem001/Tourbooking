<?php
require __DIR__ . '/_layout.php';
$me = require_can('posts');

$id   = query_int('id');
$post = $id ? fetch_one('SELECT * FROM posts WHERE id = ?', [$id]) : null;
if ($id && !$post) {
    abort(404, 'Không tìm thấy bài viết.');
}
$errors = [];

if (is_post()) {
    csrf_verify();
    $title   = input('title');
    $excerpt = input('excerpt');
    $content = trim((string) ($_POST['content'] ?? ''));
    $status  = input('status') === 'published' ? 'published' : 'draft';

    if (mb_strlen($title) < 5 || mb_strlen($title) > 180) $errors[] = 'Tiêu đề cần từ 5 đến 180 ký tự.';
    if (mb_strlen($excerpt) < 20 || mb_strlen($excerpt) > 300) $errors[] = 'Tóm tắt cần từ 20 đến 300 ký tự.';
    if (mb_strlen($content) < 50) $errors[] = 'Nội dung quá ngắn (tối thiểu 50 ký tự).';

    $newImage = null;
    if (!$errors) {
        try {
            $newImage = save_upload('image');
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $slug  = unique_slug('posts', input('slug') !== '' ? input('slug') : $title, (int) ($post['id'] ?? 0));
        $image = $post['image'] ?? null;
        if ($newImage) {
            $image = $newImage;
        } elseif (input('remove_image') === '1') {
            $image = null;
        }
        if ($post) {
            $publishedAt = $post['published_at'] ?: ($status === 'published' ? date('Y-m-d H:i:s') : null);
            q('UPDATE posts SET title = ?, slug = ?, excerpt = ?, content = ?, image = ?, status = ?, published_at = ? WHERE id = ?',
                [$title, $slug, $excerpt, $content, $image, $status, $publishedAt, $post['id']]);
            if (($post['image'] ?? null) && $post['image'] !== $image) {
                delete_upload($post['image']);
            }
            app_log('info', 'Sửa bài viết', ['post' => (int) $post['id'], 'user' => (int) $me['id']]);
            flash('success', 'Đã lưu bài viết.');
        } else {
            q('INSERT INTO posts (author_id, title, slug, excerpt, content, image, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$me['id'], $title, $slug, $excerpt, $content, $image, $status, $status === 'published' ? date('Y-m-d H:i:s') : null]);
            app_log('info', 'Thêm bài viết', ['post' => last_id(), 'user' => (int) $me['id']]);
            flash('success', 'Đã tạo bài viết.');
        }
        redirect('admin/posts.php');
    }
    delete_upload($newImage);
}

$isEdit = (bool) $post;
admin_header($isEdit ? 'Sửa bài viết' : 'Viết bài mới', 'posts');
page_title_bar($isEdit ? 'Sửa bài viết' : 'Viết bài mới', '<a class="btn btn-outline-dark" href="' . e(url('admin/posts.php')) . '"><i class="bi bi-arrow-left me-1"></i>Danh sách</a>');
form_errors($errors);
?>
<form method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-xl-8">
            <section class="panel panel--pad">
                <div class="mb-3">
                    <label class="form-label" for="title">Tiêu đề</label>
                    <input class="form-control" id="title" name="title" value="<?= e(val('title', $post)) ?>" maxlength="180" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="excerpt">Tóm tắt</label>
                    <textarea class="form-control" id="excerpt" name="excerpt" rows="2" maxlength="300" required><?= e(val('excerpt', $post)) ?></textarea>
                </div>
                <div>
                    <label class="form-label" for="content">Nội dung</label>
                    <textarea class="form-control" id="content" name="content" rows="16" required><?= e(val('content', $post)) ?></textarea>
                    <div class="form-text">Văn bản thuần. Tách đoạn bằng một dòng trống, hệ thống tự định dạng khi hiển thị.</div>
                </div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="panel panel--pad mb-4">
                <h2 class="panel-h">Xuất bản</h2>
                <div class="mb-3">
                    <label class="form-label" for="status">Trạng thái</label>
                    <select class="form-select" id="status" name="status">
                        <?php foreach (PUBLISH_STATUS as $k => [$label]): ?><option value="<?= e($k) ?>" <?= val('status', $post, 'draft') === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="slug">Slug</label>
                    <input class="form-control" id="slug" name="slug" value="<?= e(val('slug', $post)) ?>" placeholder="Tự tạo từ tiêu đề">
                </div>
                <button class="btn btn-primary w-100" type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo bài viết' ?></button>
            </section>
            <section class="panel panel--pad">
                <h2 class="panel-h">Ảnh bìa</h2>
                <?php if (!empty($post['image'])): ?>
                    <img class="img-preview mb-2" src="<?= e(upload_url($post['image'])) ?>" alt="Ảnh hiện tại">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                        <label class="form-check-label" for="remove_image">Gỡ ảnh hiện tại</label>
                    </div>
                <?php endif; ?>
                <img class="img-preview mb-2 d-none" id="imagePreview" alt="Ảnh sắp tải lên">
                <input class="form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#imagePreview">
                <div class="form-text">JPG, PNG hoặc WebP, tối đa <?= (int) cfg('app.max_upload_mb', 3) ?> MB.</div>
            </section>
        </div>
    </div>
</form>
<?php admin_footer(); ?>
