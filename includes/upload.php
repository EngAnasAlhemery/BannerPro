<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Validate and securely store an uploaded artwork file.
 *
 * Returns file metadata or null when no file is provided.
 */
function uploadArtwork(?array $file): ?array
{
    // Artwork is optional when the customer provides instructions.
    if ($file === null) {
        return null;
    }

    // Validate the uploaded file structure.
    if (
        !isset($file['error'], $file['name'], $file['tmp_name'], $file['size']) ||
        !is_int($file['error']) ||
        !is_string($file['name']) ||
        !is_string($file['tmp_name']) ||
        !is_int($file['size'])
    ) {
        throw new InvalidArgumentException(
            'Invalid artwork upload.'
        );
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    // Handle PHP upload errors.
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE =>
                'The artwork exceeds the allowed file size.',

            UPLOAD_ERR_PARTIAL =>
                'The artwork was only partially uploaded.',

            default =>
                'Unable to upload the artwork.'
        };

        throw new InvalidArgumentException($message);
    }

    // Load configurable upload settings from the database.
    $pdo = getDB();

    $statement = $pdo->query(
        "SELECT setting_key, setting_value
         FROM settings
         WHERE setting_key IN (
             'max_upload_size_mb',
             'allowed_extensions'
         )"
    );

    $settings = $statement->fetchAll(PDO::FETCH_KEY_PAIR);

    $maxSizeMB = (int) (
        $settings['max_upload_size_mb'] ?? 20
    );

    $allowedExtensions = array_filter(
        array_map(
            static fn(string $extension): string =>
                strtolower(trim($extension)),
            explode(
                ',',
                $settings['allowed_extensions']
                    ?? 'pdf,jpg,jpeg,png'
            )
        )
    );

    if ($maxSizeMB < 1) {
        throw new RuntimeException(
            'Invalid upload configuration.'
        );
    }

    $maxSizeBytes = $maxSizeMB * 1024 * 1024;

    // Confirm that the file originated from an HTTP upload.
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException(
            'Invalid uploaded file.'
        );
    }

    // Check the actual file size on disk.
    $actualSize = filesize($file['tmp_name']);

    if (
        $actualSize === false ||
        $actualSize <= 0 ||
        $actualSize > $maxSizeBytes
    ) {
        throw new InvalidArgumentException(
            "Artwork must not exceed {$maxSizeMB} MB."
        );
    }

    // Remove directory components from the original filename.
    $originalName = basename(
        str_replace('\\', '/', $file['name'])
    );

    if (
        $originalName === '' ||
        strlen($originalName) > 255 ||
        preg_match('/[\x00-\x1F\x7F]/', $originalName)
    ) {
        throw new InvalidArgumentException(
            'Invalid artwork filename.'
        );
    }

    // Extract and validate the file extension.
    $extension = strtolower(
        pathinfo($originalName, PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowedExtensions, true)) {
        throw new InvalidArgumentException(
            'Unsupported artwork file extension.'
        );
    }

    // Maintain a strict server-side MIME type allowlist.
    $allowedMimeTypes = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png'
    ];

    if (!isset($allowedMimeTypes[$extension])) {
        throw new InvalidArgumentException(
            'This artwork format is not supported.'
        );
    }

    // Detect the actual MIME type instead of trusting the browser.
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);

    $mimeType = $fileInfo->file($file['tmp_name']);

    if ($mimeType !== $allowedMimeTypes[$extension]) {
        throw new InvalidArgumentException(
            'The artwork content does not match its file extension.'
        );
    }

    // Perform an additional structural check for image files.
    if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
        $imageInfo = @getimagesize($file['tmp_name']);

        if (
            $imageInfo === false ||
            ($imageInfo['mime'] ?? '') !== $mimeType
        ) {
            throw new InvalidArgumentException(
                'The uploaded image is invalid or corrupted.'
            );
        }
    }

    // Resolve the protected artwork storage directory.
    $uploadDirectory = __DIR__ . '/../uploads';

    if (
        !is_dir($uploadDirectory) ||
        !is_writable($uploadDirectory)
    ) {
        throw new RuntimeException(
            'Artwork storage is unavailable.'
        );
    }

    // Generate a cryptographically secure random filename.
    $storedName = bin2hex(random_bytes(32))
        . '.'
        . $extension;

    $destination = $uploadDirectory
        . DIRECTORY_SEPARATOR
        . $storedName;

    // Move the validated file into protected storage.
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException(
            'Unable to store the artwork.'
        );
    }

    // Return metadata for the artwork_files database table.
    return [
        'original_name' => $originalName,
        'stored_name'   => $storedName,
        'mime_type'     => $mimeType,
        'file_size'     => $actualSize
    ];
}

/**
 * Remove a stored artwork file when an order fails.
 */
function deleteArtwork(string $storedName): void
{
    // Only accept filenames generated by the upload function.
    if (!preg_match(
        '/\A[a-f0-9]{64}\.(pdf|jpg|jpeg|png)\z/',
        $storedName
    )) {
        return;
    }

    $filePath = __DIR__
        . '/../uploads/'
        . $storedName;

    // Clean up orphaned files after a failed database transaction.
    if (is_file($filePath) && !is_link($filePath)) {
        if (!unlink($filePath)) {
            error_log('Unable to delete stored artwork.');
        }
    }
}
