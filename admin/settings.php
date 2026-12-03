<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

requireAdmin();

$pageTitle = 'Settings';
$pageDescription = 'Configure store currency, order limits and artwork upload rules.';

$pdo = getDB();

$error = '';
$success = $_SESSION['settings_success'] ?? '';

unset($_SESSION['settings_success']);

// Supported store currencies.
$currencies = [
    'USD' => 'US Dollar (USD)',
    'GBP' => 'British Pound (GBP)',
    'EUR' => 'Euro (EUR)',
    'CAD' => 'Canadian Dollar (CAD)',
    'AUD' => 'Australian Dollar (AUD)',
    'SAR' => 'Saudi Riyal (SAR)',
    'AED' => 'UAE Dirham (AED)',
    'EGP' => 'Egyptian Pound (EGP)',
];

// Supported file formats must match the upload validator.
$supportedFormats = [
    'pdf' => 'PDF Document',
    'jpg' => 'JPG Image',
    'jpeg' => 'JPEG Image',
    'png' => 'PNG Image',
];

// Default settings.
$settings = [
    'currency' => 'USD',
    'max_quantity' => '100',
    'max_upload_size_mb' => '20',
    'allowed_extensions' => 'pdf,jpg,jpeg,png',
];

// Load current settings from the database.
$rows = $pdo->query(
    'SELECT setting_key, setting_value FROM settings'
)->fetchAll();

foreach ($rows as $row) {
    if (array_key_exists($row['setting_key'], $settings)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Convert PHP configuration values into bytes.
function settingsIniBytes(string $value): int
{
    $value = trim($value);

    if ($value === '') {
        return 0;
    }

    $number = (float) $value;
    $unit = strtolower(substr($value, -1));

    return (int) match ($unit) {
        'g' => $number * 1073741824,
        'm' => $number * 1048576,
        'k' => $number * 1024,
        default => $number,
    };
}

// Calculate a safe upload limit based on server configuration.
$serverUploadBytes = settingsIniBytes(
    (string) ini_get('upload_max_filesize')
);

$serverPostBytes = settingsIniBytes(
    (string) ini_get('post_max_size')
);

$uploadLimits = [20 * 1048576];

if ($serverUploadBytes > 0) {
    $uploadLimits[] = $serverUploadBytes;
}

if ($serverPostBytes > 0) {
    // Reserve space for multipart form data.
    $uploadLimits[] = max(
        0,
        $serverPostBytes - 1048576
    );
}

$maximumUploadLimit = (int) floor(
    min($uploadLimits) / 1048576
);

$selectedFormats = array_values(array_intersect(
    array_keys($supportedFormats),
    explode(',', $settings['allowed_extensions'])
));

// Handle settings updates.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();

    try {
        $currency = $_POST['currency'] ?? '';

        if (
            !is_string($currency) ||
            !array_key_exists($currency, $currencies)
        ) {
            throw new InvalidArgumentException(
                'Please select a supported currency.'
            );
        }

        $maxQuantity = filter_var(
            $_POST['max_quantity'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 100,
                ],
            ]
        );

        if ($maxQuantity === false) {
            throw new InvalidArgumentException(
                'Maximum quantity must be between 1 and 100.'
            );
        }

        if ($maximumUploadLimit < 1) {
            throw new InvalidArgumentException(
                'Server upload limits must be configured before saving.'
            );
        }

        $maxUploadSize = filter_var(
            $_POST['max_upload_size_mb'] ?? null,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => $maximumUploadLimit,
                ],
            ]
        );

        if ($maxUploadSize === false) {
            throw new InvalidArgumentException(
                'Upload size must be between 1 and '
                . $maximumUploadLimit
                . ' MB.'
            );
        }

        $formats = $_POST['allowed_extensions'] ?? [];

        if (!is_array($formats) || !$formats) {
            throw new InvalidArgumentException(
                'Select at least one allowed file format.'
            );
        }

        // Validate every selected file extension.
        foreach ($formats as $format) {
            if (
                !is_string($format) ||
                !array_key_exists($format, $supportedFormats)
            ) {
                throw new InvalidArgumentException(
                    'An unsupported file format was selected.'
                );
            }
        }

        $formats = array_values(array_unique($formats));

        // Prepare validated settings for storage.
        $newSettings = [
            'currency' => $currency,
            'max_quantity' => (string) $maxQuantity,
            'max_upload_size_mb' => (string) $maxUploadSize,
            'allowed_extensions' => implode(',', $formats),
        ];

        // Save all settings in a single transaction.
        $pdo->beginTransaction();

        $statement = $pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );

        foreach ($newSettings as $key => $value) {
            $statement->execute([$key, $value]);
        }

        $pdo->commit();

        $_SESSION['settings_success'] =
            'Settings updated successfully.';

        // Prevent duplicate submissions on refresh.
        header('Location: settings.php', true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($exception->getMessage());

        $error = 'Unable to save settings. Please try again.';
    }
}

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

<!-- Current configuration overview -->
<div class="stats-grid materials-stats-grid">

    <div class="stat-card">

        <div class="stat-card-header">
            <span class="stat-label">Store Currency</span>

            <div class="stat-icon orange">
                <i data-lucide="wallet"></i>
            </div>
        </div>

        <div class="stat-value">
            <?= escapeHtml($settings['currency']) ?>
        </div>

        <div class="stat-description">
            Currency used for new orders
        </div>

    </div>

    <div class="stat-card">

        <div class="stat-card-header">
            <span class="stat-label">Maximum Quantity</span>

            <div class="stat-icon blue">
                <i data-lucide="package"></i>
            </div>
        </div>

        <div class="stat-value">
            <?= (int) $settings['max_quantity'] ?>
        </div>

        <div class="stat-description">
            Maximum banners per order
        </div>

    </div>

    <div class="stat-card">

        <div class="stat-card-header">
            <span class="stat-label">Upload Limit</span>

            <div class="stat-icon green">
                <i data-lucide="upload-cloud"></i>
            </div>
        </div>

        <div class="stat-value">
            <?= (int) $settings['max_upload_size_mb'] ?> MB
        </div>

        <div class="stat-description">
            Maximum artwork file size
        </div>

    </div>

</div>

<form method="POST" class="settings-form">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= escapeHtml(csrfToken()) ?>"
    >

    <div class="settings-grid">

        <!-- General store configuration -->
        <section class="admin-card">

            <div class="admin-card-header">
                <div>
                    <h2>General Settings</h2>
                    <p>Manage currency and order restrictions.</p>
                </div>

                <i data-lucide="settings"></i>
            </div>

            <div class="admin-card-body">

                <div class="settings-fields">

                    <div class="admin-form-group">

                        <label for="currency">
                            Store Currency
                        </label>

                        <select
                            id="currency"
                            name="currency"
                            class="admin-form-control"
                            required
                        >

                            <?php foreach ($currencies as $value => $label): ?>

                                <option
                                    value="<?= escapeHtml($value) ?>"
                                    <?= $settings['currency'] === $value
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= escapeHtml($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <span class="admin-form-help">
                            Applies to new orders and catalog prices.
                            Existing orders retain their original currency.
                        </span>

                    </div>

                    <div class="settings-notice">

                        <i data-lucide="info"></i>

                        <p>
                            Changing currency does not convert existing
                            material or finishing rates. Review catalog
                            prices after changing the currency.
                        </p>

                    </div>

                    <div class="admin-form-group">

                        <label for="maxQuantity">
                            Maximum Order Quantity
                        </label>

                        <input
                            type="number"
                            id="maxQuantity"
                            name="max_quantity"
                            class="admin-form-control"
                            min="1"
                            max="100"
                            step="1"
                            value="<?= (int) $settings['max_quantity'] ?>"
                            required
                        >

                        <span class="admin-form-help">
                            Maximum number of banners allowed
                            in a single order.
                        </span>

                    </div>

                </div>

            </div>

        </section>

        <!-- Artwork upload configuration -->
        <section class="admin-card">

            <div class="admin-card-header">
                <div>
                    <h2>Artwork Upload Settings</h2>
                    <p>Control accepted artwork files.</p>
                </div>

                <i data-lucide="file-image"></i>
            </div>

            <div class="admin-card-body">

                <div class="settings-fields">

                    <div class="admin-form-group">

                        <label for="maxUploadSize">
                            Maximum File Size (MB)
                        </label>

                        <input
                            type="number"
                            id="maxUploadSize"
                            name="max_upload_size_mb"
                            class="admin-form-control"
                            min="1"
                            max="<?= $maximumUploadLimit ?>"
                            step="1"
                            value="<?= (int) $settings['max_upload_size_mb'] ?>"
                            required
                        >

                        <span class="admin-form-help">
                            Maximum configurable limit:
                            <?= $maximumUploadLimit ?> MB.
                        </span>

                    </div>

                    <fieldset class="settings-format-fieldset">

                        <legend>Allowed File Formats</legend>

                        <div class="settings-format-grid">

                            <?php foreach ($supportedFormats as $extension => $label): ?>

                                <label class="settings-format-option">

                                    <input
                                        type="checkbox"
                                        name="allowed_extensions[]"
                                        value="<?= escapeHtml($extension) ?>"
                                        <?= in_array(
                                            $extension,
                                            $selectedFormats,
                                            true
                                        ) ? 'checked' : '' ?>
                                    >

                                    <div class="settings-format-info">

                                        <strong>
                                            .<?= escapeHtml(strtoupper($extension)) ?>
                                        </strong>

                                        <span>
                                            <?= escapeHtml($label) ?>
                                        </span>

                                    </div>

                                    <i data-lucide="file"></i>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </fieldset>

                    <div class="settings-notice">

                        <i data-lucide="shield-check"></i>

                        <p>
                            Uploaded files are validated by extension,
                            MIME type and file size before storage.
                        </p>

                    </div>

                </div>

            </div>

        </section>

    </div>

    <!-- Server configuration overview -->
    <section class="admin-card">

        <div class="admin-card-header">

            <div>
                <h2>Server Information</h2>
                <p>Current server capabilities and upload configuration.</p>
            </div>

            <i data-lucide="server"></i>

        </div>

        <div class="admin-card-body">

            <div class="settings-server-grid">

                <div class="settings-server-item">
                    <span>PHP Version</span>
                    <strong><?= escapeHtml(PHP_VERSION) ?></strong>
                </div>

                <div class="settings-server-item">
                    <span>Database Connection</span>
                    <strong class="settings-connected">
                        <i data-lucide="circle-check"></i>
                        Connected
                    </strong>
                </div>

                <div class="settings-server-item">
                    <span>PHP Upload Limit</span>
                    <strong>
                        <?= escapeHtml((string) ini_get('upload_max_filesize')) ?>
                    </strong>
                </div>

                <div class="settings-server-item">
                    <span>PHP POST Limit</span>
                    <strong>
                        <?= escapeHtml((string) ini_get('post_max_size')) ?>
                    </strong>
                </div>

                <div class="settings-server-item">
                    <span>Fileinfo Extension</span>
                    <strong>
                        <?= extension_loaded('fileinfo')
                            ? 'Enabled'
                            : 'Disabled' ?>
                    </strong>
                </div>

                <div class="settings-server-item">
                    <span>Application Version</span>
                    <strong>1.0.0</strong>
                </div>

            </div>

        </div>

    </section>

    <!-- Settings form actions -->
    <div class="settings-save-bar">

        <div>

            <strong>Save your configuration</strong>

            <p>
                Changes apply to new orders and pricing requests.
            </p>

        </div>

        <div class="settings-save-actions">

            <a href="settings.php" class="admin-btn secondary">
                Reset Changes
            </a>

            <button type="submit" class="admin-btn primary">
                <i data-lucide="save"></i>
                Save Settings
            </button>

        </div>

    </div>

</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
