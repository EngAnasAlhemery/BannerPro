<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/login-protection.php';

// Redirect authenticated administrators to the dashboard.
if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';

// Process administrator login requests.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();

    $username = is_string($_POST['username'] ?? null)
        ? trim($_POST['username'])
        : '';

    $password = is_string($_POST['password'] ?? null)
        ? $_POST['password']
        : '';

    try {
        // Enforce persistent login attempt restrictions.
        $remainingSeconds = reserveLoginAttempt();

        if ($remainingSeconds > 0) {
            $remainingMinutes = (int) ceil(
                $remainingSeconds / 60
            );

            $error = 'Too many login attempts. '
                . 'Please try again in '
                . $remainingMinutes
                . ' minute(s).';

        } elseif (
            $username === '' ||
            $password === '' ||
            strlen($username) > 50 ||
            strlen($password) > 72
        ) {
            $error = 'Invalid username or password.';

        } elseif (loginAdmin($username, $password)) {
            // Remove restrictions after successful authentication.
            try {
                clearLoginAttempts();
            } catch (Throwable $cleanupException) {
                error_log($cleanupException->getMessage());
            }

            header('Location: index.php', true, 303);
            exit;

        } else {
            $error = 'Invalid username or password.';
        }

    } catch (Throwable $exception) {
        error_log($exception->getMessage());

        $error = 'Unable to sign in. Please try again later.';
    } finally {
        unset($password);
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta name="robots" content="noindex, nofollow">

    <title>Admin Login | BannerPro</title>

    <link rel="stylesheet" href="assets/css/admin.css">

</head>

<body class="login-page">

    <main class="login-layout">

        <!-- Brand and product information -->
        <section class="login-brand-panel">

            <a href="../index.php" class="login-brand">

                <span class="brand-icon">B</span>

                <span>Banner<span>Pro</span></span>

            </a>

            <div class="login-brand-content">

                <span class="login-eyebrow">
                    ADMINISTRATION PORTAL
                </span>

                <h1>
                    Manage your banner business
                    <span>with confidence.</span>
                </h1>

                <p>
                    Manage materials, pricing, finishing options,
                    customer orders and artwork from one
                    centralized dashboard.
                </p>

                <div class="login-features">

                    <div class="login-feature">
                        <span class="feature-check">&#10003;</span>
                        Real-time pricing management
                    </div>

                    <div class="login-feature">
                        <span class="feature-check">&#10003;</span>
                        Centralized order management
                    </div>

                    <div class="login-feature">
                        <span class="feature-check">&#10003;</span>
                        Protected customer artwork
                    </div>

                </div>

            </div>

            <div class="login-brand-footer">
                BannerPro &copy; <?= date('Y') ?>
            </div>

        </section>

        <!-- Administrator login form -->
        <section class="login-form-panel">

            <div class="login-card">

                <div class="login-card-icon">

                    <svg
                        width="28"
                        height="28"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect
                            x="3"
                            y="11"
                            width="18"
                            height="11"
                            rx="2"
                        />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>

                </div>

                <h2>Welcome back</h2>

                <p class="login-subtitle">
                    Sign in to your administrator account.
                </p>

                <?php if ($error !== ''): ?>

                    <div class="login-error" role="alert">
                        <?= escapeHtml($error) ?>
                    </div>

                <?php endif; ?>

                <form method="POST" action="login.php">

                    <!-- CSRF protection token -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escapeHtml(csrfToken()) ?>"
                    >

                    <div class="login-form-group">

                        <label for="username">Username</label>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Enter your username"
                            value="<?= escapeHtml($username) ?>"
                            autocomplete="username"
                            maxlength="50"
                            required
                        >

                    </div>

                    <div class="login-form-group">

                        <label for="password">Password</label>

                        <div class="password-field">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                maxlength="72"
                                required
                            >

                            <button
                                type="button"
                                id="togglePassword"
                                class="password-toggle"
                                aria-label="Show password"
                                aria-pressed="false"
                            >
                                Show
                            </button>

                        </div>

                    </div>

                    <button
                        type="submit"
                        class="login-submit"
                    >
                        Sign In &rarr;
                    </button>

                </form>

                <div class="login-divider"></div>

                <a href="../index.php" class="back-to-store">
                    &larr; Back to Banner Configurator
                </a>

                <p class="login-security-note">
                    Authorized personnel only.
                </p>

            </div>

        </section>

    </main>

    <script src="assets/js/admin.js"></script>

</body>
</html>
