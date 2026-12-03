<?php

// Prevent direct access without authentication.
require_once __DIR__ . '/auth.php';

requireAdmin();

// Detect the current page for active navigation.
$currentPage = basename($_SERVER['PHP_SELF']);

// Define the administration navigation items.
$navigationItems = [

    [
        'label' => 'Dashboard',
        'url' => 'index.php',
        'icon' => 'layout-dashboard',
        'pages' => ['index.php'],
    ],

    [
        'label' => 'Materials',
        'url' => 'materials.php',
        'icon' => 'layers',
        'pages' => ['materials.php'],
    ],

    [
        'label' => 'Finishing Options',
        'url' => 'finishings.php',
        'icon' => 'scissors',
        'pages' => ['finishings.php'],
    ],

    [
        'label' => 'Orders',
        'url' => 'orders.php',
        'icon' => 'shopping-bag',
        'pages' => ['orders.php', 'order-details.php'],
    ],

    [
        'label' => 'Settings',
        'url' => 'settings.php',
        'icon' => 'settings',
        'pages' => ['settings.php'],
    ],

];

?>

<!-- Mobile sidebar overlay -->
<div
    class="sidebar-overlay"
    id="sidebarOverlay"
></div>

<!-- Main administration sidebar -->
<aside class="admin-sidebar" id="adminSidebar">

    <!-- Brand logo -->
    <div class="sidebar-header">

        <a href="index.php" class="sidebar-brand">

            <span class="brand-icon">B</span>

            <span class="sidebar-brand-name">
                Banner<span>Pro</span>
            </span>

        </a>

        <span class="sidebar-subtitle">
            ADMINISTRATION
        </span>

    </div>

    <!-- Main navigation -->
    <nav class="sidebar-navigation">

        <div class="sidebar-section-label">
            WORKSPACE
        </div>

        <?php foreach ($navigationItems as $item): ?>

            <?php
                // Highlight the currently active page.
                $isActive = in_array(
                    $currentPage,
                    $item['pages'],
                    true
                );
            ?>

            <a
                href="<?= escapeHtml($item['url']) ?>"
                class="sidebar-link <?= $isActive ? 'active' : '' ?>"
                <?= $isActive ? 'aria-current="page"' : '' ?>
            >

                <i
                    data-lucide="<?= escapeHtml($item['icon']) ?>"
                    aria-hidden="true"
                ></i>

                <span>
                    <?= escapeHtml($item['label']) ?>
                </span>

            </a>

        <?php endforeach; ?>

    </nav>

    <!-- Sidebar bottom actions -->
    <div class="sidebar-bottom">

        <div class="sidebar-section-label">
            QUICK ACTIONS
        </div>

        <a
            href="../index.php"
            class="sidebar-link"
            target="_blank"
            rel="noopener noreferrer"
        >

            <i
                data-lucide="external-link"
                aria-hidden="true"
            ></i>

            <span>View Configurator</span>

        </a>

        <!-- Secure logout form -->
        <form
            method="POST"
            action="logout.php"
            class="sidebar-logout-form"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeHtml(csrfToken()) ?>"
            >

            <button
                type="submit"
                class="sidebar-link sidebar-logout"
            >

                <i
                    data-lucide="log-out"
                    aria-hidden="true"
                ></i>

                <span>Sign Out</span>

            </button>

        </form>

        <!-- Application version -->
        <div class="sidebar-version">

            <span class="sidebar-status-dot"></span>

            <span>BannerPro v1.0</span>

        </div>

    </div>

</aside>
