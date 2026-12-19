<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

const LOMBA_VG_TABLE = 'lomba_videografi_pendaftaran';
const LOMBA_VG_MAX_ANGGOTA = 10;
const LOMBA_VG_MAX_BUKTI_BYTES = 5 * 1024 * 1024;

function ensureLombaVideografiSchema(): void
{
    static $done = false;

    if ($done) {
        return;
    }

    getDb()->exec(
        "CREATE TABLE IF NOT EXISTS `" . LOMBA_VG_TABLE . "` (
          `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
          `kode_pendaftaran` varchar(20) DEFAULT NULL,
          `nama_tim` varchar(150) NOT NULL,
          `kategori` varchar(50) NOT NULL,
          `asal_lembaga` varchar(200) NOT NULL,
          `asal_komisariat` varchar(200) DEFAULT NULL,
          `nama_anggota` text NOT NULL,
          `jumlah_anggota` tinyint(3) unsigned NOT NULL DEFAULT 0,
          `nama_ketua` varchar(150) NOT NULL,
          `nomor_wa` varchar(30) NOT NULL,
          `email_sekolah` varchar(150) NOT NULL,
          `tema` varchar(50) NOT NULL,
          `bukti_transfer` varchar(255) NOT NULL,
          `status_verifikasi` varchar(20) NOT NULL DEFAULT 'MENUNGGU',
          `catatan_admin` text DEFAULT NULL,
          `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_kode` (`kode_pendaftaran`),
          KEY `idx_kategori` (`kategori`),
          KEY `idx_tema` (`tema`),
          KEY `idx_status` (`status_verifikasi`),
          KEY `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $done = true;
}

function lombaVgKategoriOptions(): array
{
    return ['Sekolah tingkat MTs/SMP', 'Sekolah tingkat SMA/SMK/MA', 'Pondok Pesantren'];
}

function lombaVgTemaOptions(): array
{
    return ['Bullying', 'Kenakalan Remaja'];
}

function lombaVgStatusOptions(): array
{
    return ['MENUNGGU', 'TERVERIFIKASI', 'DITOLAK'];
}

function lombaVgPendaftaranDibuka(): bool
{
    return time() <= strtotime(LOMBA_VG_BATAS_PENDAFTARAN);
}

function lombaVgStorageDir(): string
{
    $dir = APP_ROOT . '/data/lomba_videografi';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir;
}

function lombaVgDefaultForm(): array
{
    return [
        'nama_tim' => '',
        'kategori' => '',
        'asal_lembaga' => '',
        'asal_komisariat' => '',
        'anggota' => ['', '', ''],
        'nama_ketua' => '',
        'nomor_wa' => '',
        'email_sekolah' => '',
        'tema' => '',
    ];
}

function lombaVgCleanText(mixed $value, int $maxLen): string
{
    $value = trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');

    return mb_substr($value, 0, $maxLen);
}

function handleLombaVgBuktiUpload(array $file, string $namaTim): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['error' => 'Bukti transfer wajib diunggah.', 'path' => null];
    }
    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => 'Ukuran bukti transfer maksimal 5 MB.', 'path' => null];
    }
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['error' => 'Gagal mengunggah bukti transfer. Silakan coba lagi.', 'path' => null];
    }
    if ((int) ($file['size'] ?? 0) > LOMBA_VG_MAX_BUKTI_BYTES) {
        return ['error' => 'Ukuran bukti transfer maksimal 5 MB.', 'path' => null];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true)) {
        return ['error' => 'Format bukti transfer harus JPG, PNG, atau PDF.', 'path' => null];
    }

    $mime = is_file($tmp) ? (string) (mime_content_type($tmp) ?: '') : '';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)) {
        return ['error' => 'File bukti transfer tidak valid (harus gambar JPG/PNG atau PDF).', 'path' => null];
    }

    $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $namaTim), '-'));
    $slug = $slug === '' ? 'tim' : substr($slug, 0, 40);
    $filename = 'bukti_' . $slug . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dest = lombaVgStorageDir() . '/' . $filename;

    if (!move_uploaded_file($tmp, $dest)) {
        return ['error' => 'Gagal menyimpan bukti transfer.', 'path' => null];
    }

    return ['error' => null, 'path' => 'data/lomba_videografi/' . $filename];
}

/**
 * @return array{errors: list<string>, data: array}
 */
function validateLombaVideografi(array $input, array $files): array
{
    $errors = [];

    $anggotaInput = $input['anggota'] ?? [];
    if (!is_array($anggotaInput)) {
        $anggotaInput = [];
    }
    $anggota = [];
    foreach (array_slice($anggotaInput, 0, LOMBA_VG_MAX_ANGGOTA) as $nama) {
        $nama = lombaVgCleanText($nama, 150);
        if ($nama !== '') {
            $anggota[] = $nama;
        }
    }

    $data = [
        'nama_tim' => lombaVgCleanText($input['nama_tim'] ?? '', 150),
        'kategori' => trim((string) ($input['kategori'] ?? '')),
        'asal_lembaga' => lombaVgCleanText($input['asal_lembaga'] ?? '', 200),
        'asal_komisariat' => lombaVgCleanText($input['asal_komisariat'] ?? '', 200),
        'anggota' => $anggota,
        'nama_ketua' => lombaVgCleanText($input['nama_ketua'] ?? '', 150),
        'nomor_wa' => lombaVgCleanText($input['nomor_wa'] ?? '', 30),
        'email_sekolah' => strtolower(lombaVgCleanText($input['email_sekolah'] ?? '', 150)),
        'tema' => trim((string) ($input['tema'] ?? '')),
    ];

    if ($data['nama_tim'] === '') {
        $errors[] = 'Nama tim/kelompok wajib diisi.';
    }
    if (!in_array($data['kategori'], lombaVgKategoriOptions(), true)) {
        $errors[] = 'Pilih kategori peserta.';
    }
    if ($data['asal_lembaga'] === '') {
        $errors[] = 'Asal sekolah/pondok pesantren wajib diisi.';
    }
    if (count($anggota) < 2) {
        $errors[] = 'Lomba bersifat kelompok: isi minimal 2 nama anggota tim.';
    }
    if ($data['nama_ketua'] === '') {
        $errors[] = 'Nama ketua tim/narahubung wajib diisi.';
    }
    $waDigits = preg_replace('/\D/', '', $data['nomor_wa']) ?? '';
    if (!preg_match('/^(08|628)\d{7,12}$/', $waDigits)) {
        $errors[] = 'Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx.';
    }
    if (!filter_var($data['email_sekolah'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email sekolah tidak valid.';
    }
    if (!in_array($data['tema'], lombaVgTemaOptions(), true)) {
        $errors[] = 'Pilih tema karya (Bullying atau Kenakalan Remaja).';
    }

    // Upload hanya diproses jika isian lain sudah valid, supaya tidak ada file yatim.
    if ($errors === []) {
        $upload = handleLombaVgBuktiUpload($files['bukti_transfer'] ?? [], $data['nama_tim']);
        if ($upload['error'] !== null) {
            $errors[] = $upload['error'];
        } else {
            $data['bukti_transfer'] = $upload['path'];
        }
    }

    return ['errors' => $errors, 'data' => $data];
}

function saveLombaVideografi(array $data): string
{
    ensureLombaVideografiSchema();
    $pdo = getDb();

    $stmt = $pdo->prepare(
        'INSERT INTO `' . LOMBA_VG_TABLE . '`
          (nama_tim, kategori, asal_lembaga, asal_komisariat, nama_anggota, jumlah_anggota,
           nama_ketua, nomor_wa, email_sekolah, tema, bukti_transfer)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $data['nama_tim'],
        $data['kategori'],
        $data['asal_lembaga'],
        $data['asal_komisariat'] !== '' ? $data['asal_komisariat'] : null,
        implode("\n", $data['anggota']),
        count($data['anggota']),
        $data['nama_ketua'],
        $data['nomor_wa'],
        $data['email_sekolah'],
        $data['tema'],
        $data['bukti_transfer'],
    ]);

    $id = (int) $pdo->lastInsertId();
    $kode = sprintf('VG27-%04d', $id);
    $pdo->prepare('UPDATE `' . LOMBA_VG_TABLE . '` SET kode_pendaftaran = ? WHERE id = ?')->execute([$kode, $id]);

    return $kode;
}

function loadLombaVideografi(string $search = '', array $filters = []): array
{
    ensureLombaVideografiSchema();

    $where = [];
    $params = [];

    if ($search !== '') {
        $where[] = '(kode_pendaftaran LIKE ? OR nama_tim LIKE ? OR asal_lembaga LIKE ? OR asal_komisariat LIKE ?
                     OR nama_anggota LIKE ? OR nama_ketua LIKE ? OR nomor_wa LIKE ? OR email_sekolah LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like, $like, $like, $like, $like);
    }
    foreach (['kategori', 'tema', 'status_verifikasi'] as $col) {
        if (($filters[$col] ?? '') !== '') {
            $where[] = "{$col} = ?";
            $params[] = $filters[$col];
        }
    }

    $sql = 'SELECT * FROM `' . LOMBA_VG_TABLE . '`'
        . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY id DESC';
    $stmt = getDb()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function getLombaVideografiById(int $id): ?array
{
    ensureLombaVideografiSchema();
    $stmt = getDb()->prepare('SELECT * FROM `' . LOMBA_VG_TABLE . '` WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    return $row === false ? null : $row;
}

function updateLombaVgStatus(int $id, string $status, string $catatan): bool
{
    if (!in_array($status, lombaVgStatusOptions(), true)) {
        return false;
    }
    $stmt = getDb()->prepare(
        'UPDATE `' . LOMBA_VG_TABLE . '` SET status_verifikasi = ?, catatan_admin = ? WHERE id = ?'
    );
    $stmt->execute([$status, $catatan !== '' ? $catatan : null, $id]);

    return $stmt->rowCount() > 0 || getLombaVideografiById($id) !== null;
}

function deleteLombaVideografi(int $id): bool
{
    $row = getLombaVideografiById($id);
    if ($row === null) {
        return false;
    }
    getDb()->prepare('DELETE FROM `' . LOMBA_VG_TABLE . '` WHERE id = ?')->execute([$id]);

    $path = lombaVgResolveFile((string) $row['bukti_transfer']);
    if ($path !== null) {
        @unlink($path);
    }

    return true;
}

function lombaVgResolveFile(string $relative): ?string
{
    if ($relative === '' || !str_starts_with($relative, 'data/lomba_videografi/')) {
        return null;
    }
    $path = APP_ROOT . '/' . $relative;

    return is_file($path) ? $path : null;
}

function streamLombaVgBukti(int $id): void
{
    $row = getLombaVideografiById($id);
    $path = $row !== null ? lombaVgResolveFile((string) $row['bukti_transfer']) : null;
    if ($path === null) {
        http_response_code(404);
        exit('File tidak ditemukan.');
    }

    header('Content-Type: ' . (mime_content_type($path) ?: 'application/octet-stream'));
    header('Content-Disposition: inline; filename="' . basename($path) . '"');
    header('Content-Length: ' . (string) filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

function getLombaVgDashboardStats(array $rows): array
{
    $stats = [
        'total' => count($rows),
        'anggota' => 0,
        'kategori' => array_fill_keys(lombaVgKategoriOptions(), 0),
        'tema' => array_fill_keys(lombaVgTemaOptions(), 0),
        'status' => array_fill_keys(lombaVgStatusOptions(), 0),
    ];
    foreach ($rows as $row) {
        $stats['anggota'] += (int) $row['jumlah_anggota'];
        foreach (['kategori' => 'kategori', 'tema' => 'tema', 'status' => 'status_verifikasi'] as $key => $col) {
            $val = (string) $row[$col];
            $stats[$key][$val] = ($stats[$key][$val] ?? 0) + 1;
        }
    }

    return $stats;
}

function isLombaVgAdminLoggedIn(): bool
{
    return !empty($_SESSION['maarif_admin']) || !empty($_SESSION['lomba_videografi_admin']);
}

function exportLombaVgCsv(array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pendaftar_lomba_videografi_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    if ($out === false) {
        exit;
    }
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, [
        'No', 'Kode', 'Nama Tim', 'Kategori', 'Asal Sekolah/Pondok', 'Asal Komisariat', 'Anggota',
        'Jumlah Anggota', 'Ketua/Narahubung', 'No. WA', 'Email Sekolah', 'Tema', 'Status', 'Catatan', 'Waktu Daftar',
    ]);
    foreach (array_reverse($rows) as $i => $row) {
        fputcsv($out, [
            $i + 1,
            $row['kode_pendaftaran'],
            $row['nama_tim'],
            $row['kategori'],
            $row['asal_lembaga'],
            $row['asal_komisariat'],
            str_replace("\n", '; ', (string) $row['nama_anggota']),
            $row['jumlah_anggota'],
            $row['nama_ketua'],
            $row['nomor_wa'],
            $row['email_sekolah'],
            $row['tema'],
            $row['status_verifikasi'],
            $row['catatan_admin'],
            $row['created_at'],
        ]);
    }
    fclose($out);
    exit;
}
