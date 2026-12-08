<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_login();

$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$bookingId) {
    redirect('booking/my-bookings.php');
}

$stmt = $pdo->prepare("
    SELECT
        b.id,
        b.booking_reference,
        b.customer_name,
        b.email,
        b.phone,
        b.people,
        b.status,
        tt.name AS tour_name,
        s.tour_date,
        t.ticket_number,
        t.ticket_status
    FROM bookings b
    INNER JOIN tour_slots s ON b.slot_id = s.id
    INNER JOIN tour_types tt ON tt.id = s.tour_type_id
    INNER JOIN e_ticketst ON t.booking_id = b.id
    WHERE b.id = ? AND b.user_id = ?
    LIMIT 1
");

$stmt->execute([
    $bookingId,
    $_SESSION['user_id']
]);

$ticket = $stmt->fetch();

if (!$ticket) {
    AppLogger::log('WARNING', 'E-ticket access denied or ticket not found.', [
        'booking_id' => $bookingId
    ]);
    http_response_code(404);
    exit('Ticket not found.');
}

$pageTitle = 'My E-Ticket';

require __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">

    <div class="card shadow mx-auto" style="max-width: 650px;">

        <div class="card-header bg-primary text-white text-center p-4">

            <h2>OCEAN & RIVER ADVENTURES</h2>

            <p class="mb-0">OFFICIAL E-TICKET</p>

        </div>

        <div class="card-body p-4">

            <div class="text-center mb-4">

                <h3><?= e($ticket['tour_name']) ?></h3>

                <span class="badge bg-success">
                    <?= e(strtoupper($ticket['ticket_status'])) ?>
                </span>

            </div>

            <hr>

            <div class="row mb-3">

                <div class="col-6">
                    <strong>Ticket Number</strong>
                    <p><?= e($ticket['ticket_number']) ?></p>
                </div>

                <div class="col-6">
                    <strong>Booking Reference</strong>
                    <p><?= e($ticket['booking_reference']) ?></p>
                </div>

                <div class="col-6">
                    <strong>Customer Name</strong>
                    <p><?= e($ticket['customer_name']) ?></p>
                </div>

                <div class="col-6">
                    <strong>Email</strong>
                    <p><?= e($ticket['email']) ?></p>
                </div>

                <div class="col-6">
                    <strong>Travel Date</strong>
                    <p><?= e($ticket['tour_date']) ?></p>
                </div>

                <div class="col-6">
                    <strong>Number of People</strong>
                    <p><?= e($ticket['people']) ?></p>
                </div>

                <div class="col-6">
                    <strong>Phone Number</strong>
                    <p><?= e($ticket['phone'] ?? 'Not provided') ?></p>
                </div>

                <div class="col-6">
                    <strong>Booking Status</strong>
                    <p><?= e(ucfirst($ticket['status'])) ?></p>
                </div>

            </div>

            <hr>

            <p class="text-center text-secondary">
                Please present this ticket when you arrive for your activity.
            </p>

            <div class="text-center mt-4 no-print">

                <button class="btn btn-primary"
                        onclick="window.print()">
                    Print / Save as PDF
                </button>

                <a class="btn btn-outline-secondary"
                   href="<?= e(url('booking/my-bookings.php')) ?>">
                    Back to My Bookings
                </a>

            </div>

        </div>

    </div>

</div>

<style>
@media print {
    nav, footer, .no-print {
        display: none !important;
    }

    body {
        background: white !important;
    }

    .card {
        box-shadow: none !important;
        border: 1px solid #333 !important;
    }
}
</style>

<?php require __DIR__ . '/../includes/footer.php'; ?>
