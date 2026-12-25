<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

/** Trang quản trị không nên bị lưu cache trình duyệt. */
header('Cache-Control: no-store');

function admin_menu(): array
{
    return [
        ['dashboard', 'Tổng quan', 'admin/index.php', 'bi-speedometer2'],
        ['bookings', 'Đơn đặt tour', 'admin/bookings.php', 'bi-receipt'],
        ['tours', 'Tour', 'admin/tours.php', 'bi-signpost-split'],
        ['destinations', 'Điểm đến', 'admin/destinations.php', 'bi-geo-alt'],
        ['posts', 'Bài viết', 'admin/posts.php', 'bi-journal-text'],
        ['reviews', 'Đánh giá', 'admin/reviews.php', 'bi-chat-square-text'],
        ['users', 'Người dùng', 'admin/users.php', 'bi-people'],
    ];
}

function admin_nav_html(string $active): string
{
    $pendingBookings = (int) fetch_val("SELECT COUNT(*) FROM bookings WHERE status = 'pending'");
    $pendingReviews  = (int) fetch_val("SELECT COUNT(*) FROM reviews WHERE status = 'pending'");
    $badges = ['bookings' => $pendingBookings, 'reviews' => $pendingReviews];
    $out = '<ul class="nav flex-column admin-nav">';
    foreach (admin_menu() as [$key, $label, $href, $icon]) {
        if (!can($key)) {
            continue;
        }
        $n = $badges[$key] ?? 0;
        $out .= '<li class="nav-item"><a class="nav-link' . ($active === $key ? ' active' : '') . '" href="' . e(url($href)) . '">'
            . '<i class="bi ' . $icon . '"></i><span>' . e($label) . '</span>'
            . ($n > 0 ? '<span class="badge rounded-pill text-bg-warning ms-auto">' . $n . '</span>' : '')
            . '</a></li>';
    }
    return $out . '</ul>';
}

function admin_header(string $title, string $active): void
{
    $user = current_user();
    $nav  = admin_nav_html($active);
    ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> · Quản trị <?= e(cfg('app.name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/admin.css')) ?>" rel="stylesheet">
</head>
<body class="admin">
<div class="admin-shell">
    <aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
        <div class="admin-brand">
            <a href="<?= e(url('admin/')) ?>" id="adminSidebarLabel"><?= e(cfg('app.name')) ?></a>
            <span>Quản trị</span>
            <button type="button" class="btn-close btn-close-white d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Đóng"></button>
        </div>
        <?= $nav ?>
        <div class="admin-sidebar__foot">
            <a class="nav-link" href="<?= e(url()) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i><span>Xem trang khách</span></a>
            <div class="admin-me">
                <strong><?= e($user['full_name']) ?></strong>
                <span><?= e(ROLES[$user['role']]) ?></span>
            </div>
            <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-light w-100" type="submit">Đăng xuất</button>
            </form>
        </div>
    </aside>
    <div class="admin-main">
        <div class="admin-topbar d-lg-none">
            <button class="btn btn-outline-dark btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar"><i class="bi bi-list"></i> Menu</button>
            <strong><?= e($title) ?></strong>
        </div>
        <main class="admin-content">
            <?= flash_render() ?>
<?php
}

function admin_footer(): void
{
    ?>
        </main>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" id="confirmForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="">
            <input type="hidden" name="id" value="">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="confirmTitle">Xác nhận</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body"><p class="mb-0" id="confirmText"></p></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Không, giữ lại</button>
                <button type="submit" class="btn btn-danger" id="confirmBtn">Xác nhận</button>
            </div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/admin.js')) ?>"></script>
</body>
</html>
<?php
}

/** Nút mở hộp thoại xác nhận cho thao tác nguy hiểm (xóa, ẩn...). */
function confirm_button(string $action, int $id, string $text, string $label = 'Xóa', string $class = 'btn-outline-danger', string $icon = 'bi-trash'): string
{
    return '<button type="button" class="btn btn-sm ' . $class . '" data-bs-toggle="modal" data-bs-target="#confirmModal"'
        . ' data-action="' . e($action) . '" data-id="' . $id . '" data-text="' . e($text) . '" data-label="' . e($label) . '"'
        . ' aria-label="' . e($label) . '"><i class="bi ' . $icon . '"></i></button>';
}

function page_title_bar(string $title, string $actionsHtml = ''): void
{
    echo '<div class="admin-title"><h1>' . e($title) . '</h1><div class="d-flex gap-2 flex-wrap">' . $actionsHtml . '</div></div>';
}

function form_errors(array $errors): void
{
    if ($errors) {
        echo '<div class="alert alert-danger"><ul class="mb-0 ps-3">';
        foreach ($errors as $err) {
            echo '<li>' . e($err) . '</li>';
        }
        echo '</ul></div>';
    }
}

/**
 * Đổi trạng thái đơn trong một giao dịch, có kiểm tra điều kiện.
 * @return array{0:bool,1:string} [thành công, thông báo]
 */
function set_booking_status(int $id, string $new, array $actor): array
{
    if (!isset(BOOKING_STATUS[$new])) {
        return [false, 'Trạng thái không hợp lệ.'];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $b = fetch_one(
            'SELECT b.id, b.code, b.status, b.adults, b.children, d.depart_date, d.seats_total, d.id AS dep_id
             FROM bookings b JOIN departures d ON d.id = b.departure_id WHERE b.id = ? FOR UPDATE',
            [$id]
        );
        if (!$b) {
            $pdo->rollBack();
            return [false, 'Không tìm thấy đơn.'];
        }
        if ($b['status'] === $new) {
            $pdo->rollBack();
            return [false, 'Đơn đã ở trạng thái này.'];
        }
        if ($new === 'completed' && strtotime($b['depart_date']) > strtotime('today')) {
            $pdo->rollBack();
            return [false, 'Chỉ đánh dấu hoàn thành từ ngày khởi hành trở đi.'];
        }
        if ($b['status'] === 'cancelled' && $new !== 'cancelled') {
            $taken = (int) fetch_val("SELECT COALESCE(SUM(adults + children), 0) FROM bookings WHERE departure_id = ? AND status <> 'cancelled' AND id <> ?", [$b['dep_id'], $id]);
            if ($taken + (int) $b['adults'] + (int) $b['children'] > (int) $b['seats_total']) {
                $pdo->rollBack();
                return [false, 'Chuyến này đã hết chỗ, không thể khôi phục đơn đã hủy.'];
            }
        }
        q('UPDATE bookings SET status = ? WHERE id = ?', [$new, $id]);
        $pdo->commit();
        app_log('info', 'Đổi trạng thái đơn', ['code' => $b['code'], 'tu' => $b['status'], 'sang' => $new, 'user' => (int) $actor['id']]);
        return [true, 'Đơn ' . $b['code'] . ' chuyển sang "' . BOOKING_STATUS[$new][0] . '".'];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

/** Chuyển lỗi ràng buộc khóa ngoại thành thông báo dễ hiểu. */
function is_fk_error(PDOException $ex): bool
{
    return ($ex->errorInfo[1] ?? 0) === 1451 || $ex->getCode() === '23000';
}
