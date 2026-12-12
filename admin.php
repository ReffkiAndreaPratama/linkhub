<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/lib.php';

$hashFile = 'admin.hash';
$errors   = [];
$notice   = $_SESSION['notice'] ?? null;
unset($_SESSION['notice']);

/** Simpan pesan lalu redirect. */
function set_notice(string $message): void
{
    $_SESSION['notice'] = $message;
    redirect('admin.php');
}

/* -------------------------------------------------------------------------
 * 1. Setup password pertama kali
 * ---------------------------------------------------------------------- */
if (!is_file(data_file($hashFile))) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])) {
        csrf_check();
        $p1 = (string)($_POST['new_password'] ?? '');
        $p2 = (string)($_POST['new_password2'] ?? '');
        if (strlen($p1) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }
        if ($p1 !== $p2) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }
        if (!$errors) {
            save_text($hashFile, password_hash($p1, PASSWORD_DEFAULT));
            $_SESSION['auth'] = true;
            set_notice('Password admin berhasil dibuat. Jangan lupa simpan di tempat aman!');
        }
    }
    if (!is_file(data_file($hashFile))) {
        page_top('Buat Password Admin');
        ?>
        <section class="panel narrow">
            <h2>Selamat datang 👋</h2>
            <p>Ini pertama kalinya. Buat password untuk panel admin.</p>
            <?php if ($errors): ?><div class="alert error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
            <form method="post" class="form">
                <?= csrf_field() ?>
                <label>Password baru
                    <input type="password" name="new_password" minlength="8" required autofocus>
                </label>
                <label>Ulangi password
                    <input type="password" name="new_password2" minlength="8" required>
                </label>
                <button class="btn primary" type="submit">Simpan Password</button>
            </form>
        </section>
        <?php
        page_bottom();
        exit;
    }
}

/* -------------------------------------------------------------------------
 * 2. Login
 * ---------------------------------------------------------------------- */
if (empty($_SESSION['auth'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        csrf_check();
        $hash = trim((string)file_get_contents(data_file($hashFile)));
        if (password_verify((string)$_POST['password'], $hash)) {
            session_regenerate_id(true);
            $_SESSION['auth'] = true;
            redirect('admin.php');
        }
        $errors[] = 'Password salah.';
    }
    page_top('Masuk Admin');
    ?>
    <section class="panel narrow">
        <h2>Masuk Admin</h2>
        <?php if ($errors): ?><div class="alert error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <label>Password
                <input type="password" name="password" required autofocus>
            </label>
            <button class="btn primary" type="submit">Masuk</button>
        </form>
        <p class="hint"><a href="index.php">← Kembali ke halaman utama</a></p>
    </section>
    <?php
    page_bottom();
    exit;
}

/* -------------------------------------------------------------------------
 * 3. Logout
 * ---------------------------------------------------------------------- */
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    redirect('admin.php');
}

/* -------------------------------------------------------------------------
 * 4. Aksi (hanya saat sudah login)
 * ---------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrf_check();
    $action = (string)$_POST['action'];

    if ($action === 'save_profile') {
        $profile = [
            'name'    => trim((string)($_POST['name'] ?? '')),
            'tagline' => trim((string)($_POST['tagline'] ?? '')),
            'avatar'  => trim((string)($_POST['avatar'] ?? '')),
        ];
        if ($profile['name'] === '') {
            $errors[] = 'Nama tidak boleh kosong.';
        }
        if (!$errors) {
            save_json('profile.json', $profile);
            set_notice('Profil disimpan.');
        }
    }

    if ($action === 'add_link' || $action === 'update_link') {
        $links = load_json('links.json', []);
        $id    = (string)($_POST['id'] ?? '');
        $link  = link_from_post($errors);

        if ($link['slug'] !== '') {
            foreach ($links as $existing) {
                if (($existing['slug'] ?? '') === $link['slug'] && ($existing['id'] ?? '') !== $id) {
                    $errors[] = 'Slug "' . $link['slug'] . '" sudah dipakai link lain.';
                }
            }
        }

        if (!$errors) {
            if ($action === 'add_link') {
                $link['id']     = bin2hex(random_bytes(6));
                $link['clicks'] = 0;
                $link['order']  = $links ? ((int)max(array_column($links, 'order')) + 1) : 1;
                $links[]        = $link;
                save_json('links.json', $links);
                set_notice('Link ditambahkan.');
            } else {
                foreach ($links as $i => $existing) {
                    if (($existing['id'] ?? '') === $id) {
                        $link['id']     = $id;
                        $link['clicks'] = (int)($existing['clicks'] ?? 0);
                        $link['order']  = (int)($existing['order'] ?? 1);
                        $links[$i]      = $link;
                    }
                }
                save_json('links.json', $links);
                set_notice('Link diperbarui.');
            }
        }
    }

    if ($action === 'delete_link') {
        $id    = (string)($_POST['id'] ?? '');
        $links = array_values(array_filter(
            load_json('links.json', []),
            static fn(array $l): bool => ($l['id'] ?? '') !== $id
        ));
        save_json('links.json', $links);
        set_notice('Link dihapus.');
    }

    if ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $p1      = (string)($_POST['new_password'] ?? '');
        $p2      = (string)($_POST['new_password2'] ?? '');
        $hash    = trim((string)file_get_contents(data_file($hashFile)));
        if (!password_verify($current, $hash)) {
            $errors[] = 'Password lama salah.';
        }
        if (strlen($p1) < 8) {
            $errors[] = 'Password baru minimal 8 karakter.';
        }
        if ($p1 !== $p2) {
            $errors[] = 'Konfirmasi password baru tidak sama.';
        }
        if (!$errors) {
            save_text($hashFile, password_hash($p1, PASSWORD_DEFAULT));
            set_notice('Password admin diganti.');
        }
    }
}

/* -------------------------------------------------------------------------
 * 5. Data untuk tampilan
 * ---------------------------------------------------------------------- */
$profile = load_json('profile.json', ['name' => '', 'tagline' => '', 'avatar' => '']);
$links   = load_json('links.json', []);
usort($links, static fn(array $a, array $b): int => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
$totalClicks = array_sum(array_map(static fn(array $l): int => (int)($l['clicks'] ?? 0), $links));

$edit = null;
if (isset($_GET['edit'])) {
    foreach ($links as $l) {
        if (($l['id'] ?? '') === $_GET['edit']) {
            $edit = $l;
        }
    }
}

page_top('Admin LinkHub');
?>
<section class="panel">
    <div class="row space">
        <h2>Ringkasan</h2>
        <a class="btn ghost" href="admin.php?logout=1">Keluar</a>
    </div>
    <?php if ($notice): ?><div class="alert ok"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
    <div class="stats">
        <div class="stat"><span class="num"><?= count($links) ?></span><span class="lbl">Link</span></div>
        <div class="stat"><span class="num"><?= $totalClicks ?></span><span class="lbl">Total klik</span></div>
    </div>
</section>

<section class="panel">
    <h2><?= $edit ? 'Edit Link' : 'Tambah Link' ?></h2>
    <form method="post" class="form grid2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'update_link' : 'add_link' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= e($edit['id']) ?>"><?php endif; ?>
        <label>Judul
            <input type="text" name="title" required value="<?= e($edit['title'] ?? '') ?>" placeholder="GitHub saya">
        </label>
        <label>URL
            <input type="url" name="url" required value="<?= e($edit['url'] ?? '') ?>" placeholder="https://github.com/...">
        </label>
        <label>Emoji
            <input type="text" name="emoji" maxlength="8" value="<?= e($edit['emoji'] ?? '🔗') ?>">
        </label>
        <label>Slug shortlink (opsional)
            <input type="text" name="slug" pattern="[a-z0-9_-]{2,32}" value="<?= e($edit['slug'] ?? '') ?>" placeholder="github">
        </label>
        <label class="check">
            <input type="checkbox" name="visible" <?= (!$edit || ($edit['visible'] ?? true)) ? 'checked' : '' ?>> Tampilkan di halaman utama
        </label>
        <div class="actions">
            <button class="btn primary" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah' ?></button>
            <?php if ($edit): ?><a class="btn ghost" href="admin.php">Batal</a><?php endif; ?>
        </div>
    </form>
    <p class="hint">Slug dipakai untuk shortlink: <code><?= e($_SERVER['HTTP_HOST'] ?? 'domainmu') ?>/r.php?c=slug</code></p>
</section>

<section class="panel">
    <h2>Daftar Link</h2>
    <?php if (!$links): ?>
        <p class="hint">Belum ada link.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th></th><th>Judul</th><th>URL</th><th>Slug</th><th>Klik</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($links as $l): ?>
                <tr>
                    <td><?= e($l['emoji'] ?? '🔗') ?></td>
                    <td><?= e($l['title'] ?? '') ?></td>
                    <td class="url"><a href="<?= e($l['url'] ?? '#') ?>" target="_blank" rel="noopener"><?= e($l['url'] ?? '') ?></a></td>
                    <td><?= ($l['slug'] ?? '') !== '' ? '<code>' . e($l['slug']) . '</code>' : '—' ?></td>
                    <td><?= (int)($l['clicks'] ?? 0) ?></td>
                    <td class="actions-cell">
                        <a class="btn ghost small" href="admin.php?edit=<?= e($l['id']) ?>">Edit</a>
                        <form method="post" onsubmit="return confirm('Hapus link ini?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_link">
                            <input type="hidden" name="id" value="<?= e($l['id']) ?>">
                            <button class="btn danger small" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Profil Halaman</h2>
    <form method="post" class="form grid2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_profile">
        <label>Nama
            <input type="text" name="name" required value="<?= e($profile['name'] ?? '') ?>">
        </label>
        <label>Tagline
            <input type="text" name="tagline" value="<?= e($profile['tagline'] ?? '') ?>">
        </label>
        <label>Avatar (emoji / inisial, opsional)
            <input type="text" name="avatar" maxlength="8" value="<?= e($profile['avatar'] ?? '') ?>">
        </label>
        <div class="actions">
            <button class="btn primary" type="submit">Simpan Profil</button>
        </div>
    </form>
</section>

<section class="panel">
    <h2>Ganti Password</h2>
    <form method="post" class="form grid3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <label>Password lama
            <input type="password" name="current_password" required>
        </label>
        <label>Password baru
            <input type="password" name="new_password" minlength="8" required>
        </label>
        <label>Ulangi password baru
            <input type="password" name="new_password2" minlength="8" required>
        </label>
        <div class="actions">
            <button class="btn primary" type="submit">Ganti Password</button>
        </div>
    </form>
</section>
<?php
page_bottom();

/* -------------------------------------------------------------------------
 * Helper
 * ---------------------------------------------------------------------- */

/** Ambil & validasi data link dari form. */
function link_from_post(array &$errors): array
{
    $title   = trim((string)($_POST['title'] ?? ''));
    $url     = trim((string)($_POST['url'] ?? ''));
    $emoji   = trim((string)($_POST['emoji'] ?? ''));
    $slug    = strtolower(trim((string)($_POST['slug'] ?? '')));
    $visible = isset($_POST['visible']);

    if ($title === '') {
        $errors[] = 'Judul wajib diisi.';
    }
    if (!valid_url($url)) {
        $errors[] = 'URL tidak valid (harus diawali http:// atau https://).';
    }
    if ($slug !== '' && !valid_slug($slug)) {
        $errors[] = 'Slug hanya boleh huruf kecil, angka, - dan _ (2-32 karakter).';
    }

    return [
        'title'   => $title,
        'url'     => $url,
        'emoji'   => $emoji !== '' ? $emoji : '🔗',
        'slug'    => $slug,
        'visible' => $visible,
    ];
}

/** Bagian atas halaman admin. */
function page_top(string $title): void
{
    ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="admin">
<main class="wrap">
    <header class="topbar">
        <strong>LinkHub</strong>
        <a href="index.php" target="_blank" rel="noopener">Lihat situs ↗</a>
    </header>
    <?php
}

/** Bagian bawah halaman admin. */
function page_bottom(): void
{
    ?>
</main>
</body>
</html>
    <?php
}
