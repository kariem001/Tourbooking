<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
if (!is_post()) {
    redirect('tours.php');
}
csrf_verify();

$tourId  = (int) input('tour_id');
$rating  = (int) input('rating');
$comment = input('comment');
$tour    = fetch_one('SELECT id, slug FROM tours WHERE id = ?', [$tourId]);
if (!$tour) {
    abort(404);
}
$back = 'tour.php?slug=' . urlencode($tour['slug']) . '#reviews';

$done = (int) fetch_val(
    "SELECT COUNT(*) FROM bookings b JOIN departures d ON d.id = b.departure_id
     WHERE b.user_id = ? AND d.tour_id = ? AND b.status = 'completed'",
    [$user['id'], $tourId]
);
if ($done === 0) {
    flash('error', 'Chỉ khách đã hoàn thành chuyến đi mới đánh giá được tour này.');
    redirect($back);
}
if ($rating < 1 || $rating > 5 || mb_strlen($comment) < 10 || mb_strlen($comment) > 1000) {
    flash('error', 'Đánh giá cần từ 1 đến 5 sao và nhận xét dài 10 đến 1000 ký tự.');
    redirect($back);
}

$existing = fetch_val('SELECT id FROM reviews WHERE tour_id = ? AND user_id = ?', [$tourId, $user['id']]);
if ($existing) {
    q("UPDATE reviews SET rating = ?, comment = ?, status = 'pending', created_at = NOW() WHERE id = ?", [$rating, $comment, $existing]);
} else {
    q("INSERT INTO reviews (tour_id, user_id, rating, comment, status) VALUES (?, ?, ?, ?, 'pending')", [$tourId, $user['id'], $rating, $comment]);
}
app_log('info', 'Gửi đánh giá', ['tour' => $tourId, 'user' => (int) $user['id'], 'sao' => $rating]);
flash('success', 'Cảm ơn bạn. Đánh giá sẽ hiển thị sau khi nhân viên duyệt.');
redirect($back);
