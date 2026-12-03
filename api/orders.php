<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/pricing.php';
require_once __DIR__ . '/../includes/upload.php';

// Allow POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);

    exit;
}

$pdo = null;
$artwork = null;
$committed = false;

/**
 * Validate a customer text field.
 */
function orderText(
    string $key,
    int $maxLength,
    bool $required = true
): string {
    $value = $_POST[$key] ?? '';

    if (!is_string($value)) {
        throw new InvalidArgumentException(
            "Invalid {$key}."
        );
    }

    $value = trim($value);

    if ($required && $value === '') {
        throw new InvalidArgumentException(
            "{$key} is required."
        );
    }

    if (mb_strlen($value, 'UTF-8') > $maxLength) {
        throw new InvalidArgumentException(
            "{$key} exceeds the allowed length."
        );
    }

    return $value;
}

try {
    // Reject empty or oversized multipart requests.
    if (empty($_POST) && empty($_FILES)) {
        throw new InvalidArgumentException(
            'Empty request or upload size limit exceeded.'
        );
    }

    // =========================================
    // 01. Validate customer information
    // =========================================

    $jobName = orderText('job_name', 255);

    $customerName = orderText(
        'customer_name',
        150
    );

    $customerEmail = orderText(
        'customer_email',
        255
    );

    $artworkNotes = orderText(
        'artwork_notes',
        5000,
        false
    );

    if (!filter_var(
        $customerEmail,
        FILTER_VALIDATE_EMAIL
    )) {
        throw new InvalidArgumentException(
            'Please enter a valid email address.'
        );
    }

    // =========================================
    // 02. Validate banner configuration
    // =========================================

    $materialId = filter_var(
        $_POST['material_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $quantity = filter_var(
        $_POST['quantity'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $width = filter_var(
        $_POST['width'] ?? null,
        FILTER_VALIDATE_FLOAT
    );

    $height = filter_var(
        $_POST['height'] ?? null,
        FILTER_VALIDATE_FLOAT
    );

    if (
        $materialId === false ||
        $quantity === false ||
        $width === false ||
        $height === false ||
        !is_finite($width) ||
        !is_finite($height) ||
        $width <= 0 ||
        $height <= 0
    ) {
        throw new InvalidArgumentException(
            'Invalid banner configuration.'
        );
    }

    // Normalize dimensions to database precision.
    $width = round($width, 2);
    $height = round($height, 2);

    // Validate selected finishing options.
    $rawFinishings = $_POST['finishing_ids'] ?? [];

    if (!is_array($rawFinishings)) {
        throw new InvalidArgumentException(
            'Invalid finishing options.'
        );
    }

    $finishingIds = [];

    foreach ($rawFinishings as $value) {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            throw new InvalidArgumentException(
                'Invalid finishing option.'
            );
        }

        $finishingIds[] = $id;
    }

    $finishingIds = array_values(
        array_unique($finishingIds)
    );

    // =========================================
    // 03. Calculate authoritative order pricing
    // =========================================

    // Never trust prices submitted by the browser.
    $pricing = calculateBannerPrice(
        $materialId,
        $width,
        $height,
        $quantity,
        $finishingIds
    );

    // =========================================
    // 04. Validate and store artwork
    // =========================================

    $artwork = uploadArtwork(
        $_FILES['artwork'] ?? null
    );

    // Require either an artwork file or design instructions.
    if ($artwork === null && $artworkNotes === '') {
        throw new InvalidArgumentException(
            'Please upload artwork or provide design instructions.'
        );
    }

    // =========================================
    // 05. Start database transaction
    // =========================================

    $pdo = getDB();

    $pdo->beginTransaction();

    // Generate a unique and unpredictable order reference.
    $orderNumber = 'BP-'
        . gmdate('Ymd')
        . '-'
        . strtoupper(bin2hex(random_bytes(6)));

    // =========================================
    // 06. Save the main order
    // =========================================

    $statement = $pdo->prepare(
        "INSERT INTO orders (
            order_number,
            job_name,
            customer_name,
            customer_email,
            material_id,
            material_name,
            width_cm,
            height_cm,
            area_sqm,
            quantity,
            material_rate,
            material_cost,
            finishing_cost,
            total_price,
            currency,
            artwork_notes,
            status
        ) VALUES (
            :order_number,
            :job_name,
            :customer_name,
            :customer_email,
            :material_id,
            :material_name,
            :width_cm,
            :height_cm,
            :area_sqm,
            :quantity,
            :material_rate,
            :material_cost,
            :finishing_cost,
            :total_price,
            :currency,
            :artwork_notes,
            :status
        )"
    );

    $statement->execute([
        'order_number' => $orderNumber,
        'job_name' => $jobName,
        'customer_name' => $customerName,
        'customer_email' => $customerEmail,
        'material_id' => $pricing['material_id'],
        'material_name' => $pricing['material_name'],
        'width_cm' => $pricing['width_cm'],
        'height_cm' => $pricing['height_cm'],
        'area_sqm' => $pricing['area_sqm'],
        'quantity' => $pricing['quantity'],
        'material_rate' => $pricing['material_rate'],
        'material_cost' => $pricing['material_cost'],
        'finishing_cost' => $pricing['finishing_cost'],
        'total_price' => $pricing['total_price'],
        'currency' => $pricing['currency'],
        'artwork_notes' => $artworkNotes,
        'status' => 'pending'
    ]);

    $orderId = (int) $pdo->lastInsertId();

    // =========================================
    // 07. Save selected finishing options
    // =========================================

    $finishingStatement = $pdo->prepare(
        "INSERT INTO order_finishings (
            order_id,
            finishing_id,
            finishing_name,
            pricing_type,
            unit_price,
            calculated_cost
        ) VALUES (
            :order_id,
            :finishing_id,
            :finishing_name,
            :pricing_type,
            :unit_price,
            :calculated_cost
        )"
    );

    foreach ($pricing['finishings'] as $finishing) {
        $finishingStatement->execute([
            'order_id' => $orderId,
            'finishing_id' => $finishing['id'],
            'finishing_name' => $finishing['name'],
            'pricing_type' => $finishing['pricing_type'],
            'unit_price' => $finishing['rate'],
            'calculated_cost' => $finishing['cost']
        ]);
    }

    // =========================================
    // 08. Save artwork metadata
    // =========================================

    if ($artwork !== null) {
        $artworkStatement = $pdo->prepare(
            "INSERT INTO artwork_files (
                order_id,
                original_name,
                stored_name,
                mime_type,
                file_size
            ) VALUES (
                :order_id,
                :original_name,
                :stored_name,
                :mime_type,
                :file_size
            )"
        );

        $artworkStatement->execute([
            'order_id' => $orderId,
            'original_name' => $artwork['original_name'],
            'stored_name' => $artwork['stored_name'],
            'mime_type' => $artwork['mime_type'],
            'file_size' => $artwork['file_size']
        ]);
    }

    // =========================================
    // 09. Commit the complete order
    // =========================================

    $pdo->commit();

    $committed = true;

    http_response_code(201);

    echo json_encode([
        'success' => true,
        'message' => 'Your order has been submitted successfully.',
        'data' => [
            'order_number' => $orderNumber,
            'job_name' => $jobName,
            'material_name' => $pricing['material_name'],
            'width_cm' => $pricing['width_cm'],
            'height_cm' => $pricing['height_cm'],
            'quantity' => $pricing['quantity'],
            'unit_price' => $pricing['unit_price'],
            'total_price' => $pricing['total_price'],
            'currency' => $pricing['currency'],
            'artwork_uploaded' => $artwork !== null,
            'status' => 'pending'
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $error) {
    // Roll back incomplete database changes.
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Remove stored artwork if the order was not committed.
    if (!$committed && $artwork !== null) {
        deleteArtwork($artwork['stored_name']);
    }

    // Return safe validation messages to the customer.
    if ($error instanceof InvalidArgumentException) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $error->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    } else {
        // Log internal errors without exposing database details.
        error_log(
            'BannerPro order error: '
            . $error->getMessage()
        );

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Unable to submit your order. Please try again.'
        ]);
    }
}
