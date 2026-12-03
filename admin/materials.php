<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Protect the material management page.
requireAdmin();

// Define shared page information.
$pageTitle = 'Materials';
$pageDescription = 'Manage banner materials, pricing and dimension limits.';

$pdo = getDB();

$error = null;
$materials = [];
$editingMaterial = null;

// Retrieve and clear the session success message.
$success = $_SESSION['materials_success'] ?? null;

unset($_SESSION['materials_success']);

// Default values for new materials.
$formData = [
    'id' => 0,
    'name' => '',
    'description' => '',
    'price_per_sqm' => '',
    'min_width_cm' => '30.00',
    'max_width_cm' => '1000.00',
    'min_height_cm' => '30.00',
    'max_height_cm' => '500.00',
    'is_active' => 1,
];

// Retrieve the current system currency.
$currencyStatement = $pdo->prepare(
    "SELECT setting_value
     FROM settings
     WHERE setting_key = ?"
);

$currencyStatement->execute(['currency']);

$currency = (string) (
    $currencyStatement->fetchColumn() ?: 'USD'
);

// Safely retrieve a text field from the submitted form.
function materialText(string $key): string
{
    $value = $_POST[$key] ?? '';

    if (!is_string($value)) {
        throw new InvalidArgumentException(
            'Invalid form data.'
        );
    }

    return trim($value);
}

// Validate decimal values before saving them.
function materialDecimal(
    string $value,
    string $label,
    float $minimum,
    float $maximum
): float {

    if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $value)) {

        throw new InvalidArgumentException(
            $label . ' must be a valid number with up to two decimal places.'
        );

    }

    $number = (float) $value;

    if (
        !is_finite($number)
        || $number < $minimum
        || $number > $maximum
    ) {

        throw new InvalidArgumentException(
            $label . ' is outside the allowed range.'
        );

    }

    return $number;

}

// =========================================
// Process material management actions
// =========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Protect all write operations against CSRF.
    requireCsrfToken();

    try {

        $action = materialText('action');

        // Create or update a material.
        if ($action === 'save') {

            $rawId = materialText('id');

            $id = filter_var(
                $rawId,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                    ],
                ]
            );

            if ($id === false) {

                throw new InvalidArgumentException(
                    'Invalid material ID.'
                );

            }

            // Preserve submitted values if validation fails.
            $formData = [
                'id' => $id,
                'name' => materialText('name'),
                'description' => materialText('description'),
                'price_per_sqm' => materialText('price_per_sqm'),
                'min_width_cm' => materialText('min_width_cm'),
                'max_width_cm' => materialText('max_width_cm'),
                'min_height_cm' => materialText('min_height_cm'),
                'max_height_cm' => materialText('max_height_cm'),
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ];

            // Validate the material name.
            if (
                $formData['name'] === ''
                || mb_strlen($formData['name']) > 150
            ) {

                throw new InvalidArgumentException(
                    'Material name must contain between 1 and 150 characters.'
                );

            }

            // Validate the material description.
            if (mb_strlen($formData['description']) > 2000) {

                throw new InvalidArgumentException(
                    'Description cannot exceed 2000 characters.'
                );

            }

            // Validate pricing and dimensions.
            $price = materialDecimal(
                $formData['price_per_sqm'],
                'Price per square meter',
                0.01,
                100000
            );

            $minWidth = materialDecimal(
                $formData['min_width_cm'],
                'Minimum width',
                0.01,
                10000
            );

            $maxWidth = materialDecimal(
                $formData['max_width_cm'],
                'Maximum width',
                0.01,
                10000
            );

            $minHeight = materialDecimal(
                $formData['min_height_cm'],
                'Minimum height',
                0.01,
                10000
            );

            $maxHeight = materialDecimal(
                $formData['max_height_cm'],
                'Maximum height',
                0.01,
                10000
            );

            // Ensure dimension ranges are logically valid.
            if ($minWidth > $maxWidth) {

                throw new InvalidArgumentException(
                    'Minimum width cannot exceed maximum width.'
                );

            }

            if ($minHeight > $maxHeight) {

                throw new InvalidArgumentException(
                    'Minimum height cannot exceed maximum height.'
                );

            }

            // Prevent duplicate material names.
            $duplicateStatement = $pdo->prepare(
                "SELECT id
                 FROM materials
                 WHERE name = ?
                 AND id != ?
                 LIMIT 1"
            );

            $duplicateStatement->execute([
                $formData['name'],
                $id,
            ]);

            if ($duplicateStatement->fetchColumn()) {

                throw new InvalidArgumentException(
                    'A material with this name already exists.'
                );

            }

            // Prepare the validated database values.
            $values = [
                $formData['name'],
                $formData['description'],
                $price,
                $minWidth,
                $maxWidth,
                $minHeight,
                $maxHeight,
                $formData['is_active'],
            ];

            if ($id > 0) {

                // Verify that the material exists.
                $checkStatement = $pdo->prepare(
                    "SELECT id
                     FROM materials
                     WHERE id = ?"
                );

                $checkStatement->execute([$id]);

                if (!$checkStatement->fetchColumn()) {

                    throw new InvalidArgumentException(
                        'Material not found.'
                    );

                }

                // Update the existing material.
                $statement = $pdo->prepare(
                    "UPDATE materials SET
                        name = ?,
                        description = ?,
                        price_per_sqm = ?,
                        min_width_cm = ?,
                        max_width_cm = ?,
                        min_height_cm = ?,
                        max_height_cm = ?,
                        is_active = ?
                     WHERE id = ?"
                );

                $values[] = $id;

                $statement->execute($values);

                $_SESSION['materials_success'] =
                    'Material updated successfully.';

            } else {

                // Insert a new material.
                $statement = $pdo->prepare(
                    "INSERT INTO materials (
                        name,
                        description,
                        price_per_sqm,
                        min_width_cm,
                        max_width_cm,
                        min_height_cm,
                        max_height_cm,
                        is_active
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $statement->execute($values);

                $_SESSION['materials_success'] =
                    'Material created successfully.';

            }

        } elseif ($action === 'toggle') {

            // Validate the selected material ID.
            $id = filter_var(
                materialText('id'),
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                    ],
                ]
            );

            if ($id === false) {

                throw new InvalidArgumentException(
                    'Invalid material ID.'
                );

            }

            // Validate the requested material status.
            $status = materialText('status');

            if (!in_array($status, ['0', '1'], true)) {

                throw new InvalidArgumentException(
                    'Invalid material status.'
                );

            }

            // Change availability without deleting the material.
            $statement = $pdo->prepare(
                "UPDATE materials
                 SET is_active = ?
                 WHERE id = ?"
            );

            $statement->execute([
                (int) $status,
                $id,
            ]);

            if ($statement->rowCount() === 0) {

                throw new InvalidArgumentException(
                    'Material not found or status is unchanged.'
                );

            }

            $_SESSION['materials_success'] =
                $status === '1'
                    ? 'Material activated successfully.'
                    : 'Material deactivated successfully.';

        } else {

            throw new InvalidArgumentException(
                'Invalid material action.'
            );

        }

        // Prevent duplicate submissions when refreshing.
        header('Location: materials.php', true, 303);

        exit;

    } catch (InvalidArgumentException $exception) {

        $error = $exception->getMessage();

    } catch (Throwable $exception) {

        error_log(
            'BannerPro materials error: '
            . $exception->getMessage()
        );

        $error =
            'Unable to save the material. Please try again.';

    }

}

// =========================================
// Retrieve materials and editing data
// =========================================

try {

    // Load a material when the edit action is requested.
    if (
        $_SERVER['REQUEST_METHOD'] === 'GET'
        && isset($_GET['edit'])
    ) {

        $editId = filter_var(
            $_GET['edit'],
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($editId === false) {

            throw new InvalidArgumentException(
                'Invalid material ID.'
            );

        }

        $statement = $pdo->prepare(
            "SELECT *
             FROM materials
             WHERE id = ?"
        );

        $statement->execute([$editId]);

        $editingMaterial = $statement->fetch();

        if (!$editingMaterial) {

            throw new InvalidArgumentException(
                'Material not found.'
            );

        }

        $formData = $editingMaterial;

    }

} catch (InvalidArgumentException $exception) {

    $error = $exception->getMessage();

} catch (Throwable $exception) {

    error_log(
        'BannerPro material retrieval error: '
        . $exception->getMessage()
    );

    $error = 'Unable to load the selected material.';

}

// Retrieve all materials, including inactive materials.
try {

    $materials = $pdo->query(
        "SELECT *
         FROM materials
         ORDER BY is_active DESC, id ASC"
    )->fetchAll();

} catch (Throwable $exception) {

    error_log(
        'BannerPro materials list error: '
        . $exception->getMessage()
    );

    $error = 'Unable to load the materials list.';

}

// Calculate material statistics.
$totalMaterials = count($materials);

$activeMaterials = count(
    array_filter(
        $materials,
        static fn(array $material): bool =>
            (int) $material['is_active'] === 1
    )
);

$inactiveMaterials = $totalMaterials - $activeMaterials;

$isEditing = (int) $formData['id'] > 0;

// Load the shared administration layout.
require __DIR__ . '/includes/header.php';

?>

<!-- Success notification -->
<?php if ($success !== null): ?>

    <div class="admin-alert admin-alert-success">

        <i data-lucide="check-circle"></i>

        <span><?= escapeHtml($success) ?></span>

    </div>

<?php endif; ?>

<!-- Error notification -->
<?php if ($error !== null): ?>

    <div class="admin-alert admin-alert-error">

        <i data-lucide="alert-circle"></i>

        <span><?= escapeHtml($error) ?></span>

    </div>

<?php endif; ?>

<!-- Material statistics -->
<section class="stats-grid materials-stats-grid">

    <article class="stat-card">

        <div class="stat-card-header">

            <div class="stat-icon orange">

                <i data-lucide="layers"></i>

            </div>

        </div>

        <div class="stat-label">
            Total Materials
        </div>

        <div class="stat-value">
            <?= number_format($totalMaterials) ?>
        </div>

        <div class="stat-description">
            All configured materials
        </div>

    </article>

    <article class="stat-card">

        <div class="stat-card-header">

            <div class="stat-icon green">

                <i data-lucide="check-circle"></i>

            </div>

        </div>

        <div class="stat-label">
            Active Materials
        </div>

        <div class="stat-value">
            <?= number_format($activeMaterials) ?>
        </div>

        <div class="stat-description">
            Available to customers
        </div>

    </article>

    <article class="stat-card">

        <div class="stat-card-header">

            <div class="stat-icon purple">

                <i data-lucide="pause-circle"></i>

            </div>

        </div>

        <div class="stat-label">
            Inactive Materials
        </div>

        <div class="stat-value">
            <?= number_format($inactiveMaterials) ?>
        </div>

        <div class="stat-description">
            Hidden from the configurator
        </div>

    </article>

</section>

<!-- Material management table -->
<section class="admin-card">

    <div class="admin-card-header">

        <div>

            <h2>Banner Materials</h2>

            <p>
                Manage available materials and pricing rules.
            </p>

        </div>

        <a
            href="materials.php#materialForm"
            class="admin-btn admin-btn-primary"
        >

            <i data-lucide="plus"></i>

            Add Material

        </a>

    </div>

    <?php if (empty($materials)): ?>

        <div class="admin-empty-state">

            <i data-lucide="layers"></i>

            <h3>No materials found</h3>

            <p>Create your first banner material.</p>

        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="admin-table">

                <thead>

                    <tr>

                        <th>Material</th>
                        <th>Price / m²</th>
                        <th>Width Range</th>
                        <th>Height Range</th>
                        <th>Status</th>
                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($materials as $material): ?>

                        <?php

                            $isActive =
                                (int) $material['is_active'] === 1;

                        ?>

                        <tr>

                            <td>

                                <span class="table-primary">

                                    <?= escapeHtml(
                                        $material['name']
                                    ) ?>

                                </span>

                                <span class="table-secondary">

                                    <?= escapeHtml(
                                        $material['description']
                                    ) ?>

                                </span>

                            </td>

                            <td>

                                <span class="table-price">

                                    <?= escapeHtml($currency) ?>

                                    <?= number_format(
                                        (float) $material['price_per_sqm'],
                                        2
                                    ) ?>

                                </span>

                            </td>

                            <td>

                                <?= number_format(
                                    (float) $material['min_width_cm'],
                                    2
                                ) ?>

                                -

                                <?= number_format(
                                    (float) $material['max_width_cm'],
                                    2
                                ) ?>

                                cm

                            </td>

                            <td>

                                <?= number_format(
                                    (float) $material['min_height_cm'],
                                    2
                                ) ?>

                                -

                                <?= number_format(
                                    (float) $material['max_height_cm'],
                                    2
                                ) ?>

                                cm

                            </td>

                            <td>

                                <span class="status-badge <?= $isActive ? 'active' : 'inactive' ?>">

                                    <?= $isActive ? 'Active' : 'Inactive' ?>

                                </span>

                            </td>

                            <td>

                                <div class="table-actions">

                                    <!-- Edit material -->
                                    <a
                                        href="materials.php?edit=<?= (int) $material['id'] ?>#materialForm"
                                        class="admin-btn admin-btn-secondary admin-btn-sm"
                                    >

                                        <i data-lucide="pencil"></i>

                                        Edit

                                    </a>

                                    <!-- Change material availability -->
                                    <form
                                        method="POST"
                                        action="materials.php"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= escapeHtml(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="toggle"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $material['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="status"
                                            value="<?= $isActive ? '0' : '1' ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="admin-btn admin-btn-sm <?= $isActive ? 'admin-btn-danger' : 'admin-btn-secondary' ?>"
                                        >

                                            <i data-lucide="<?= $isActive ? 'pause' : 'play' ?>"></i>

                                            <?= $isActive ? 'Deactivate' : 'Activate' ?>

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</section>

<!-- Create or edit material form -->
<section class="admin-card" id="materialForm">

    <div class="admin-card-header">

        <div>

            <h2>

                <?= $isEditing
                    ? 'Edit Material'
                    : 'Add New Material' ?>

            </h2>

            <p>
                Configure pricing and supported banner dimensions.
            </p>

        </div>

        <?php if ($isEditing): ?>

            <a
                href="materials.php#materialForm"
                class="admin-btn admin-btn-secondary"
            >

                <i data-lucide="x"></i>

                Cancel Editing

            </a>

        <?php endif; ?>

    </div>

    <div class="admin-card-body">

        <form method="POST" action="materials.php#materialForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeHtml(csrfToken()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="save"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int) $formData['id'] ?>"
            >

            <div class="admin-form-grid">

                <!-- Material name -->
                <div class="admin-form-group">

                    <label for="materialName">
                        Material Name *
                    </label>

                    <input
                        type="text"
                        id="materialName"
                        name="name"
                        class="admin-form-control"
                        maxlength="150"
                        placeholder="e.g. Premium Vinyl Banner"
                        value="<?= escapeHtml($formData['name']) ?>"
                        required
                    >

                </div>

                <!-- Material price -->
                <div class="admin-form-group">

                    <label for="materialPrice">

                        Price per Square Meter
                        (<?= escapeHtml($currency) ?>) *

                    </label>

                    <input
                        type="number"
                        id="materialPrice"
                        name="price_per_sqm"
                        class="admin-form-control"
                        min="0.01"
                        max="100000"
                        step="0.01"
                        placeholder="0.00"
                        value="<?= escapeHtml((string) $formData['price_per_sqm']) ?>"
                        required
                    >

                    <small class="admin-form-help">

                        Base material cost for each square meter.

                    </small>

                </div>

                <!-- Material description -->
                <div class="admin-form-group full-width">

                    <label for="materialDescription">
                        Description
                    </label>

                    <textarea
                        id="materialDescription"
                        name="description"
                        class="admin-form-control"
                        maxlength="2000"
                        placeholder="Describe the material and its applications..."
                    ><?= escapeHtml($formData['description']) ?></textarea>

                </div>

                <!-- Minimum width -->
                <div class="admin-form-group">

                    <label for="minWidth">
                        Minimum Width (cm) *
                    </label>

                    <input
                        type="number"
                        id="minWidth"
                        name="min_width_cm"
                        class="admin-form-control"
                        min="0.01"
                        max="10000"
                        step="0.01"
                        value="<?= escapeHtml((string) $formData['min_width_cm']) ?>"
                        required
                    >

                </div>

                <!-- Maximum width -->
                <div class="admin-form-group">

                    <label for="maxWidth">
                        Maximum Width (cm) *
                    </label>

                    <input
                        type="number"
                        id="maxWidth"
                        name="max_width_cm"
                        class="admin-form-control"
                        min="0.01"
                        max="10000"
                        step="0.01"
                        value="<?= escapeHtml((string) $formData['max_width_cm']) ?>"
                        required
                    >

                </div>

                <!-- Minimum height -->
                <div class="admin-form-group">

                    <label for="minHeight">
                        Minimum Height (cm) *
                    </label>

                    <input
                        type="number"
                        id="minHeight"
                        name="min_height_cm"
                        class="admin-form-control"
                        min="0.01"
                        max="10000"
                        step="0.01"
                        value="<?= escapeHtml((string) $formData['min_height_cm']) ?>"
                        required
                    >

                </div>

                <!-- Maximum height -->
                <div class="admin-form-group">

                    <label for="maxHeight">
                        Maximum Height (cm) *
                    </label>

                    <input
                        type="number"
                        id="maxHeight"
                        name="max_height_cm"
                        class="admin-form-control"
                        min="0.01"
                        max="10000"
                        step="0.01"
                        value="<?= escapeHtml((string) $formData['max_height_cm']) ?>"
                        required
                    >

                </div>

                <!-- Material availability -->
                <div class="admin-form-group full-width">

                    <label class="admin-checkbox">

                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            <?= (int) $formData['is_active'] === 1 ? 'checked' : '' ?>
                        >

                        Make this material available to customers

                    </label>

                    <small class="admin-form-help">

                        Inactive materials are hidden from the customer
                        configurator without affecting previous orders.

                    </small>

                </div>

            </div>

            <!-- Form actions -->
            <div class="admin-form-actions">

                <a
                    href="materials.php"
                    class="admin-btn admin-btn-secondary"
                >

                    Cancel

                </a>

                <button
                    type="submit"
                    class="admin-btn admin-btn-primary"
                >

                    <i data-lucide="save"></i>

                    <?= $isEditing
                        ? 'Save Changes'
                        : 'Create Material' ?>

                </button>

            </div>

        </form>

    </div>

</section>

<?php

require __DIR__ . '/includes/footer.php';

?>
