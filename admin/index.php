<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Protect the administration dashboard.
requireAdmin();

// Define the shared page information.
$pageTitle = 'Dashboard Overview';
$pageDescription = 'Monitor and manage your banner business.';

// Initialize dashboard statistics.
$totalOrders = 0;
$pendingOrders = 0;
$activeMaterials = 0;
$activeFinishings = 0;
$totalArtworkFiles = 0;

$orderValues = [];
$recentOrders = [];
$dashboardError = null;

// Define supported order statuses.
$orderStatuses = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'in_production' => 'In Production',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];

// Initialize the order status counters.
$statusCounts = array_fill_keys(
    array_keys($orderStatuses),
    0
);

try {

    // Establish the database connection.
    $pdo = getDB();

    // Retrieve the total number of orders.
    $totalOrders = (int) $pdo->query(
        "SELECT COUNT(*) FROM orders"
    )->fetchColumn();

    // Retrieve active materials.
    $activeMaterials = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM materials
         WHERE is_active = 1"
    )->fetchColumn();

    // Retrieve active finishing options.
    $activeFinishings = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM finishing_options
         WHERE is_active = 1"
    )->fetchColumn();

    // Retrieve uploaded artwork files.
    $totalArtworkFiles = (int) $pdo->query(
        "SELECT COUNT(*) FROM artwork_files"
    )->fetchColumn();

    // Calculate order values separately for each currency.
    // Cancelled orders are excluded from the calculation.
    $orderValues = $pdo->query(
        "SELECT
            currency,
            COALESCE(SUM(total_price), 0) AS total_value
         FROM orders
         WHERE status != 'cancelled'
         GROUP BY currency
         ORDER BY currency"
    )->fetchAll();

    // Retrieve order counts grouped by status.
    $statusRows = $pdo->query(
        "SELECT
            status,
            COUNT(*) AS total
         FROM orders
         GROUP BY status"
    )->fetchAll();

    foreach ($statusRows as $row) {

        if (array_key_exists($row['status'], $statusCounts)) {

            $statusCounts[$row['status']] =
                (int) $row['total'];

        }

    }

    $pendingOrders = $statusCounts['pending'];

    // Retrieve the latest five customer orders.
    $recentOrders = $pdo->query(
        "SELECT
            id,
            order_number,
            job_name,
            customer_name,
            customer_email,
            material_name,
            quantity,
            total_price,
            currency,
            status,
            created_at
         FROM orders
         ORDER BY created_at DESC, id DESC
         LIMIT 5"
    )->fetchAll();

} catch (Throwable $exception) {

    // Log technical details without exposing them to users.
    error_log(
        'BannerPro dashboard error: '
        . $exception->getMessage()
    );

    $dashboardError =
        'Unable to load dashboard data. Please try again.';

}

// Load the shared administration header.
require __DIR__ . '/includes/header.php';

?>

<?php if ($dashboardError !== null): ?>

    <div class="admin-alert admin-alert-error">

        <i data-lucide="alert-circle"></i>

        <span>
            <?= escapeHtml($dashboardError) ?>
        </span>

    </div>

<?php else: ?>

    <!-- Main dashboard statistics -->
    <section class="stats-grid">

        <!-- Total orders -->
        <article class="stat-card">

            <div class="stat-card-header">

                <div class="stat-icon orange">

                    <i data-lucide="shopping-bag"></i>

                </div>

            </div>

            <div class="stat-label">
                Total Orders
            </div>

            <div class="stat-value">
                <?= number_format($totalOrders) ?>
            </div>

            <div class="stat-description">
                All customer orders
            </div>

        </article>

        <!-- Total order value -->
        <article class="stat-card">

            <div class="stat-card-header">

                <div class="stat-icon green">

                    <i data-lucide="wallet"></i>

                </div>

            </div>

            <div class="stat-label">
                Order Value
            </div>

            <?php if (empty($orderValues)): ?>

                <div class="stat-value">
                    0.00
                </div>

            <?php else: ?>

                <?php foreach ($orderValues as $value): ?>

                    <div class="stat-value">

                        <?= escapeHtml($value['currency']) ?>

                        <?= number_format(
                            (float) $value['total_value'],
                            2
                        ) ?>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

            <div class="stat-description">
                Excluding cancelled orders
            </div>

        </article>

        <!-- Pending orders -->
        <article class="stat-card">

            <div class="stat-card-header">

                <div class="stat-icon blue">

                    <i data-lucide="clock"></i>

                </div>

            </div>

            <div class="stat-label">
                Pending Orders
            </div>

            <div class="stat-value">
                <?= number_format($pendingOrders) ?>
            </div>

            <div class="stat-description">
                Awaiting confirmation
            </div>

        </article>

        <!-- Active materials -->
        <article class="stat-card">

            <div class="stat-card-header">

                <div class="stat-icon purple">

                    <i data-lucide="layers"></i>

                </div>

            </div>

            <div class="stat-label">
                Active Materials
            </div>

            <div class="stat-value">
                <?= number_format($activeMaterials) ?>
            </div>

            <div class="stat-description">
                Available in the configurator
            </div>

        </article>

    </section>

    <!-- Recent orders -->
    <section class="admin-card">

        <div class="admin-card-header">

            <div>

                <h2>Recent Orders</h2>

                <p>
                    Latest orders submitted by customers.
                </p>

            </div>

            <a
                href="orders.php"
                class="admin-card-link"
            >

                View all orders

                <i data-lucide="arrow-right"></i>

            </a>

        </div>

        <?php if (empty($recentOrders)): ?>

            <div class="admin-empty-state">

                <i data-lucide="shopping-bag"></i>

                <h3>No orders yet</h3>

                <p>
                    Customer orders will appear here.
                </p>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>Order / Job</th>
                            <th>Customer</th>
                            <th>Material</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($recentOrders as $order): ?>

                            <tr>

                                <td>

                                    <span class="table-primary">

                                        <?= escapeHtml(
                                            $order['job_name']
                                        ) ?>

                                    </span>

                                    <span class="table-secondary">

                                        <?= escapeHtml(
                                            $order['order_number']
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <span class="table-primary">

                                        <?= escapeHtml(
                                            $order['customer_name']
                                        ) ?>

                                    </span>

                                    <span class="table-secondary">

                                        <?= escapeHtml(
                                            $order['customer_email']
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <?= escapeHtml(
                                        $order['material_name']
                                    ) ?>

                                </td>

                                <td>

                                    <?= number_format(
                                        (int) $order['quantity']
                                    ) ?>

                                </td>

                                <td>

                                    <span class="table-price">

                                        <?= escapeHtml(
                                            $order['currency']
                                        ) ?>

                                        <?= number_format(
                                            (float) $order['total_price'],
                                            2
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <span class="status-badge <?= escapeHtml($order['status']) ?>">

                                        <?= escapeHtml(
                                            $orderStatuses[$order['status']]
                                            ?? 'Unknown'
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <a
                                        href="order-details.php?id=<?= (int) $order['id'] ?>"
                                        class="admin-btn admin-btn-secondary admin-btn-sm"
                                    >

                                        <i data-lucide="eye"></i>

                                        View

                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

    <!-- Additional dashboard information -->
    <div class="dashboard-grid">

        <!-- Order status distribution -->
        <section class="admin-card">

            <div class="admin-card-header">

                <div>

                    <h2>Order Status Overview</h2>

                    <p>
                        Distribution of orders by current status.
                    </p>

                </div>

            </div>

            <div class="admin-card-body">

                <div class="status-list">

                    <?php foreach ($orderStatuses as $status => $label): ?>

                        <?php

                            // Calculate the percentage safely.
                            $count = $statusCounts[$status];

                            $percentage = $totalOrders > 0
                                ? round(
                                    ($count / $totalOrders) * 100,
                                    1
                                )
                                : 0;

                        ?>

                        <div class="status-list-item">

                            <div class="status-list-header">

                                <span class="status-badge <?= escapeHtml($status) ?>">

                                    <?= escapeHtml($label) ?>

                                </span>

                                <span class="status-list-count">

                                    <?= number_format($count) ?>

                                    (<?= $percentage ?>%)

                                </span>

                            </div>

                            <div
                                class="progress-track"
                                role="progressbar"
                                aria-label="<?= escapeHtml($label) ?>"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="<?= $percentage ?>"
                            >

                                <div
                                    class="progress-fill <?= escapeHtml($status) ?>"
                                    style="width: <?= $percentage ?>%;"
                                ></div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

        <!-- Catalog and artwork summary -->
        <section class="admin-card">

            <div class="admin-card-header">

                <div>

                    <h2>Catalog &amp; Artwork</h2>

                    <p>
                        Current system resources.
                    </p>

                </div>

            </div>

            <div class="admin-card-body">

                <div class="status-list">

                    <!-- Available materials -->
                    <div class="status-list-item">

                        <div class="status-list-header">

                            <span>Active Materials</span>

                            <span class="status-list-count">

                                <?= number_format($activeMaterials) ?>

                            </span>

                        </div>

                        <a
                            href="materials.php"
                            class="admin-card-link"
                        >

                            Manage materials

                            <i data-lucide="arrow-right"></i>

                        </a>

                    </div>

                    <!-- Available finishing options -->
                    <div class="status-list-item">

                        <div class="status-list-header">

                            <span>Active Finishing Options</span>

                            <span class="status-list-count">

                                <?= number_format($activeFinishings) ?>

                            </span>

                        </div>

                        <a
                            href="finishings.php"
                            class="admin-card-link"
                        >

                            Manage finishing options

                            <i data-lucide="arrow-right"></i>

                        </a>

                    </div>

                    <!-- Uploaded artwork -->
                    <div class="status-list-item">

                        <div class="status-list-header">

                            <span>Uploaded Artwork Files</span>

                            <span class="status-list-count">

                                <?= number_format($totalArtworkFiles) ?>

                            </span>

                        </div>

                        <a
                            href="orders.php"
                            class="admin-card-link"
                        >

                            View customer orders

                            <i data-lucide="arrow-right"></i>

                        </a>

                    </div>

                </div>

            </div>

        </section>

    </div>

<?php endif; ?>

<?php

// Load the shared administration footer.
require __DIR__ . '/includes/footer.php';

?>
