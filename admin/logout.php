<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Allow logout through POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

// Require an authenticated administrator.
requireAdmin();

// Validate the CSRF token before ending the session.
requireCsrfToken();

// Destroy the administrator session.
logoutAdmin();

// Redirect the administrator to the login page.
header('Location: login.php', true, 303);
exit;
