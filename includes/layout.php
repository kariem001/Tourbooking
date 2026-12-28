<?php
declare(strict_types=1);

function site_header(string $title, string $nav = '', string $desc = ''): void
{
    $app  = cfg('app.name');
    $user = null;
    try {
        $user = current_user();
    } catch (Throwable $ex) {
        // Trang lỗi vẫn phải hiển thị được khi database chưa sẵn sàng.
    }
    $full  = $title !== '' ? $title . ' · ' . $app : $app;
    $items = ['tours' => ['Tour', 'tours.php'], 'destinations' => ['Điểm đến', 'destinations.php'], 'blog' => ['Cẩm nang', 'blog.php']];
    ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($full) ?></title>
    <?php if ($desc !== ''): ?><meta name="description" content="<?= e($desc) ?>"><?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/site.css')) ?>" rel="stylesheet">
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main">Bỏ qua điều hướng</a>
<header class="site-header">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand brand" href="<?= e(url()) ?>"><?= e($app) ?></a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu">
                <i class="bi bi-list fs-2"></i>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <?php foreach ($items as $key => [$label, $href]): ?>
                        <li class="nav-item"><a class="nav-link<?= $nav === $key ? ' active' : '' ?>" href="<?= e(url($href)) ?>"><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex align-items-lg-center flex-column flex-lg-row gap-2">
                    <?php if ($user): ?>
                        <div class="dropdown">
                            <button class="btn btn-link nav-user dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <?= e(shown_name($user)) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?= e(url('account.php')) ?>">Đơn đặt tour của tôi</a></li>
                                <li><a class="dropdown-item" href="<?= e(url('account.php?tab=profile')) ?>">Thông tin tài khoản</a></li>
                                <?php if (in_array($user['role'], ['admin', 'staff'], true)): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="<?= e(url('admin/')) ?>">Trang quản trị</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?>
                                        <button class="dropdown-item" type="submit">Đăng xuất</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="btn btn-link nav-user" href="<?= e(url('login.php')) ?>">Đăng nhập</a>
                        <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Tạo tài khoản</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>
<div class="container flash-zone"><?= flash_render() ?></div>
<?php
}

function site_footer(): void
{
    ?>
<footer class="site-footer">
    <div class="container">
        <div class="row gy-4">
            <div class="col-lg-5">
                <p class="brand brand-lg mb-2"><?= e(cfg('app.name')) ?></p>
                <p class="mb-0 footer-note">Tour trong nước cho nhóm nhỏ. Giá niêm yết theo từng khoản, nhân viên gọi xác nhận trước khi thu tiền.</p>
            </div>
            <div class="col-6 col-lg-3 offset-lg-1">
                <p class="footer-head">Khám phá</p>
                <ul class="list-unstyled mb-0">
                    <li><a href="<?= e(url('tours.php')) ?>">Tất cả tour</a></li>
                    <li><a href="<?= e(url('destinations.php')) ?>">Điểm đến</a></li>
                    <li><a href="<?= e(url('blog.php')) ?>">Cẩm nang</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <p class="footer-head">Liên hệ</p>
                <ul class="list-unstyled mb-0">
                    <li><?= e(cfg('app.hotline')) ?></li>
                    <li><?= e(cfg('app.email')) ?></li>
                    <li><?= e(cfg('app.address')) ?></li>
                    <li class="text-secondary"><?= e(cfg('app.office_hours')) ?></li>
                </ul>
            </div>
        </div>
        <p class="footer-legal mb-0">&copy; <?= date('Y') ?> <?= e(cfg('app.name')) ?>. Đồ án thực tập, dữ liệu trong hệ thống là dữ liệu mẫu.</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/site.js')) ?>"></script>
<script src="<?= e(asset('js/auto-images.js')) ?>"></script>
</body>
</html>
<?php
}
