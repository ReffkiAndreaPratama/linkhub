<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/lib.php';

$profile = load_json('profile.json', [
    'name'    => 'Nama Kamu',
    'tagline' => 'Halo! Ini halaman link pribadiku.',
    'avatar'  => '',
]);
$links = load_json('links.json', []);

// Sembunyikan yang tidak visible, urutkan berdasarkan 'order'
$items = array_values(array_filter($links, static fn(array $l): bool => ($l['visible'] ?? true) !== false));
usort($items, static fn(array $a, array $b): int => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($profile['name'] ?? 'LinkHub') ?></title>
    <meta name="description" content="<?= e($profile['tagline'] ?? '') ?>">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="public">
<main class="card">
    <header class="profile">
        <div class="avatar"><?= e(($profile['avatar'] ?? '') !== '' ? $profile['avatar'] : initials($profile['name'] ?? '?')) ?></div>
        <h1><?= e($profile['name'] ?? 'LinkHub') ?></h1>
        <p class="tagline"><?= e($profile['tagline'] ?? '') ?></p>
    </header>

    <nav class="links">
        <?php foreach ($items as $link): ?>
            <?php
            $slug = (string)($link['slug'] ?? '');
            $href = $slug !== '' ? 'r.php?c=' . rawurlencode($slug) : (string)($link['url'] ?? '#');
            ?>
            <a class="link-btn" href="<?= e($href) ?>" rel="noopener">
                <span class="emoji"><?= e($link['emoji'] ?? '🔗') ?></span>
                <span class="label"><?= e($link['title'] ?? 'Link') ?></span>
                <span class="arrow">→</span>
            </a>
        <?php endforeach; ?>
        <?php if (!$items): ?>
            <p class="empty">Belum ada link. Tambahkan lewat <code>admin.php</code>.</p>
        <?php endif; ?>
    </nav>

    <footer class="foot">
        <span>Dibuat dengan LinkHub</span> · <a href="admin.php">Admin</a>
    </footer>
</main>
</body>
</html>
