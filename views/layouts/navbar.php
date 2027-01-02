<?php
$requestUri = '';
if (isset($GLOBALS['requestUri'])) {
    $requestUri = $GLOBALS['requestUri'];
}
// $requestUri is trimmed (no leading/trailing slashes): 'login', 'register', 'dashboard', 'dashboard/profile', '' (home)

$navUsername = 'Pengguna';
if (isset($_SESSION['username']) && $_SESSION['username'] !== '') {
    $navUsername = $_SESSION['username'];
} elseif (isset($_SESSION['phone']) && $_SESSION['phone'] !== '') {
    $navUsername = $_SESSION['phone'];
}

$navPhone = '';
if (isset($_SESSION['phone'])) {
    $navPhone = $_SESSION['phone'];
}

$isLoggedIn = false;
if (((isset($_SESSION['user_id']) && $_SESSION['user_id'] != 0) || (!empty($_SESSION['member_id']) && (($_SESSION['auth_source'] ?? 'members') === 'members')))) {
    $isLoggedIn = true;
}

$navRole = '';
if (isset($_SESSION['role'])) {
    $navRole = $_SESSION['role'];
}

$isVisitor = false;
if ($isLoggedIn && $navRole === 'visitor') {
    $isVisitor = true;
}

$navDisplay = $navUsername;
$navContact = $navPhone;

if ($isVisitor) {
    $navDisplay = '';
    if (isset($_SESSION['username'])) {
        $navDisplay = $_SESSION['username'];
    } else {
        if (isset($_SESSION['email'])) {
            $navDisplay = $_SESSION['email'];
        }
    }

    $navContact = '';
    if (isset($_SESSION['username'])) {
        if (isset($_SESSION['email'])) {
            $navContact = $_SESSION['email'];
        }
    }
}

$dashboardActive = '';
if (stripos($requestUri, 'dashboard') === 0) {
    $dashboardActive = 'active';
}

$memberActive = '';
if (stripos($requestUri, 'member') === 0) {
    $memberActive = 'active';
}

$articlesActive = '';
if (stripos($requestUri, 'artikel') === 0) {
    $articlesActive = 'active';
}

$profileHref = '/dashboard/profile';
if ($isVisitor) {
    $profileHref = '/member/profile';
}
?>
<?php
$isDashNav = isset($GLOBALS['requestUri']) && strpos((string) $GLOBALS['requestUri'], 'dashboard') === 0;
$customNavLayout = null;
if (!$isDashNav && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof \PDO) {
    try {
        $stmtNav = $GLOBALS['pdo']->query("SELECT html_content FROM theme_layouts WHERE slot = 'navbar' AND is_active = 1 LIMIT 1");
        $rowNav = $stmtNav ? $stmtNav->fetch(\PDO::FETCH_ASSOC) : false;
        if ($rowNav && trim((string) $rowNav['html_content']) !== '') {
            $customNavLayout = \App\Core\SitePageRenderer::expandShortcodes($GLOBALS['pdo'], (string) $rowNav['html_content']);
            $customNavLayout = \App\Core\SitePageRenderer::injectNonce($customNavLayout);
        }
    } catch (\Throwable $e) {
        $customNavLayout = null;
    }
}
if ($customNavLayout !== null):
    // Ganti placeholder {{AUTH_MENU}} dengan menu login / dasbor + profil dinamis
$authMenuHtml = '';
if (!$isLoggedIn) {
    $authMenuHtml = '<li class="nav-item"><a class="nav-link" href="' . $base . '/login">Masuk</a></li>';
} else {
    $dashLink = $isVisitor
        ? '<li class="nav-item"><a class="nav-link" href="' . $base . '/member">Area Anggota</a></li>'
        : '<li class="nav-item"><a class="nav-link" href="' . $base . '/dashboard">Dasbor</a></li>';
    $authMenuHtml = $dashLink
        . '<li class="nav-item dropdown">'
        . '<a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">'
        . '<span>' . htmlspecialchars($navDisplay, ENT_QUOTES, 'UTF-8') . '</span></a>'
        . '<ul class="dropdown-menu dropdown-menu-end">'
        . '<li><a class="dropdown-item" href="' . $base . $profileHref . '"><i class="bi bi-person me-2"></i>Profil</a></li>'
        . '<li><form method="POST" action="' . $base . '/logout" class="m-0">'
        . \App\Core\CsrfProtection::getHiddenInput()
        . '<button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>'
        . '</form></li></ul></li>';
}
echo str_replace('{{AUTH_MENU}}', $authMenuHtml, $customNavLayout);
else:
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top shadow-sm site-navbar">
    <div class="container">
        <a class="navbar-brand fw-bold site-navbar-brand" href="<?= $base ?>"><span class="brand-one">One</span><span class="brand-build">Build</span></a>

        <div class="d-flex align-items-center">
            <?php if ($isLoggedIn && !$isVisitor): ?>
            <button class="navbar-toggler me-2" type="button" id="sidebarToggle" data-base="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>" aria-label="Buka atau tutup menu samping">
                <span>&#x25E7;</span>
            </button>
            <?php endif; ?>

            <button class="navbar-toggler" type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#navbarNav"
                    aria-controls="navbarNav"
                    aria-expanded="false"
                    aria-label="Buka atau tutup navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="navbarNav">
            <?php
            $searchQuery = '';
            if (isset($_GET['q'])) {
                $searchQuery = (string) $_GET['q'];
            }
            ?>
            <form class="d-flex mx-auto my-2 my-lg-0 search-form" action="<?= $base ?>/search" method="GET">
                <div class="input-group">
                    <input class="form-control search-input" type="search" name="q" placeholder="Cari artikel atau informasi..." aria-label="Cari" value="<?= htmlspecialchars((string) $searchQuery) ?>">
                    <button class="btn btn-search" type="submit">
                        <i class="bi bi-search"></i> <span class="d-none d-md-inline">Cari</span>
                    </button>
                </div>
            </form>

            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <?php
                    $homeActive = '';
                    if ($requestUri === '' || $requestUri === '/') {
                        $homeActive = 'active';
                    }
                    ?>
                    <a class="nav-link <?= $homeActive ?>" href="<?= $base ?>">Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $articlesActive ?>" href="<?= $base ?>/artikel">Artikel</a>
                </li>
                <?php /* Commented out because registration can only be done by root/admin
                <?php if (!((isset($_SESSION['user_id']) && $_SESSION['user_id'] != 0) || (!empty($_SESSION['member_id']) && (($_SESSION['auth_source'] ?? 'members') === 'members')))): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $requestUri === 'login' ? 'active' : '' ?>" href="<?= $base ?>/login">Sign In</a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link <?= $requestUri === 'register' ? 'active' : '' ?>" href="<?= $base ?>/register">Register</a>
                    </li>
                
                <?php else: ?>
                */ ?>
                <li class="nav-item">
                    <?php
                    $chatActive = '';
                    if (stripos($requestUri, 'chat') === 0) {
                        $chatActive = 'active';
                    }
                    ?>
                    <a class="nav-link <?= $chatActive ?> text-nowrap" href="<?= $base ?>/chat">AI Chat</a>
                </li>
                <?php if (!$isLoggedIn): ?>
                    <li class="nav-item">
                        <?php
                        $loginActive = '';
                        if ($requestUri === 'login') {
                            $loginActive = 'active';
                        }
                        ?>
                        <a class="nav-link <?= $loginActive ?>" href="<?= $base ?>/login">Masuk</a>
                    </li>
                <?php else: ?>
                    <?php if ($isVisitor): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $memberActive ?>" href="<?= $base ?>/member">Area Anggota</a>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $dashboardActive ?>" href="<?= $base ?>/dashboard">Dasbor</a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php if (!empty($_SESSION['avatar'])): ?>
                                <img src="<?= $base . htmlspecialchars($_SESSION['avatar']) ?>" alt="Avatar" class="rounded-circle me-2 avatar-sm">
                            <?php else: ?>
                                <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center me-2 avatar-sm">
                                    <i class="bi bi-person-fill text-white fs-6"></i>
                                </div>
                            <?php endif; ?>
                            <span><?= htmlspecialchars($navDisplay) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($navContact !== ''): ?>
                            <li><small class="dropdown-item-text text-muted"><?= htmlspecialchars($navContact) ?></small></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?= $base . $profileHref ?>"><i class="bi bi-person me-2"></i>Profil</a></li>
                            <li>
                                <form method="POST" action="<?= $base ?>/logout" class="m-0">
                                    <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>

<?php // Open the main content area now that the navbar is done ?>
<main class="main-content">

    <?php // Render flash messages from session, then clear them ?>
    <?php if (!empty($_SESSION['success'])): ?>
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>



