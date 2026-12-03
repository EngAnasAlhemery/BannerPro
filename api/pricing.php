<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/pricing.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Allow POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);

    exit;
}

try {
    // Read and decode the JSON request body.
    $data = json_decode(
        file_get_contents('php://input'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    // Validate required request fields.
    if (
        !is_array($data) ||
        !isset(
            $data['material_id'],
            $data['width'],
            $data['height']
        )
    ) {
        throw new InvalidArgumentException(
            'Material, width and height are required.'
        );
    }

    // Validate numeric input values.
    $materialId = filter_var(
        $data['material_id'],
        FILTER_VALIDATE_INT
    );

    $quantity = filter_var(
        $data['quantity'] ?? 1,
        FILTER_VALIDATE_INT
    );

    if (
        $materialId === false ||
        $materialId < 1 ||
        $quantity === false ||
        !is_numeric($data['width']) ||
        !is_numeric($data['height'])
    ) {
        throw new InvalidArgumentException(
            'Invalid material, dimensions or quantity.'
        );
    }

    // Validate selected finishing options.
    $finishingIds = $data['finishing_ids'] ?? [];

    if (!is_array($finishingIds)) {
        throw new InvalidArgumentException(
            'Finishing options must be an array.'
        );
    }

    foreach ($finishingIds as $id) {
        if (
            filter_var($id, FILTER_VALIDATE_INT) === false ||
            (int) $id < 1
        ) {
            throw new InvalidArgumentException(
                'Invalid finishing option.'
            );
        }
    }

    $finishingIds = array_unique(
        array_map('intval', $finishingIds)
    );

    // Calculate the price using server-side database rates.
    $pricing = calculateBannerPrice(
        $materialId,
        (float) $data['width'],
        (float) $data['height'],
        $quantity,
        $finishingIds
    );

    // Return the calculated price breakdown.
    echo json_encode([
        'success' => true,
        'data' => $pricing
    ], JSON_PRETTY_PRINT);

} catch (InvalidArgumentException | JsonException $e) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

} catch (Throwable $e) {
    // Log unexpected errors without exposing server details.
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to calculate banner price.'
    ]);
}
