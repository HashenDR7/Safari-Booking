<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_login();

$user = current_user($pdo);
$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$user || !$bookingId) {
    redirect('index.php');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT b.id, b.slot_id, b.people, b.status,
               p.id AS payment_id, p.payment_status
        FROM bookings b
        INNER JOIN payments p ON p.booking_id = b.id
        WHERE b.id = ? AND b.user_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$bookingId, $user['id']]);
    $booking = $stmt->fetch();

    if ($booking && $booking['status'] === 'pending'
        && $booking['payment_status'] === 'pending') {

        $stmt = $pdo->prepare("
            SELECT id FROM tour_slots WHERE id = ? FOR UPDATE
        ");
        $stmt->execute([$booking['slot_id']]);

        $stmt = $pdo->prepare("
            UPDATE tour_slots
            SET booked_count = GREATEST(booked_count - ?, 0)
            WHERE id = ?
        ");
        $stmt->execute([$booking['people'], $booking['slot_id']]);

        $stmt = $pdo->prepare("
            UPDATE bookings SET status = 'cancelled' WHERE id = ?
        ");
        $stmt->execute([$bookingId]);

        $stmt = $pdo->prepare("
            UPDATE payments SET payment_status = 'failed'
            WHERE id = ?
        ");
        $stmt->execute([$booking['payment_id']]);
    }

    $pdo->commit();

    if ($booking && $booking['status'] === 'pending' && $booking['payment_status'] === 'pending') {
        AppLogger::log('INFO', 'Booking cancelled after PayPal payment cancellation.', [
            'booking_id' => $bookingId
        ]);
    } else {
        AppLogger::log('INFO', 'Payment cancellation processed for unavailable or already processed booking.', [
            'booking_id' => $bookingId
        ]);
    }

} catch (Throwable $e) {
    AppLogger::log('ERROR', 'Payment cancellation handling failed.', [
        'exception' => get_class($e),
        'reason' => $e->getMessage(),
        'booking_id' => $bookingId
    ]);
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
}

$pageTitle = 'Payment Cancelled';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="alert alert-warning">
        <h2>Payment Cancelled</h2>
        <p>Your booking was not confirmed and no e-ticket was issued.</p>
        <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">
            Return to Homepage
        </a>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
