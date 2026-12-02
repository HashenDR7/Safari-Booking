 <?php
// require __DIR__ . '/../config/config.php';
// require __DIR__ . '/../includes/functions.php';
// require_admin();
// if ($_SERVER['REQUEST_METHOD'] === 'POST') {
//     verify_csrf();
//     $id = (int)($_POST['booking_id'] ?? 0);
//     try {
//         $pdo->beginTransaction();
//         $q = $pdo->prepare("SELECT b.*, s.id AS sid FROM bookings b JOIN tour_slots s ON s.id=b.slot_id WHERE b.id=? FOR UPDATE");
//         $q->execute([$id]); $booking = $q->fetch();
//         if (!$booking || $booking['status'] !== 'confirmed') throw new RuntimeException('Booking is already cancelled or does not exist.');
//         $u = $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=?");
//         $u->execute([$id]);
//         $s = $pdo->prepare('UPDATE tour_slots SET booked_count = GREATEST(0, booked_count - ?) WHERE id=?');
//         $s->execute([(int)$booking['people'], $booking['sid']]);
//         $pdo->commit();
//         set_flash('success', 'Booking cancelled and seats restored.');
//     } catch (Throwable $e) {
//         if ($pdo->inTransaction()) $pdo->rollBack();
//         set_flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Could not cancel booking.');
//     }
//     header('Location: ' . url('admin/bookings.php')); exit;
// }
// $rows = $pdo->query("SELECT b.*, s.tour_type, s.tour_date FROM bookings b JOIN tour_slots s ON s.id=b.slot_id ORDER BY b.created_at DESC LIMIT 500")->fetchAll();
// $pageTitle = 'Manage bookings';
// require __DIR__ . '/../includes/header.php';
?>
 <!-- <section class="admin-page"><div class="container"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4"><div><span class="eyebrow dark-eyebrow">MANAGEMENT</span><h1>Customer bookings</h1></div><a class="btn btn-outline-dark" href="<?= e(url('admin/dashboard.php')) ?>">← Dashboard</a></div><div class="admin-table"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Reference</th><th>Customer</th><th>Contact</th><th>Tour</th><th>Date</th><th>People</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($rows as $b): ?><tr><td><?= e($b['booking_reference']) ?></td><td><?= e($b['customer_name']) ?></td><td><?= e($b['email']) ?><br><?= e($b['phone']) ?></td><td><?= e(tour_label($b['tour_type'])) ?></td><td><?= e($b['tour_date']) ?></td><td><?= (int)$b['people'] ?></td><td><span class="badge text-bg-<?= $b['status']==='confirmed'?'success':'secondary' ?>"><?= e($b['status']) ?></span></td><td><?php if ($b['status']==='confirmed'): ?><form method="post" onsubmit="return confirm('Cancel this booking and return its seats?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button class="btn btn-sm btn-outline-danger">Cancel</button></form><?php endif; ?></td></tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="8" class="text-center text-secondary py-4">No bookings yet.</td></tr><?php endif; ?></tbody></table></div></div></div></section> --> 
<?php require __DIR__ . '/../includes/footer.php'; ?> 
