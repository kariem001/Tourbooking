<?php
require __DIR__ . '/_layout.php';
$me = require_can('destinations');

$id  = query_int('id');
$row = $id ? fetch_one('SELECT * FROM destinations WHERE id = ?', [$id]) : null;
if ($id && !$row) {
    abort(404, 'Không tìm thấy điểm đến.');
}
$errors = [];

if (is_post()) {
    csrf_verify();
    $name    = input('name');
    $region  = input('region');
    $summary = input('summary');
    $desc    = input('description');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Tên điểm đến cần từ 2 đến 120 ký tự.';
    if (!isset(REGIONS[$region])) $errors[] = 'Hãy chọn miền.';
    if (mb_strlen($summary) < 10 || mb_strlen($summary) > 255) $errors[] = 'Giới thiệu ngắn cần từ 10 đến 255 ký tự.';

    $newImage = null;
    if (!$errors) {
        try {
            $newImage = save_upload('image');
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $slug  = unique_slug('destinations', input('slug') !== '' ? input('slug') : $name, (int) ($row['id'] ?? 0));
        $image = $row['image'] ?? null;
        if ($newImage) {
            $image = $newImage;
        } elseif (input('remove_image') === '1') {
            $image = null;
        }
        if ($row) {
            q('UPDATE destinations SET name = ?, slug = ?, region = ?, summary = ?, description = ?, image = ? WHERE id = ?',
                [$name, $slug, $region, $summary, $desc, $image, $row['id']]);
            if (($row['image'] ?? null) && $row['image'] !== $image) {
                delete_upload($row['image']);
            }
            app_log('info', 'Sửa điểm đến', ['dest' => (int) $row['id'], 'user' => (int) $me['id']]);
            flash('success', 'Đã lưu điểm đến.');
        } else {
            q('INSERT INTO destinations (name, slug, region, summary, description, image) VALUES (?, ?, ?, ?, ?, ?)',
                [$name, $slug, $region, $summary, $desc, $image]);
            app_log('info', 'Thêm điểm đến', ['dest' => last_id(), 'user' => (int) $me['id']]);
            flash('success', 'Đã thêm điểm đến.');
        }
        redirect('admin/destinations.php');
    }
    delete_upload($newImage);
}

$isEdit = (bool) $row;
admin_header($isEdit ? 'Sửa điểm đến' : 'Thêm điểm đến', 'destinations');
page_title_bar($isEdit ? 'Sửa điểm đến' : 'Thêm điểm đến', '<a class="btn btn-outline-dark" href="' . e(url('admin/destinations.php')) . '"><i class="bi bi-arrow-left me-1"></i>Danh sách</a>');
form_errors($errors);
?>
<form method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-xl-8">
            <section class="panel panel--pad">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Tên điểm đến</label>
                        <input class="form-control" id="name" name="name" value="<?= e(val('name', $row)) ?>" required maxlength="120">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="region">Miền</label>
                        <select class="form-select" id="region" name="region" required>
                            <option value="">Chọn miền</option>
                            <?php foreach (REGIONS as $k => $label): ?><option value="<?= e($k) ?>" <?= val('region', $row) === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="slug">Slug</label>
                        <input class="form-control" id="slug" name="slug" value="<?= e(val('slug', $row)) ?>" placeholder="Tự tạo">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="summary">Giới thiệu ngắn</label>
                    <input class="form-control" id="summary" name="summary" value="<?= e(val('summary', $row)) ?>" maxlength="255" required>
                </div>
                <div>
                    <label class="form-label" for="description">Giới thiệu chi tiết</label>
                    <textarea class="form-control" id="description" name="description" rows="10"><?= e(val('description', $row)) ?></textarea>
                    <div class="form-text">Tách đoạn bằng một dòng trống.</div>
                </div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="panel panel--pad">
                <h2 class="panel-h">Ảnh đại diện</h2>
                <?php if (!empty($row['image'])): ?>
                    <img class="img-preview mb-2" src="<?= e(upload_url($row['image'])) ?>" alt="Ảnh hiện tại">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                        <label class="form-check-label" for="remove_image">Gỡ ảnh hiện tại</label>
                    </div>
                <?php endif; ?>
                <img class="img-preview mb-2 d-none" id="imagePreview" alt="Ảnh sắp tải lên">
                <input class="form-control mb-1" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#imagePreview">
                <div class="form-text mb-4">JPG, PNG hoặc WebP, tối đa <?= (int) cfg('app.max_upload_mb', 3) ?> MB.</div>
                <button class="btn btn-primary w-100" type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Thêm điểm đến' ?></button>
            </section>
        </div>
    </div>
</form>
<?php admin_footer(); ?>
