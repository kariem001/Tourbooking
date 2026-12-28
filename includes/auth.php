<?php
declare(strict_types=1);

const MAX_FAILED_LOGINS = 5;
const LOCK_MINUTES = 10;

const USERNAME_PATTERN = '/^[a-z0-9_.]{3,30}$/D';
const USERNAME_HINT = '3–30 ký tự: chữ không dấu, số, dấu chấm hoặc gạch dưới.';

/** Trả về thông báo lỗi, hoặc null nếu dùng được. Để trống là hợp lệ. */
function username_error(string $username, int $ignoreId = 0): ?string
{
    if ($username === '') {
        return null;
    }
    if (!preg_match(USERNAME_PATTERN, $username)) {
        return 'Username cần ' . USERNAME_HINT;
    }
    if ((int) fetch_val('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$username, $ignoreId]) > 0) {
        return 'Username này đã có người dùng.';
    }
    return null;
}

/** Quyền theo vai trò. admin có tất cả; nhân viên không xóa dữ liệu, không quản lý người dùng. */
const PERMISSIONS = [
    'admin' => ['*'],
    'staff' => ['dashboard', 'tours', 'destinations', 'posts', 'bookings', 'reviews'],
];

function current_user(): ?array
{
    static $cache = [];
    $uid = (int) ($_SESSION['uid'] ?? 0);
    if ($uid === 0) {
        return null;
    }
    if (!array_key_exists($uid, $cache)) {
        $u = fetch_one('SELECT * FROM users WHERE id = ?', [$uid]);
        if (!$u || !(int) $u['is_active']) {
            $u = null;
            unset($_SESSION['uid']);
        }
        if ($u) {
            unset($u['password_hash']);
        }
        $cache[$uid] = $u;
    }
    return $cache[$uid];
}

/** Tên hiển thị trên web; chưa đặt thì dùng họ và tên. */
function shown_name(array $u): string
{
    return (string) (($u['display_name'] ?? '') ?: $u['full_name']);
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    q('UPDATE users SET last_login_at = NOW(), failed_logins = 0, locked_until = NULL WHERE id = ?', [(int) $u['id']]);
    app_log('info', 'Đăng nhập', ['user' => (int) $u['id'], 'role' => $u['role']]);
}

function logout_user(): void
{
    $id = $_SESSION['uid'] ?? null;
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    app_log('info', 'Đăng xuất', ['user' => $id]);
}

/**
 * Thử đăng nhập. Trả về [user|null, thông báo lỗi|null].
 * Khóa tạm tài khoản sau nhiều lần sai liên tiếp.
 */
function attempt_login(string $login, string $password): array
{
    // Có @ thì là email, không thì là username (username không được chứa @).
    $column = str_contains($login, '@') ? 'email' : 'username';
    $u = fetch_one("SELECT * FROM users WHERE {$column} = ?", [$login]);
    if (!$u) {
        app_log('warn', 'Đăng nhập sai: tài khoản không tồn tại', ['login' => $login]);
        return [null, 'Email/username hoặc mật khẩu không đúng.'];
    }
    if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
        $left = (int) ceil((strtotime($u['locked_until']) - time()) / 60);
        return [null, "Tài khoản tạm khóa do nhập sai nhiều lần. Thử lại sau {$left} phút."];
    }
    if (!password_verify($password, $u['password_hash'])) {
        $fails = (int) $u['failed_logins'] + 1;
        if ($fails >= MAX_FAILED_LOGINS) {
            q('UPDATE users SET failed_logins = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . LOCK_MINUTES . ' MINUTE) WHERE id = ?', [$u['id']]);
            app_log('warn', 'Khóa tạm tài khoản', ['user' => (int) $u['id']]);
        } else {
            q('UPDATE users SET failed_logins = ? WHERE id = ?', [$fails, $u['id']]);
        }
        app_log('warn', 'Đăng nhập sai mật khẩu', ['user' => (int) $u['id'], 'lan' => $fails]);
        return [null, 'Email/username hoặc mật khẩu không đúng.'];
    }
    if (!(int) $u['is_active']) {
        return [null, 'Tài khoản đã bị vô hiệu hóa. Vui lòng liên hệ quản trị viên.'];
    }
    return [$u, null];
}

function can(string $perm): bool
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    $list = PERMISSIONS[$u['role']] ?? [];
    return in_array('*', $list, true) || in_array($perm, $list, true);
}

function is_staff(): bool
{
    $u = current_user();
    return $u && in_array($u['role'], ['admin', 'staff'], true);
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php?next=' . urlencode(request_path() . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')));
    }
    return $u;
}

/** Dùng ở đầu mỗi trang quản trị. */
function require_can(string $perm): array
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'Vui lòng đăng nhập bằng tài khoản quản trị.');
        redirect('login.php?next=' . urlencode(request_path()));
    }
    if (!can($perm)) {
        app_log('warn', 'Truy cập bị từ chối', ['user' => (int) $u['id'], 'perm' => $perm, 'path' => request_path()]);
        abort(403, 'Tài khoản của bạn không có quyền với mục này.');
    }
    return $u;
}

/** Chỉ cho phép chuyển hướng về đường dẫn nội bộ. */
function safe_next(?string $next): string
{
    $next = (string) $next;
    $base = base_path();
    if ($next !== '' && $next[0] === '/' && !str_starts_with($next, '//') && !str_contains($next, '\\')
        && ($base === '' || str_starts_with($next, $base . '/'))) {
        return $next;
    }
    return url();
}
