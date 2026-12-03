<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

requireAdmin();

$pdo = getDB();

$statuses = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'in_production' => 'In Production',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];

$pricingTypes = [
    'fixed' => 'Fixed Price',
    'per_sqm' => 'Per Square Meter',
    'per_linear_meter' => 'Per Linear Meter',
];

// Validate the requested order ID.
$orderId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($orderId === false || $orderId === null) {
    header('Location: orders.php');
    exit;
}

// Retrieve the original order information.
$statement = $pdo->prepare(
    'SELECT * FROM orders WHERE id = ?'
);

$statement->execute([$orderId]);

$order = $statement->fetch();

if (!$order) {
    http_response_code(404);

    $pageTitle = 'Order Not Found';
    $pageDescription = 'The requested order does not exist.';

    require __DIR__ . '/includes/header.php';
    ?>

    <div class="admin-alert error">
        The requested order could not be found.
    </div>

    <a href="orders.php" class="admin-btn secondary">
        Back to Orders
    </a>

    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$error = '';

$success = $_SESSION['order_success'] ?? '';

unset($_SESSION['order_success']);

// Handle order status updates.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();

    try {
        $action = $_POST['action'] ?? '';

        if ($action !== 'update_status') {
            throw new InvalidArgumentException(
                'Invalid action.'
            );
        }

        $newStatus = $_POST['status'] ?? '';

        if (
            !is_string($newStatus) ||
            !array_key_exists($newStatus, $statuses)
        ) {
            throw new InvalidArgumentException(
                'Invalid order status.'
            );
        }

        $statement = $pdo->prepare(
            'UPDATE orders
             SET status = ?
             WHERE id = ?'
        );

        $statement->execute([
            $newStatus,
            $orderId,
        ]);

        $_SESSION['order_success'] =
            'Order status updated successfully.';

        header(
            'Location: order-details.php?id=' . $orderId,
            true,
            303
        );

        exit;
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log($exception->getMessage());

        $error = 'Unable to update the order status.';
    }
}

// Retrieve historical finishing prices.
$statement = $pdo->prepare(
    'SELECT *
     FROM order_finishings
     WHERE order_id = ?
     ORDER BY id ASC'
);

$statement->execute([$orderId]);

$finishings = $statement->fetchAll();

// Retrieve artwork metadata.
$statement = $pdo->prepare(
    'SELECT id, original_name, mime_type,
            file_size, created_at
     FROM artwork_files
     WHERE order_id = ?
     ORDER BY id ASC'
);

$statement->execute([$orderId]);

$artworks = $statement->fetchAll();

$unitPrice =
    (float) $order['material_cost']
    + (float) $order['finishing_cost'];

// Format monetary values using the original order currency.
function orderMoney(
    float $amount,
    string $currency
): string {
    return $currency . ' ' . number_format($amount, 2);
}

// Convert file sizes to readable units.
function artworkFileSize(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }

    return $bytes . ' B';
}

$pageTitle = 'Order Details';

$pageDescription = $order['order_number'];

require __DIR__ . '/includes/header.php';
?>

<!-- Order navigation -->
<div class="order-details-toolbar">

    <a href="orders.php" class="admin-btn secondary">
        <i data-lucide="arrow-left"></i>
        Back to Orders
    </a>

    <span class="status-badge <?= escapeHtml($order['status']) ?>">
        <?= escapeHtml($statuses[$order['status']]) ?>
    </span>

</div>

<?php if ($success !== ''): ?>
    <div class="admin-alert success" role="status">
        <?= escapeHtml($success) ?>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="admin-alert error" role="alert">
        <?= escapeHtml($error) ?>
    </div>
<?php endif; ?>

<div class="order-details-grid">

    <!-- Main order information -->
    <div class="order-details-main">

        <section class="admin-card">

            <div class="admin-card-header">
                <div>
                    <h2>Order Information</h2>
                    <p>
                        <?= escapeHtml($order['order_number']) ?>
                    </p>
                </div>

                <i data-lucide="clipboard-list"></i>
            </div>

            <div class="admin-card-body">

                <div class="order-info-grid">

                    <div class="order-info-item">
                        <span>Job Name</span>
                        <strong>
                            <?= escapeHtml($order['job_name']) ?>
                        </strong>
                    </div>

                    <div class="order-info-item">
                        <span>Order Date</span>
                        <strong>
                            <?= escapeHtml(date(
                                'M d, Y - H:i',
                                strtotime($order['created_at'])
                            )) ?>
                        </strong>
                    </div>

                    <div class="order-info-item">
                        <span>Customer Name</span>
                        <strong>
                            <?= escapeHtml($order['customer_name']) ?>
                        </strong>
                    </div>

                    <div class="order-info-item">
                        <span>Customer Email</span>
                        <strong>
                            <?= escapeHtml($order['customer_email']) ?>
                        </strong>
                    </div>

                </div>

            </div>

        </section>

        <!-- Banner specifications -->
        <section class="admin-card">

            <div class="admin-card-header">
                <div>
                    <h2>Banner Specifications</h2>
                    <p>Original configuration submitted by the customer.</p>
                </div>

                <i data-lucide="ruler"></i>
            </div>

            <div class="admin-card-body">

                <div class="order-info-grid">

                    <div class="order-info-item">
                        <span>Material</span>
                        <strong>
                            <?= escapeHtml($order['material_name']) ?>
                        </strong>
                    </div>

                    <div class="order-info-item">
                        <span>Dimensions</span>
                        <strong>
                            <?= (float) $order['width_cm'] ?>
                            ×
                            <?= (float) $order['height_cm'] ?>
                            cm
                        </strong>
                    </div>

                    <div class="order-info-item">
                        <span>Banner Area</span>
                        <strong>
                            <?= rtrim(rtrim(
                                number_format(
                                    (float) $order['area_sqm'],
                                    6,
                                    '.',
                                    ''
                                ),
                                '0'
                            ), '.') ?>
                            m²
                        </strong>
                    </div>

                    <div class="order-info-item">
                        <span>Quantity</span>
                        <strong>
                            <?= (int) $order['quantity'] ?>
                            banners
                        </strong>
                    </div>

                </div>

            </div>

        </section>

        <!-- Historical finishing options -->
        <section class="admin-card">

            <div class="admin-card-header">
                <div>
                    <h2>Selected Finishings</h2>
                    <p>Finishing prices at the time of ordering.</p>
                </div>

                <i data-lucide="scissors"></i>
            </div>

            <div class="table-responsive">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Finishing</th>
                            <th>Pricing Method</th>
                            <th>Rate</th>
                            <th>Cost per Banner</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($finishings as $finishing): ?>

                            <tr>

                                <td class="table-primary">
                                    <?= escapeHtml(
                                        $finishing['finishing_name']
                                    ) ?>
                                </td>

                                <td>
                                    <?= escapeHtml(
                                        $pricingTypes[$finishing['pricing_type']]
                                        ?? $finishing['pricing_type']
                                    ) ?>
                                </td>

                                <td>
                                    <?= escapeHtml(orderMoney(
                                        (float) $finishing['unit_price'],
                                        $order['currency']
                                    )) ?>
                                </td>

                                <td class="table-price">
                                    <?= escapeHtml(orderMoney(
                                        (float) $finishing['calculated_cost'],
                                        $order['currency']
                                    )) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$finishings): ?>

                            <tr>
                                <td colspan="4">
                                    <div class="admin-empty-state">
                                        No additional finishings selected.
                                    </div>
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- Customer artwork files -->
        <section class="admin-card">

            <div class="admin-card-header">
                <div>
                    <h2>Artwork Files</h2>
                    <p>Securely download customer design files.</p>
                </div>

                <i data-lucide="file-image"></i>
            </div>

            <div class="admin-card-body">

                <?php foreach ($artworks as $artwork): ?>

                    <div class="artwork-file-row">

                        <div class="artwork-file-icon">
                            <i data-lucide="file-image"></i>
                        </div>

                        <div class="artwork-file-details">

                            <strong>
                                <?= escapeHtml($artwork['original_name']) ?>
                            </strong>

                            <span>
                                <?= escapeHtml(artworkFileSize(
                                    (int) $artwork['file_size']
                                )) ?>
                                ·
                                <?= escapeHtml($artwork['mime_type']) ?>
                            </span>

                        </div>

                        <a
                            href="download-artwork.php?id=<?= (int) $artwork['id'] ?>"
                            class="admin-btn secondary sm"
                        >
                            <i data-lucide="download"></i>
                            Download
                        </a>

                    </div>

                <?php endforeach; ?>

                <?php if (!$artworks): ?>

                    <div class="admin-empty-state">
                        No artwork files uploaded.
                    </div>

                <?php endif; ?>

                <div class="artwork-notes">

                    <h3>Artwork Instructions</h3>

                    <?php if (!empty($order['artwork_notes'])): ?>

                        <p><?= escapeHtml($order['artwork_notes']) ?></p>

                    <?php else: ?>

                        <p>No additional instructions provided.</p>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    </div>

    <!-- Order management sidebar -->
    <div class="order-details-side">

        <section class="admin-card">

            <div class="admin-card-header">
                <div>
                    <h2>Order Status</h2>
                    <p>Manage production progress.</p>
                </div>
            </div>

            <div class="admin-card-body">

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escapeHtml(csrfToken()) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="update_status"
                    >

                    <div class="admin-form-group">

                        <label for="orderStatus">
                            Current Status
                        </label>

                        <select
                            name="status"
                            id="orderStatus"
                            class="admin-form-control"
                            required
                        >

                            <?php foreach ($statuses as $value => $label): ?>

                                <option
                                    value="<?= escapeHtml($value) ?>"
                                    <?= $order['status'] === $value
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= escapeHtml($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <button
                        type="submit"
                        class="admin-btn primary full-button"
                    >
                        <i data-lucide="save"></i>
                        Update Status
                    </button>

                </form>

            </div>

        </section>

        <!-- Original order pricing -->
        <section class="admin-card">

            <div class="admin-card-header">
                <div>
                    <h2>Price Summary</h2>
                    <p>Original order pricing.</p>
                </div>
            </div>

            <div class="admin-card-body">

                <div class="order-price-summary">

                    <div class="order-price-row">
                        <span>Material Rate / m²</span>

                        <strong>
                            <?= escapeHtml(orderMoney(
                                (float) $order['material_rate'],
                                $order['currency']
                            )) ?>
                        </strong>
                    </div>

                    <div class="order-price-row">
                        <span>Material Cost</span>

                        <strong>
                            <?= escapeHtml(orderMoney(
                                (float) $order['material_cost'],
                                $order['currency']
                            )) ?>
                        </strong>
                    </div>

                    <div class="order-price-row">
                        <span>Finishing Cost</span>

                        <strong>
                            <?= escapeHtml(orderMoney(
                                (float) $order['finishing_cost'],
                                $order['currency']
                            )) ?>
                        </strong>
                    </div>

                    <div class="order-price-row">
                        <span>Unit Price</span>

                        <strong>
                            <?= escapeHtml(orderMoney(
                                $unitPrice,
                                $order['currency']
                            )) ?>
                        </strong>
                    </div>

                    <div class="order-price-row">
                        <span>Quantity</span>
                        <strong><?= (int) $order['quantity'] ?></strong>
                    </div>

                    <div class="order-price-total">

                        <span>Total Order Price</span>

                        <strong>
                            <?= escapeHtml(orderMoney(
                                (float) $order['total_price'],
                                $order['currency']
                            )) ?>
                        </strong>

                    </div>

                </div>

                <div class="order-price-note">
                    <i data-lucide="shield-check"></i>

                    <span>
                        Original prices are preserved even when
                        catalog pricing changes.
                    </span>
                </div>

            </div>

        </section>

    </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
