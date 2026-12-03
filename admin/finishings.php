<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

requireAdmin();

$pageTitle = 'Finishing Options';
$pageDescription = 'Manage banner finishing services, pricing methods and availability.';

$pdo = getDB();

$pricingTypes = [
    'fixed' => 'Fixed Price',
    'per_sqm' => 'Per Square Meter',
    'per_linear_meter' => 'Per Linear Meter',
];

$currency = $pdo->query(
    "SELECT setting_value FROM settings WHERE setting_key = 'currency'"
)->fetchColumn() ?: 'USD';

$error = '';
$success = $_SESSION['finishings_success'] ?? '';

unset($_SESSION['finishings_success']);

// Default form values for creating a finishing option.
$formData = [
    'id' => 0,
    'name' => '',
    'description' => '',
    'pricing_type' => 'fixed',
    'price' => '',
    'is_active' => 1,
];

// Read and validate a submitted text field.
function finishingText(string $key): string
{
    $value = $_POST[$key] ?? '';

    if (!is_string($value)) {
        throw new InvalidArgumentException('Invalid form data.');
    }

    return trim($value);
}

// Handle create, update and availability actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();

    try {
        $action = finishingText('action');

        if ($action === 'save') {
            $id = filter_var(
                $_POST['id'] ?? 0,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            );

            if ($id === false) {
                throw new InvalidArgumentException('Invalid finishing ID.');
            }

            $formData = [
                'id' => $id,
                'name' => finishingText('name'),
                'description' => finishingText('description'),
                'pricing_type' => finishingText('pricing_type'),
                'price' => finishingText('price'),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ];

            // Validate finishing information.
            if (
                $formData['name'] === '' ||
                mb_strlen($formData['name']) > 150
            ) {
                throw new InvalidArgumentException(
                    'Name must contain between 1 and 150 characters.'
                );
            }

            if (mb_strlen($formData['description']) > 2000) {
                throw new InvalidArgumentException(
                    'Description cannot exceed 2000 characters.'
                );
            }

            if (!array_key_exists(
                $formData['pricing_type'],
                $pricingTypes
            )) {
                throw new InvalidArgumentException(
                    'Invalid pricing method.'
                );
            }

            if (
                !preg_match('/^\d+(?:\.\d{1,2})?$/D', $formData['price']) ||
                (float) $formData['price'] < 0 ||
                (float) $formData['price'] > 100000
            ) {
                throw new InvalidArgumentException(
                    'Price must be between 0 and 100000 with up to two decimal places.'
                );
            }

            // Prevent duplicate finishing names.
            $statement = $pdo->prepare(
                'SELECT id FROM finishing_options
                 WHERE name = ? AND id != ?
                 LIMIT 1'
            );

            $statement->execute([
                $formData['name'],
                $id,
            ]);

            if ($statement->fetchColumn()) {
                throw new InvalidArgumentException(
                    'A finishing option with this name already exists.'
                );
            }

            $parameters = [
                $formData['name'],
                $formData['description'],
                $formData['pricing_type'],
                $formData['price'],
                $formData['is_active'],
            ];

            if ($id > 0) {
                // Verify that the selected finishing exists.
                $statement = $pdo->prepare(
                    'SELECT id FROM finishing_options WHERE id = ?'
                );

                $statement->execute([$id]);

                if (!$statement->fetchColumn()) {
                    throw new InvalidArgumentException(
                        'Finishing option not found.'
                    );
                }

                // Update an existing finishing option.
                $statement = $pdo->prepare(
                    'UPDATE finishing_options
                     SET name = ?,
                         description = ?,
                         pricing_type = ?,
                         price = ?,
                         is_active = ?
                     WHERE id = ?'
                );

                $parameters[] = $id;

                $statement->execute($parameters);

                $_SESSION['finishings_success'] =
                    'Finishing option updated successfully.';
            } else {
                // Create a new finishing option.
                $statement = $pdo->prepare(
                    'INSERT INTO finishing_options
                     (name, description, pricing_type, price, is_active)
                     VALUES (?, ?, ?, ?, ?)'
                );

                $statement->execute($parameters);

                $_SESSION['finishings_success'] =
                    'Finishing option created successfully.';
            }
        } elseif ($action === 'toggle') {
            // Change availability without deleting historical data.
            $id = filter_var(
                $_POST['id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $status = finishingText('status');

            if (
                $id === false ||
                $id === null ||
                !in_array($status, ['0', '1'], true)
            ) {
                throw new InvalidArgumentException(
                    'Invalid finishing option or status.'
                );
            }

            $statement = $pdo->prepare(
                'UPDATE finishing_options
                 SET is_active = ?
                 WHERE id = ?'
            );

            $statement->execute([
                (int) $status,
                $id,
            ]);

            if ($statement->rowCount() === 0) {
                throw new InvalidArgumentException(
                    'Finishing option not found or already updated.'
                );
            }

            $_SESSION['finishings_success'] = $status === '1'
                ? 'Finishing option activated successfully.'
                : 'Finishing option deactivated successfully.';
        } else {
            throw new InvalidArgumentException('Invalid action.');
        }

        // Prevent duplicate submissions after refreshing the page.
        header('Location: finishings.php', true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log($exception->getMessage());

        $error = 'Unable to save the finishing option. Please try again.';
    }
}

// Load the selected finishing option for editing.
if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    isset($_GET['edit'])
) {
    $editId = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($editId !== false) {
        $statement = $pdo->prepare(
            'SELECT * FROM finishing_options WHERE id = ?'
        );

        $statement->execute([$editId]);

        $selected = $statement->fetch();

        if ($selected) {
            $formData = $selected;
        } else {
            $error = 'Finishing option not found.';
        }
    } else {
        $error = 'Invalid finishing option ID.';
    }
}

// Load all finishing options and calculate dashboard statistics.
$finishings = $pdo->query(
    'SELECT * FROM finishing_options
     ORDER BY is_active DESC, id ASC'
)->fetchAll();

$totalFinishings = count($finishings);

$activeFinishings = count(array_filter(
    $finishings,
    static fn(array $item): bool => (int) $item['is_active'] === 1
));

$inactiveFinishings = $totalFinishings - $activeFinishings;

$isEditing = (int) $formData['id'] > 0;

require __DIR__ . '/includes/header.php';
?>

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

<!-- Finishing overview statistics -->
<div class="stats-grid materials-stats-grid">

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-label">Total Finishings</span>

            <div class="stat-icon orange">
                <i data-lucide="scissors"></i>
            </div>
        </div>

        <div class="stat-value">
            <?= $totalFinishings ?>
        </div>

        <div class="stat-description">
            All configured finishing options
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-label">Active Finishings</span>

            <div class="stat-icon green">
                <i data-lucide="circle-check"></i>
            </div>
        </div>

        <div class="stat-value">
            <?= $activeFinishings ?>
        </div>

        <div class="stat-description">
            Available in the configurator
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-label">Inactive Finishings</span>

            <div class="stat-icon purple">
                <i data-lucide="eye-off"></i>
            </div>
        </div>

        <div class="stat-value">
            <?= $inactiveFinishings ?>
        </div>

        <div class="stat-description">
            Hidden from customers
        </div>
    </div>

</div>

<!-- Finishing options table -->
<section class="admin-card">

    <div class="admin-card-header">
        <div>
            <h2>Finishing Options</h2>
            <p>Configure additional banner services and charges.</p>
        </div>

        <a href="finishings.php#finishingForm"
           class="admin-btn primary">
            <i data-lucide="plus"></i>
            Add Finishing
        </a>
    </div>

    <div class="table-responsive">
        <table class="admin-table">

            <thead>
                <tr>
                    <th>Finishing</th>
                    <th>Pricing Method</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($finishings as $finishing): ?>

                    <tr>
                        <td>
                            <div class="table-primary">
                                <?= escapeHtml($finishing['name']) ?>
                            </div>

                            <div class="table-secondary">
                                <?= escapeHtml($finishing['description']) ?>
                            </div>
                        </td>

                        <td>
                            <?= escapeHtml(
                                $pricingTypes[$finishing['pricing_type']]
                                ?? $finishing['pricing_type']
                            ) ?>
                        </td>

                        <td class="table-price">
                            <?= escapeHtml((string) $currency) ?>

                            <?= number_format(
                                (float) $finishing['price'],
                                2
                            ) ?>
                        </td>

                        <td>
                            <?php if ((int) $finishing['is_active'] === 1): ?>
                                <span class="status-badge active">
                                    Active
                                </span>
                            <?php else: ?>
                                <span class="status-badge inactive">
                                    Inactive
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="table-actions">

                                <a
                                    href="finishings.php?edit=<?= (int) $finishing['id'] ?>#finishingForm"
                                    class="admin-btn secondary sm"
                                >
                                    <i data-lucide="pencil"></i>
                                    Edit
                                </a>

                                <form method="POST">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escapeHtml(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="toggle">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= (int) $finishing['id'] ?>">

                                    <input type="hidden"
                                           name="status"
                                           value="<?= (int) $finishing['is_active'] === 1 ? '0' : '1' ?>">

                                    <button
                                        type="submit"
                                        class="admin-btn <?= (int) $finishing['is_active'] === 1 ? 'danger' : 'secondary' ?> sm"
                                    >
                                        <?= (int) $finishing['is_active'] === 1
                                            ? 'Deactivate'
                                            : 'Activate' ?>
                                    </button>

                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$finishings): ?>
                    <tr>
                        <td colspan="5">
                            <div class="admin-empty-state">
                                No finishing options configured.
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>
        </table>
    </div>

</section>

<!-- Create and edit finishing form -->
<section class="admin-card" id="finishingForm">

    <div class="admin-card-header">
        <div>
            <h2>
                <?= $isEditing
                    ? 'Edit Finishing Option'
                    : 'Add New Finishing Option' ?>
            </h2>

            <p>Define the finishing service and its pricing rules.</p>
        </div>

        <?php if ($isEditing): ?>
            <a href="finishings.php#finishingForm"
               class="admin-btn secondary">
                Cancel Edit
            </a>
        <?php endif; ?>
    </div>

    <div class="admin-card-body">

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeHtml(csrfToken()) ?>">

            <input type="hidden"
                   name="action"
                   value="save">

            <input type="hidden"
                   name="id"
                   value="<?= (int) $formData['id'] ?>">

            <div class="admin-form-grid">

                <div class="admin-form-group">
                    <label for="finishingName">
                        Finishing Name
                    </label>

                    <input
                        type="text"
                        id="finishingName"
                        name="name"
                        class="admin-form-control"
                        maxlength="150"
                        placeholder="e.g. Reinforced Corners"
                        value="<?= escapeHtml($formData['name']) ?>"
                        required
                    >
                </div>

                <div class="admin-form-group">
                    <label for="finishingPrice">
                        Price (<?= escapeHtml((string) $currency) ?>)
                    </label>

                    <input
                        type="number"
                        id="finishingPrice"
                        name="price"
                        class="admin-form-control"
                        min="0"
                        max="100000"
                        step="0.01"
                        placeholder="0.00"
                        value="<?= escapeHtml((string) $formData['price']) ?>"
                        required
                    >
                </div>

                <div class="admin-form-group full-width">

                    <label for="pricingType">
                        Pricing Method
                    </label>

                    <select
                        id="pricingType"
                        name="pricing_type"
                        class="admin-form-control"
                        required
                    >

                        <?php foreach ($pricingTypes as $value => $label): ?>

                            <option
                                value="<?= escapeHtml($value) ?>"
                                <?= $formData['pricing_type'] === $value
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= escapeHtml($label) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <span class="admin-form-help">
                        Fixed: per banner. Square meter: banner area.
                        Linear meter: total banner perimeter.
                    </span>

                </div>

                <div class="admin-form-group full-width">

                    <label for="finishingDescription">
                        Description
                    </label>

                    <textarea
                        id="finishingDescription"
                        name="description"
                        class="admin-form-control"
                        rows="4"
                        maxlength="2000"
                        placeholder="Describe the finishing service..."
                    ><?= escapeHtml($formData['description']) ?></textarea>

                </div>

                <div class="admin-form-group full-width">

                    <label class="admin-checkbox">

                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            <?= (int) $formData['is_active'] === 1
                                ? 'checked'
                                : '' ?>
                        >

                        Make this finishing available to customers

                    </label>

                </div>

            </div>

            <div class="admin-form-actions">

                <a href="finishings.php"
                   class="admin-btn secondary">
                    Cancel
                </a>

                <button type="submit" class="admin-btn primary">

                    <i data-lucide="save"></i>

                    <?= $isEditing
                        ? 'Save Changes'
                        : 'Create Finishing' ?>

                </button>

            </div>

        </form>

    </div>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
