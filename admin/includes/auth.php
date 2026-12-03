<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

// =========================================
// 1. Session configuration
// =========================================

// Maximum inactivity period: 30 minutes.
const ADMIN_SESSION_TIMEOUT = 1800;

// Detect whether the current connection uses HTTPS.
$isHttps = isset($_SERVER['HTTPS'])
    && $_SERVER['HTTPS'] !== 'off'
    && $_SERVER['HTTPS'] !== '';

// Configure and start a secure admin session.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('BANNERPRO_ADMIN');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);

    session_start();
}

// Prevent caching of sensitive admin pages.
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// =========================================
// 2. HTML escaping
// =========================================

// Escape dynamic content before rendering HTML.
function escapeHtml(?string $value): string
{
    return htmlspecialchars(
        $value ?? '',
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// =========================================
// 3. Admin authentication
// =========================================

// Verify admin credentials against the database.
function loginAdmin(
    string $username,
    string $password
): bool {
    $pdo = getDB();

    $statement = $pdo->prepare(
        'SELECT id, username, password_hash
         FROM admins
         WHERE username = :username
         LIMIT 1'
    );

    $statement->execute([
        'username' => $username,
    ]);

    $admin = $statement->fetch();

    if (!$admin || !password_verify(
        $password,
        $admin['password_hash']
    )) {
        return false;
    }

    // Regenerate the session ID after authentication.
    session_regenerate_id(true);

    // Clear previous session data.
    $_SESSION = [];

    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();

    // Generate a new CSRF token after login.
    $_SESSION['csrf_token'] = bin2hex(
        random_bytes(32)
    );

    return true;
}

// =========================================
// 4. Session validation
// =========================================

// Check whether an authenticated admin session exists.
function isAdminLoggedIn(): bool
{
    if (
        empty($_SESSION['admin_id'])
        || empty($_SESSION['last_activity'])
    ) {
        return false;
    }

    // Expire inactive sessions.
    if (
        time() - (int) $_SESSION['last_activity']
        > ADMIN_SESSION_TIMEOUT
    ) {
        $_SESSION = [];

        session_regenerate_id(true);

        return false;
    }

    // Refresh the last activity timestamp.
    $_SESSION['last_activity'] = time();

    return true;
}

// Protect admin pages from unauthorized access.
function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Return the current authenticated admin.
function currentAdmin(): ?array
{
    if (!isAdminLoggedIn()) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'],
    ];
}

// =========================================
// 5. CSRF protection
// =========================================

// Generate or retrieve the current CSRF token.
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

// Validate a submitted CSRF token.
function verifyCsrfToken(?string $token): bool
{
    if (
        $token === null
        || empty($_SESSION['csrf_token'])
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $token
    );
}

// Reject requests containing invalid CSRF tokens.
function requireCsrfToken(): void
{
    $token = $_POST['csrf_token'] ?? null;

    if (
        !is_string($token)
        || !verifyCsrfToken($token)
    ) {
        http_response_code(403);

        exit('Invalid security token.');
    }
}

// =========================================
// 6. Admin logout
// =========================================

// Destroy the authenticated session securely.
function logoutAdmin(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Strict',
        ]);
    }

    session_destroy();
}
