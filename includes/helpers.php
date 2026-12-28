<?php
declare(strict_types=1);

const REGIONS = ['bac' => 'Miền Bắc', 'trung' => 'Miền Trung', 'nam' => 'Miền Nam'];
const ROLES = ['admin' => 'Quản trị viên', 'staff' => 'Nhân viên', 'customer' => 'Khách hàng'];
const BOOKING_STATUS = [
    'pending'   => ['Chờ xác nhận', 'warning'],
    'confirmed' => ['Đã xác nhận', 'success'],
    'cancelled' => ['Đã hủy', 'secondary'],
    'completed' => ['Hoàn thành', 'primary'],
];
const REVIEW_STATUS = [
    'pending'  => ['Chờ duyệt', 'warning'],
    'approved' => ['Đã duyệt', 'success'],
    'hidden'   => ['Đã ẩn', 'secondary'],
];
const PUBLISH_STATUS = [
    'draft'     => ['Bản nháp', 'secondary'],
    'published' => ['Đang hiển thị', 'success'],
];

/* ---------- cấu hình & đường dẫn ---------- */

function cfg(string $key, $default = null)
{
    $v = $GLOBALS['config'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) {
            return $default;
        }
        $v = $v[$k];
    }
    return $v;
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $set = cfg('app.base_path');
    if (is_string($set)) {
        return $base = rtrim($set, '/');
    }
    $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $root = str_replace('\\', '/', (string) realpath(ROOT_PATH));
    $base = ($doc !== '' && str_starts_with($root, $doc)) ? substr($root, strlen($doc)) : '';
    return $base = rtrim($base, '/');
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function upload_url(?string $file): ?string
{
    return $file ? url('uploads/' . rawurlencode($file)) : null;
}

function redirect(string $to): never
{
    $target = preg_match('~^https?://~', $to) ? $to : url($to);
    header('Location: ' . $target);
    exit;
}

function request_path(): string
{
    return (string) strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
}

/* ---------- request ---------- */

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function query_str(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function query_int(string $key, int $default = 0): int
{
    return (int) ($_GET[$key] ?? $default);
}

/** Giá trị cho ô nhập: ưu tiên dữ liệu vừa gửi lên, sau đó tới dữ liệu đang lưu. */
function val(string $key, ?array $row = null, string $default = ''): string
{
    if (is_post() && isset($_POST[$key]) && is_string($_POST[$key])) {
        return $_POST[$key];
    }
    return isset($row[$key]) ? (string) $row[$key] : $default;
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [403 => 'Không có quyền truy cập', 404 => 'Không tìm thấy trang', 419 => 'Phiên làm việc đã hết hạn', 500 => 'Có lỗi xảy ra'];
    $title  = $titles[$code] ?? 'Lỗi';
    require_once ROOT_PATH . '/includes/layout.php';
    site_header($title);
    echo '<main class="container py-5"><div class="col-lg-6">';
    echo '<p class="text-secondary mb-2">Mã lỗi ' . $code . '</p>';
    echo '<h1 class="display-title mb-3">' . e($title) . '</h1>';
    echo '<p class="mb-4">' . e($message ?: 'Trang bạn tìm không tồn tại hoặc bạn không có quyền xem.') . '</p>';
    echo '<a class="btn btn-primary" href="' . e(url()) . '">Về trang chủ</a>';
    echo '</div></main>';
    site_footer();
    exit;
}

/* ---------- flash & csrf ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_render(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $cls = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'][$f['type']] ?? 'info';
        $out .= '<div class="alert alert-' . $cls . ' alert-dismissible fade show" role="alert">'
            . e($f['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        app_log('warn', 'CSRF không khớp', ['path' => request_path()]);
        abort(419, 'Mã bảo vệ biểu mẫu không hợp lệ. Hãy tải lại trang rồi thử lại.');
    }
}

/* ---------- định dạng ---------- */

function money($n): string
{
    return number_format((float) $n, 0, ',', '.') . ' đ';
}

function fmt_date(?string $d): string
{
    return $d ? date('d/m/Y', strtotime($d)) : '';
}

function fmt_datetime(?string $d): string
{
    return $d ? date('H:i d/m/Y', strtotime($d)) : '';
}

function weekday_vi(string $d): string
{
    return ['', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ nhật'][(int) date('N', strtotime($d))];
}

function fmt_date_long(string $d): string
{
    return weekday_vi($d) . ', ' . fmt_date($d);
}

function duration_label(array $t): string
{
    $days = (int) $t['duration_days'];
    $nights = (int) $t['duration_nights'];
    return $nights > 0 ? "{$days} ngày {$nights} đêm" : "{$days} ngày";
}

function badge(array $map, string $key): string
{
    [$label, $color] = $map[$key] ?? [$key, 'secondary'];
    return '<span class="badge text-bg-' . $color . '">' . e($label) . '</span>';
}

function stars(float $rating): string
{
    $out = '<span class="stars" aria-label="' . e(number_format($rating, 1)) . ' trên 5 sao">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<i class="bi ' . ($rating >= $i - 0.25 ? 'bi-star-fill' : 'bi-star') . '"></i>';
    }
    return $out . '</span>';
}

/** Đoạn văn: tách theo dòng trống, escape an toàn. */
function paragraphs(string $text): string
{
    $out = '';
    foreach (preg_split('/\R{2,}/', trim($text)) as $p) {
        $p = trim($p);
        if ($p !== '') {
            $out .= '<p>' . nl2br(e($p)) . '</p>';
        }
    }
    return $out;
}

function text_lines(?string $text): array
{
    $lines = preg_split('/\R/', (string) $text) ?: [];
    return array_values(array_filter(array_map('trim', $lines), fn($l) => $l !== ''));
}

/** Mỗi dòng "Tiêu đề | Mô tả" là một ngày của lịch trình. */
function parse_itinerary(?string $text): array
{
    $days = [];
    foreach (text_lines($text) as $line) {
        $parts  = array_map('trim', explode('|', $line, 2));
        $days[] = ['title' => $parts[0], 'body' => $parts[1] ?? ''];
    }
    return $days;
}

function excerpt(string $text, int $len = 140): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    return mb_strlen($text) > $len ? rtrim(mb_substr($text, 0, $len - 1)) . '…' : $text;
}

/* ---------- slug ---------- */

function slugify(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $groups = [
        'a' => 'àáạảãâầấậẩẫăằắặẳẵ', 'e' => 'èéẹẻẽêềếệểễ', 'i' => 'ìíịỉĩ',
        'o' => 'òóọỏõôồốộổỗơờớợởỡ', 'u' => 'ùúụủũưừứựửữ', 'y' => 'ỳýỵỷỹ', 'd' => 'đ',
    ];
    $map = [];
    foreach ($groups as $plain => $chars) {
        foreach (mb_str_split($chars) as $ch) {
            $map[$ch] = $plain;
        }
    }
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-') ?: 'muc';
}

function unique_slug(string $table, string $base, int $ignoreId = 0): string
{
    $allowed = ['tours', 'destinations', 'posts'];
    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Bảng không hợp lệ');
    }
    $slug = $base = slugify($base);
    $i = 2;
    while (fetch_val("SELECT COUNT(*) FROM {$table} WHERE slug = ? AND id <> ?", [$slug, $ignoreId]) > 0) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

/* ---------- phân trang ---------- */

function paginate(int $total, int $per, int $page): array
{
    $pages = max(1, (int) ceil($total / max(1, $per)));
    $page  = min(max(1, $page), $pages);
    return ['total' => $total, 'per' => $per, 'page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per];
}

function pagination_html(array $pg): string
{
    if ($pg['pages'] <= 1) {
        return '';
    }
    $query = $_GET;
    unset($query['page']);
    $link = function (int $p) use ($query): string {
        return e(request_path() . '?' . http_build_query($query + ['page' => $p]));
    };
    $out = '<nav aria-label="Phân trang"><ul class="pagination mb-0">';
    $out .= '<li class="page-item' . ($pg['page'] <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . $link(max(1, $pg['page'] - 1)) . '" aria-label="Trang trước"><i class="bi bi-chevron-left"></i></a></li>';
    $from = max(1, $pg['page'] - 2);
    $to   = min($pg['pages'], $pg['page'] + 2);
    if ($from > 1) {
        $out .= '<li class="page-item"><a class="page-link" href="' . $link(1) . '">1</a></li>';
        if ($from > 2) {
            $out .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }
    for ($p = $from; $p <= $to; $p++) {
        $out .= '<li class="page-item' . ($p === $pg['page'] ? ' active' : '') . '"><a class="page-link" href="' . $link($p) . '">' . $p . '</a></li>';
    }
    if ($to < $pg['pages']) {
        if ($to < $pg['pages'] - 1) {
            $out .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        $out .= '<li class="page-item"><a class="page-link" href="' . $link($pg['pages']) . '">' . $pg['pages'] . '</a></li>';
    }
    $out .= '<li class="page-item' . ($pg['page'] >= $pg['pages'] ? ' disabled' : '') . '"><a class="page-link" href="' . $link(min($pg['pages'], $pg['page'] + 1)) . '" aria-label="Trang sau"><i class="bi bi-chevron-right"></i></a></li>';
    return $out . '</ul></nav>';
}

/* ---------- tải ảnh lên ---------- */

/** Trả về tên tệp mới, hoặc null nếu không chọn tệp. Ném RuntimeException nếu tệp không hợp lệ. */
function save_upload(string $field): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tải ảnh lên không thành công (mã lỗi ' . (int) $f['error'] . ').');
    }
    $maxMb = (int) cfg('app.max_upload_mb', 3);
    if ($f['size'] > $maxMb * 1024 * 1024) {
        throw new RuntimeException("Ảnh vượt quá {$maxMb} MB.");
    }
    $info = @getimagesize($f['tmp_name']);
    $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$info || !$ext) {
        throw new RuntimeException('Chỉ nhận ảnh JPG, PNG hoặc WebP.');
    }
    $dir = ROOT_PATH . '/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Không lưu được tệp ảnh. Kiểm tra quyền ghi của thư mục uploads.');
    }
    app_log('info', 'Tải ảnh lên', ['file' => $name, 'bytes' => (int) $f['size']]);
    return $name;
}

function delete_upload(?string $name): void
{
    if ($name) {
        $path = ROOT_PATH . '/uploads/' . basename($name);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/* ---------- kiểm tra dữ liệu ---------- */

function valid_phone(string $p): bool
{
    return (bool) preg_match('/^(0|\+84)[0-9\s.\-]{8,12}$/', $p);
}
