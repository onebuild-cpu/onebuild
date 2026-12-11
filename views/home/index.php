<?php
$base = '';
if (isset($GLOBALS['base'])) {
    $base = $GLOBALS['base'];
}
$nonce = '';
if (isset($GLOBALS['csp_nonce'])) {
    $nonce = $GLOBALS['csp_nonce'];
}
if (!isset($latestArticles)) {
    $latestArticles = [];
}

$homeUrl = \App\Core\Seo::absoluteUrl('/');

$organizationData = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'AristaJogja',
    'url' => $homeUrl,
    'logo' => $homeUrl . 'favicon.ico',
    'description' => 'AristaJogja adalah wadah informasi, artikel, dan layanan digital untuk kebutuhan Anda.',
    'areaServed' => [
        '@type' => 'Country',
        'name' => 'Indonesia',
    ],
];

$websiteData = [
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'AristaJogja',
    'url' => $homeUrl,
    'inLanguage' => 'id-ID',
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => [
            '@type' => 'EntryPoint',
            'urlTemplate' => $homeUrl . 'search?q={search_term_string}',
        ],
        'query-input' => 'required name=search_term_string',
    ],
];
?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../layouts/navbar.php'; ?>

<script type="application/ld+json" nonce="<?= $nonce ?>"><?= json_encode($organizationData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/ld+json" nonce="<?= $nonce ?>"><?= json_encode($websiteData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<section class="arista-hero text-white">
    <div class="container py-5">
        <div class="row align-items-center py-5">
            <div class="col-lg-8">
                <p class="text-uppercase small fw-semibold arista-hero-eyebrow mb-3">AristaJogja</p>
                <h1 class="display-4 fw-bold mb-3">Informasi dan Artikel untuk Kebutuhan Anda</h1>
                <p class="lead mb-4">Temukan bacaan, wawasan, dan layanan digital yang relevan, tersusun rapi dalam satu tempat.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-light btn-lg fw-semibold" href="<?= $base ?>/artikel">Jelajahi Artikel</a>
                    <a class="btn btn-outline-light btn-lg fw-semibold" href="<?= $base ?>/about">Tentang Kami</a>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="row justify-content-center">
<div class="col-lg-9">

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm feature-card">
                    <div class="card-body p-4">
                        <div class="feature-icon mb-3"><i class="bi bi-journal-text"></i></div>
                        <h2 class="h5 fw-bold">Artikel Berkualitas</h2>
                        <p class="text-muted mb-0">Bacaan yang disusun jelas dan mudah dipahami untuk menemani aktivitas Anda.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm feature-card">
                    <div class="card-body p-4">
                        <div class="feature-icon mb-3"><i class="bi bi-search"></i></div>
                        <h2 class="h5 fw-bold">Pencarian Cepat</h2>
                        <p class="text-muted mb-0">Temukan informasi yang Anda butuhkan dengan pencarian yang sederhana.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm feature-card">
                    <div class="card-body p-4">
                        <div class="feature-icon mb-3"><i class="bi bi-shield-check"></i></div>
                        <h2 class="h5 fw-bold">Terpercaya</h2>
                        <p class="text-muted mb-0">Konten dikelola dengan hati-hati agar tetap akurat dan bermanfaat.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
            <div>
                <h2 class="fw-bold mb-1">Artikel Terbaru</h2>
                <p class="text-muted mb-0">Bacaan terbaru dari AristaJogja.</p>
            </div>
            <a class="btn btn-outline-primary" href="<?= $base ?>/artikel">Lihat Semua</a>
        </div>

        <?php if (empty($latestArticles)): ?>
            <p class="text-muted">Belum ada artikel yang dipublikasikan.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($latestArticles as $article): ?>
                    <?php
                    $articleTitle = '';
                    if (isset($article['title'])) {
                        $articleTitle = (string) $article['title'];
                    }
                    $articleSlug = '';
                    if (isset($article['slug'])) {
                        $articleSlug = (string) $article['slug'];
                    }
                    $articleExcerpt = '';
                    if (isset($article['excerpt'])) {
                        $articleExcerpt = (string) $article['excerpt'];
                    }
                    $articleThumb = '';
                    if (isset($article['thumbnail'])) {
                        $articleThumb = (string) $article['thumbnail'];
                    }
                    $articleDate = '';
                    if (isset($article['created_at'])) {
                        $articleDate = date('d M Y', strtotime((string) $article['created_at']));
                    }
                    ?>
                    <div class="col-md-4">
                        <a href="<?= $base ?>/artikel/<?= htmlspecialchars($articleSlug) ?>" class="card h-100 border-0 shadow-sm text-decoration-none text-dark article-card">
                            <?php if ($articleThumb !== ''): ?>
                                <img src="<?= $base . htmlspecialchars($articleThumb) ?>" alt="<?= htmlspecialchars($articleTitle) ?>" class="card-img-top article-card-thumb">
                            <?php endif; ?>
                            <div class="card-body p-4">
                                <?php if ($articleDate !== ''): ?>
                                    <small class="text-muted d-block mb-2"><?= htmlspecialchars($articleDate) ?></small>
                                <?php endif; ?>
                                <h3 class="h5 fw-bold mb-2"><?= htmlspecialchars($articleTitle) ?></h3>
                                <?php if ($articleExcerpt !== ''): ?>
                                    <p class="text-muted small mb-0"><?= htmlspecialchars($articleExcerpt) ?></p>
                                <?php endif; ?>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="py-5 arista-cta">
    <div class="container text-center">
        <h2 class="fw-bold mb-3">Butuh informasi lebih lanjut?</h2>
        <p class="text-muted mb-4">Kami siap membantu Anda menemukan informasi yang tepat.</p>
        <a class="btn btn-primary btn-lg fw-semibold" href="<?= $base ?>/contact">Hubungi Kami</a>
    </div>
</section>

</div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
