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

    $stmt = $pdo->prepare("SELECT id, name, slug, price_per_person, currency FROM tour_types WHERE slug = ? AND is_active = 1 AND price_per_person > 0 LIMIT 1");
    $stmt->execute([$tour]);
    $tourRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tourRow) {
        throw new RuntimeException('Invalid or inactive tour.');
    }

    $tourId = (int)$tourRow['id'];
    $unitPrice = (float)$tourRow['price_per_person'];
    $tourCurrency = strtoupper((string)$tourRow['currency']);

    if ($unitPrice <= 0 || !preg_match('/^[A-Z]{3}$/', $tourCurrency)) {
        throw new RuntimeException('Invalid tour or safari price.');
    }

    $total = round($unitPrice * $people, 2);

    // Start database transaction
    $pdo->beginTransaction();

    // Lock the existing, scheduled slot for this tour.
    $stmt = $pdo->prepare("
        SELECT *
        FROM tour_slots
        WHERE tour_type_id = ?
          AND tour_date = ?
        FOR UPDATE
    ");

    $stmt->execute([$tourId, $date]);

    $slot = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$slot) {
        throw new RuntimeException('Tour slot not found.');
    }

    if (!(int)$slot['is_open']) {
        throw new RuntimeException('This tour is currently closed.');
    }

    $slotId = (int)$slot['id'];

    // Find and release expired unpaid reservations exactly once.
    $stmt = $pdo->prepare("
        SELECT b.id, b.people
        FROM bookings b
        WHERE b.slot_id = ?
          AND b.status = 'pending'
          AND EXISTS (
              SELECT 1
              FROM payments p
              WHERE p.booking_id = b.id
                AND p.expires_at < NOW()
                AND p.payment_status IN ('pending', 'processing')
          )
        FOR UPDATE
    ");

    $stmt->execute([$slotId]);
    $expiredBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($expiredBookings as $old) {
        $stmt = $pdo->prepare("SELECT id, people, status FROM bookings WHERE id = ? FOR UPDATE");
        $stmt->execute([(int)$old['id']]);
        $lockedBooking = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$lockedBooking || $lockedBooking['status'] !== 'pending') continue;

        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
        $stmt->execute([(int)$old['id']]);
        if ($stmt->rowCount() !== 1) continue;

        $peopleToRelease = (int)$lockedBooking['people'];
        if ((int)$slot['booked_count'] < $peopleToRelease) {
            throw new RuntimeException('Seat counter inconsistency detected for an expired reservation.');
        }

        $stmt = $pdo->prepare("UPDATE tour_slots SET booked_count = booked_count - ? WHERE id = ? AND booked_count >= ?");
        $stmt->execute([$peopleToRelease, $slotId, $peopleToRelease]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Could not release expired reservation seats safely.');
        }

        $slot['booked_count'] = (int)$slot['booked_count'] - $peopleToRelease;

        $stmt = $pdo->prepare("
            UPDATE payments
            SET payment_status = 'failed'
            WHERE booking_id = ?
              AND payment_status IN ('pending', 'processing')
        ");
        $stmt->execute([(int)$old['id']]);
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
          AND is_open = 1
          AND capacity - booked_count >= ?
    ");

    $stmt->execute([
        $people,
        $slotId,
        $people
    ]);
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('The remaining seats changed before reservation could be completed.');
    }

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
            ?, ?, ?, 'pending',
            DATE_ADD(NOW(), INTERVAL 20 MINUTE)
        )
    ");

    $stmt->execute([
        $bookingId,
        $total,
        $tourCurrency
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
