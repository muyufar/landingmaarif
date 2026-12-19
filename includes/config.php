<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', 'localhost');
define('DB_NAME', 'u700125577_maarifnu');
define('DB_CHARSET', 'utf8mb4');

if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
} else {
    // Konfigurasi database production (Hostinger)
    define('DB_USER', 'u700125577_maarifnu');
    define('DB_PASS', 'Maarifnu@1990');
}

// Ganti password admin: php -r "echo password_hash('password-baru', PASSWORD_DEFAULT);"
define('ADMIN_PASSWORD_HASH', '$2y$10$U7hCHIPVBMJzyZMHznR76uELgZa5lCgLNh7.fgT3E/0pQ2aRbDTBm'); // default: rakerdinma2026

define('EVENT_TITLE', 'PENDAFTARAN RAPAT KERJA DINAS MA\'ARIF (RAKERDINMA)');
define('EVENT_SUBTITLE', 'LP MA\'ARIF NU PCNU KAB. MAGELANG TAHUN 2026');

define('PEMESANAN_TITLE', 'FORM PEMESANAN MAJALAH MOPDIK & BUKU SAKU IPNU-IPPNU');
define('PEMESANAN_SUBTITLE', 'LP MA\'ARIF NU KABUPATEN MAGELANG');
define('PEMESANAN_PAKET_NAMA', 'Paket Majalah MOPDIK dan Buku Saku IPNU-IPPNU');

define('DOKUMENTASI_DRIVE_FOLDER_ID', '1TqAjnj15HB-ZLUBCRduRB8ekLyBNCdAW');
define('DOKUMENTASI_DRIVE_FOLDER_URL', 'https://drive.google.com/drive/folders/1TqAjnj15HB-ZLUBCRduRB8ekLyBNCdAW?usp=sharing');
define('DOKUMENTASI_JUDUL', 'Dokumentasi Acara RAKERDINMA 2026');

define('PENGKINIAN_DATA_TITLE', 'FORM PEMBARUAN DATA SATUAN PENDIDIKAN');
define('PENGKINIAN_DATA_SUBTITLE', 'LP MA\'ARIF NU KABUPATEN MAGELANG');

define('DISTRIBUSI_LKPD_TITLE', 'TRACKING DISTRIBUSI BUKU LKPD MI MA\'ARIF NU MAGELANG');

define('JALAN_SEHAT_TITLE', 'PENDAFTARAN JALAN SEHAT HARI SANTRI NASIONAL 2026');
define('JALAN_SEHAT_SUBTITLE', 'Dalam rangka memperingati Hari Santri Nasional Tahun 2026 — PCNU Kabupaten Magelang');

define('LOMBA_VG_TITLE', 'PENDAFTARAN LOMBA VIDEOGRAFI PELAJAR DAN SANTRI 2027');
define('LOMBA_VG_TEMA', 'Kreativitas Pelajar, Suara Perubahan: Lawan Bullying dan Kenakalan Remaja');
define('LOMBA_VG_PENYELENGGARA', 'PC IPNU-IPPNU Kabupaten Magelang bersama LP Ma\'arif NU Kabupaten Magelang');
define('LOMBA_VG_BIAYA', 50000);
/** Batas akhir pendaftaran (setelah ini form ditutup otomatis). */
define('LOMBA_VG_BATAS_PENDAFTARAN', '2027-01-10 23:59:59');
/** Info rekening transfer. Kosongkan = tampilkan "hubungi panitia". */
define('LOMBA_VG_REKENING', '');
/** Nomor WA panitia (format 62...). Kosongkan jika belum ada. */
define('LOMBA_VG_WA_PANITIA', '');

/** WA API (opsional). Kosongkan/false = gunakan link wa.me */
if (!defined('WA_API_ENABLED')) {
    define('WA_API_ENABLED', false);
}
if (!defined('WA_API_URL')) {
    define('WA_API_URL', '');
}
if (!defined('WA_API_TOKEN')) {
    define('WA_API_TOKEN', '');
}

define('SERTIFIKAT_NOMOR_AWAL', 3210);
define('SERTIFIKAT_NOMOR_SUFFIX', '/PC.LPM/E.12/VI/2026');
define('SERTIFIKAT_NOMOR_FONT_PT', 13);
define('SERTIFIKAT_NAMA_FONT_PT', 47.2);
define('SERTIFIKAT_LEMBAGA_FONT_PT', 25.5);
define('SERTIFIKAT_NAMA_FONT_MIN_PT', 28);
define('SERTIFIKAT_LEMBAGA_FONT_MIN_PT', 16);
define('SERTIFIKAT_DESIGN_HEIGHT', 794);

/** Posisi teks sertifikat (template 4750×3359 px). Angka lebih besar = lebih ke bawah. */
define('SERTIFIKAT_Y_NOMOR', 985);
define('SERTIFIKAT_Y_NAMA', 1535);
define('SERTIFIKAT_Y_LEMBAGA', 1730);
define('SERTIFIKAT_MAX_TEXT_WIDTH', 3300);

function basePath(): string
{
    static $path = null;

    if ($path !== null) {
        return $path;
    }

    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $appRoot = realpath(APP_ROOT);

    if ($docRoot === false || $appRoot === false) {
        $path = '';
        return $path;
    }

    $docRoot = str_replace('\\', '/', $docRoot);
    $appRoot = str_replace('\\', '/', $appRoot);

    if (str_starts_with($appRoot, $docRoot)) {
        $path = rtrim(str_replace('\\', '/', substr($appRoot, strlen($docRoot))), '/');
    } else {
        $path = '';
    }

    return $path;
}

function url(string $path = ''): string
{
    $base = basePath();
    $path = ltrim(str_replace('\\', '/', $path), '/');

    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return ($base === '' ? '' : $base) . '/' . $path;
}

function siteHeadIcons(): string
{
    return '<link rel="icon" href="' . htmlspecialchars(url('favicon.ico'), ENT_QUOTES, 'UTF-8') . '" sizes="any">' . "\n  "
        . '<link rel="icon" type="image/png" sizes="32x32" href="'
        . htmlspecialchars(url('image/favicon-32.png'), ENT_QUOTES, 'UTF-8') . '">' . "\n  "
        . '<link rel="icon" type="image/png" sizes="16x16" href="'
        . htmlspecialchars(url('image/favicon-16.png'), ENT_QUOTES, 'UTF-8') . '">' . "\n  "
        . '<link rel="apple-touch-icon" sizes="180x180" href="'
        . htmlspecialchars(url('image/apple-touch-icon.png'), ENT_QUOTES, 'UTF-8') . '">';
}

/** Tema default terang; gelap hanya jika pengguna pernah memilih dark di localStorage */
function siteThemeInitScript(): string
{
    return '<script>(function(){try{var s=localStorage.getItem("maarif-theme");if(s==="dark")document.documentElement.classList.add("dark");else document.documentElement.classList.remove("dark");}catch(e){}})();</script>';
}

function siteThemeHead(): string
{
    $css = htmlspecialchars(url('assets/css/site-theme.css'), ENT_QUOTES, 'UTF-8');
    $fonts = 'https://fonts.googleapis.com/css2?family=Source+Sans+3:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap';

    return siteThemeInitScript() . "\n  "
        . '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n  "
        . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n  "
        . '<link href="' . htmlspecialchars($fonts, ENT_QUOTES, 'UTF-8') . '" rel="stylesheet">' . "\n  "
        . '<link rel="stylesheet" href="' . $css . '">';
}

function siteTailwindScript(): string
{
    return '<script src="https://cdn.tailwindcss.com"></script>' . "\n  "
        . '<script>tailwind.config = { darkMode: "class" };</script>';
}

function siteThemeFooterScript(): string
{
    $js = htmlspecialchars(url('assets/js/site-theme.js'), ENT_QUOTES, 'UTF-8');

    return '<script src="' . $js . '" defer></script>';
}

function absoluteUrl(string $path = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host . url($path);
}
