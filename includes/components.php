<?php
declare(strict_types=1);

/** Khung ảnh bìa. Chưa có ảnh thì hiện khối màu theo miền kèm tên địa danh, không dùng ảnh minh họa giả. */
function cover(?string $image, string $label, string $region = 'bac', string $class = ''): string
{
    $url = upload_url($image);
    if ($url) {
        return '<div class="cover ' . e($class) . '"><img src="' . e($url) . '" alt="' . e($label) . '" loading="lazy"></div>';
    }
    return '<div class="cover cover-' . e($region) . ' ' . e($class) . '" role="img" aria-label="' . e($label) . '"><span>' . e($label) . '</span></div>';
}

function tour_link(array $t): string
{
    return url('tour.php?slug=' . rawurlencode($t['slug']));
}

/** Một tour dạng hàng ngang. */
function tour_row(array $t): string
{
    $link = e(tour_link($t));
    $rate = $t['avg_rating'] !== null
        ? stars((float) $t['avg_rating']) . ' <span class="text-secondary small">' . e($t['avg_rating']) . ' (' . (int) $t['review_count'] . ')</span>'
        : '<span class="text-secondary small">Chưa có đánh giá</span>';
    $next = $t['next_date']
        ? 'Khởi hành gần nhất ' . e(fmt_date($t['next_date']))
        : 'Chưa mở lịch khởi hành';
    return '<article class="tour-row">'
        . '<a class="tour-row__media" href="' . $link . '" tabindex="-1" aria-hidden="true">' . cover($t['image'], $t['dest_name'], $t['region']) . '</a>'
        . '<div class="tour-row__body">'
        . '<p class="tour-row__meta">' . e($t['dest_name']) . ' &middot; ' . e(duration_label($t)) . '</p>'
        . '<h3 class="tour-row__title"><a href="' . $link . '">' . e($t['title']) . '</a></h3>'
        . '<p class="tour-row__summary">' . e($t['summary']) . '</p>'
        . '<div class="tour-row__foot"><div><div>' . $rate . '</div><div class="text-secondary small">' . $next . '</div></div>'
        . '<div class="tour-row__price"><span>từ</span> ' . e(money($t['price_adult'])) . '</div></div>'
        . '</div></article>';
}

function empty_state(string $title, string $text, string $actionLabel = '', string $actionUrl = ''): string
{
    $btn = $actionLabel ? '<a class="btn btn-outline-dark" href="' . e($actionUrl) . '">' . e($actionLabel) . '</a>' : '';
    return '<div class="empty-state"><h3 class="h5">' . e($title) . '</h3><p class="text-secondary">' . e($text) . '</p>' . $btn . '</div>';
}

function seats_label(int $left): string
{
    if ($left <= 0) {
        return '<span class="seats seats-out">Hết chỗ</span>';
    }
    if ($left <= 4) {
        return '<span class="seats seats-low">Còn ' . $left . ' chỗ</span>';
    }
    return '<span class="seats">Còn ' . $left . ' chỗ</span>';
}
