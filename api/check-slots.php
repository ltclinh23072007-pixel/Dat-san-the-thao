<?php
/**
 * SportBook — API kiểm tra trạng thái khung giờ trống theo ngày & sân
 */
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

$courtId = (int) get('court_id');
$date    = get('date', date('Y-m-d'));

if ($courtId <= 0 || !is_valid_booking_date($date)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Tham số court_id hoặc date không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$court = find_court($courtId);
if (!$court) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Không tìm thấy sân.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$bookedMap     = booked_slots_for_date($date, [$courtId]);
$courtBookings = $bookedMap[$courtId] ?? [];
$slots         = time_slots();
$isToday       = ($date === date('Y-m-d'));
$currentHour   = (int) date('G');

$result = [];
foreach ($slots as $slot) {
    $isBooked = slot_is_booked($courtBookings, $slot['start'], $slot['end']);
    $isPast   = $isToday && ($slot['hour'] <= $currentHour);
    $result[] = [
        'hour'      => $slot['hour'],
        'range'     => $slot['range'],
        'session'   => $slot['session'],
        'price'     => slot_price($court, $slot['start']),
        'available' => ($court['status'] === 'active') && !$isBooked && !$isPast,
        'status'    => $isBooked ? 'booked' : ($isPast ? 'past' : 'available'),
    ];
}

echo json_encode([
    'ok'       => true,
    'court_id' => $courtId,
    'date'     => $date,
    'slots'    => $result,
], JSON_UNESCAPED_UNICODE);
