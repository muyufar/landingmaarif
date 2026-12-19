<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/lomba_videografi_functions.php';

$errors = [];
$kodeSukses = null;
$formData = lombaVgDefaultForm();
$dibuka = lombaVgPendaftaranDibuka();

if (isset($_GET['success'], $_GET['kode']) && preg_match('/^VG27-\d{4,}$/', (string) $_GET['kode'])) {
    $kodeSukses = (string) $_GET['kode'];
}

if ($dibuka && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_FILES) && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = 'Ukuran file terlalu besar. Bukti transfer maksimal 5 MB.';
    } elseif (!empty($_POST['website'])) {
        // Honeypot anti-spam: bot mengisi field tersembunyi.
        $errors[] = 'Pendaftaran gagal diproses.';
    } else {
        $result = validateLombaVideografi($_POST, $_FILES);
        $formData = array_merge($formData, $result['data']);
        if (isset($result['data']['anggota'])) {
            $formData['anggota'] = $result['data']['anggota'];
        }

        if ($result['errors'] !== []) {
            $errors = $result['errors'];
        } else {
            try {
                $kode = saveLombaVideografi($result['data']);
                header('Location: ' . url('lombavideografi/?success=1&kode=' . urlencode($kode)));
                exit;
            } catch (PDOException $e) {
                error_log('Lomba videografi save error: ' . $e->getMessage());
                $path = lombaVgResolveFile((string) ($result['data']['bukti_transfer'] ?? ''));
                if ($path !== null) {
                    @unlink($path);
                }
                $errors[] = 'Gagal menyimpan pendaftaran. Silakan coba lagi atau hubungi panitia.';
            }
        }
    }
}

while (count($formData['anggota']) < 3) {
    $formData['anggota'][] = '';
}

function vgField(string $key, array $formData): string
{
    return sanitize((string) ($formData[$key] ?? ''));
}

$biaya = 'Rp ' . number_format(LOMBA_VG_BIAYA, 0, ',', '.');
$inputClass = 'w-full rounded-lg border border-gray-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent bg-white';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <?= siteHeadIcons() ?>
  <?= siteThemeHead() ?>
  <title>Pendaftaran Lomba Videografi Pelajar dan Santri 2027 | LP Ma'arif NU Magelang</title>
  <meta name="description" content="Pendaftaran Lomba Videografi Pelajar dan Santri PC IPNU-IPPNU Kabupaten Magelang 2027. Tema: <?= sanitize(LOMBA_VG_TEMA) ?>.">
  <?= siteTailwindScript() ?>
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen">

  <header class="bg-green-800 text-white shadow-lg">
    <div class="max-w-3xl mx-auto px-6 py-4 flex items-center justify-between gap-4">
      <div class="flex items-center space-x-4">
        <img src="<?= url('image/logo.png') ?>" alt="Logo LP Ma'arif NU" class="w-12 h-12 rounded-full bg-white p-1">
        <div>
          <h1 class="text-lg md:text-xl font-bold">LP Ma'arif NU Kabupaten Magelang</h1>
          <p class="text-sm text-green-100">Lomba Videografi Pelajar dan Santri</p>
        </div>
      </div>
      <a href="<?= url('dashboard') ?>" class="text-sm bg-green-900 hover:bg-green-950 px-4 py-2 rounded-lg transition whitespace-nowrap">← Layanan</a>
    </div>
  </header>

  <main class="max-w-3xl mx-auto px-6 py-10 space-y-8">
    <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-green-100">
      <div class="bg-gradient-to-br from-blue-800 via-indigo-700 to-green-700 text-white px-8 py-7">
        <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">PC IPNU-IPPNU Kabupaten Magelang · 2027</p>
        <h2 class="text-xl md:text-2xl font-bold leading-snug mt-2"><?= sanitize(LOMBA_VG_TITLE) ?></h2>
        <p class="italic text-blue-50 mt-3">“<?= sanitize(LOMBA_VG_TEMA) ?>”</p>
      </div>

      <div class="px-8 py-7 grid sm:grid-cols-3 gap-4 text-sm">
        <div class="rounded-xl bg-green-50 border border-green-100 p-4">
          <p class="text-xs text-gray-500 uppercase font-semibold">Pendaftaran</p>
          <p class="font-bold text-green-800 mt-1">3–10 Januari 2027</p>
        </div>
        <div class="rounded-xl bg-blue-50 border border-blue-100 p-4">
          <p class="text-xs text-gray-500 uppercase font-semibold">Setor Video (G-Drive)</p>
          <p class="font-bold text-blue-800 mt-1">11–24 Januari 2027</p>
        </div>
        <div class="rounded-xl bg-amber-50 border border-amber-100 p-4">
          <p class="text-xs text-gray-500 uppercase font-semibold">Biaya Registrasi</p>
          <p class="font-bold text-amber-800 mt-1"><?= $biaya ?> / tim</p>
        </div>
      </div>

      <details class="px-8 pb-7 group">
        <summary class="cursor-pointer text-sm font-semibold text-green-800 hover:underline">Lihat ketentuan lomba</summary>
        <div class="mt-4 text-sm text-gray-700 space-y-4 leading-relaxed">
          <div>
            <h3 class="font-bold text-gray-900">Peserta</h3>
            <p>Siswa dan santri aktif di bawah naungan LP Ma'arif NU Kab. Magelang: MTs/SMP, SMA/SMK/MA, dan Pondok Pesantren. Lomba bersifat <strong>kelompok</strong>.</p>
          </div>
          <div>
            <h3 class="font-bold text-gray-900">Ketentuan Karya</h3>
            <ul class="list-disc pl-5 space-y-1">
              <li>Tema Anti-Bullying / Kenakalan Remaja dengan landasan Ahlussunnah wal Jama'ah an-Nahdliyah.</li>
              <li>Orisinal dan belum pernah memenangkan lomba sejenis; peserta bertanggung jawab atas hak cipta musik, gambar, dan materi.</li>
              <li>Durasi 1–3 menit, format MP4, landscape, resolusi minimal Full HD 1080p.</li>
              <li>Bentuk bebas: film pendek, dokumenter, drama, iklan layanan masyarakat, atau video kampanye edukatif.</li>
              <li>Memuat pesan moral dan edukasi, bahasa sopan, dan tanpa unsur kampanye politik praktis.</li>
            </ul>
          </div>
          <div>
            <h3 class="font-bold text-gray-900">Publikasi &amp; Pengumpulan</h3>
            <ul class="list-disc pl-5 space-y-1">
              <li>Unggah video di Instagram masing-masing dengan fitur <strong>Collab</strong> bersama akun resmi PC IPNU IPPNU Kab. Magelang dan LP Ma'arif NU Kab. Magelang. Akun tidak boleh privat.</li>
              <li>Hashtag: #literasipelajardansantri #ipnuippnumagelang #nobullying #kenakalanremaja</li>
              <li>File MP4 di Google Drive dengan akses “Siapa saja yang memiliki link dapat melihat”, nama file <em>nama tim_asal komisariat</em>.</li>
              <li>Batas akhir pengumpulan karya <strong>24 Januari 2027</strong>; karya terlambat tidak dinilai.</li>
            </ul>
          </div>
        </div>
      </details>
    </div>

    <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-green-100">
      <div class="bg-green-700 text-white px-8 py-5">
        <h2 class="text-lg md:text-xl font-bold">Formulir Pendaftaran Tim</h2>
      </div>

      <div class="px-8 py-8">
        <?php if ($kodeSukses !== null): ?>
          <div class="rounded-xl bg-green-50 border border-green-200 px-6 py-6 text-green-900">
            <h3 class="font-bold text-lg mb-2">Pendaftaran Berhasil!</h3>
            <p>Terima kasih, data tim Anda sudah kami terima. Simpan kode pendaftaran berikut:</p>
            <p class="my-4 text-3xl font-mono font-bold tracking-wider text-green-800"><?= sanitize($kodeSukses) ?></p>
            <p class="text-sm">Panitia akan memverifikasi bukti transfer. Selanjutnya, setorkan karya video pada <strong>11–24 Januari 2027</strong> sesuai ketentuan.</p>
            <a href="<?= url('lombavideografi/') ?>"
               class="inline-block mt-5 bg-green-700 hover:bg-green-800 text-white font-semibold px-5 py-2.5 rounded-lg transition">
              Daftarkan Tim Lain
            </a>
          </div>
        <?php elseif (!$dibuka): ?>
          <div class="rounded-xl bg-amber-50 border border-amber-200 px-6 py-6 text-amber-900">
            <h3 class="font-bold text-lg mb-1">Pendaftaran Telah Ditutup</h3>
            <p>Masa pendaftaran Lomba Videografi Pelajar dan Santri 2027 sudah berakhir. Terima kasih atas antusiasme Anda.</p>
          </div>
        <?php else: ?>

          <?php if ($errors !== []): ?>
            <div class="mb-8 rounded-xl bg-red-50 border border-red-200 px-6 py-5 text-red-800">
              <h3 class="font-semibold mb-2">Periksa kembali formulir:</h3>
              <ul class="list-disc list-inside space-y-1">
                <?php foreach ($errors as $error): ?>
                  <li><?= sanitize($error) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="" id="form-lomba-vg" enctype="multipart/form-data" class="space-y-8" novalidate>
            <div class="hidden" aria-hidden="true">
              <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50/80 p-5 space-y-5">
              <h3 class="text-sm font-bold text-green-900 uppercase tracking-wide">Data Tim</h3>

              <div>
                <label for="nama_tim" class="block text-sm font-semibold text-gray-700 mb-2">Nama Tim / Kelompok <span class="text-red-500">*</span></label>
                <input type="text" id="nama_tim" name="nama_tim" required maxlength="150"
                       value="<?= vgField('nama_tim', $formData) ?>" class="<?= $inputClass ?>">
              </div>

              <div>
                <label for="kategori" class="block text-sm font-semibold text-gray-700 mb-2">Kategori Peserta <span class="text-red-500">*</span></label>
                <select id="kategori" name="kategori" required class="<?= $inputClass ?>">
                  <option value="">-- Pilih Kategori --</option>
                  <?php foreach (lombaVgKategoriOptions() as $opt): ?>
                    <option value="<?= sanitize($opt) ?>" <?= ($formData['kategori'] ?? '') === $opt ? 'selected' : '' ?>><?= sanitize($opt) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="grid md:grid-cols-2 gap-6">
                <div>
                  <label for="asal_lembaga" class="block text-sm font-semibold text-gray-700 mb-2">Asal Sekolah / Pondok Pesantren <span class="text-red-500">*</span></label>
                  <input type="text" id="asal_lembaga" name="asal_lembaga" required maxlength="200" placeholder="Contoh: MTs Ma'arif ..."
                         value="<?= vgField('asal_lembaga', $formData) ?>" class="<?= $inputClass ?>">
                </div>
                <div>
                  <label for="asal_komisariat" class="block text-sm font-semibold text-gray-700 mb-2">Asal Komisariat IPNU-IPPNU</label>
                  <input type="text" id="asal_komisariat" name="asal_komisariat" maxlength="200" placeholder="Opsional"
                         value="<?= vgField('asal_komisariat', $formData) ?>" class="<?= $inputClass ?>">
                </div>
              </div>

              <div>
                <label for="tema" class="block text-sm font-semibold text-gray-700 mb-2">Tema yang Dipilih <span class="text-red-500">*</span></label>
                <div class="grid sm:grid-cols-2 gap-3" id="tema">
                  <?php foreach (lombaVgTemaOptions() as $opt): ?>
                    <label class="flex items-center gap-3 rounded-lg border border-gray-300 bg-white px-4 py-3 cursor-pointer has-[:checked]:border-green-600 has-[:checked]:bg-green-50">
                      <input type="radio" name="tema" value="<?= sanitize($opt) ?>" required class="accent-green-700"
                             <?= ($formData['tema'] ?? '') === $opt ? 'checked' : '' ?>>
                      <span class="font-medium"><?= sanitize($opt) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>

            <div class="rounded-xl border border-green-200 bg-green-50/50 p-5 space-y-5">
              <div>
                <h3 class="text-sm font-bold text-green-900 uppercase tracking-wide">Anggota Tim</h3>
                <p class="text-xs text-gray-600 mt-1">Minimal 2 anggota, maksimal <?= LOMBA_VG_MAX_ANGGOTA ?> anggota.</p>
              </div>

              <div id="anggota-list" class="space-y-3">
                <?php foreach ($formData['anggota'] as $i => $nama): ?>
                  <div class="flex gap-2 anggota-row">
                    <input type="text" name="anggota[]" maxlength="150" placeholder="Nama anggota <?= $i + 1 ?>"
                           value="<?= sanitize((string) $nama) ?>" class="<?= $inputClass ?>">
                    <button type="button" class="btn-hapus-anggota shrink-0 px-3 rounded-lg border border-gray-300 bg-white text-gray-500 hover:text-red-600 hover:border-red-300" aria-label="Hapus anggota">✕</button>
                  </div>
                <?php endforeach; ?>
              </div>
              <button type="button" id="btn-tambah-anggota"
                      class="text-sm font-semibold text-green-800 bg-white border border-green-300 hover:bg-green-100 px-4 py-2 rounded-lg">+ Tambah Anggota</button>

              <div class="grid md:grid-cols-2 gap-6 pt-2">
                <div>
                  <label for="nama_ketua" class="block text-sm font-semibold text-gray-700 mb-2">Nama Ketua Tim / Narahubung <span class="text-red-500">*</span></label>
                  <input type="text" id="nama_ketua" name="nama_ketua" required maxlength="150"
                         value="<?= vgField('nama_ketua', $formData) ?>" class="<?= $inputClass ?>">
                </div>
                <div>
                  <label for="nomor_wa" class="block text-sm font-semibold text-gray-700 mb-2">Nomor WhatsApp Narahubung <span class="text-red-500">*</span></label>
                  <input type="tel" id="nomor_wa" name="nomor_wa" required maxlength="20" placeholder="08xxxxxxxxxx" inputmode="tel"
                         value="<?= vgField('nomor_wa', $formData) ?>" class="<?= $inputClass ?>">
                </div>
              </div>

              <div>
                <label for="email_sekolah" class="block text-sm font-semibold text-gray-700 mb-2">Email Sekolah <span class="text-red-500">*</span></label>
                <input type="email" id="email_sekolah" name="email_sekolah" required maxlength="150" placeholder="nama@sekolah.sch.id"
                       value="<?= vgField('email_sekolah', $formData) ?>" class="<?= $inputClass ?>">
              </div>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-5 space-y-4">
              <h3 class="text-sm font-bold text-amber-900 uppercase tracking-wide">Pembayaran Registrasi</h3>
              <p class="text-sm text-gray-700">
                Biaya registrasi <strong><?= $biaya ?></strong> per tim.
                <?php if (LOMBA_VG_REKENING !== ''): ?>
                  Transfer ke: <strong class="whitespace-pre-line"><?= sanitize(LOMBA_VG_REKENING) ?></strong>
                <?php else: ?>
                  Informasi rekening pembayaran dapat ditanyakan kepada panitia.
                <?php endif; ?>
              </p>
              <?php if (LOMBA_VG_WA_PANITIA !== ''): ?>
                <a href="https://wa.me/<?= sanitize(LOMBA_VG_WA_PANITIA) ?>" target="_blank" rel="noopener"
                   class="inline-block text-sm font-semibold text-green-800 hover:underline">Hubungi panitia via WhatsApp →</a>
              <?php endif; ?>
              <div>
                <label for="bukti_transfer" class="block text-sm font-semibold text-gray-700 mb-2">Upload Bukti Transfer <span class="text-red-500">*</span></label>
                <input type="file" id="bukti_transfer" name="bukti_transfer" required accept=".jpg,.jpeg,.png,.pdf"
                       class="w-full rounded-lg border border-gray-300 px-4 py-3 bg-white file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-green-700 file:text-white file:font-semibold">
                <p class="text-xs text-gray-500 mt-1">JPG, PNG, atau PDF. Maks. 5 MB.<?= $errors !== [] ? ' Pilih ulang file setelah memperbaiki isian.' : '' ?></p>
              </div>
            </div>

            <label class="flex items-start gap-3 text-sm text-gray-700">
              <input type="checkbox" id="setuju" required class="mt-1 accent-green-700">
              <span>Saya menyatakan data yang diisi benar dan tim kami bersedia mematuhi seluruh ketentuan lomba.</span>
            </label>

            <button type="submit" id="btn-submit"
                    class="w-full bg-green-700 hover:bg-green-800 text-white font-bold px-6 py-4 rounded-xl shadow transition disabled:opacity-60">
              Kirim Pendaftaran
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <footer class="bg-green-900 text-green-100 py-6 mt-auto">
    <div class="max-w-3xl mx-auto px-6 text-center text-sm">
      © 2027 PC IPNU-IPPNU &amp; LP Ma'arif NU Kabupaten Magelang
    </div>
  </footer>

  <?php if ($dibuka && $kodeSukses === null): ?>
  <script>
    (function () {
      const max = <?= LOMBA_VG_MAX_ANGGOTA ?>;
      const list = document.getElementById('anggota-list');
      const btnAdd = document.getElementById('btn-tambah-anggota');
      const form = document.getElementById('form-lomba-vg');

      function renumber() {
        const rows = list.querySelectorAll('.anggota-row');
        rows.forEach((row, i) => { row.querySelector('input').placeholder = 'Nama anggota ' + (i + 1); });
        btnAdd.classList.toggle('hidden', rows.length >= max);
      }

      btnAdd.addEventListener('click', function () {
        const rows = list.querySelectorAll('.anggota-row');
        if (rows.length >= max) return;
        const clone = rows[0].cloneNode(true);
        clone.querySelector('input').value = '';
        list.appendChild(clone);
        renumber();
        clone.querySelector('input').focus();
      });

      list.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-hapus-anggota');
        if (!btn) return;
        const rows = list.querySelectorAll('.anggota-row');
        if (rows.length <= 2) {
          btn.closest('.anggota-row').querySelector('input').value = '';
          return;
        }
        btn.closest('.anggota-row').remove();
        renumber();
      });

      form.addEventListener('submit', function (e) {
        const filled = [...list.querySelectorAll('input')].filter(i => i.value.trim() !== '').length;
        const file = document.getElementById('bukti_transfer').files[0];
        let msg = '';
        if (!form.checkValidity()) {
          form.reportValidity();
          e.preventDefault();
          return;
        }
        if (filled < 2) msg = 'Isi minimal 2 nama anggota tim.';
        else if (file && file.size > 5 * 1024 * 1024) msg = 'Ukuran bukti transfer maksimal 5 MB.';
        if (msg) {
          e.preventDefault();
          alert(msg);
          return;
        }
        const btn = document.getElementById('btn-submit');
        btn.disabled = true;
        btn.textContent = 'Mengirim...';
      });

      renumber();
    })();
  </script>
  <?php endif; ?>

  <?= siteThemeFooterScript() ?>
</body>
</html>
