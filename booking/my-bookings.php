<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_login();

//$stmt = $pdo->prepare("
//    SELECT
//        b.id,
//        b.booking_reference,
//        b.people,
//        b.status,
//        b.created_at,
//        s.tour_type,
//        s.tour_date,
//        t.ticket_number,
//        t.ticket_status,
//        t.email_sent
//    FROM bookings b
//    INNER JOIN tour_slots s ON b.slot_id = s.id
//    INNER JOIN e_tickets t ON t.booking_id = b.id
//    WHERE b.user_id = ?
//    ORDER BY b.created_at DESC
//");

$stmt = $pdo->prepare("
    SELECT
        b.id,
        b.booking_reference,
        b.people,
        b.status,
        b.created_at,
        s.tour_type,
        s.tour_date,
        t.ticket_number,
        t.ticket_status,
        t.email_sent
    FROM bookings b
    INNER JOIN tour_slots s ON b.slot_id = s.id
    LEFT JOIN e_tickets t ON t.booking_id = b.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");

AppLogger::log("info","User Id: {$_SESSION['user_id']}");

$stmt->execute([$_SESSION['user_id']]);

$bookings = $stmt->fetchAll();

$pageTitle = 'My Bookings';

require __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">

    <h2 class="mb-4">My Bookings</h2>

    <?php if (!$bookings): ?>

        <div class="alert alert-info">
            You haven't made any bookings yet.

            <a href="<?= e(url('index.php#booking')) ?>">
                Book your first adventure.
            </a>
        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-bordered table-striped">

                <thead class="table-dark">
                    <tr>
                        <th>Booking Reference</th>
                        <th>Activity</th>
                        <th>Date</th>
                        <th>People</th>
                        <th>Status</th>
                        <th>E-Ticket</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($bookings as $booking): ?>

                        <tr>

                            <td>
                                <?= e($booking['booking_reference']) ?>
                            </td>

                            <td>
                                <?= e(tour_name($booking['tour_type'])) ?>
                            </td>

                            <td>
                                <?= e($booking['tour_date']) ?>
                            </td>

                            <td>
                                <?= e($booking['people']) ?>
                            </td>

                            <td>
                                <span class="badge bg-<?= $booking['status'] === 'confirmed' ? 'success' : 'secondary' ?>">
                                    <?= e(ucfirst($booking['status'])) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($booking['status'] === 'confirmed' && !empty($booking['ticket_number'])): ?>

                                    <a class="btn btn-sm btn-primary"
                                       href="<?= e(url('booking/generate-ticket.php?id=' . $booking['id'])) ?>">
                                        View Ticket
                                    </a>

                                <?php elseif ($booking['status'] === 'pending'): ?>

                                    <span class="text-warning">Payment Pending</span>

                                <?php elseif ($booking['status'] === 'cancelled'): ?>

                                    <span class="text-danger">Cancelled</span>

                                <?php else: ?>

                                    <span class="text-secondary">Ticket Not Available</span>

                                <?php endif; ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
