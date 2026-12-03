<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

// Persistent login protection configuration.
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 900;

// Generate a persistent identifier from the client IP address.
function loginAttemptIdentifier(): string
{
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    return hash('sha256', $ipAddress);
}

// Reserve a login attempt atomically to prevent concurrent bypasses.
function reserveLoginAttempt(): int
{
    $pdo = getDB();
    $identifier = loginAttemptIdentifier();
    $now = time();

    try {
        $pdo->beginTransaction();

        // Create the tracking record when it does not exist.
        $statement = $pdo->prepare(
            'INSERT INTO admin_login_attempts
                (identifier, attempts, locked_until)
             VALUES (?, 0, 0)
             ON DUPLICATE KEY UPDATE identifier = identifier'
        );

        $statement->execute([$identifier]);

        // Lock the tracking record during validation.
        $statement = $pdo->prepare(
            'SELECT attempts, locked_until,
                    UNIX_TIMESTAMP(updated_at) AS last_updated
             FROM admin_login_attempts
             WHERE identifier = ?
             FOR UPDATE'
        );

        $statement->execute([$identifier]);

        $record = $statement->fetch();

        $attempts = (int) $record['attempts'];
        $lockedUntil = (int) $record['locked_until'];
        $lastUpdated = (int) $record['last_updated'];

        // Reject requests while the client is temporarily locked.
        if ($lockedUntil > $now) {
            $pdo->commit();

            return $lockedUntil - $now;
        }

        // Reset expired restrictions and old attempt counters.
        if (
            $lockedUntil > 0 ||
            ($now - $lastUpdated) >= LOGIN_LOCK_SECONDS
        ) {
            $attempts = 0;
            $lockedUntil = 0;
        }

        // Reserve one attempt before checking the password.
        $attempts++;

        if ($attempts >= LOGIN_MAX_ATTEMPTS) {
            $lockedUntil = $now + LOGIN_LOCK_SECONDS;
        }

        $statement = $pdo->prepare(
            'UPDATE admin_login_attempts
             SET attempts = ?,
                 locked_until = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE identifier = ?'
        );

        $statement->execute([
            $attempts,
            $lockedUntil,
            $identifier,
        ]);

        $pdo->commit();

        return 0;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

// Clear login restrictions after successful authentication.
function clearLoginAttempts(): void
{
    $statement = getDB()->prepare(
        'DELETE FROM admin_login_attempts
         WHERE identifier = ?'
    );

    $statement->execute([
        loginAttemptIdentifier(),
    ]);
}
