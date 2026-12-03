<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

requireAdmin();

// Allow downloads through GET requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('Method not allowed.');
}

// Validate the artwork ID.
$fileId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($fileId === false || $fileId === null) {
    http_response_code(400);
    exit('Invalid artwork ID.');
}

try {
    $pdo = getDB();

    // Retrieve artwork metadata from the database.
    $statement = $pdo->prepare(
        'SELECT a.*
         FROM artwork_files a
         INNER JOIN orders o ON o.id = a.order_id
         WHERE a.id = ?
         LIMIT 1'
    );

    $statement->execute([$fileId]);

    $artwork = $statement->fetch();

    if (!$artwork) {
        http_response_code(404);
        exit('Artwork file not found.');
    }

    $storedName = $artwork['stored_name'];

    // Reject unexpected filenames and path traversal attempts.
    if (!preg_match(
        '/\A[a-f0-9]{64}\.(pdf|jpg|jpeg|png)\z/',
        $storedName
    )) {
        http_response_code(404);
        exit('Artwork file unavailable.');
    }

    $uploadDirectory = realpath(
        __DIR__ . '/../uploads'
    );

    if ($uploadDirectory === false) {
        http_response_code(404);
        exit('Artwork directory unavailable.');
    }

    $candidatePath =
        $uploadDirectory
        . DIRECTORY_SEPARATOR
        . $storedName;

    // Do not allow symbolic links.
    if (is_link($candidatePath)) {
        http_response_code(404);
        exit('Artwork file unavailable.');
    }

    $filePath = realpath($candidatePath);

    // Ensure the file remains inside the protected upload directory.
    if (
        $filePath === false ||
        dirname($filePath) !== $uploadDirectory ||
        !is_file($filePath) ||
        !is_readable($filePath)
    ) {
        http_response_code(404);
        exit('Artwork file unavailable.');
    }

    $handle = fopen($filePath, 'rb');

    if ($handle === false) {
        http_response_code(404);
        exit('Unable to read artwork file.');
    }

    $fileStats = fstat($handle);

    if ($fileStats === false) {
        fclose($handle);

        http_response_code(500);
        exit('Unable to read artwork metadata.');
    }

    // Sanitize the original filename for download headers.
    $originalName = basename(
        str_replace('\\', '/', $artwork['original_name'])
    );

    $originalName = preg_replace(
        '/[\x00-\x1F\x7F]/',
        '',
        $originalName
    );

    $extension = pathinfo(
        $storedName,
        PATHINFO_EXTENSION
    );

    if (!$originalName) {
        $originalName = 'artwork.' . $extension;
    }

    $fallbackName = preg_replace(
        '/[^a-zA-Z0-9._-]/',
        '_',
        $originalName
    );

    if (!$fallbackName) {
        $fallbackName = 'artwork.' . $extension;
    }

    // Release the session lock before streaming the file.
    session_write_close();

    // Force attachment downloads instead of inline execution.
    header('Content-Type: application/octet-stream');

    header('X-Content-Type-Options: nosniff');

    header('Cache-Control: private, no-store, max-age=0');

    header(
        'Content-Disposition: attachment; filename="'
        . $fallbackName
        . '"; filename*=UTF-8'
        . "''"
        . rawurlencode($originalName)
    );

    header('Content-Length: ' . $fileStats['size']);

    // Stream the file without loading it entirely into memory.
    fpassthru($handle);

    fclose($handle);

    exit;
} catch (Throwable $exception) {
    error_log($exception->getMessage());

    if (!headers_sent()) {
        http_response_code(500);
        exit('Unable to download artwork.');
    }

    exit;
}
