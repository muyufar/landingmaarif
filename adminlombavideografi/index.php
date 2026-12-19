<?php

declare(strict_types=1);

session_start();

require_once dirname(__DIR__) . '/includes/lomba_videografi_functions.php';

$loginError = '';
$flashMessage = '';
$flashError = '';
$currentPage = trim((string) ($_GET['page'] ?? 'list'));
if (!in_array($currentPage, ['list', 'detail'], true)) {
    $currentPage = 'list';
}

if (isset($_GET['logout'])) {
    logoutMaarifAdmin();
    unset($_SESSION['lomba_videografi_admin']);
    header('Location: ' . url('adminlombavideografi/'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_password'])) {
    if (password_verify((string) $_POST['admin_password'], ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        loginMaarifAdmin();
        $_SESSION['lomba_videografi_admin'] = true;
        header('Location: ' . url('adminlombavideografi/'));
        exit;
    }
    $loginError = 'Password salah.';
}

syncMaarifAdminSession();
$loggedIn = isLombaVgAdminLoggedIn();

if ($loggedIn) {
    if (empty($_SESSION['lomba_vg_csrf'])) {
        $_SESSION['lomba_vg_csrf'] = bin2hex(random_bytes(16));
    }
    $csrf = (string) $_SESSION['lomba_vg_csrf'];

    try {
        if (isset($_GET['bukti'])) {
            streamLombaVgBukti((int) $_GET['bukti']);
        }
        if (($_GET['export'] ?? '') === 'csv') {
            exportLombaVgCsv(loadLombaVideografi());
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
                $flashError = 'Sesi kedaluwarsa, silakan ulangi.';
            } elseif ($_POST['action'] === 'status') {
                $id = (int) ($_POST['id'] ?? 0);
                updateLombaVgStatus($id, (string) ($_POST['status_verifikasi'] ?? ''), trim((string) ($_POST['catatan_admin'] ?? '')));
                header('Location: ' . url('adminlombavideografi/?page=detail&id=' . $id . '&saved=1'));
                exit;
            } elseif ($_POST['action'] === 'delete') {
                $ok = deleteLombaVideografi((int) ($_POST['id'] ?? 0));
                header('Location: ' . url('adminlombavideografi/?' . ($ok ? 'deleted=1' : '')));
                exit;
            }
        }
    } catch (PDOException $e) {
        $flashError = 'Koneksi database gagal.';
    }
}

if (isset($_GET['saved'])) {
    $flashMessage = 'Status verifikasi disimpan.';
}
if (isset($_GET['deleted'])) {
    $flashMessage = 'Data pendaftar dihapus.';
}

$statusBadge = static function (string $status): string {
    return match ($status) {
        'TERVERIFIKASI' => 'bg-green-100 text-green-800',
        'DITOLAK' => 'bg-red-100 text-red-800',
        default => 'bg-amber-100 text-amber-800',
    };
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex">
  <?= siteHeadIcons() ?>
  <?= siteThemeHead() ?>
  <title>Admin Lomba Videografi | LP Ma'arif NU Magelang</title>
  <?= siteTailwindScript() ?>
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen">
  <header class="bg-green-800 text-white shadow-lg">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div class="flex items-center space-x-4">
        <img src="<?= url('image/logo.png') ?>" alt="Logo" class="w-12 h-12 rounded-full bg-white p-1">
        <div>
          <h1 class="text-lg md:text-xl font-bold">Admin Lomba Videografi 2027</h1>
          <p class="text-sm text-green-100">Pelajar dan Santri · PC IPNU-IPPNU Kab. Magelang</p>
        </div>
      </div>
      <div class="flex items-center gap-2 flex-wrap text-sm">
        <a href="<?= url('admin/') ?>" class="bg-green-900 hover:bg-green-950 px-4 py-2 rounded-lg">Portal Admin</a>
        <a href="<?= url('lombavideografi/') ?>" class="bg-green-900 hover:bg-green-950 px-4 py-2 rounded-lg">Form Publik</a>
        <?php if ($loggedIn): ?>
          <a href="<?= url('adminlombavideografi/') ?>" class="bg-green-700 px-4 py-2 rounded-lg">Daftar Pendaftar</a>
          <a href="<?= url('adminlombavideografi/?logout=1') ?>" class="bg-green-900 hover:bg-green-950 px-4 py-2 rounded-lg">Logout</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="max-w-[1400px] mx-auto px-4 sm:px-6 py-8">
    <?php if ($flashMessage !== ''): ?>
      <div class="mb-6 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-green-800 text-sm"><?= sanitize($flashMessage) ?></div>
    <?php endif; ?>
    <?php if ($flashError !== ''): ?>
      <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-red-800 text-sm"><?= sanitize($flashError) ?></div>
    <?php endif; ?>

<?php if (!$loggedIn): ?>
    <div class="max-w-md mx-auto bg-white rounded-2xl shadow-lg border border-green-100 p-8">
      <h2 class="text-xl font-bold text-green-800 mb-2">Login Admin</h2>
      <p class="text-gray-600 text-sm mb-6">Masuk untuk mengelola pendaftar lomba videografi.</p>
      <?php if ($loginError !== ''): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-red-700 text-sm"><?= sanitize($loginError) ?></div>
      <?php endif; ?>
      <form method="post" class="space-y-4">
        <div>
          <label for="admin_password" class="block text-sm font-semibold text-gray-700 mb-2">Password</label>
          <input type="password" id="admin_password" name="admin_password" required
                 class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:ring-2 focus:ring-green-600">
        </div>
        <button type="submit" class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold px-6 py-3 rounded-lg">Masuk</button>
      </form>
    </div>
<?php elseif ($currentPage === 'detail'):
    $row = null;
    try {
        $row = getLombaVideografiById((int) ($_GET['id'] ?? 0));
    } catch (PDOException) {
    }
    if ($row === null): ?>
      <div class="bg-white rounded-2xl shadow p-8 text-center text-gray-500">Data tidak ditemukan. <a class="text-green-700 underline" href="<?= url('adminlombavideografi/') ?>">Kembali</a></div>
    <?php else:
        $buktiUrl = url('adminlombavideografi/?bukti=' . (int) $row['id']);
        $isPdf = str_ends_with(strtolower((string) $row['bukti_transfer']), '.pdf');
        $wa = preg_replace('/\D/', '', (string) $row['nomor_wa']);
        $wa = str_starts_with($wa, '0') ? '62' . substr($wa, 1) : $wa;
    ?>
      <a href="<?= url('adminlombavideografi/') ?>" class="text-sm text-green-700 hover:underline">← Kembali ke daftar</a>
      <div class="mt-4 grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-lg border border-green-100 p-6">
          <div class="flex items-start justify-between gap-4 mb-6">
            <div>
              <p class="font-mono text-sm text-gray-500"><?= sanitize((string) $row['kode_pendaftaran']) ?></p>
              <h2 class="text-2xl font-bold text-green-800"><?= sanitize((string) $row['nama_tim']) ?></h2>
            </div>
            <span class="text-xs font-bold px-3 py-1 rounded-full <?= $statusBadge((string) $row['status_verifikasi']) ?>"><?= sanitize((string) $row['status_verifikasi']) ?></span>
          </div>
          <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
            <?php foreach ([
                'Kategori' => $row['kategori'],
                'Tema' => $row['tema'],
                'Asal Sekolah/Pondok' => $row['asal_lembaga'],
                'Asal Komisariat' => $row['asal_komisariat'] ?: '-',
                'Ketua/Narahubung' => $row['nama_ketua'],
                'Email Sekolah' => $row['email_sekolah'],
                'Waktu Daftar' => $row['created_at'],
            ] as $label => $val): ?>
              <div><dt class="text-gray-500"><?= $label ?></dt><dd class="font-semibold"><?= sanitize((string) $val) ?></dd></div>
            <?php endforeach; ?>
            <div><dt class="text-gray-500">No. WhatsApp</dt><dd class="font-semibold"><a class="text-green-700 hover:underline" target="_blank" rel="noopener" href="https://wa.me/<?= sanitize($wa) ?>"><?= sanitize((string) $row['nomor_wa']) ?></a></dd></div>
            <div class="sm:col-span-2">
              <dt class="text-gray-500">Anggota Tim (<?= (int) $row['jumlah_anggota'] ?>)</dt>
              <dd><ol class="list-decimal pl-5 font-semibold">
                <?php foreach (explode("\n", (string) $row['nama_anggota']) as $nama): ?><li><?= sanitize($nama) ?></li><?php endforeach; ?>
              </ol></dd>
            </div>
          </dl>

          <h3 class="font-bold text-gray-800 mt-8 mb-3">Bukti Transfer</h3>
          <?php if ($isPdf): ?>
            <a href="<?= $buktiUrl ?>" target="_blank" class="inline-block bg-gray-700 text-white px-4 py-2 rounded-lg text-sm">Buka PDF bukti transfer</a>
          <?php else: ?>
            <a href="<?= $buktiUrl ?>" target="_blank"><img src="<?= $buktiUrl ?>" alt="Bukti transfer" class="max-h-[32rem] rounded-lg border"></a>
          <?php endif; ?>
        </div>

        <div class="space-y-6">
          <form method="post" class="bg-white rounded-2xl shadow-lg border border-green-100 p-6 space-y-4">
            <h3 class="font-bold text-gray-800">Verifikasi</h3>
            <input type="hidden" name="csrf" value="<?= sanitize($csrf) ?>">
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <select name="status_verifikasi" class="w-full rounded-lg border border-gray-300 px-3 py-2">
              <?php foreach (lombaVgStatusOptions() as $opt): ?>
                <option value="<?= $opt ?>" <?= $row['status_verifikasi'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
              <?php endforeach; ?>
            </select>
            <textarea name="catatan_admin" rows="3" placeholder="Catatan (opsional)" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"><?= sanitize((string) ($row['catatan_admin'] ?? '')) ?></textarea>
            <button class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold px-4 py-2 rounded-lg">Simpan</button>
          </form>

          <form method="post" onsubmit="return confirm('Hapus pendaftar ini beserta bukti transfernya?');" class="bg-white rounded-2xl shadow border border-red-100 p-6">
            <input type="hidden" name="csrf" value="<?= sanitize($csrf) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <button class="w-full bg-red-600 hover:bg-red-700 text-white font-semibold px-4 py-2 rounded-lg">Hapus Pendaftar</button>
          </form>
        </div>
      </div>
    <?php endif; ?>
<?php else:
    $search = trim((string) ($_GET['q'] ?? ''));
    $filters = [
        'kategori' => trim((string) ($_GET['kategori'] ?? '')),
        'tema' => trim((string) ($_GET['tema'] ?? '')),
        'status_verifikasi' => trim((string) ($_GET['status'] ?? '')),
    ];
    $rows = [];
    $stats = null;
    try {
        $rows = loadLombaVideografi($search, $filters);
        $stats = getLombaVgDashboardStats(loadLombaVideografi());
    } catch (PDOException) {
        echo '<div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-red-800 text-sm">Koneksi database gagal.</div>';
    }
?>
    <?php if ($stats !== null): ?>
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
      <div class="bg-white rounded-xl shadow border border-green-100 p-4"><p class="text-xs text-gray-500 uppercase">Total Tim</p><p class="text-3xl font-bold text-green-800"><?= $stats['total'] ?></p></div>
      <div class="bg-white rounded-xl shadow border border-green-100 p-4"><p class="text-xs text-gray-500 uppercase">Total Anggota</p><p class="text-3xl font-bold text-green-800"><?= $stats['anggota'] ?></p></div>
      <?php foreach ($stats['status'] as $label => $n): ?>
        <div class="bg-white rounded-xl shadow border border-green-100 p-4"><p class="text-xs text-gray-500 uppercase"><?= sanitize($label) ?></p><p class="text-3xl font-bold text-gray-800"><?= $n ?></p></div>
      <?php endforeach; ?>
    </div>
    <div class="grid md:grid-cols-2 gap-4 mb-6 text-sm">
      <div class="bg-white rounded-xl shadow border border-green-100 p-4">
        <p class="font-semibold text-gray-700 mb-2">Per Kategori</p>
        <?php foreach ($stats['kategori'] as $label => $n): ?><div class="flex justify-between py-0.5"><span><?= sanitize($label) ?></span><strong><?= $n ?></strong></div><?php endforeach; ?>
      </div>
      <div class="bg-white rounded-xl shadow border border-green-100 p-4">
        <p class="font-semibold text-gray-700 mb-2">Per Tema</p>
        <?php foreach ($stats['tema'] as $label => $n): ?><div class="flex justify-between py-0.5"><span><?= sanitize($label) ?></span><strong><?= $n ?></strong></div><?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl shadow-lg border border-green-100 overflow-hidden">
      <div class="px-6 py-5 border-b border-gray-100">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-4">
          <div>
            <h2 class="text-xl font-bold text-green-800">Daftar Tim Pendaftar</h2>
            <p class="text-sm text-gray-500 mt-1">Ditampilkan: <strong><?= count($rows) ?></strong> tim</p>
          </div>
          <a href="<?= url('adminlombavideografi/?export=csv') ?>" class="bg-gray-700 hover:bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium self-start">Export CSV</a>
        </div>
        <form method="get" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
          <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="Cari kode, tim, sekolah, anggota, WA..."
                 class="rounded-lg border border-gray-300 px-3 py-2 text-sm lg:col-span-2">
          <select name="kategori" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <option value="">Semua Kategori</option>
            <?php foreach (lombaVgKategoriOptions() as $opt): ?><option value="<?= sanitize($opt) ?>" <?= $filters['kategori'] === $opt ? 'selected' : '' ?>><?= sanitize($opt) ?></option><?php endforeach; ?>
          </select>
          <select name="tema" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <option value="">Semua Tema</option>
            <?php foreach (lombaVgTemaOptions() as $opt): ?><option value="<?= sanitize($opt) ?>" <?= $filters['tema'] === $opt ? 'selected' : '' ?>><?= sanitize($opt) ?></option><?php endforeach; ?>
          </select>
          <div class="flex gap-2">
            <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm flex-1">
              <option value="">Semua Status</option>
              <?php foreach (lombaVgStatusOptions() as $opt): ?><option value="<?= $opt ?>" <?= $filters['status_verifikasi'] === $opt ? 'selected' : '' ?>><?= $opt ?></option><?php endforeach; ?>
            </select>
            <button class="bg-green-700 hover:bg-green-800 text-white px-4 py-2 rounded-lg text-sm font-medium">Filter</button>
          </div>
        </form>
      </div>

      <?php if ($rows === []): ?>
        <div class="px-6 py-16 text-center text-gray-500">Belum ada pendaftar.</div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-green-50 text-green-900 text-xs uppercase">
              <tr>
                <th class="px-4 py-3 text-left">Kode</th>
                <th class="px-4 py-3 text-left">Nama Tim</th>
                <th class="px-4 py-3 text-left">Kategori</th>
                <th class="px-4 py-3 text-left">Asal</th>
                <th class="px-4 py-3 text-left">Tema</th>
                <th class="px-4 py-3 text-left">Anggota</th>
                <th class="px-4 py-3 text-left">Narahubung</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-left">Daftar</th>
                <th class="px-4 py-3 text-center">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <?php foreach ($rows as $row): ?>
                <tr class="hover:bg-gray-50">
                  <td class="px-4 py-3 font-mono text-xs whitespace-nowrap"><?= sanitize((string) $row['kode_pendaftaran']) ?></td>
                  <td class="px-4 py-3 font-semibold"><?= sanitize((string) $row['nama_tim']) ?></td>
                  <td class="px-4 py-3"><?= sanitize((string) $row['kategori']) ?></td>
                  <td class="px-4 py-3"><?= sanitize((string) $row['asal_lembaga']) ?></td>
                  <td class="px-4 py-3"><?= sanitize((string) $row['tema']) ?></td>
                  <td class="px-4 py-3 text-center"><?= (int) $row['jumlah_anggota'] ?></td>
                  <td class="px-4 py-3 whitespace-nowrap"><?= sanitize((string) $row['nama_ketua']) ?><br><span class="text-green-700"><?= sanitize((string) $row['nomor_wa']) ?></span></td>
                  <td class="px-4 py-3"><span class="text-xs font-bold px-2 py-1 rounded-full <?= $statusBadge((string) $row['status_verifikasi']) ?>"><?= sanitize((string) $row['status_verifikasi']) ?></span></td>
                  <td class="px-4 py-3 whitespace-nowrap text-gray-500"><?= sanitize((string) $row['created_at']) ?></td>
                  <td class="px-4 py-3 text-center"><a href="<?= url('adminlombavideografi/?page=detail&id=' . (int) $row['id']) ?>" class="text-green-700 hover:underline font-medium">Detail</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
<?php endif; ?>
  </main>
  <?= siteThemeFooterScript() ?>
</body>
</html>
