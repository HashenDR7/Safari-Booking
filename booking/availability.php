<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$tour = $_GET['tour'] ?? '';
$date = $_GET['date'] ?? '';

$tourStmt = $pdo->prepare("SELECT id FROM tour_types WHERE slug = ? AND is_active = 1 AND price_per_person > 0 LIMIT 1");
$tourStmt->execute([$tour]);
$tourRow = $tourStmt->fetch();

if (!$tourRow) {
    AppLogger::log('WARNING', 'Booking availability check rejected: invalid or inactive activity.', []);
    echo json_encode(['error' => 'Invalid or inactive activity.']);
    exit;
}

$dateObject = DateTime::createFromFormat('!Y-m-d', $date);

if (
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $date ||
    $date < date('Y-m-d')
) {
    AppLogger::log('WARNING', 'Booking availability check rejected: invalid date.', []);
    echo json_encode(['error' => 'Invalid date.']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT capacity, booked_count, is_open
    FROM tour_slots
    WHERE tour_type_id = ? AND tour_date = ?
    LIMIT 1
");

$stmt->execute([(int)$tourRow['id'], $date]);

$slot = $stmt->fetch();

if (!$slot) {
    echo json_encode([
        'available' => 0,
        'is_open' => false,
        'scheduled' => false,
        'message' => 'No tour is scheduled for this date.'
    ]);
    exit;
}

$available = (int)$slot['capacity'] - (int)$slot['booked_count'];
$isOpen = (bool)$slot['is_open'];

if (!$isOpen) {
    AppLogger::log('INFO', 'Booking availability check found a closed tour slot.', [
        'tour' => $tour,
        'date' => $date
    ]);
    $available = 0;
}

echo json_encode([
    'available' => max(0, $available),
    'is_open' => $isOpen,
    'scheduled' => true,
    'message' => $isOpen
        ? max(0, $available) . ' seats available'
        : 'Bookings are closed for this date.'
]);
