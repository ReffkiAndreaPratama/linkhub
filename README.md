# LinkHub

Halaman link pribadi + shortlink + statistik klik. Dibuat untuk hosting murah
/shared hosting biasa: **PHP saja, tanpa database** (data disimpan di file JSON).

Cocok untuk paket hosting seperti "1 domain, 0 MySQL, free SSL" karena tidak
butuh MySQL sama sekali.

## Fitur

- Halaman publik bergaya link-in-bio (nama, tagline, avatar)
- Tampilan **neobrutalism**: border tebal, shadow keras, warna flat mencolok
- Shortlink: `domainmu/r.php?c=github` atau `domainmu/s/github` (dengan mod_rewrite)
- Statistik jumlah klik per link
- Panel admin: tambah/edit/hapus link, atur profil, ganti password
- Password admin di-hash (bcrypt), proteksi CSRF, data JSON ditolak akses langsung
- Tanpa dependensi eksternal, tanpa build step

## Struktur

| File | Fungsi |
| --- | --- |
| `index.php` | Halaman publik |
| `r.php` | Redirect shortlink + hitung klik |
| `admin.php` | Panel admin (login, kelola link & profil) |
| `lib.php` | Helper (baca/tulis JSON, CSRF, validasi) |
| `config.php` | Judul situs & base URL opsional |
| `assets/style.css` | Tampilan |
| `data/` | Penyimpanan JSON (profil, link, hash password) |
| `.htaccess` | Keamanan data + rewrite `/s/slug` |

## Deploy ke shared hosting (cPanel)

1. **Upload**: kompres folder ini jadi ZIP, lalu di cPanel → *File Manager* →
   `public_html` → Upload → Extract.
2. **PHP**: pilih PHP 8.0 atau lebih baru (menu *Select PHP Version*).
3. **Permission**: pastikan folder `data/` bisa ditulis (biasanya `755`,
   file di dalamnya `644`).
4. **Domain**: arahkan domain addon-mu ke folder ini lewat *Addon Domains*.
5. Buka `https://domainmu.com/admin.php` → buat password admin pertama kali.
6. Selesai. Kelola link dari admin, lihat hasilnya di halaman utama.

## Tes lokal

```powershell
docker run --rm -p 8081:80 -v "${PWD}:/var/www/html" php:8-apache
```

Lalu buka <http://127.0.0.1:8081>.

## Catatan keamanan

- Jangan pernah meng-commit folder `data/` yang sudah berisi `admin.hash`.
- Kalau mod_rewrite tidak aktif, shortlink tetap jalan lewat `r.php?c=slug`.
- File `data/.htaccess` menolak akses langsung ke JSON; kalau hostingmu Nginx,
  minta penyedia menonaktifkan akses langsung ke folder `data/`.
- Backup berkala folder `data/` (file JSON kecil, mudah disalin).
