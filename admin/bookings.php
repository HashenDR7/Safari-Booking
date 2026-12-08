<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require_admin();

$rows = $pdo->query("SELECT b.booking_reference, b.customer_name, b.email, b.phone, b.people, b.status, b.created_at, s.tour_date, tt.name AS tour_name, p.payment_status FROM bookings b JOIN tour_slots s ON s.id = b.slot_id JOIN tour_types tt ON tt.id = s.tour_type_id LEFT JOIN payments p ON p.id = (SELECT p2.id FROM payments p2 WHERE p2.booking_id = b.id ORDER BY p2.id DESC LIMIT 1) ORDER BY b.created_at DESC LIMIT 500")->fetchAll();

$pageTitle = 'Manage bookings';
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div><span class="eyebrow dark-eyebrow">MANAGEMENT</span><h1>Customer bookings</h1></div>
            <a class="btn btn-outline-dark" href="<?= e(url('admin/dashboard.php')) ?>">← Dashboard</a>
        </div>
        <div class="admin-table">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Booking reference</th><th>Customer</th><th>Tour type</th><th>Tour date</th><th>People</th><th>Booking status</th><th>Payment status</th><th>Booking date</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['booking_reference']) ?></td>
                            <td><?= e($row['customer_name']) ?><br><small><?= e($row['email']) ?></small></td>
                            <td><?= e($row['tour_name']) ?></td>
                            <td><?= e($row['tour_date']) ?></td>
                            <td><?= (int)$row['people'] ?></td>
                            <td><span class="badge rounded-pill text-bg-<?= $row['status'] === 'confirmed' ? 'success' : ($row['status'] === 'cancelled' ? 'danger' : 'warning') ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                            <td><?= e(ucfirst($row['payment_status'] ?? 'Not available')) ?></td>
                            <td><?= e($row['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-secondary py-4">No bookings yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
