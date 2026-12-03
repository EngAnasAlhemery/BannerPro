<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

// Protect all pages using the shared admin header.
requireAdmin();

// Retrieve the authenticated administrator.
$admin = currentAdmin();

// Set default page information.
$pageTitle = $pageTitle ?? 'Dashboard';
$pageDescription = $pageDescription ?? '';

// Generate the administrator avatar initial.
$adminInitial = strtoupper(
    substr($admin['username'], 0, 1)
);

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

    <meta name="theme-color" content="#101c30">

    <title>
        <?= escapeHtml($pageTitle) ?> | BannerPro Admin
    </title>

    <!-- Shared administration stylesheet -->
    <link
        rel="stylesheet"
        href="assets/css/admin.css"
    >

</head>

<body class="admin-page">

    <div class="admin-layout">

        <!-- Shared sidebar navigation -->
        <?php require __DIR__ . '/sidebar.php'; ?>

        <!-- Main administration workspace -->
        <div class="admin-main">

            <!-- Shared top navigation -->
            <header class="admin-header">

                <div class="admin-header-left">

                    <!-- Mobile sidebar toggle -->
                    <button
                        type="button"
                        class="sidebar-toggle"
                        id="sidebarToggle"
                        aria-label="Open navigation menu"
                        aria-controls="adminSidebar"
                        aria-expanded="false"
                    >

                        <i
                            data-lucide="menu"
                            aria-hidden="true"
                        ></i>

                    </button>

                    <!-- Current page breadcrumb -->
                    <nav
                        class="admin-breadcrumb"
                        aria-label="Breadcrumb"
                    >

                        <span class="breadcrumb-root">
                            Administration
                        </span>

                        <i
                            data-lucide="chevron-right"
                            aria-hidden="true"
                        ></i>

                        <span
                            class="breadcrumb-current"
                            aria-current="page"
                        >
                            <?= escapeHtml($pageTitle) ?>
                        </span>

                    </nav>

                </div>

                <div class="admin-header-right">

                    <!-- Open the customer configurator -->
                    <a
                        href="../index.php"
                        class="header-store-link"
                        target="_blank"
                        rel="noopener noreferrer"
                    >

                        <i
                            data-lucide="external-link"
                            aria-hidden="true"
                        ></i>

                        <span>View Store</span>

                    </a>

                    <div class="header-divider"></div>

                    <!-- Authenticated administrator profile -->
                    <div class="admin-profile">

                        <div class="admin-avatar">

                            <?= escapeHtml($adminInitial) ?>

                        </div>

                        <div class="admin-profile-info">

                            <span class="admin-profile-name">

                                <?= escapeHtml(
                                    $admin['username']
                                ) ?>

                            </span>

                            <span class="admin-profile-role">
                                Administrator
                            </span>

                        </div>

                    </div>

                </div>

            </header>

            <!-- Dynamic page content -->
            <main class="admin-content">

                <!-- Shared page heading -->
                <div class="admin-page-heading">

                    <div>

                        <h1>
                            <?= escapeHtml($pageTitle) ?>
                        </h1>

                        <?php if ($pageDescription !== ''): ?>

                            <p>
                                <?= escapeHtml(
                                    $pageDescription
                                ) ?>
                            </p>

                        <?php endif; ?>

                    </div>

                </div>
