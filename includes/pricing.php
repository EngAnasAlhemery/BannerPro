<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

// Calculate banner pricing using current database rates.
function calculateBannerPrice(
    int $materialId,
    float $width,
    float $height,
    int $quantity = 1,
    array $finishingIds = []
): array {
    $db = getDB();

    // Load application settings.
    $settings = $db->query(
        'SELECT setting_key, setting_value FROM settings'
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    $maxQuantity = (int) ($settings['max_quantity'] ?? 100);
    $currency = $settings['currency'] ?? 'USD';

    // Validate dimensions and quantity.
    if (
        !is_finite($width) ||
        !is_finite($height) ||
        $width <= 0 ||
        $height <= 0
    ) {
        throw new InvalidArgumentException(
            'Width and height must be positive numbers.'
        );
    }

    if ($quantity < 1 || $quantity > $maxQuantity) {
        throw new InvalidArgumentException(
            "Quantity must be between 1 and {$maxQuantity}."
        );
    }

    // Retrieve the selected active material.
    $stmt = $db->prepare(
        'SELECT * FROM materials
         WHERE id = ? AND is_active = 1'
    );

    $stmt->execute([$materialId]);

    $material = $stmt->fetch();

    if (!$material) {
        throw new InvalidArgumentException(
            'Selected material is unavailable.'
        );
    }

    // Validate material-specific width limits.
    if (
        $width < (float) $material['min_width_cm'] ||
        $width > (float) $material['max_width_cm']
    ) {
        throw new InvalidArgumentException(
            'Width is outside the allowed range.'
        );
    }

    // Validate material-specific height limits.
    if (
        $height < (float) $material['min_height_cm'] ||
        $height > (float) $material['max_height_cm']
    ) {
        throw new InvalidArgumentException(
            'Height is outside the allowed range.'
        );
    }

    // Convert square centimetres to square metres.
    $area = ($width * $height) / 10000;

    // Calculate the full perimeter in metres.
    $perimeter = (2 * ($width + $height)) / 100;

    // Calculate material cost per banner.
    $materialRate = (float) $material['price_per_sqm'];

    $materialCost = round($area * $materialRate, 2);

    $finishingCost = 0.0;
    $selectedFinishings = [];

    // Prevent duplicate finishing charges.
    $finishingIds = array_unique($finishingIds);

    // Retrieve and calculate each selected finishing option.
    $finishingStmt = $db->prepare(
        'SELECT * FROM finishing_options
         WHERE id = ? AND is_active = 1'
    );

    foreach ($finishingIds as $finishingId) {
        $finishingStmt->execute([(int) $finishingId]);

        $finishing = $finishingStmt->fetch();

        if (!$finishing) {
            throw new InvalidArgumentException(
                'Selected finishing option is unavailable.'
            );
        }

        $rate = (float) $finishing['price'];

        // Support multiple finishing pricing methods.
        switch ($finishing['pricing_type']) {
            case 'per_sqm':
                $cost = $area * $rate;
                break;

            case 'per_linear_meter':
                $cost = $perimeter * $rate;
                break;

            default:
                $cost = $rate;
                break;
        }

        $cost = round($cost, 2);

        $finishingCost += $cost;

        $selectedFinishings[] = [
            'id' => (int) $finishing['id'],
            'name' => $finishing['name'],
            'pricing_type' => $finishing['pricing_type'],
            'rate' => $rate,
            'cost' => $cost
        ];
    }

    // Calculate unit price and final order total.
    $unitPrice = round(
        $materialCost + $finishingCost,
        2
    );

    $totalPrice = round($unitPrice * $quantity, 2);
// Prevent monetary values from exceeding database column limits.
$maximumStoredAmount = 9999999999.99;

$amounts = [
    $materialCost,
    $finishingCost,
    $unitPrice,
    $totalPrice,
];

// Include individual finishing costs in the validation.
foreach ($selectedFinishings as $selectedFinishing) {
    $amounts[] = $selectedFinishing['cost'];
}

// Reject invalid or excessively large monetary values.
foreach ($amounts as $amount) {
    if (
        !is_finite($amount) ||
        $amount < 0 ||
        $amount > $maximumStoredAmount
    ) {
        throw new InvalidArgumentException(
            'The calculated order price exceeds the supported limit.'
        );
    }
}
    // Return the complete pricing breakdown.
    return [
        'material_id' => $materialId,
        'material_name' => $material['name'],
        'width_cm' => $width,
        'height_cm' => $height,
        'area_sqm' => round($area, 6),
        'perimeter_m' => round($perimeter, 4),
        'quantity' => $quantity,
        'material_rate' => $materialRate,
        'material_cost' => $materialCost,
        'finishing_cost' => round($finishingCost, 2),
        'finishings' => $selectedFinishings,
        'unit_price' => $unitPrice,
        'total_price' => $totalPrice,
        'currency' => $currency
    ];
}
