<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $tour = (string)($_POST['tour'] ?? '');
        $date = (string)($_POST['date'] ?? '');
        $capacity = filter_var($_POST['capacity'] ?? null, FILTER_VALIDATE_INT);
        if (!in_array($tour, ['whale_watching', 'fishing', 'river_safari'], true) || !valid_date($date) || !$capacity || $capacity < 1 || $capacity > 20) {
            set_flash('danger', 'Enter a valid tour, future date and capacity from 1 to 20.');
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO tour_slots (tour_type, tour_date, capacity) VALUES (?, ?, ?)');
                $stmt->execute([$tour, $date, $capacity]);
                AppLogger::log('INFO', 'Admin created a tour slot.', [
                        'tour' => $tour,
                        'date' => $date,
                        'capacity' => $capacity
                ]);
                set_flash('success', 'Tour date added.');
            } catch (PDOException $e) {
                AppLogger::log('WARNING', 'Tour slot creation rejected: duplicate slot or database constraint failure.', [
                        'tour' => $tour,
                        'date' => $date,
                        'exception' => get_class($e)
                ]);
                set_flash('danger', 'This activity already has a slot on that date.');
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['slot_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE tour_slots SET is_open = 1 - is_open WHERE id = ? AND booked_count = 0');
        $stmt->execute([$id]);
        AppLogger::log(
                $stmt->rowCount() ? 'INFO' : 'WARNING',
                $stmt->rowCount() ? 'Admin updated tour slot availability.' : 'Admin slot availability update rejected: slot has existing bookings.',
                ['slot_id' => $id]
        );
        set_flash($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Slot availability updated.' : 'A slot with existing bookings cannot be closed this way.');
    }
    header('Location: ' . url('admin/slots.php'));
    exit;
}
$rows = $pdo->query("SELECT s.*, (s.capacity-s.booked_count) AS remaining FROM tour_slots s ORDER BY s.tour_date DESC LIMIT 200")->fetchAll();
$pageTitle = 'Manage tour dates';
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div><span class="eyebrow dark-eyebrow">MANAGEMENT</span>
                <h1>Tour dates & capacity</h1></div>
            <a class="btn btn-outline-dark" href="<?= e(url('admin/dashboard.php')) ?>">← Dashboard</a></div>
        <div class="admin-table mb-4"><h4>Add a tour date</h4>
            <form method="post" class="row g-3 align-items-end"><input type="hidden" name="csrf"
                                                                       value="<?= e(csrf_token()) ?>"><input
                        type="hidden" name="action" value="add">
                <div class="col-md-4"><label class="form-label">Activity</label><select class="form-select" name="tour"
                                                                                        required>
                        <option value="whale_watching">Whale Watching</option>
                        <option value="fishing">Fishing Trips</option>
                        <option value="river_safari">River Safari</option>
                    </select></div>
                <div class="col-md-3"><label class="form-label">Date</label><input class="form-control" type="date"
                                                                                   name="date"
                                                                                   min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-2"><label class="form-label">Capacity</label><input class="form-control"
                                                                                       type="number" name="capacity"
                                                                                       min="1" max="20" value="20"
                                                                                       required></div>
                <div class="col-md-3">
                    <button class="btn btn-accent w-100">Add date</button>
                </div>
            </form>
        </div>
        <div class="admin-table"><h4>Scheduled dates</h4>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                    <tr>
                        <th>Activity</th>
                        <th>Date</th>
                        <th>Capacity</th>
                        <th>Booked</th>
                        <th>Remaining</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody><?php foreach ($rows as $s): ?>
                        <tr>
                        <td><?= e(tour_label($s['tour_type'])) ?></td>
                        <td><?= e($s['tour_date']) ?></td>
                        <td><?= (int)$s['capacity'] ?></td>
                        <td><?= (int)$s['booked_count'] ?></td>
                        <td><?= (int)$s['remaining'] ?></td>
                        <td><?= $s['is_open'] ? 'Open' : 'Closed' ?></td>
                        <td><?php if ((int)$s['booked_count'] === 0): ?>
                                <form method="post"><input type="hidden" name="csrf"
                                                           value="<?= e(csrf_token()) ?>"><input type="hidden"
                                                                                                 name="action"
                                                                                                 value="toggle"><input
                                        type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
                                <button class="btn btn-sm btn-outline-secondary">Toggle</button></form><?php endif; ?>
                        </td></tr><?php endforeach; ?><?php if (!$rows): ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary">No dates created yet.</td>
                        </tr><?php endif; ?></tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
