<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require_admin();

$search = trim((string)($_GET['search'] ?? ''));
$params = [];
$where = '';
if ($search !== '') {
    $where = 'WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?';
    $term = '%' . $search . '%';
    $params = [$term, $term, $term, $term];
}

$stmt = $pdo->prepare("SELECT u.id, u.username, u.first_name, u.last_name, u.email, u.phone, u.is_active, u.created_at, COUNT(b.id) AS booking_count FROM users u LEFT JOIN bookings b ON b.user_id = u.id {$where} GROUP BY u.id ORDER BY u.created_at DESC");
$stmt->execute($params);
$customers = $stmt->fetchAll();

$pageTitle = 'Manage customers';
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div><span class="eyebrow dark-eyebrow">MANAGEMENT</span><h1>Customers</h1></div>
            <a class="btn btn-outline-dark" href="<?= e(url('admin/dashboard.php')) ?>">← Dashboard</a>
        </div>

        <div class="admin-table mb-4">
            <form method="get" class="row g-2 align-items-end">
                <div class="col-md-6"><label class="form-label">Search by name, email, or username</label><input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search customers"></div>
                <div class="col-md-3"><button class="btn btn-accent w-100">Search</button></div>
                <?php if ($search !== ''): ?><div class="col-md-3"><a class="btn btn-outline-dark w-100" href="<?= e(url('admin/customers.php')) ?>">Clear</a></div><?php endif; ?>
            </form>
        </div>

        <div class="admin-table">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Customer name</th><th>Username</th><th>Email</th><th>Phone</th><th>Account status</th><th>Registration date</th><th>Bookings</th></tr></thead>
                    <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?= e(trim($customer['first_name'] . ' ' . $customer['last_name'])) ?></td>
                            <td><?= e($customer['username']) ?></td>
                            <td><?= e($customer['email']) ?></td>
                            <td><?= e($customer['phone'] ?? '') ?></td>
                            <td><span class="badge rounded-pill text-bg-<?= $customer['is_active'] ? 'success' : 'secondary' ?>"><?= $customer['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td><?= e($customer['created_at']) ?></td>
                            <td><?= (int)$customer['booking_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$customers): ?><tr><td colspan="7" class="text-center text-secondary py-4">No customers found.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>