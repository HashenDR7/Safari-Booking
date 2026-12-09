<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require_admin();

function tour_slug(string $name): string
{
    $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
    return $slug ?: 'tour-' . bin2hex(random_bytes(4));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'toggle') {
            $id = (int)($_POST['tour_id'] ?? 0);
            if ($id < 1) throw new RuntimeException('Invalid tour.');

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT price_per_person, is_active FROM tour_types WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $tour = $stmt->fetch();
            if (!$tour) throw new RuntimeException('Tour not found.');

            $newStatus = (int)$tour['is_active'] ? 0 : 1;
            if ($newStatus === 1 && (float)$tour['price_per_person'] <= 0) {
                throw new RuntimeException('Set a price greater than zero before activating this tour.');
            }

            $stmt = $pdo->prepare('UPDATE tour_types SET is_active = ? WHERE id = ?');
            $stmt->execute([$newStatus, $id]);
            $pdo->commit();

            AppLogger::log('INFO', 'Admin changed tour status.', ['tour_id' => $id, 'is_active' => $newStatus]);
            set_flash('success', $newStatus ? 'Tour activated.' : 'Tour deactivated.');
        } else {
            $id = (int)($_POST['tour_id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $price = filter_var($_POST['price_per_person'] ?? null, FILTER_VALIDATE_FLOAT);
            $currency = strtoupper(trim((string)($_POST['currency'] ?? 'LKR')));
            $defaultCapacity = filter_var($_POST['default_capacity'] ?? null, FILTER_VALIDATE_INT);
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            if ($name === '' || strlen($name) > 100) throw new RuntimeException('Enter a valid tour name.');
            if ($price === false || $price < 0) throw new RuntimeException('Enter a valid numeric price.');
            if (!preg_match('/^[A-Z]{3}$/', $currency)) throw new RuntimeException('Enter a valid three-letter currency code.');
            if ($defaultCapacity === false || $defaultCapacity === null || $defaultCapacity < 1 || $defaultCapacity > 20) {
                throw new RuntimeException('Default capacity must be between 1 and 20 people.');
            }
            if ($isActive && (float)$price <= 0) throw new RuntimeException('A tour must have a price greater than zero before it can be activated.');

            $slug = tour_slug($name);

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id FROM tour_types WHERE (name = ? OR slug = ?) AND id <> ? LIMIT 1');
            $stmt->execute([$name, $slug, $id]);
            if ($stmt->fetch()) throw new RuntimeException('A tour with that name or slug already exists.');

            $image = null;
            if (!empty($_FILES['image']['name'])) {
                $file = $_FILES['image'];
                $uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);

                if ($uploadError !== UPLOAD_ERR_OK) {
                    $uploadErrors = [
                            UPLOAD_ERR_INI_SIZE => 'Image exceeds the PHP upload_max_filesize limit.',
                            UPLOAD_ERR_FORM_SIZE => 'Image exceeds the permitted form upload size.',
                            UPLOAD_ERR_PARTIAL => 'Image upload was interrupted. Please try again.',
                            UPLOAD_ERR_NO_FILE => 'No image was selected.',
                            UPLOAD_ERR_NO_TMP_DIR => 'PHP temporary upload directory is missing.',
                            UPLOAD_ERR_CANT_WRITE => 'PHP could not write the uploaded image to temporary storage.',
                            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the image upload.'
                    ];

                    $message = $uploadErrors[$uploadError]
                            ?? 'Unknown image upload error.';

                    AppLogger::log('WARNING', 'Tour image upload failed.', [
                            'upload_error_code' => $uploadError,
                            'upload_error' => $message,
                            'file_size' => (int)($file['size'] ?? 0)
                    ]);

                    AppLogger::log("INFO","File size: " . (int)($file['size'] ?? 0));

                    throw new RuntimeException($message);
                }
                if (($file['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('The tour image must be 5 MB or smaller.');

                $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (!isset($allowedMime[$mime]) || !in_array($extension, $allowedExtensions, true)) {
                    throw new RuntimeException('Upload a valid JPG, PNG, or WebP image.');
                }

                $uploadDir = __DIR__ . '/../images/tours';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) throw new RuntimeException('Could not create the image upload directory.');

                $safeName = $slug . '-' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
                $destination = $uploadDir . '/' . $safeName;
                if (!move_uploaded_file($file['tmp_name'], $destination)) throw new RuntimeException('Could not save the tour image.');
                $image = 'images/tours/' . $safeName;
            }

            if ($action === 'add') {
                $stmt = $pdo->prepare('INSERT INTO tour_types (name, slug, description, price_per_person, currency, default_capacity, image, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$name, $slug, $description, $price, $currency, $defaultCapacity, $image, $isActive]);
                $newId = (int)$pdo->lastInsertId();
                AppLogger::log('INFO', 'Admin added a tour type.', ['tour_id' => $newId]);
                set_flash('success', 'Tour added successfully.');
            } elseif ($action === 'edit') {
                if ($id < 1) throw new RuntimeException('Invalid tour.');

                if ($image !== null) {
                    $stmt = $pdo->prepare('UPDATE tour_types SET name = ?, slug = ?, description = ?, price_per_person = ?, currency = ?, default_capacity = ?, image = ?, is_active = ? WHERE id = ?');
                    $stmt->execute([$name, $slug, $description, $price, $currency, $defaultCapacity, $image, $isActive, $id]);
                } else {
                    $stmt = $pdo->prepare('UPDATE tour_types SET name = ?, slug = ?, description = ?, price_per_person = ?, currency = ?, default_capacity = ?, is_active = ? WHERE id = ?');
                    $stmt->execute([$name, $slug, $description, $price, $currency, $defaultCapacity, $isActive, $id]);
                }

                AppLogger::log('INFO', 'Admin updated a tour type.', ['tour_id' => $id]);
                set_flash('success', 'Tour updated successfully.');
            } else {
                throw new RuntimeException('Invalid action.');
            }

            $pdo->commit();
        }

        header('Location: ' . url('admin/tours.php'));
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        AppLogger::log('WARNING', 'Admin tour management rejected a change.', ['reason' => $e->getMessage(), 'exception' => get_class($e)]);
        set_flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Could not save the tour.');
        header('Location: ' . url('admin/tours.php'));
        exit;
    }
}

$tours = $pdo->query('SELECT * FROM tour_types ORDER BY created_at DESC, id DESC')->fetchAll();
$pageTitle = 'Manage tours';
require __DIR__ . '/../includes/header.php';
$messages = get_flash();
?>
    <section class="admin-page">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                <div><span class="eyebrow dark-eyebrow">MANAGEMENT</span>
                    <h1>Tour types</h1></div>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-dark" href="<?= e(url('admin/dashboard.php')) ?>">ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â Ãƒâ€šÃ‚Â Dashboard</a>
                    <button class="btn btn-accent" type="button" data-bs-toggle="collapse"
                            data-bs-target="#addTourForm">Add New Tour
                    </button>
                </div>
            </div>

            <?php foreach ($messages as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>

            <div id="addTourForm" class="collapse mb-4">
                <div class="admin-table">
                    <h4>Add tour</h4>
                    <form method="post" enctype="multipart/form-data" class="row g-3">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="add">
                        <div class="col-md-4"><label class="form-label">Tour name</label><input class="form-control"
                                                                                                name="name"
                                                                                                maxlength="100"
                                                                                                required></div>
                        <div class="col-md-8"><label class="form-label">Description</label><textarea
                                    class="form-control" name="description" rows="2"></textarea></div>
                        <div class="col-md-3"><label class="form-label">Price per person</label><input
                                    class="form-control" type="number" name="price_per_person" min="0" step="0.01"
                                    value="0" required></div>
                        <div class="col-md-3"><label class="form-label">Currency</label><input class="form-control"
                                                                                               name="currency"
                                                                                               maxlength="3" value="LKR"
                                                                                               required></div>
                        <div class="col-md-2"><label class="form-label">Default Capacity</label><input class="form-control" type="number" name="default_capacity" min="1" max="20" value="10" required></div>
                         <div class="col-md-4"><label class="form-label">Tour image</label><input class="form-control"
                                                                                                 type="file"
                                                                                                 name="image"
                                                                                                 accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox"
                                                                name="is_active" id="addActive"><label
                                        class="form-check-label" for="addActive">Active</label></div>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-accent">Save Tour</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="admin-table">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                        <tr>
                            <th>Tour image</th>
                            <th>Tour name</th>
                            <th>Description</th>
                            <th>Price per person</th>
                            <th>Currency</th>
                            <th>Default Capacity</th>
                            <th>Status</th>
                            <th>Created date</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($tours as $tour): ?>
                            <tr>
                                <td><?php if (!empty($tour['image'])): ?><img src="<?= e(url($tour['image'])) ?>" alt=""
                                                                              style="width:70px;height:50px;object-fit:cover;border-radius:6px;"><?php else: ?>
                                        <span class="text-secondary">No image</span><?php endif; ?></td>
                                <td><?= e($tour['name']) ?></td>
                                <td><?= e($tour['description'] ?? '') ?></td>
                                <td><?= number_format((float)$tour['price_per_person'], 2) ?></td>
                                <td><?= e($tour['currency']) ?></td>
                                <td><?= (int)($tour['default_capacity'] ?? 10) ?> people</td>
                                <td>
                                    <span class="badge rounded-pill text-bg-<?= $tour['is_active'] ? 'success' : 'secondary' ?>"><?= $tour['is_active'] ? 'Active' : 'Inactive' ?></span>
                                </td>
                                <td><?= e($tour['created_at']) ?></td>
                                <td>
                                    <details>
                                        <summary class="btn btn-sm btn-outline-dark">Edit</summary>
                                        <form method="post" enctype="multipart/form-data" class="mt-2"
                                              style="min-width:280px">
                                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
                                            <label class="form-label mt-2">Name</label><input
                                                    class="form-control form-control-sm" name="name" maxlength="100"
                                                    value="<?= e($tour['name']) ?>" required>
                                            <label class="form-label mt-2">Description</label><textarea
                                                    class="form-control form-control-sm" name="description"
                                                    rows="2"><?= e($tour['description'] ?? '') ?></textarea>
                                            <label class="form-label mt-2">Price</label><input
                                                    class="form-control form-control-sm" type="number"
                                                    name="price_per_person" min="0" step="0.01"
                                                    value="<?= e(number_format((float)$tour['price_per_person'], 2, '.', '')) ?>"
                                                    required>
                                            <label class="form-label mt-2">Currency</label><input
                                                    class="form-control form-control-sm" name="currency" maxlength="3"
                                                    value="<?= e($tour['currency']) ?>" required>
                                            <label class="form-label mt-2">Default Capacity</label><input class="form-control form-control-sm" type="number" name="default_capacity" min="1" max="20" value="<?= (int)($tour['default_capacity'] ?? 10) ?>" required>
                                            <label class="form-label mt-2">Replace image</label><input
                                                    class="form-control form-control-sm" type="file" name="image"
                                                    accept="image/jpeg,image/png,image/webp">
                                            <div class="form-check mt-2"><input class="form-check-input" type="checkbox"
                                                                                name="is_active"
                                                                                id="active<?= (int)$tour['id'] ?>" <?= $tour['is_active'] ? 'checked' : '' ?>><label
                                                        class="form-check-label" for="active<?= (int)$tour['id'] ?>">Active</label>
                                            </div>
                                            <button class="btn btn-sm btn-accent mt-2">Save</button>
                                        </form>
                                    </details>
                                    <form method="post" class="mt-2">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
                                        <button class="btn btn-sm <?= $tour['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $tour['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$tours): ?>
                            <tr>
                                <td colspan="9" class="text-center text-secondary py-4">No tour types yet.</td>
                            </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/../includes/footer.php'; ?>