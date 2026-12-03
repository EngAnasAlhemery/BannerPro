<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Allow GET requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);

    exit;
}

try {
    $db = getDB();

    // Retrieve all active banner materials.
    $materials = $db->query(
        'SELECT
            id,
            name,
            description,
            price_per_sqm,
            min_width_cm,
            max_width_cm,
            min_height_cm,
            max_height_cm
        FROM materials
        WHERE is_active = 1
        ORDER BY id ASC'
    )->fetchAll();

    // Retrieve all active finishing options.
    $finishings = $db->query(
        'SELECT
            id,
            name,
            description,
            pricing_type,
            price
        FROM finishing_options
        WHERE is_active = 1
        ORDER BY id ASC'
    )->fetchAll();

    // Retrieve public application settings only.
    $settings = $db->query(
        "SELECT setting_key, setting_value
        FROM settings
        WHERE setting_key IN (
            'currency',
            'max_upload_size_mb',
            'allowed_extensions',
            'max_quantity'
        )"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    // Normalize material values for JavaScript.
    foreach ($materials as &$material) {
        $material['id'] = (int) $material['id'];
        $material['price_per_sqm'] =
            (float) $material['price_per_sqm'];

        $material['min_width_cm'] =
            (float) $material['min_width_cm'];

        $material['max_width_cm'] =
            (float) $material['max_width_cm'];

        $material['min_height_cm'] =
            (float) $material['min_height_cm'];

        $material['max_height_cm'] =
            (float) $material['max_height_cm'];
    }

    unset($material);

    // Normalize finishing option values.
    foreach ($finishings as &$finishing) {
        $finishing['id'] = (int) $finishing['id'];
        $finishing['price'] = (float) $finishing['price'];
    }

    unset($finishing);

    // Return the public configurator catalog.
    echo json_encode([
        'success' => true,
        'data' => [
            'materials' => $materials,
            'finishings' => $finishings,
            'settings' => [
                'currency' => $settings['currency'] ?? 'USD',

                'max_upload_size_mb' =>
                    (int) ($settings['max_upload_size_mb'] ?? 20),

                'allowed_extensions' => array_map(
                    'trim',
                    explode(
                        ',',
                        $settings['allowed_extensions']
                            ?? 'pdf,jpg,jpeg,png'
                    )
                ),

                'max_quantity' =>
                    (int) ($settings['max_quantity'] ?? 100)
            ]
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    // Log internal errors without exposing database details.
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to load the product catalog.'
    ]);
}
