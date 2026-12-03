<?php

declare(strict_types=1);

// Allow execution from the command line only.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../config/database.php';

// =========================================
// 1. Read admin credentials
// =========================================

echo PHP_EOL;
echo "====================================" . PHP_EOL;
echo " BannerPro - Create Administrator" . PHP_EOL;
echo "====================================" . PHP_EOL;
echo PHP_EOL;

// Read the username directly from standard input.
$username = trim((string) fgets(STDIN));

// Validate the username.
if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
    exit(
        "Error: Username must contain 3-50 valid characters."
        . PHP_EOL
    );
}

// Read the password from standard input.
$password = rtrim((string) fgets(STDIN), "\r\n");

// Validate password length.
if (strlen($password) < 12 || strlen($password) > 72) {
    exit(
        "Error: Password must contain 12-72 bytes."
        . PHP_EOL
    );
}

try {
    $pdo = getDB();

    // =========================================
    // 2. Check for an existing account
    // =========================================

    $statement = $pdo->prepare(
        'SELECT id FROM admins
         WHERE username = :username
         LIMIT 1'
    );

    $statement->execute([
        'username' => $username,
    ]);

    if ($statement->fetch()) {
        exit(
            "Error: This username already exists."
            . PHP_EOL
        );
    }

    // =========================================
    // 3. Hash the administrator password
    // =========================================

    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Remove the plain-text password from the variable.
    unset($password);

    // =========================================
    // 4. Create the administrator account
    // =========================================

    $statement = $pdo->prepare(
        'INSERT INTO admins (
            username,
            password_hash
        ) VALUES (
            :username,
            :password_hash
        )'
    );

    $statement->execute([
        'username' => $username,
        'password_hash' => $passwordHash,
    ]);

    echo PHP_EOL;
    echo "Administrator created successfully." . PHP_EOL;
    echo "Admin ID: " . $pdo->lastInsertId() . PHP_EOL;
    echo "Username: " . $username . PHP_EOL;
    echo PHP_EOL;

} catch (Throwable $exception) {
    error_log($exception->getMessage());

    fwrite(
        STDERR,
        "Error: Unable to create administrator." . PHP_EOL
    );

    exit(1);
}
