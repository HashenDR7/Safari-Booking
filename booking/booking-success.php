<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_login();

$bookingId = $_SESSION['last_booking_id'] ?? null;

if (!$bookingId) {
    redirect('booking/my-bookings.php');
}

$stmt = $pdo->prepare("
    SELECT
        b.id,
        b.booking_reference,
        b.customer_name,
        b.email,
        b.people,
        b.status,
        tt.name AS tour_name,
        s.tour_date,
        t.ticket_number,
        t.email_sent
    FROM bookings b
    INNER JOIN tour_slots s ON b.slot_id = s.id
    INNER JOIN tour_types tt ON tt.id = s.tour_type_id
    INNER JOIN e_ticketst ON t.booking_id = b.id
    WHERE b.id = ? AND b.user_id = ?
    LIMIT 1
");

$stmt->execute([$bookingId, $_SESSION['user_id']]);

$booking = $stmt->fetch();

unset($_SESSION['last_booking_id']);

if (!$booking) {
    AppLogger::log('WARNING', 'Booking success page could not find the confirmed booking.', [
        'booking_id' => $bookingId
    ]);
    redirect('booking/my-bookings.php');
}

$pageTitle = 'Booking Successful';

require __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">

    <div class="card shadow-sm mx-auto" style="max-width: 650px;">

        <div class="card-body text-center p-5">

            <div class="display-4 text-success">✓</div>

            <h2 class="mt-3">Booking Successful!</h2>

            <p class="text-secondary">
                Thank you for booking with Ocean & River Adventures.
            </p>

            <hr>

            <h5>Booking Details</h5>

            <p>
                <strong>Booking Reference:</strong><br>
                <?= e($booking['booking_reference']) ?>
            </p>

            <p>
                <strong>Ticket Number:</strong><br>
                <?= e($booking['ticket_number']) ?>
            </p>

            <p>
                <strong>Customer:</strong><br>
                <?= e($booking['customer_name']) ?>
            </p>

            <p>
                <strong>Activity:</strong><br>
                <?= e($booking['tour_name']) ?>
            </p>

            <p>
                <strong>Travel Date:</strong><br>
                <?= e($booking['tour_date']) ?>
            </p>

            <p>
                <strong>Number of People:</strong><br>
                <?= e($booking['people']) ?>
            </p>

            <?php if ($booking['email_sent']): ?>

                <div class="alert alert-success">
                    Booking confirmation email sent to
                    <?= e($booking['email']) ?>.
                </div>

            <?php else: ?>

                <div class="alert alert-warning">
                    Your booking is confirmed, but the email could not
                    be sent. You can still view your ticket online.
                </div>

            <?php endif; ?>

            <a class="btn btn-primary"
               href="<?= e(url('booking/generate-ticket.php?id=' . $booking['id'])) ?>">
                View E-Ticket
            </a>

            <a class="btn btn-outline-secondary"
               href="<?= e(url('booking/my-bookings.php')) ?>">
                My Bookings
            </a>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
