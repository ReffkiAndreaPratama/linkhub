<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

$code  = strtolower(trim((string)($_GET['c'] ?? '')));
$links = load_json('links.json', []);

if ($code !== '') {
    foreach ($links as $i => $link) {
        if (($link['slug'] ?? '') !== '' && $link['slug'] === $code) {
            $links[$i]['clicks'] = (int)($link['clicks'] ?? 0) + 1;
            save_json('links.json', $links);
            header('Location: ' . $link['url'], true, 302);
            exit;
        }
    }
}

http_response_code(404);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Link tidak ditemukan</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="public">
<main class="card">
    <header class="profile">
        <div class="avatar">404</div>
        <h1>Link tidak ditemukan</h1>
        <p class="tagline">Shortlink yang kamu buka tidak ada atau sudah dihapus.</p>
    </header>
    <nav class="links">
        <a class="link-btn" href="index.php"><span class="emoji">🏠</span><span class="label">Kembali ke halaman utama</span><span class="arrow">→</span></a>
    </nav>
</main>
</body>
</html>
