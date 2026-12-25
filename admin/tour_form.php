<?php
require __DIR__ . '/_layout.php';
$me = require_can('tours');

$id   = query_int('id');
$tour = $id ? fetch_one('SELECT * FROM tours WHERE id = ?', [$id]) : null;
if ($id && !$tour) {
    abort(404, 'Không tìm thấy tour.');
}
$dests  = fetch_all('SELECT id, name FROM destinations ORDER BY name');
$errors = [];

if (is_post()) {
    csrf_verify();
    $title   = input('title');
    $destId  = (int) input('destination_id');
    $summary = input('summary');
    $days    = (int) input('duration_days');
    $nights  = (int) input('duration_nights');
    $pAdult  = (int) preg_replace('/\D/', '', input('price_adult'));
    $pChild  = (int) preg_replace('/\D/', '', input('price_child'));
    $status  = input('status') === 'published' ? 'published' : 'draft';

    if (mb_strlen($title) < 5 || mb_strlen($title) > 180) $errors[] = 'Tên tour cần từ 5 đến 180 ký tự.';
    if (!fetch_val('SELECT COUNT(*) FROM destinations WHERE id = ?', [$destId])) $errors[] = 'Hãy chọn điểm đến.';
    if (mb_strlen($summary) < 20 || mb_strlen($summary) > 300) $errors[] = 'Mô tả ngắn cần từ 20 đến 300 ký tự.';
    if ($days < 1 || $days > 30) $errors[] = 'Số ngày từ 1 đến 30.';
    if ($nights < 0 || $nights > 30 || $nights > $days) $errors[] = 'Số đêm không hợp lệ (từ 0 và không vượt số ngày).';
    if ($pAdult < 100000) $errors[] = 'Giá người lớn tối thiểu 100.000 đ.';
    if ($pChild > $pAdult) $errors[] = 'Giá trẻ em không nên cao hơn giá người lớn.';

    $newImage = null;
    if (!$errors) {
        try {
            $newImage = save_upload('image');
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $slugBase = input('slug') !== '' ? input('slug') : $title;
        $slug     = unique_slug('tours', $slugBase, (int) ($tour['id'] ?? 0));
        $image    = $tour['image'] ?? null;
        if ($newImage) {
            $image = $newImage;
        } elseif (input('remove_image') === '1') {
            $image = null;
        }
        $data = [
            $destId, $title, $slug, $summary, input('itinerary'), input('includes'), input('excludes'),
            $days, $nights, $pAdult, $pChild, input('transport') !== '' ? input('transport') : null,
            $image, input('is_featured') === '1' ? 1 : 0, $status,
        ];
        if ($tour) {
            q('UPDATE tours SET destination_id = ?, title = ?, slug = ?, summary = ?, itinerary = ?, includes = ?, excludes = ?,
                duration_days = ?, duration_nights = ?, price_adult = ?, price_child = ?, transport = ?, image = ?, is_featured = ?, status = ?
               WHERE id = ?', [...$data, $tour['id']]);
            if (($tour['image'] ?? null) && $tour['image'] !== $image) {
                delete_upload($tour['image']);
            }
            app_log('info', 'Sửa tour', ['tour' => (int) $tour['id'], 'user' => (int) $me['id']]);
            flash('success', 'Đã lưu tour.');
            redirect('admin/tour_form.php?id=' . (int) $tour['id']);
        }
        q('INSERT INTO tours (destination_id, title, slug, summary, itinerary, includes, excludes, duration_days, duration_nights, price_adult, price_child, transport, image, is_featured, status)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $data);
        $newId = last_id();
        app_log('info', 'Thêm tour', ['tour' => $newId, 'user' => (int) $me['id']]);
        flash('success', 'Đã tạo tour. Hãy thêm ngày khởi hành để khách đặt được.');
        redirect('admin/departures.php?tour_id=' . $newId);
    }
    if (isset($newImage)) {
        delete_upload($newImage);
    }
}

$isEdit = (bool) $tour;
admin_header($isEdit ? 'Sửa tour' : 'Thêm tour', 'tours');
page_title_bar($isEdit ? 'Sửa tour' : 'Thêm tour',
    '<a class="btn btn-outline-dark" href="' . e(url('admin/tours.php')) . '"><i class="bi bi-arrow-left me-1"></i>Danh sách tour</a>'
    . ($isEdit ? '<a class="btn btn-outline-dark" href="' . e(url('admin/departures.php?tour_id=' . (int) $tour['id'])) . '"><i class="bi bi-calendar3 me-1"></i>Lịch khởi hành</a>' : ''));
form_errors($errors);
?>
<form method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-xl-8">
            <section class="panel panel--pad">
                <h2 class="panel-h">Thông tin chính</h2>
                <div class="mb-3">
                    <label class="form-label" for="title">Tên tour</label>
                    <input class="form-control" id="title" name="title" value="<?= e(val('title', $tour)) ?>" maxlength="180" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="destination_id">Điểm đến</label>
                        <select class="form-select" id="destination_id" name="destination_id" required>
                            <option value="">Chọn điểm đến</option>
                            <?php foreach ($dests as $d): ?>
                                <option value="<?= (int) $d['id'] ?>" <?= (int) val('destination_id', $tour) === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!$dests): ?><div class="form-text text-danger">Chưa có điểm đến. <a href="<?= e(url('admin/destination_form.php')) ?>">Thêm điểm đến</a> trước.</div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="slug">Đường dẫn (slug)</label>
                        <input class="form-control" id="slug" name="slug" value="<?= e(val('slug', $tour)) ?>" placeholder="Để trống để tự tạo từ tên tour">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="summary">Mô tả ngắn</label>
                    <textarea class="form-control" id="summary" name="summary" rows="3" maxlength="300" required><?= e(val('summary', $tour)) ?></textarea>
                    <div class="form-text">20 đến 300 ký tự, hiện ở danh sách tour và kết quả tìm kiếm.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="itinerary">Lịch trình</label>
                    <textarea class="form-control font-mono" id="itinerary" name="itinerary" rows="8"><?= e(val('itinerary', $tour)) ?></textarea>
                    <div class="form-text">Mỗi dòng là một ngày, viết theo dạng <code>Tiêu đề | Nội dung chi tiết</code>. Thứ tự dòng chính là thứ tự ngày.</div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="includes">Giá đã bao gồm</label>
                        <textarea class="form-control" id="includes" name="includes" rows="6"><?= e(val('includes', $tour)) ?></textarea>
                        <div class="form-text">Mỗi dòng một mục.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="excludes">Chưa bao gồm</label>
                        <textarea class="form-control" id="excludes" name="excludes" rows="6"><?= e(val('excludes', $tour)) ?></textarea>
                        <div class="form-text">Mỗi dòng một mục.</div>
                    </div>
                </div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="panel panel--pad mb-4">
                <h2 class="panel-h">Giá và thời lượng</h2>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label" for="duration_days">Số ngày</label>
                        <input class="form-control" id="duration_days" name="duration_days" type="number" min="1" max="30" value="<?= e(val('duration_days', $tour, '3')) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="duration_nights">Số đêm</label>
                        <input class="form-control" id="duration_nights" name="duration_nights" type="number" min="0" max="30" value="<?= e(val('duration_nights', $tour, '2')) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="price_adult">Giá người lớn (đ)</label>
                        <input class="form-control" id="price_adult" name="price_adult" inputmode="numeric" value="<?= e(val('price_adult', $tour)) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="price_child">Giá trẻ em (đ)</label>
                        <input class="form-control" id="price_child" name="price_child" inputmode="numeric" value="<?= e(val('price_child', $tour)) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="transport">Phương tiện</label>
                        <input class="form-control" id="transport" name="transport" value="<?= e(val('transport', $tour)) ?>" placeholder="Xe limousine 9 chỗ, máy bay khứ hồi…" maxlength="80">
                    </div>
                </div>
            </section>
            <section class="panel panel--pad mb-4">
                <h2 class="panel-h">Ảnh bìa</h2>
                <?php if (!empty($tour['image'])): ?>
                    <img class="img-preview mb-2" src="<?= e(upload_url($tour['image'])) ?>" alt="Ảnh bìa hiện tại">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                        <label class="form-check-label" for="remove_image">Gỡ ảnh hiện tại</label>
                    </div>
                <?php endif; ?>
                <img class="img-preview mb-2 d-none" id="imagePreview" alt="Ảnh sắp tải lên">
                <input class="form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#imagePreview">
                <div class="form-text">JPG, PNG hoặc WebP, tối đa <?= (int) cfg('app.max_upload_mb', 3) ?> MB. Nên dùng ảnh ngang tỷ lệ 3:2.</div>
            </section>
            <section class="panel panel--pad">
                <h2 class="panel-h">Hiển thị</h2>
                <div class="mb-3">
                    <label class="form-label" for="status">Trạng thái</label>
                    <select class="form-select" id="status" name="status">
                        <?php foreach (PUBLISH_STATUS as $k => [$label]): ?>
                            <option value="<?= e($k) ?>" <?= val('status', $tour, 'draft') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" <?= val('is_featured', $tour) === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_featured">Hiện ở mục nổi bật trên trang chủ</label>
                </div>
                <button class="btn btn-primary w-100" type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo tour' ?></button>
            </section>
        </div>
    </div>
</form>
<?php admin_footer(); ?>
