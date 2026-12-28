<?php
declare(strict_types=1);

/** Câu SELECT dùng chung cho danh sách tour: kèm điểm đến, ngày đi gần nhất và điểm đánh giá. */
function tour_select_sql(): string
{
    return "SELECT t.*, dst.name AS dest_name, dst.slug AS dest_slug, dst.region,
        (SELECT MIN(d.depart_date) FROM departures d WHERE d.tour_id = t.id AND d.depart_date >= CURDATE()) AS next_date,
        (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.tour_id = t.id AND r.status = 'approved') AS avg_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.tour_id = t.id AND r.status = 'approved') AS review_count
        FROM tours t JOIN destinations dst ON dst.id = t.destination_id";
}

/** @return array{0:string,1:array} mệnh đề WHERE và tham số cho bộ lọc tour phía khách */
function tour_filters(array $f): array
{
    $where  = ["t.status = 'published'"];
    $params = [];
    if (($f['q'] ?? '') !== '') {
        $where[]  = '(t.title LIKE ? OR t.summary LIKE ? OR dst.name LIKE ?)';
        $like     = '%' . $f['q'] . '%';
        array_push($params, $like, $like, $like);
    }
    if (isset(REGIONS[$f['region'] ?? ''])) {
        $where[]  = 'dst.region = ?';
        $params[] = $f['region'];
    }
    if (($f['dest'] ?? '') !== '') {
        $where[]  = 'dst.slug = ?';
        $params[] = $f['dest'];
    }
    switch ($f['days'] ?? '') {
        case '1':
            $where[] = 't.duration_days = 1';
            break;
        case '2-3':
            $where[] = 't.duration_days BETWEEN 2 AND 3';
            break;
        case '4+':
            $where[] = 't.duration_days >= 4';
            break;
    }
    if ((int) ($f['max_price'] ?? 0) > 0) {
        $where[]  = 't.price_adult <= ?';
        $params[] = (int) $f['max_price'];
    }
    if (preg_match('/^\d{4}-\d{2}$/', $f['month'] ?? '')) {
        $where[]  = 'EXISTS (SELECT 1 FROM departures dm WHERE dm.tour_id = t.id AND dm.depart_date >= CURDATE() AND DATE_FORMAT(dm.depart_date, \'%Y-%m\') = ?)';
        $params[] = $f['month'];
    }
    return [' WHERE ' . implode(' AND ', $where), $params];
}

function tour_order(string $sort): string
{
    return [
        'price_asc'  => 't.price_adult ASC',
        'price_desc' => 't.price_adult DESC',
        'rating'     => 'avg_rating IS NULL, avg_rating DESC, review_count DESC',
        'soon'       => 'next_date IS NULL, next_date ASC',
    ][$sort] ?? 't.is_featured DESC, next_date IS NULL, next_date ASC';
}

function count_tours(array $f): int
{
    [$where, $params] = tour_filters($f);
    return (int) fetch_val('SELECT COUNT(*) FROM tours t JOIN destinations dst ON dst.id = t.destination_id' . $where, $params);
}

function find_tours(array $f, int $limit, int $offset = 0, string $sort = ''): array
{
    [$where, $params] = tour_filters($f);
    return fetch_all(tour_select_sql() . $where . ' ORDER BY ' . tour_order($sort) . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset, $params);
}

/** Số chỗ đã giữ = tổng khách của các đơn chưa hủy. */
const SEATS_TAKEN_SQL = "COALESCE((SELECT SUM(b.adults + b.children) FROM bookings b WHERE b.departure_id = d.id AND b.status <> 'cancelled'), 0)";

function departures_for_tour(int $tourId, bool $futureOnly = true): array
{
    $sql = 'SELECT d.*, ' . SEATS_TAKEN_SQL . ' AS seats_taken, d.seats_total - ' . SEATS_TAKEN_SQL . ' AS seats_left
            FROM departures d WHERE d.tour_id = ?'
        . ($futureOnly ? ' AND d.depart_date > CURDATE()' : '')
        . ' ORDER BY d.depart_date ASC';
    return fetch_all($sql, [$tourId]);
}

function approved_reviews(int $tourId, int $limit = 20): array
{
    return fetch_all(
        "SELECT r.*, COALESCE(u.display_name, u.full_name) AS full_name FROM reviews r JOIN users u ON u.id = r.user_id
         WHERE r.tour_id = ? AND r.status = 'approved' ORDER BY r.created_at DESC LIMIT " . (int) $limit,
        [$tourId]
    );
}

function upcoming_departures(int $limit = 5): array
{
    return fetch_all(
        'SELECT d.id, d.depart_date, d.seats_total, ' . SEATS_TAKEN_SQL . ' AS seats_taken,
                d.seats_total - ' . SEATS_TAKEN_SQL . ' AS seats_left,
                t.title, t.slug, t.price_adult
         FROM departures d JOIN tours t ON t.id = d.tour_id
         WHERE t.status = \'published\' AND d.depart_date > CURDATE()
         ORDER BY d.depart_date ASC, t.title ASC LIMIT ' . (int) $limit
    );
}

function booking_code(): string
{
    return 'TB' . date('ymd') . strtoupper(bin2hex(random_bytes(2)));
}
