<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

requireAdmin();

$pageTitle = 'Orders';
$pageDescription = 'Manage customer orders, track production and access artwork files.';

$pdo = getDB();

$statuses = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'in_production' => 'In Production',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];

// Read and validate search filters.
$search = isset($_GET['search']) && is_string($_GET['search'])
    ? mb_substr(trim($_GET['search']), 0, 150)
    : '';

$status = isset($_GET['status']) && is_string($_GET['status'])
    ? $_GET['status']
    : '';

if (!array_key_exists($status, $statuses)) {
    $status = '';
}

$page = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$page = $page === false ? 1 : $page;

$perPage = 15;
$conditions = [];
$parameters = [];

// Search order numbers, job names and customer information.
if ($search !== '') {
    $conditions[] = '(
        o.order_number LIKE ?
        OR o.job_name LIKE ?
        OR o.customer_name LIKE ?
        OR o.customer_email LIKE ?
    )';

    $term = '%' . $search . '%';

    array_push(
        $parameters,
        $term,
        $term,
        $term,
        $term
    );
}

// Filter orders by their current status.
if ($status !== '') {
    $conditions[] = 'o.status = ?';
    $parameters[] = $status;
}

$where = $conditions
    ? ' WHERE ' . implode(' AND ', $conditions)
    : '';

// Calculate overall order statistics.
$stats = array_fill_keys(array_keys($statuses), 0);

$rows = $pdo->query(
    'SELECT status, COUNT(*) AS total
     FROM orders
     GROUP BY status'
)->fetchAll();

foreach ($rows as $row) {
    $stats[$row['status']] = (int) $row['total'];
}

$totalOrders = array_sum($stats);

// Count filtered results for pagination.
$statement = $pdo->prepare(
    'SELECT COUNT(*) FROM orders o' . $where
);

$statement->execute($parameters);

$filteredTotal = (int) $statement->fetchColumn();

$totalPages = max(
    1,
    (int) ceil($filteredTotal / $perPage)
);

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// Retrieve orders and their artwork file counts.
$sql = "
    SELECT
        o.*,
        (
            SELECT COUNT(*)
            FROM artwork_files a
            WHERE a.order_id = o.id
        ) AS artwork_count
    FROM orders o
    $where
    ORDER BY o.created_at DESC, o.id DESC
    LIMIT $perPage OFFSET $offset
";

$statement = $pdo->prepare($sql);

$statement->execute($parameters);

$orders = $statement->fetchAll();

// Preserve search filters when changing pages.
function orderPageUrl(
    int $page,
    string $search,
    string $status
): string {
    return 'orders.php?' . http_build_query([
        'page' => $page,
        'search' => $search,
        'status' => $status,
    ]);
}

require __DIR__ . '/includes/header.php';
?>

<!-- Order statistics -->
<div class="stats-grid">

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-label">Total Orders</span>
            <div class="stat-icon orange">
                <i data-lucide="shopping-bag"></i>
            </div>
        </div>

        <div class="stat-value"><?= $totalOrders ?></div>

        <div class="stat-description">
            All customer orders
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-label">Pending Orders</span>
            <div class="stat-icon purple">
                <i data-lucide="clock"></i>
            </div>
        </div>

        <div class="stat-value"><?= $stats['pending'] ?></div>

        <div class="stat-description">
            Awaiting confirmation
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-label">In Production</span>
            <div class="stat-icon blue">
                <i data-lucide="printer"></i>
            </div>
        </div>

        <div class="stat-value">
            <?= $stats['in_production'] ?>
        </div>

        <div class="stat-description">
            Currently being produced
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-label">Completed</span>
            <div class="stat-icon green">
                <i data-lucide="circle-check"></i>
            </div>
        </div>

        <div class="stat-value">
            <?= $stats['completed'] ?>
        </div>

        <div class="stat-description">
            Successfully completed orders
        </div>
    </div>

</div>

<!-- Orders list -->
<section class="admin-card">

    <div class="admin-card-header">
        <div>
            <h2>All Orders</h2>
            <p>
                <?= $filteredTotal ?> matching orders
            </p>
        </div>

        <a href="../index.php"
           target="_blank"
           rel="noopener"
           class="admin-btn primary">
            <i data-lucide="plus"></i>
            New Order
        </a>
    </div>

    <!-- Search and status filters -->
    <div class="orders-filter">

        <form method="GET" class="orders-filter-form">

            <div class="order-search-field">
                <i data-lucide="search"></i>

                <input
                    type="search"
                    name="search"
                    class="admin-form-control"
                    placeholder="Search orders or customers..."
                    maxlength="150"
                    aria-label="Search orders"
                    value="<?= escapeHtml($search) ?>"
                >
            </div>

            <select
                name="status"
                class="admin-form-control"
                aria-label="Filter by status"
            >
                <option value="">All Statuses</option>

                <?php foreach ($statuses as $value => $label): ?>

                    <option
                        value="<?= escapeHtml($value) ?>"
                        <?= $status === $value ? 'selected' : '' ?>
                    >
                        <?= escapeHtml($label) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="admin-btn primary">
                <i data-lucide="filter"></i>
                Filter
            </button>

            <a href="orders.php" class="admin-btn secondary">
                Reset
            </a>

        </form>

    </div>

    <div class="table-responsive">

        <table class="admin-table">

            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Material</th>
                    <th>Quantity</th>
                    <th>Total</th>
                    <th>Artwork</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($orders as $order): ?>

                    <tr>

                        <td>
                            <div class="table-primary">
                                <?= escapeHtml($order['job_name']) ?>
                            </div>

                            <div class="table-secondary">
                                <?= escapeHtml($order['order_number']) ?>
                            </div>
                        </td>

                        <td>
                            <div class="table-primary">
                                <?= escapeHtml($order['customer_name']) ?>
                            </div>

                            <div class="table-secondary">
                                <?= escapeHtml($order['customer_email']) ?>
                            </div>
                        </td>

                        <td>
                            <div class="table-primary">
                                <?= escapeHtml($order['material_name']) ?>
                            </div>

                            <div class="table-secondary">
                                <?= (float) $order['width_cm'] ?>
                                ×
                                <?= (float) $order['height_cm'] ?>
                                cm
                            </div>
                        </td>

                        <td><?= (int) $order['quantity'] ?></td>

                        <td class="table-price">
                            <?= escapeHtml($order['currency']) ?>
                            <?= number_format((float) $order['total_price'], 2) ?>
                        </td>

                        <td>
                            <span class="artwork-count">
                                <i data-lucide="file-image"></i>
                                <?= (int) $order['artwork_count'] ?>
                            </span>
                        </td>

                        <td>
                            <span class="status-badge <?= escapeHtml($order['status']) ?>">
                                <?= escapeHtml(
                                    $statuses[$order['status']]
                                    ?? $order['status']
                                ) ?>
                            </span>
                        </td>

                        <td>
                            <?= escapeHtml(date(
                                'M d, Y',
                                strtotime($order['created_at'])
                            )) ?>
                        </td>

                        <td>
                            <a
                                href="order-details.php?id=<?= (int) $order['id'] ?>"
                                class="admin-btn secondary sm"
                            >
                                <i data-lucide="eye"></i>
                                View
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$orders): ?>

                    <tr>
                        <td colspan="9">
                            <div class="admin-empty-state">
                                <i data-lucide="inbox"></i>
                                <p>No matching orders found.</p>
                            </div>
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <!-- Pagination -->
    <div class="orders-pagination">

        <span>
            Showing <?= count($orders) ?>
            of <?= $filteredTotal ?> orders
        </span>

        <div class="pagination-actions">

            <?php if ($page > 1): ?>

                <a
                    class="admin-btn secondary sm"
                    href="<?= escapeHtml(orderPageUrl(
                        $page - 1,
                        $search,
                        $status
                    )) ?>"
                >
                    <i data-lucide="chevron-left"></i>
                    Previous
                </a>

            <?php endif; ?>

            <span>
                Page <?= $page ?> of <?= $totalPages ?>
            </span>

            <?php if ($page < $totalPages): ?>

                <a
                    class="admin-btn secondary sm"
                    href="<?= escapeHtml(orderPageUrl(
                        $page + 1,
                        $search,
                        $status
                    )) ?>"
                >
                    Next
                    <i data-lucide="chevron-right"></i>
                </a>

            <?php endif; ?>

        </div>

    </div>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
