<?php
// declare(strict_types=1);
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../config/paypal.php';

require_login();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf();

AppLogger::log('INFO', 'Booking request received.', [
    'tour' => trim((string)($_POST['tour'] ?? '')),
    'date' => trim((string)($_POST['date'] ?? ''))
]);

$user = current_user($pdo);

if (!$user) {
    redirect('account/login.php');
}

$tour = trim((string)($_POST['tour'] ?? ''));
$date = trim((string)($_POST['date'] ?? ''));

$people = filter_var(
    $_POST['people'] ?? null,
    FILTER_VALIDATE_INT
);

try {

    // Validate user
    if (empty($user['id']) || empty($user['email'])) {
        throw new RuntimeException('Invalid customer information.');
    }

    // Validate number of people
    if (
        $people === false ||
        $people === null ||
        $people < 1 ||
        $people > 20
    ) {
        throw new RuntimeException(
            'Please select between 1 and 20 people.'
        );
    }

    // Validate date
    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    if (
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $date ||
        $date < date('Y-m-d')
    ) {
        throw new RuntimeException(
            'Please select a valid booking date.'
        );
    }

    // Get tour price in LKR
    $unitPrice = (float)safari_price($tour);

    if ($unitPrice <= 0) {
        throw new RuntimeException('Invalid tour or safari price.');
    }

    // Calculate total in LKR
    $total = round($unitPrice * $people, 2);

    // Start database transaction
    $pdo->beginTransaction();

    // Create tour slot if it does not exist
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO tour_slots
        (tour_type, tour_date, capacity, booked_count)
        VALUES (?, ?, 20, 0)
    ");

    $stmt->execute([$tour, $date]);

    // Lock the selected slot
    $stmt = $pdo->prepare("
        SELECT *
        FROM tour_slots
        WHERE tour_type = ?
          AND tour_date = ?
        FOR UPDATE
    ");

    $stmt->execute([$tour, $date]);

    $slot = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$slot) {
        throw new RuntimeException('Tour slot not found.');
    }

    if (!(int)$slot['is_open']) {
        throw new RuntimeException('This tour is currently closed.');
    }

    $slotId = (int)$slot['id'];

    // Find expired unpaid bookings
    $stmt = $pdo->prepare("
        SELECT
            b.id,
            b.people,
            p.id AS payment_id
        FROM bookings b
        INNER JOIN payments p
            ON p.booking_id = b.id
        WHERE b.slot_id = ?
          AND b.status = 'pending'
          AND p.payment_status = 'pending'
          AND p.expires_at < NOW()
        FOR UPDATE
    ");

    $stmt->execute([$slotId]);

    $expiredBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Release expired seats
    foreach ($expiredBookings as $old) {

        $stmt = $pdo->prepare("
            UPDATE tour_slots
            SET booked_count =
                GREATEST(booked_count - ?, 0)
            WHERE id = ?
        ");

        $stmt->execute([
            (int)$old['people'],
            $slotId
        ]);

        $stmt = $pdo->prepare("
            UPDATE bookings
            SET status = 'cancelled'
            WHERE id = ?
        ");

        $stmt->execute([$old['id']]);

        $stmt = $pdo->prepare("
            UPDATE payments
            SET payment_status = 'failed'
            WHERE id = ?
        ");

        $stmt->execute([$old['payment_id']]);
    }

    // Refresh locked slot information
    $stmt = $pdo->prepare("
        SELECT *
        FROM tour_slots
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$slotId]);

    $slot = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$slot || !(int)$slot['is_open']) {
        throw new RuntimeException('This tour is currently unavailable.');
    }

    // Prevent duplicate active bookings
    $stmt = $pdo->prepare("
        SELECT id
        FROM bookings
        WHERE user_id = ?
          AND slot_id = ?
          AND status IN ('pending', 'confirmed')
        LIMIT 1
    ");

    $stmt->execute([
        $user['id'],
        $slotId
    ]);

    if ($stmt->fetch()) {
        throw new RuntimeException(
            'You already have a booking for this activity and date.'
        );
    }

    // Calculate available seats
    $available = (int)$slot['capacity'] -
                 (int)$slot['booked_count'];

    if ($available < 0) {
        throw new RuntimeException('Invalid seat availability.');
    }

    if ($people > $available) {
        throw new RuntimeException(
            "Only {$available} seats are available."
        );
    }

    // Generate unique booking reference
    $reference = 'SAF-' .
        strtoupper(bin2hex(random_bytes(5)));

    $customerName = trim(
        ($user['first_name'] ?? '') . ' ' .
        ($user['last_name'] ?? '')
    );

    // Insert booking
    $stmt = $pdo->prepare("
        INSERT INTO bookings (
            booking_reference,
            user_id,
            slot_id,
            customer_name,
            email,
            phone,
            people,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
    ");

    $stmt->execute([
        $reference,
        $user['id'],
        $slotId,
        $customerName,
        $user['email'],
        $user['phone'] ?? '',
        $people
    ]);

    $bookingId = (int)$pdo->lastInsertId();

    if ($bookingId <= 0) {
        throw new RuntimeException('Could not create booking.');
    }

    // Reserve seats
    $stmt = $pdo->prepare("
        UPDATE tour_slots
        SET booked_count = booked_count + ?
        WHERE id = ?
    ");

    $stmt->execute([
        $people,
        $slotId
    ]);

    // Save payment in Sri Lankan Rupees
    $stmt = $pdo->prepare("
        INSERT INTO payments (
            booking_id,
            amount,
            currency,
            payment_status,
            expires_at
        )
        VALUES (
            ?, ?, 'LKR', 'pending',
            DATE_ADD(NOW(), INTERVAL 20 MINUTE)
        )
    ");

    $stmt->execute([
        $bookingId,
        $total
    ]);

    // Commit transaction
    $pdo->commit();

    AppLogger::log('INFO', 'Booking created successfully.', [
        'booking_id' => $bookingId,
        'slot_id' => $slotId,
        'people' => $people
    ]);

    // Redirect to PayPal checkout
    redirect('payments/checkout.php?id=' . $bookingId);

} catch (Throwable $e) {

    AppLogger::log(
        $e instanceof RuntimeException ? 'WARNING' : 'ERROR',
        $e instanceof RuntimeException
            ? 'Booking request rejected or booking data invalid.'
            : 'Database operation failed while creating a booking.',
        [
            'exception' => get_class($e),
            'reason' => $e->getMessage(),
            'tour' => $tour,
            'date' => $date
        ]
    );

    // Roll back if something goes wrong
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Save error in PHP error log
    error_log(
        'Safari booking error: ' . $e->getMessage()
    );

    http_response_code(400);

    exit(e($e->getMessage()));
}
