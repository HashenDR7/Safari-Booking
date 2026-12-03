<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$tour = $_GET['tour'] ?? '';
$date = $_GET['date'] ?? '';

$allowedTours = [
    'whale_watching',
    'fishing',
    'river_safari'
];

if (!in_array($tour, $allowedTours, true)) {
    echo json_encode(['error' => 'Invalid activity.']);
    exit;
}

$dateObject = DateTime::createFromFormat('!Y-m-d', $date);

if (
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $date ||
    $date < date('Y-m-d')
) {
    echo json_encode(['error' => 'Invalid date.']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT capacity, booked_count, is_open
    FROM tour_slots
    WHERE tour_type = ? AND tour_date = ?
    LIMIT 1
");

$stmt->execute([$tour, $date]);

$slot = $stmt->fetch();

if (!$slot) {
    $available = 20;
    $isOpen = true;
} else {
    $available = (int)$slot['capacity'] -
                 (int)$slot['booked_count'];

    $isOpen = (bool)$slot['is_open'];
}

if (!$isOpen) {
    $available = 0;
}

echo json_encode([
    'available' => $available,
    'is_open' => $isOpen
]);
