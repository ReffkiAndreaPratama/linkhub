<?php
declare(strict_types=1);

const DATA_DIR = __DIR__ . '/data';

/** Lokasi file data. */
function data_file(string $name): string
{
    return DATA_DIR . '/' . $name;
}

/** Baca file JSON, kembalikan default bila tidak ada / rusak. */
function load_json(string $name, array $default = []): array
{
    $file = data_file($name);
    if (!is_file($file)) {
        return $default;
    }
    $data = json_decode((string)file_get_contents($file), true);
    return is_array($data) ? $data : $default;
}

/** Simpan JSON secara atomik (tulis sementara lalu rename). */
function save_json(string $name, array $data): bool
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    $file = data_file($name);
    $tmp  = $file . '.tmp';
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $file);
}

/** Simpan teks biasa. */
function save_text(string $name, string $text): bool
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    return file_put_contents(data_file($name), $text, LOCK_EX) !== false;
}

/** Escape output HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Hanya izinkan URL http/https. */
function valid_url(string $url): bool
{
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && preg_match('#^https?://#i', $url) === 1;
}

/** Slug shortlink: huruf kecil, angka, - dan _ */
function valid_slug(string $slug): bool
{
    return preg_match('/^[a-z0-9_-]{2,32}$/', $slug) === 1;
}

/** Token CSRF per sesi. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

/** Field CSRF untuk form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Validasi token CSRF pada POST. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

/** Redirect ke halaman lain lalu berhenti. */
function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

/** Inisial nama untuk avatar. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $ch = function_exists('mb_substr') ? mb_substr($p, 0, 1) : substr($p, 0, 1);
        $out .= function_exists('mb_strtoupper') ? mb_strtoupper($ch) : strtoupper($ch);
    }
    return $out !== '' ? $out : '?';
}
