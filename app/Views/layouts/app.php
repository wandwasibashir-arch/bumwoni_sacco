<?php

declare(strict_types=1);

use App\Helpers\Settings;

$pageTitle = $pageTitle ?? 'Dashboard';
$contentView = $contentView ?? '';

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

$appName = Settings::appName();
$organizationName = Settings::organizationName();
$organizationLogo = Settings::logo();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | <?= e($appName) ?></title>

    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>

<div class="app-container">

    <?php require __DIR__ . '/../partials/sidebar.php'; ?>

    <div
        class="sidebar-overlay"
        id="sidebarOverlay"
        aria-hidden="true"
    ></div>

    <div class="main-area">

        <?php require __DIR__ . '/../partials/topbar.php'; ?>

        <main class="page-content">
            <?php
            if ($contentView && is_file($contentView)) {
                require $contentView;
            } else {
                echo '<div class="alert alert-warning">';
                echo 'Page content could not be loaded.';
                echo '</div>';
            }
            ?>
        </main>

        <footer class="app-footer">
            &copy; <?= date('Y') ?>
            <?= e($organizationName) ?>.
            All rights reserved.
        </footer>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const menuButton = document.getElementById('mobileMenuToggle');
    const sidebar = document.getElementById('appSidebar');
    const closeButton = document.getElementById('mobileSidebarClose');
    const overlay = document.getElementById('sidebarOverlay');

    if (!menuButton || !sidebar) {
        console.error('BUMWONI: Mobile navigation elements are missing.');
        return;
    }

    function openSidebar() {
        sidebar.classList.add('sidebar-open');
        document.body.classList.add('sidebar-is-open');

        if (overlay) {
            overlay.classList.add('overlay-visible');
            overlay.setAttribute('aria-hidden', 'false');
        }

        menuButton.setAttribute('aria-expanded', 'true');
        menuButton.setAttribute('aria-label', 'Close navigation menu');
    }

    function closeSidebar() {
        sidebar.classList.remove('sidebar-open');
        document.body.classList.remove('sidebar-is-open');

        if (overlay) {
            overlay.classList.remove('overlay-visible');
            overlay.setAttribute('aria-hidden', 'true');
        }

        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'Open navigation menu');
    }

    menuButton.addEventListener('click', function () {
        if (sidebar.classList.contains('sidebar-open')) {
            closeSidebar();
        } else {
            openSidebar();
        }
    });

    if (closeButton) {
        closeButton.addEventListener('click', closeSidebar);
    }

    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeSidebar);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 700) {
            closeSidebar();
        }
    });

});
</script>

</body>
</html>
