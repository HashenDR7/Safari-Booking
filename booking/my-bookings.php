<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_login();


$stmt = $pdo->prepare("
    SELECT
        b.id,
        b.booking_reference,
        b.people,
        b.status,
        b.created_at,
        tt.name AS tour_name,
        tt.slug AS tour_slug,
        s.tour_date,
        t.ticket_number,
        t.ticket_status,
        t.email_sent,
        p.payment_status,
        p.expires_at
    FROM bookings b
    INNER JOIN tour_slots s ON b.slot_id = s.id
    INNER JOIN tour_types tt ON tt.id = s.tour_type_id
    LEFT JOIN e_ticketst ON t.booking_id = b.id
    LEFT JOIN payments p ON p.id = (
        SELECT p2.id
        FROM payments p2
        WHERE p2.booking_id = b.id
        ORDER BY p2.id DESC
        LIMIT 1
    )
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");

AppLogger::log('INFO', 'My Bookings viewed.', ['user_id' => $_SESSION['user_id']]);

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
                        <th>Booking Status</th>
                        <th>Payment</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($bookings as $booking): ?>

                        <tr>

                            <td>
                                <?= e($booking['booking_reference']) ?>
                            </td>

                            <td>
                                <?= e($booking['tour_name']) ?>
                            </td>

                            <td>
                                <?= e($booking['tour_date']) ?>
                            </td>

                            <td>
                                <?= e($booking['people']) ?>
                            </td>

                            <td>
                                <?php
                                $expired = $booking['status'] === 'pending'
                                    && !empty($booking['expires_at'])
                                    && strtotime($booking['expires_at']) <= time();
                                ?>
                                <?php if ($expired): ?>
                                    <span class="badge bg-secondary">Expired</span>
                                <?php elseif ($booking['status'] === 'confirmed'): ?>
                                    <span class="badge bg-success">Confirmed</span>
                                <?php elseif ($booking['status'] === 'cancelled'): ?>
                                    <span class="badge bg-danger">Cancelled</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!empty($booking['payment_status'])): ?>
                                    <span><?= e(ucfirst($booking['payment_status'])) ?></span>
                                    <?php if (!empty($booking['expires_at'])): ?>
                                        <br><small>Reservation expires: <?= e($booking['expires_at']) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-secondary">Not available</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($booking['status'] === 'confirmed' && !empty($booking['ticket_number'])): ?>
                                    <a class="btn btn-sm btn-primary"
                                       href="<?= e(url('booking/generate-ticket.php?id=' . $booking['id'])) ?>">
                                        View Ticket
                                    </a>
                                <?php elseif ($booking['status'] === 'pending' && !$expired): ?>
                                    <a class="btn btn-sm btn-success"
                                       href="<?= e(url('payments/checkout.php?id=' . $booking['id'])) ?>">
                                        Pay Now
                                    </a>
                                <?php elseif ($expired): ?>
                                    <span class="text-secondary">Expired — reservation released</span>
                                    <br><a class="btn btn-sm btn-outline-primary mt-1" href="<?= e(url('index.php#booking')) ?>">Book Again</a>
                                <?php elseif ($booking['status'] === 'cancelled'): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('index.php#booking')) ?>">Book Again</a>
                                <?php else: ?>
                                    <span class="text-secondary">Ticket not available</span>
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
