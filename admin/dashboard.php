<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require_admin();
$total = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='confirmed'")->fetchColumn();
$people = (int)$pdo->query("SELECT COALESCE(SUM(people),0) FROM bookings WHERE status='confirmed'")->fetchColumn();
$slots = (int)$pdo->query("SELECT COUNT(*) FROM tour_slots WHERE tour_date >= CURDATE() AND is_open=1")->fetchColumn();
$recent = $pdo->query("SELECT b.*, s.tour_type, s.tour_date FROM bookings b JOIN tour_slots s ON s.id=b.slot_id ORDER BY b.created_at DESC LIMIT 8")->fetchAll();
$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page"><div class="container"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><span class="eyebrow dark-eyebrow">MANAGEMENT</span><h1>Dashboard</h1><p class="text-secondary mb-0">Welcome, <?= e($_SESSION['admin_username'] ?? 'Admin') ?>.</p></div><div class="d-flex gap-2"><a class="btn btn-outline-dark" href="<?= e(url('admin/slots.php')) ?>">Manage dates</a><a class="btn btn-accent" href="<?= e(url('admin/bookings.php')) ?>">View bookings</a><a class="btn btn-outline-secondary" href="<?= e(url('admin/logout.php')) ?>">Logout</a></div></div>
<div class="row g-3 mb-4"><div class="col-md-4"><div class="metric"><span>Confirmed bookings</span><strong><?= $total ?></strong></div></div><div class="col-md-4"><div class="metric"><span>People booked</span><strong><?= $people ?></strong></div></div><div class="col-md-4"><div class="metric"><span>Upcoming open dates</span><strong><?= $slots ?></strong></div></div></div>
<div class="admin-table"><h4>Recent bookings</h4><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Reference</th><th>Customer</th><th>Tour</th><th>Date</th><th>People</th><th>Status</th></tr></thead><tbody><?php foreach ($recent as $b): ?><tr><td><?= e($b['booking_reference']) ?></td><td><?= e($b['customer_name']) ?></td><td><?= e(tour_label($b['tour_type'])) ?></td><td><?= e($b['tour_date']) ?></td><td><?= (int)$b['people'] ?></td><td><span class="badge text-bg-<?= $b['status']==='confirmed'?'success':'secondary' ?>"><?= e($b['status']) ?></span></td></tr><?php endforeach; ?><?php if (!$recent): ?><tr><td colspan="6" class="text-center text-secondary py-4">No bookings yet.</td></tr><?php endif; ?></tbody></table></div></div></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
