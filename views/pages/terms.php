<main style="max-width:960px;margin:0 auto;padding:48px 20px;font-family:system-ui,-apple-system,sans-serif;">
    <h1><?= htmlspecialchars($pageTitle ?? 'Page', ENT_QUOTES, 'UTF-8') ?></h1>
    <div><?= $content ?? '<p>Page content has not been configured yet.</p>' ?></div>
</main>