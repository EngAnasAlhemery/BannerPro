<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // Establish the database connection.
    $db = getDB();

    // Verify that initial application data exists.
    $materials = $db->query(
        'SELECT COUNT(*) FROM materials WHERE is_active = 1'
    )->fetchColumn();

    $finishings = $db->query(
        'SELECT COUNT(*) FROM finishing_options WHERE is_active = 1'
    )->fetchColumn();

    echo json_encode([
        'status' => 'success',
        'application' => 'BannerPro',
        'database' => 'connected',
        'php_version' => PHP_VERSION,
        'active_materials' => (int) $materials,
        'active_finishings' => (int) $finishings
    ], JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'message' => 'Application health check failed.'
    ]);
}
