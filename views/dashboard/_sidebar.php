<?php
if (!isset($base)) {
    $base = $GLOBALS['base'] ?? '';
}
if (!isset($currentPage)) {
    $currentPage = 'index';
}
?>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar" id="sidebarMenu">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'index') ? 'active' : '' ?>" href="<?= $base ?>/dashboard">
                    <i class="bi bi-speedometer2"></i> Overview
                </a>
            </li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'root'): ?>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'admins') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/admins">
                    <i class="bi bi-people"></i> Admins
                </a>
            </li>
            <?php endif; ?>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'root'): ?>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'categories') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/categories">
                    <i class="bi bi-tags"></i> Categories
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'site-pages') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/site-pages">
                    <i class="bi bi-layout-text-window"></i> Site Pages
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'pages') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/pages">
                    <i class="bi bi-file-earmark-code"></i> Pages
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'queries') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/queries">
                    <i class="bi bi-database-gear"></i> Dynamic Queries
                </a>
            </li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'root'): ?>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'entities') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/entities">
                    <i class="bi bi-table"></i> Entities &amp; API
                </a>
            </li>
            <?php endif; ?>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'root'): ?>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'entity-relations') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/entity-relations">
                    <i class="bi bi-diagram-3"></i> Entity Relations
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'theme-assets') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/theme">
                    <i class="bi bi-filetype-css"></i> Custom CSS / JS
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'theme-layouts') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/theme/layouts">
                    <i class="bi bi-layout-wtf"></i> Frontend Layout
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'media') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/media">
                    <i class="bi bi-images"></i> Media
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'articles') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/articles">
                    <i class="bi bi-file-earmark-text"></i> Articles
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'search') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/search-analytics">
                    <i class="bi bi-search"></i> Search Analytics
                </a>
            </li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'root'): ?>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'settings') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/settings">
                    <i class="bi bi-gear"></i> SEO Defaults
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'profile') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/profile">
                    <i class="bi bi-person"></i> Profile
                </a>
            </li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'root'): ?>
            <li class="nav-item">
                <a class="nav-link <?= ($currentPage === 'members') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/members">
                    <i class="bi bi-people-fill"></i> Members
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link <?= (isset($requestUri) && stripos($requestUri, 'dashboard/chat-leads') === 0) ? 'active' : '' ?>" href="<?= $base ?>/dashboard/chat-leads">
                    <i class="bi bi-chat-dots"></i> AI Chat Leads
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= (isset($requestUri) && stripos($requestUri, 'dashboard/chat-kb') === 0) ? 'active' : '' ?>" href="<?= $base ?>/dashboard/chat-kb">
                    <i class="bi bi-journal-text"></i> Knowledge Base AI
                </a>
            </li>
            <li class="nav-item mt-2 pt-2 border-top">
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