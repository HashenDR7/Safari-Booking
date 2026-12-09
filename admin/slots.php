<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';

require_admin();

/*
|--------------------------------------------------------------------------
| Helper: validate YYYY-MM-DD dates
|--------------------------------------------------------------------------
*/
$isValidDate = static function (string $date): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $parts = explode('-', $date);

    return checkdate(
            (int) $parts[1],
            (int) $parts[2],
            (int) $parts[0]
    );
};

/*
|--------------------------------------------------------------------------
| Tours for the Add Date form
|--------------------------------------------------------------------------
*/
$activeTours = $pdo->query("
    SELECT id, name, slug, default_capacity
    FROM tour_types
    WHERE is_active = 1
      AND price_per_person > 0
    ORDER BY name ASC
")->fetchAll();

/*
|--------------------------------------------------------------------------
| Handle POST actions
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Add a scheduled date
    |--------------------------------------------------------------------------
    */
    if ($action === 'add') {
        $tourId = filter_var(
                $_POST['tour_id'] ?? null,
                FILTER_VALIDATE_INT
        );

        $date = trim((string) ($_POST['date'] ?? ''));

        $capacity = filter_var(
                $_POST['capacity'] ?? null,
                FILTER_VALIDATE_INT
        );

        $stmt = $pdo->prepare("
            SELECT id
            FROM tour_types
            WHERE id = ?
              AND is_active = 1
              AND price_per_person > 0
            LIMIT 1
        ");

        $stmt->execute([$tourId ?: 0]);
        $activeTour = $stmt->fetch();

        if (
                !$activeTour ||
                !$isValidDate($date) ||
                !$capacity ||
                $capacity < 1 ||
                $capacity > 20 ||
                $date < date('Y-m-d')
        ) {
            set_flash(
                    'danger',
                    'Enter a valid active tour, a valid future date and capacity from 1 to 20.'
            );
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO tour_slots
                        (tour_type_id, tour_date, capacity)
                    VALUES (?, ?, ?)
                ");

                $stmt->execute([
                        (int) $tourId,
                        $date,
                        $capacity
                ]);

                AppLogger::log('INFO', 'Admin created a tour slot.', [
                        'tour_id' => (int) $tourId,
                        'date' => $date,
                        'capacity' => $capacity
                ]);

                set_flash('success', 'Tour date added successfully.');

            } catch (PDOException $e) {
                AppLogger::log(
                        'WARNING',
                        'Tour slot creation failed.',
                        [
                                'tour_id' => (int) $tourId,
                                'date' => $date,
                                'exception' => get_class($e)
                        ]
                );

                if ($e->getCode() === '23000') {
                    set_flash(
                            'danger',
                            'This activity already has a scheduled date.'
                    );
                } else {
                    set_flash(
                            'danger',
                            'Unable to create the tour date. Please try again.'
                    );
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Open or close a scheduled date
    |--------------------------------------------------------------------------
    */
    elseif ($action === 'toggle') {
        $slotId = filter_var(
                $_POST['slot_id'] ?? null,
                FILTER_VALIDATE_INT
        );

        $newStatus = filter_var(
                $_POST['new_status'] ?? null,
                FILTER_VALIDATE_INT
        );

        if (
                !$slotId ||
                !in_array($newStatus, [0, 1], true)
        ) {
            set_flash('danger', 'Invalid slot availability request.');
        } else {
            $stmt = $pdo->prepare("
                UPDATE tour_slots
                SET is_open = ?
                WHERE id = ?
                  AND booked_count = 0
                  AND is_open <> ?
            ");

            $stmt->execute([
                    $newStatus,
                    $slotId,
                    $newStatus
            ]);

            if ($stmt->rowCount() > 0) {
                AppLogger::log(
                        'INFO',
                        'Admin updated tour slot availability.',
                        [
                                'slot_id' => $slotId,
                                'is_open' => $newStatus
                        ]
                );

                set_flash(
                        'success',
                        $newStatus
                                ? 'Tour date opened successfully.'
                                : 'Tour date closed successfully.'
                );
            } else {
                set_flash(
                        'warning',
                        'Availability was not changed. The slot may have bookings or may already have this status.'
                );
            }
        }
    }

    else {
        set_flash('danger', 'Invalid action.');
    }

    header('Location: ' . url('admin/slots.php'));
    exit;
}

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/

// Tour filter: all, or a specific tour ID.
$filterTour = filter_var(
        $_GET['tour'] ?? 'all',
        FILTER_VALIDATE_INT
);

$filterTour = $filterTour !== false && $filterTour > 0
        ? $filterTour
        : 'all';

// Date range filters.
$filterFrom = trim((string) ($_GET['from'] ?? ''));
$filterTo = trim((string) ($_GET['to'] ?? ''));

if (!$isValidDate($filterFrom)) {
    $filterFrom = '';
}

if (!$isValidDate($filterTo)) {
    $filterTo = '';
}

// Prevent an invalid date range.
if (
        $filterFrom !== '' &&
        $filterTo !== '' &&
        $filterFrom > $filterTo
) {
    $filterFrom = '';
    $filterTo = '';
}

// Availability filter.
$filterAvailability = $_GET['availability'] ?? 'all';

if (!in_array($filterAvailability, ['all', 'open', 'closed'], true)) {
    $filterAvailability = 'all';
}

// Booking filter.
$filterBookings = $_GET['bookings'] ?? 'all';

if (!in_array($filterBookings, ['all', 'available', 'full', 'booked'], true)) {
    $filterBookings = 'all';
}

/*
|--------------------------------------------------------------------------
| Build the filtered SQL query
|--------------------------------------------------------------------------
*/
$where = [];
$params = [];

if ($filterTour !== 'all') {
    $where[] = 's.tour_type_id = ?';
    $params[] = $filterTour;
}

if ($filterFrom !== '') {
    $where[] = 's.tour_date >= ?';
    $params[] = $filterFrom;
}

if ($filterTo !== '') {
    $where[] = 's.tour_date <= ?';
    $params[] = $filterTo;
}

if ($filterAvailability === 'open') {
    $where[] = 's.is_open = 1';
} elseif ($filterAvailability === 'closed') {
    $where[] = 's.is_open = 0';
}

if ($filterBookings === 'available') {
    $where[] = 's.booked_count < s.capacity';
} elseif ($filterBookings === 'full') {
    $where[] = 's.booked_count >= s.capacity';
} elseif ($filterBookings === 'booked') {
    $where[] = 's.booked_count > 0';
}

$whereSql = $where
        ? 'WHERE ' . implode(' AND ', $where)
        : '';

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/
$perPage = 15;

$currentPage = filter_var(
        $_GET['page'] ?? 1,
        FILTER_VALIDATE_INT
);

$currentPage = $currentPage && $currentPage > 0
        ? $currentPage
        : 1;

// Count matching records.
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM tour_slots s
    INNER JOIN tour_types tt ON tt.id = s.tour_type_id
    $whereSql
");

$countStmt->execute($params);

$totalRows = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalRows / $perPage));

$currentPage = min($currentPage, $totalPages);

$offset = ($currentPage - 1) * $perPage;

/*
|--------------------------------------------------------------------------
| Fetch scheduled dates
|--------------------------------------------------------------------------
*/
$sql = "
    SELECT
        s.id,
        s.tour_type_id,
        s.tour_date,
        s.capacity,
        s.booked_count,
        s.is_open,
        tt.name AS tour_name,
        tt.slug AS tour_slug,
        (s.capacity - s.booked_count) AS remaining

    FROM tour_slots s

    INNER JOIN tour_types tt
        ON tt.id = s.tour_type_id

    $whereSql

    ORDER BY
        CASE
            WHEN s.tour_date >= CURDATE() THEN 0
            ELSE 1
        END ASC,
        s.tour_date ASC,
        tt.name ASC

    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$rows = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| Tour options for filtering
|--------------------------------------------------------------------------
*/
$allTours = $pdo->query("
    SELECT id, name
    FROM tour_types
    ORDER BY name ASC
")->fetchAll();

/*
|--------------------------------------------------------------------------
| Pagination URL helper
|--------------------------------------------------------------------------
*/
$paginationParams = $_GET;
unset($paginationParams['page']);

$pageTitle = 'Manage tour dates';

require __DIR__ . '/../includes/header.php';
?>

<section class="admin-page">
    <div class="container">

        <?php foreach (get_flash() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <!-- Page heading -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <span class="eyebrow dark-eyebrow">MANAGEMENT</span>
                <h1>Tour dates & capacity</h1>
                <p class="text-secondary mb-0">
                    Schedule activities and manage availability.
                </p>
            </div>

            <a class="btn btn-outline-dark"
               href="<?= e(url('admin/dashboard.php')) ?>">
                ← Dashboard
            </a>
        </div>

        <!-- Add a tour date -->
        <div class="admin-table mb-4">
            <h4>Add a tour date</h4>

            <?php if (!$activeTours): ?>
                <div class="alert alert-warning">
                    No active tours with configured prices are available.
                    Add or activate a tour before scheduling dates.
                </div>
            <?php endif; ?>

            <form method="post" class="row g-3 align-items-end">

                <input type="hidden"
                       name="csrf"
                       value="<?= e(csrf_token()) ?>">

                <input type="hidden" name="action" value="add">

                <div class="col-md-4">
                    <label class="form-label">Activity</label>

                    <select class="form-select"
                            name="tour_id"
                            id="slotTourSelect"
                            required
                            <?= !$activeTours ? 'disabled' : '' ?>>

                        <option value="">Select an activity</option>

                        <?php foreach ($activeTours as $activeTour): ?>
                            <option value="<?= (int) $activeTour['id'] ?>"
                                    data-default-capacity="<?= (int) $activeTour['default_capacity'] ?>">
                                <?= e($activeTour['name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Date</label>

                    <input class="form-control"
                           type="date"
                           name="date"
                           min="<?= e(date('Y-m-d')) ?>"
                           required>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Capacity</label>

                    <input class="form-control"
                           type="number"
                           id="slotCapacity"
                           name="capacity"
                           min="1"
                           max="20"
                           value="10"
                           required>
                </div>

                <div class="col-md-3">
                    <button type="submit"
                            class="btn btn-accent w-100"
                            <?= !$activeTours ? 'disabled' : '' ?>>
                        Add date
                    </button>
                </div>

            </form>
        </div>

        <!-- Scheduled dates -->
        <div class="admin-table">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h4 class="mb-1">Scheduled dates</h4>
                    <small class="text-secondary">
                        <?= number_format($totalRows) ?> matching dates found
                    </small>
                </div>
            </div>

            <!-- Filters -->
            <form method="get" class="row g-3 align-items-end mb-4">

                <div class="col-md-3">
                    <label class="form-label">Activity</label>

                    <select name="tour" class="form-select">
                        <option value="all">All activities</option>

                        <?php foreach ($allTours as $tour): ?>
                            <option value="<?= (int) $tour['id'] ?>"
                                    <?= (string) $filterTour === (string) $tour['id'] ? 'selected' : '' ?>>
                                <?= e($tour['name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">From date</label>

                    <input type="date"
                           name="from"
                           class="form-control"
                           value="<?= e($filterFrom) ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label">To date</label>

                    <input type="date"
                           name="to"
                           class="form-control"
                           value="<?= e($filterTo) ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label">Availability</label>

                    <select name="availability" class="form-select">
                        <option value="all" <?= $filterAvailability === 'all' ? 'selected' : '' ?>>
                            All
                        </option>

                        <option value="open" <?= $filterAvailability === 'open' ? 'selected' : '' ?>>
                            Open
                        </option>

                        <option value="closed" <?= $filterAvailability === 'closed' ? 'selected' : '' ?>>
                            Closed
                        </option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Booking status</label>

                    <select name="bookings" class="form-select">
                        <option value="all" <?= $filterBookings === 'all' ? 'selected' : '' ?>>
                            All booking statuses
                        </option>

                        <option value="available" <?= $filterBookings === 'available' ? 'selected' : '' ?>>
                            Has available spaces
                        </option>

                        <option value="full" <?= $filterBookings === 'full' ? 'selected' : '' ?>>
                            Fully booked
                        </option>

                        <option value="booked" <?= $filterBookings === 'booked' ? 'selected' : '' ?>>
                            Has bookings
                        </option>
                    </select>
                </div>

                <div class="col-md-12 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-accent">
                        Apply filters
                    </button>

                    <a href="<?= e(url('admin/slots.php')) ?>"
                       class="btn btn-outline-secondary">
                        Clear filters
                    </a>
                </div>

            </form>

            <!-- Table -->
            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>
                    <tr>
                        <th>Activity</th>
                        <th>Date</th>
                        <th>Capacity</th>
                        <th>Booked</th>
                        <th>Remaining</th>
                        <th>Availability</th>
                        <th>Action</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($rows as $s): ?>

                        <tr>
                            <td>
                                <strong><?= e($s['tour_name']) ?></strong>
                            </td>

                            <td>
                                <?= e($s['tour_date']) ?>
                            </td>

                            <td>
                                <?= (int) $s['capacity'] ?>
                            </td>

                            <td>
                                <?= (int) $s['booked_count'] ?>
                            </td>

                            <td>
                                <?= (int) $s['remaining'] ?>
                            </td>

                            <td>
                                <?php if (!(int) $s['is_open']): ?>
                                    <span class="badge bg-secondary">Closed</span>

                                <?php elseif ((int) $s['remaining'] <= 0): ?>
                                    <span class="badge bg-warning text-dark">Fully booked</span>

                                <?php else: ?>
                                    <span class="badge bg-success">Open</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ((int) $s['booked_count'] === 0): ?>

                                    <form method="post"
                                          onsubmit="return confirm('Are you sure you want to <?= $s['is_open'] ? 'close' : 'open' ?> this tour date?');">

                                        <input type="hidden"
                                               name="csrf"
                                               value="<?= e(csrf_token()) ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="toggle">

                                        <input type="hidden"
                                               name="slot_id"
                                               value="<?= (int) $s['id'] ?>">

                                        <input type="hidden"
                                               name="new_status"
                                               value="<?= $s['is_open'] ? 0 : 1 ?>">

                                        <button type="submit"
                                                class="btn btn-sm <?= $s['is_open'] ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                            <?= $s['is_open'] ? 'Close' : 'Open' ?>
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary"
                                            disabled
                                            title="This slot has existing bookings">
                                        Locked
                                    </button>

                                <?php endif; ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="7"
                                class="text-center text-secondary py-4">
                                No scheduled dates match your filters.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-3">

                    <small class="text-secondary">
                        Showing
                        <?= $totalRows === 0 ? 0 : $offset + 1 ?>
                        –
                        <?= min($offset + $perPage, $totalRows) ?>
                        of <?= number_format($totalRows) ?> dates
                    </small>

                    <nav aria-label="Scheduled dates pagination">

                        <ul class="pagination mb-0">

                            <!-- Previous -->
                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">

                                <?php
                                $previousUrl = '?' . http_build_query(
                                                array_merge($paginationParams, [
                                                        'page' => max(1, $currentPage - 1)
                                                ])
                                        );
                                ?>

                                <a class="page-link"
                                   href="<?= e($previousUrl) ?>">
                                    Previous
                                </a>
                            </li>

                            <!-- Page numbers -->
                            <?php
                            $startPage = max(1, $currentPage - 2);
                            $endPage = min($totalPages, $currentPage + 2);
                            ?>

                            <?php for ($p = $startPage; $p <= $endPage; $p++): ?>

                                <?php
                                $pageUrl = '?' . http_build_query(
                                                array_merge($paginationParams, [
                                                        'page' => $p
                                                ])
                                        );
                                ?>

                                <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">

                                    <a class="page-link"
                                       href="<?= e($pageUrl) ?>">
                                        <?= $p ?>
                                    </a>

                                </li>

                            <?php endfor; ?>

                            <!-- Next -->
                            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">

                                <?php
                                $nextUrl = '?' . http_build_query(
                                                array_merge($paginationParams, [
                                                        'page' => min($totalPages, $currentPage + 1)
                                                ])
                                        );
                                ?>

                                <a class="page-link"
                                   href="<?= e($nextUrl) ?>">
                                    Next
                                </a>

                            </li>

                        </ul>

                    </nav>

                </div>

            <?php endif; ?>

        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tourSelect = document.getElementById('slotTourSelect');
    const capacityInput = document.getElementById('slotCapacity');
    if (!tourSelect || !capacityInput) return;

    tourSelect.addEventListener('change', function () {
        const selected = tourSelect.options[tourSelect.selectedIndex];
        const defaultCapacity = selected ? Number(selected.dataset.defaultCapacity) : 0;
        if (defaultCapacity >= 1 && defaultCapacity <= 20) {
            capacityInput.value = String(defaultCapacity);
        }
    });

    const initial = tourSelect.options[tourSelect.selectedIndex];
    if (tourSelect.value && initial && !capacityInput.dataset.userChanged) {
        const defaultCapacity = Number(initial.dataset.defaultCapacity);
        if (defaultCapacity >= 1 && defaultCapacity <= 20) capacityInput.value = String(defaultCapacity);
    }
    capacityInput.addEventListener('input', function () { capacityInput.dataset.userChanged = '1'; });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
