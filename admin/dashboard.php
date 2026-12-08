<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require_admin();
$total = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='confirmed'")->fetchColumn();
$people = (int)$pdo->query("SELECT COALESCE(SUM(people),0) FROM bookings WHERE status='confirmed'")->fetchColumn();
$slots = (int)$pdo->query("SELECT COUNT(*) FROM tour_slots WHERE tour_date >= CURDATE() AND is_open=1")->fetchColumn();

// Filter tabs. The WHERE fragments are fixed strings; only the key comes from the URL and it is whitelisted below.
// CURDATE() uses the +05:30 session time zone set in config.php, so it matches $today further down.
$filters = [
        'all'       => ['label' => 'All',       'where' => '1=1'],
        'upcoming'  => ['label' => 'Upcoming',  'where' => "b.status <> 'cancelled' AND s.tour_date >= CURDATE()"],
        'past'      => ['label' => 'Past',      'where' => "b.status <> 'cancelled' AND s.tour_date < CURDATE()"],
        'cancelled' => ['label' => 'Cancelled', 'where' => "b.status = 'cancelled'"],
];
$filter = (string)filter_input(INPUT_GET, 'filter');
if (!isset($filters[$filter])) {
    $filter = 'all';
}

// One query gives the count shown on every tab
$row = $pdo->query("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(b.status <> 'cancelled' AND s.tour_date >= CURDATE()), 0) AS upcoming,
           COALESCE(SUM(b.status <> 'cancelled' AND s.tour_date < CURDATE()), 0) AS past,
           COALESCE(SUM(b.status = 'cancelled'), 0) AS cancelled
    FROM bookings b JOIN tour_slots s ON s.id = b.slot_id
")->fetch();
$counts = [
        'all'       => (int)$row['total'],
        'upcoming'  => (int)$row['upcoming'],
        'past'      => (int)$row['past'],
        'cancelled' => (int)$row['cancelled'],
];

// Pagination: 15 bookings per page, page number clamped to a valid range
$perPage = 15;
$totalBookings = $counts[$filter];
$totalPages = max(1, (int)ceil($totalBookings / $perPage));
$page = min(max(1, (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT)), $totalPages);
$offset = ($page - 1) * $perPage;

// Pagination links keep the active filter
$pageUrl = function (int $p) use ($filter): string {
    return '?' . http_build_query(['filter' => $filter, 'page' => $p]);
};

// b.id DESC keeps the order stable between pages when created_at values tie
$stmt = $pdo->prepare("SELECT b.*, s.tour_date, tt.name AS tour_name FROM bookings b JOIN tour_slots s ON s.id=b.slot_id JOIN tour_types tt ON tt.id=s.tour_type_id WHERE {$filters[$filter]['where']} ORDER BY b.created_at DESC, b.id DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$recent = $stmt->fetchAll();

// Badge colour per booking status (unknown statuses fall back to grey)
$statusBadges = ['confirmed' => 'success', 'pending' => 'warning', 'cancelled' => 'danger'];

// A booking is "past" once its tour date is before today (PHP timezone is Asia/Colombo, set in config.php)
$today = date('Y-m-d');

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
    <style>
        /* Past bookings: muted text, except the last cell so the status badge stays vivid */
        .admin-table .booking-past > td:not(:last-child) {
            color: var(--bs-secondary-color, #6c757d);
            opacity: .75;
        }

    </style>
    <section class="admin-page">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div><span class="eyebrow dark-eyebrow">MANAGEMENT</span>
                    <h1>Dashboard</h1>
                    <p class="text-secondary mb-0">Welcome, <?= e($_SESSION['admin_username'] ?? 'Admin') ?>.</p></div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-dark" href="<?= e(url('admin/dashboard.php')) ?>">Dashboard</a>
                    <a class="btn btn-outline-dark" href="<?= e(url('admin/tours.php')) ?>">Manage Tours</a>
                    <a class="btn btn-outline-dark" href="<?= e(url('admin/slots.php')) ?>">Manage Dates</a>
                    <a class="btn btn-accent" href="<?= e(url('admin/bookings.php')) ?>">Manage Bookings</a>
                    <a class="btn btn-outline-dark" href="<?= e(url('admin/customers.php')) ?>">Manage Customers</a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('admin/logout.php')) ?>">Logout</a>
                </div>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="metric"><span>Confirmed bookings</span><strong><?= $total ?></strong></div>
                </div>
                <div class="col-md-4">
                    <div class="metric"><span>People booked</span><strong><?= $people ?></strong></div>
                </div>
                <div class="col-md-4">
                    <div class="metric"><span>Upcoming open dates</span><strong><?= $slots ?></strong></div>
                </div>
            </div>
            <div class="admin-table mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div><h4 class="mb-1">Tour Management</h4><p class="text-secondary mb-0">Add, edit, activate or deactivate tour types.</p></div>
                <a class="btn btn-accent" href="<?= e(url('admin/tours.php')) ?>">Manage Tours</a>
            </div>
            <div class="admin-table"><h4>Recent bookings</h4>
                <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Booking filters">
                    <?php foreach ($filters as $key => $f): ?>
                        <a class="btn btn-sm <?= $key === $filter ? 'btn-accent' : 'btn-outline-dark' ?>"
                           href="?filter=<?= e($key) ?>"<?= $key === $filter ? ' aria-current="page"' : '' ?>>
                            <?= e($f['label']) ?>
                            <span class="badge rounded-pill text-bg-light border ms-1"><?= $counts[$key] ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Customer</th>
                            <th>Tour</th>
                            <th>Date</th>
                            <th>People</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody><?php foreach ($recent as $b): $isPast = $b['tour_date'] < $today; ?>
                        <tr<?= $isPast ? ' class="booking-past"' : '' ?>>
                            <td><?= e($b['booking_reference']) ?></td>
                            <td><?= e($b['customer_name']) ?></td>
                            <td><?= e($b['tour_name']) ?></td>
                            <td><?= e($b['tour_date']) ?><?php if ($isPast): ?> <span class="badge rounded-pill text-bg-light border fw-normal ms-1">Past</span><?php endif; ?></td>
                            <td><?= (int)$b['people'] ?></td>
                            <td>
                                <span class="badge rounded-pill px-3 text-bg-<?= $statusBadges[$b['status']] ?? 'secondary' ?>"><?= e(ucfirst($b['status'])) ?></span>
                            </td></tr><?php endforeach; ?><?php if (!$recent): ?>
                            <tr>
                            <td colspan="6" class="text-center text-secondary py-4"><?= $filter === 'all' ? 'No bookings yet.' : 'No ' . strtolower($filters[$filter]['label']) . ' bookings.' ?></td>
                            </tr><?php endif; ?></tbody>
                    </table>
                </div>
                <?php if ($totalPages > 1): ?>
                    <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" aria-label="Bookings pages">
                        <small class="text-secondary">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalBookings) ?> of <?= $totalBookings ?></small>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
                                <a class="page-link" href="<?= e($pageUrl($page - 1)) ?>"<?= $page <= 1 ? ' tabindex="-1" aria-disabled="true"' : '' ?>>Previous</a>
                            </li>
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item<?= $i === $page ? ' active' : '' ?>">
                                    <a class="page-link" href="<?= e($pageUrl($i)) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>">
                                <a class="page-link" href="<?= e($pageUrl($page + 1)) ?>"<?= $page >= $totalPages ? ' tabindex="-1" aria-disabled="true"' : '' ?>>Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/../includes/footer.php'; ?>