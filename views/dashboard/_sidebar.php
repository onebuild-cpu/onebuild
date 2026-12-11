<?php
if (!isset($base)) {
    $base = '';
    if (isset($GLOBALS['base'])) {
        $base = $GLOBALS['base'];
    }
}
if (!isset($currentPage)) {
    $currentPage = 'index';
}
?>
<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar" id="sidebarMenu">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <?php
                $overviewActive = '';
                if ($currentPage === 'index') {
                    $overviewActive = 'active';
                }
                ?>
                <a class="nav-link <?= $overviewActive ?>" href="<?= $base ?>/dashboard">
                    <i class="bi bi-speedometer2"></i> Overview
                </a>
            </li>
            <?php
            $adminsActive = '';
            if ($currentPage === 'admins') {
                $adminsActive = 'active';
            }
            ?>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'root'): ?>
            <li class="nav-item">
                <a class="nav-link <?= $adminsActive ?>" href="<?= $base ?>/dashboard/admins">
                    <i class="bi bi-people"></i> Admins
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <?php
                $articlesActive = '';
                if ($currentPage === 'articles') {
                    $articlesActive = 'active';
                }
                ?>
                <a class="nav-link <?= $articlesActive ?>" href="<?= $base ?>/dashboard/articles">
                    <i class="bi bi-file-earmark-text"></i> Articles
                </a>
            </li>
            <?php
            $searchActive = '';
            if ($currentPage === 'search') {
                $searchActive = 'active';
            }
            ?>
            <li class="nav-item">
                <a class="nav-link <?= $searchActive ?>" href="<?= $base ?>/dashboard/search-analytics">
                    <i class="bi bi-search"></i> Search Analytics
                </a>
            </li>
            <?php
            $settingsActive = '';
            if ($currentPage === 'settings') {
                $settingsActive = 'active';
            }
            $canManageSettings = false;
            if (isset($_SESSION['role']) && $_SESSION['role'] === 'root') {
                $canManageSettings = true;
            }
            ?>
            <?php if ($canManageSettings): ?>
            <li class="nav-item">
                <a class="nav-link <?= $settingsActive ?>" href="<?= $base ?>/dashboard/settings">
                    <i class="bi bi-gear"></i> SEO Defaults
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <?php
                $profileActive = '';
                if ($currentPage === 'profile') {
                    $profileActive = 'active';
                }
                ?>
                <a class="nav-link <?= $profileActive ?>" href="<?= $base ?>/dashboard/profile">
                    <i class="bi bi-person"></i> Profile
                </a>
            </li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'root'): ?>
                <li class="nav-item">
                    <?php
                    $membersActive = '';
                    if ($currentPage === 'members') {
                        $membersActive = 'active';
                    }
                    ?>
                    <a class="nav-link <?= $membersActive ?>" href="<?= $base ?>/dashboard/members">
                        <i class="bi bi-people-fill"></i> Members
                    </a>
                </li>
            <?php endif; ?>
            <li class="nav-item">
                <form method="POST" action="<?= $base ?>/logout">
                    <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                    <button type="submit" class="nav-link btn btn-link text-start w-100">
                        <i class="bi bi-box-arrow-right"></i> Sign Out
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>
