<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_login();

$user = current_user($pdo);
$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$user || !$bookingId) redirect('index.php');

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT b.id, b.slot_id, b.people, b.status FROM bookings b WHERE b.id = ? AND b.user_id = ? FOR UPDATE");
    $stmt->execute([$bookingId, $user['id']]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) throw new RuntimeException('Booking not found or access denied.');

    $stmt = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC FOR UPDATE");
    $stmt->execute([$bookingId]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $expired = false;
    foreach ($payments as $payment) {
        if (!empty($payment['expires_at']) && strtotime($payment['expires_at']) <= time()) $expired = true;
    }

    if ($booking['status'] === 'pending' && $expired) {
        $stmt = $pdo->prepare("SELECT id FROM tour_slots WHERE id = ? FOR UPDATE");
        $stmt->execute([$booking['slot_id']]);

        $stmt = $pdo->prepare("UPDATE tour_slots SET booked_count = GREATEST(booked_count - ?, 0) WHERE id = ?");
        $stmt->execute([(int)$booking['people'], (int)$booking['slot_id']]);

        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
        $stmt->execute([$bookingId]);

        $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'failed' WHERE booking_id = ? AND payment_status IN ('pending', 'processing')");
        $stmt->execute([$bookingId]);
    } elseif ($booking['status'] === 'pending') {
        $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'cancelled' WHERE booking_id = ? AND payment_status IN ('pending', 'processing')");
        $stmt->execute([$bookingId]);
    }

    $pdo->commit();
    AppLogger::log('INFO', 'PayPal checkout cancellation recorded.', [
        'booking_id' => $bookingId,
        'reservation_expired' => $expired
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    AppLogger::log('ERROR', 'Payment cancellation handling failed.', [
        'exception' => get_class($e),
        'reason' => $e->getMessage(),
        'booking_id' => $bookingId
    ]);
}

$pageTitle = 'Payment Cancelled';
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
    <div class="alert alert-warning">
        <h2>Payment Cancelled</h2>
        <p>Your booking remains pending for the rest of its reservation period. You can retry payment from My Bookings.</p>
        <a class="btn btn-primary" href="<?= e(url('booking/my-bookings.php')) ?>">My Bookings</a>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
