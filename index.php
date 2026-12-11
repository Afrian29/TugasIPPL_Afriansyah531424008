<?php
/**
 * index.php — Halaman utama JadwalBelajar.
 *
 * Berisi form input dan tampilan hasil. Semua logika penjadwalan ada di
 * scheduler.php; data contoh ada di sample-data.php.
 *
 * Cara pakai: form dikirim dengan metode POST ke halaman ini sendiri.
 * Tombol "Isi data contoh" juga mengirim POST (aksi=contoh) agar contoh
 * langsung muncul terisi dan langsung bisa dibuatkan jadwalnya.
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require __DIR__ . '/scheduler.php';
require __DIR__ . '/sample-data.php';

// ---------- Nilai awal form ----------
$kegiatanForm = [
    ['nama' => '', 'jenis' => 'ujian', 'deadline' => '', 'kesulitan' => 3, 'jam' => ''],
];
$tanggalMulaiForm = date('Y-m-d');
$jamPerHariForm = 3;
$hariLiburForm = [];
$hasil = null;
$errors = [];
$sudahSubmit = false;

// ---------- Tangani submit ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sudahSubmit = true;

    if (($_POST['aksi'] ?? '') === 'contoh') {
        // Isi form dengan data contoh, lalu langsung susun jadwalnya.
        [$kegiatanForm, $pengaturan] = dataContoh();
        $tanggalMulaiForm = $pengaturan['mulai'];
        $jamPerHariForm = $pengaturan['jam_per_hari'];
        $hariLiburForm = $pengaturan['hari_libur'];
    } else {
        // Ambil kegiatan dari form, buang baris yang benar-benar kosong.
        $kegiatanForm = [];
        foreach (($_POST['kegiatan'] ?? []) as $k) {
            if (!is_array($k)) {
                continue;
            }
            $nama = bersih((string) ($k['nama'] ?? ''));
            $deadline = bersih((string) ($k['deadline'] ?? ''));
            $jam = bersih((string) ($k['jam'] ?? ''));
            if ($nama === '' && $deadline === '' && $jam === '') {
                continue; // baris kosong tambahan, abaikan
            }
            $kegiatanForm[] = [
                'nama'      => $nama,
                'jenis'     => (string) ($k['jenis'] ?? 'ujian'),
                'deadline'  => $deadline,
                'kesulitan' => $k['kesulitan'] ?? '',
                'jam'       => $jam,
            ];
        }
        if ($kegiatanForm === []) {
            $kegiatanForm[] = ['nama' => '', 'jenis' => 'ujian', 'deadline' => '', 'kesulitan' => 3, 'jam' => ''];
        }

        $tanggalMulaiForm = bersih((string) ($_POST['tanggal_mulai'] ?? date('Y-m-d')));
        $jamPerHariForm = $_POST['jam_per_hari'] ?? 3;
        $hariLiburForm = array_map('intval', (array) ($_POST['hari_libur'] ?? []));
    }

    // Validasi selalu pada data yang sedang tampil (termasuk dari data contoh).
    $jamPerHariFloat = is_numeric($jamPerHariForm) ? (float) $jamPerHariForm : 0.0;
    $errors = validasiInput($kegiatanForm, $tanggalMulaiForm, $jamPerHariFloat, $hariLiburForm);

    if ($errors === []) {
        $hasil = susunJadwal($kegiatanForm, $tanggalMulaiForm, $jamPerHariFloat, $hariLiburForm);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JadwalBelajar — Pembuat Jadwal Belajar Harian</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

    <header class="page-header">
        <h1>JadwalBelajar</h1>
        <p>Isi kegiatan akademikmu, lalu kami bagi jam belajarmu per hari sampai tenggat — tanpa belajar di menit terakhir.</p>
    </header>

    <?php if ($errors !== []): ?>
        <div class="alert-error" role="alert">
            <strong>Periksa kembali input berikut:</strong>
            <ul>
                <?php foreach ($errors as $pesan): ?>
                    <li><?= e($pesan) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- ================= FORM ================= -->
    <section class="card no-print">
        <h2>Data Kegiatan</h2>

        <form method="post" action="">
            <div id="daftar-kegiatan">
                <?php foreach ($kegiatanForm as $i => $k): ?>
                    <div class="activity-row">
                        <div class="field">
                            <label for="nama-<?= $i ?>">Nama kegiatan</label>
                            <input type="text" id="nama-<?= $i ?>" name="kegiatan[<?= $i ?>][nama]"
                                   value="<?= e($k['nama']) ?>" placeholder="Mis. Ujian Basis Data" required>
                        </div>
                        <div class="field">
                            <label for="jenis-<?= $i ?>">Jenis</label>
                            <select id="jenis-<?= $i ?>" class="jenis-select" name="kegiatan[<?= $i ?>][jenis]" onchange="perbaruiTenggat(this)">
                                <?php foreach (JENIS_KEGIATAN as $kode => $label): ?>
                                    <option value="<?= e($kode) ?>" <?= $kode === $k['jenis'] ? 'selected' : '' ?>>
                                        <?= e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="deadline-<?= $i ?>">Tenggat</label>
                            <input type="date" id="deadline-<?= $i ?>" class="deadline-input" name="kegiatan[<?= $i ?>][deadline]"
                                   value="<?= e($k['deadline']) ?>" <?= ($k['jenis'] ?? '') === 'umum' ? '' : 'required' ?>>
                            <small class="hint tenggat-hint"><?= ($k['jenis'] ?? '') === 'umum' ? e('Opsional untuk Umum — kosong berarti 14 hari dari tanggal mulai.') : e('Wajib diisi.') ?></small>
                        </div>
                        <div class="field">
                            <label for="kesulitan-<?= $i ?>">Kesulitan (1–5)</label>
                            <input type="number" id="kesulitan-<?= $i ?>" name="kegiatan[<?= $i ?>][kesulitan]"
                                   min="1" max="5" step="1" value="<?= e($k['kesulitan']) ?>" required>
                        </div>
                        <div class="field">
                            <label for="jam-<?= $i ?>">Perkiraan jam</label>
                            <input type="number" id="jam-<?= $i ?>" name="kegiatan[<?= $i ?>][jam]"
                                   min="0" step="0.25" value="<?= e($k['jam']) ?>" placeholder="Mis. 6" required>
                            <small class="hint">1,5 = 1 jam 30 menit</small>
                        </div>
                        <button type="button" class="btn-danger" onclick="hapusBaris(this)" title="Hapus baris ini">Hapus</button>
                    </div>
                <?php endforeach; ?>
            </div>

            <p>
                <button type="button" class="btn-secondary" onclick="tambahBaris()">+ Tambah kegiatan</button>
            </p>

            <div class="settings-grid">
                <div class="field">
                    <label for="tanggal-mulai">Tanggal mulai</label>
                    <input type="date" id="tanggal-mulai" name="tanggal_mulai" value="<?= e($tanggalMulaiForm) ?>" required>
                </div>
                <div class="field">
                    <label for="jam-per-hari">Jam belajar tersedia per hari (default 3)</label>
                    <input type="number" id="jam-per-hari" name="jam_per_hari"
                           min="0.5" max="24" step="0.5" value="<?= e($jamPerHariForm) ?>" required>
                </div>
                <div class="field">
                    <label>Hari libur belajar (centang bila libur)</label>
                    <div class="day-options">
                        <?php foreach (NAMA_HARI as $nomor => $namaHari): ?>
                            <label>
                                <input type="checkbox" name="hari_libur[]" value="<?= $nomor ?>"
                                    <?= in_array($nomor, array_map('intval', $hariLiburForm), true) ? 'checked' : '' ?>>
                                <?= e($namaHari) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" name="aksi" value="susun">Susun Jadwal</button>
                <button type="submit" name="aksi" value="contoh" class="btn-secondary"
                        formnovalidate title="Isi form dengan data contoh dan langsung susun jadwalnya">
                    Isi data contoh
                </button>
            </div>
            <p class="hint">Data hanya dipakai untuk menyusun jadwal di halaman ini — tidak ada yang disimpan.</p>
        </form>
    </section>

    <!-- ================= HASIL ================= -->
    <?php if ($hasil !== null): ?>
        <section class="card">
            <h2>Hasil Jadwal</h2>

            <?php if ($hasil['peringatan'] !== []): ?>
                <div class="alert-warning" role="alert">
                    <strong>⚠ Jam belajar tidak cukup sampai tenggat:</strong>
                    <ul>
                        <?php foreach ($hasil['peringatan'] as $pesan): ?>
                            <li><?= e($pesan) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($hasil['jadwal'] === []): ?>
                <p>Belum ada hari belajar yang bisa dialokasikan. Periksa tanggal mulai, tenggat, dan hari libur belajarnya.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kegiatan &amp; Jam</th>
                            <th>Total jam</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil['jadwal'] as $baris): ?>
                            <tr>
                                <td><?= e($baris['label']) ?></td>
                                <td>
                                    <ul class="jam-list">
                                        <?php foreach ($baris['item'] as $idx => $jam): ?>
                                            <li>
                                                <?= e($hasil['ringkasan'][$idx]['nama']) ?>
                                                — <?= e(formatDurasi((float) $jam)) ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                                <td><?= e(formatDurasi((float) $baris['total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <p><button type="button" onclick="window.print()" class="no-print">Cetak / Simpan sebagai PDF</button></p>
        </section>

        <section class="card">
            <h2>Ringkasan per Kegiatan</h2>
            <table>
                <thead>
                    <tr>
                        <th>Kegiatan</th>
                        <th>Jenis</th>
                        <th>Tenggat</th>
                        <th>Kesulitan</th>
                        <th>Dibutuhkan</th>
                        <th>Teralokasi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hasil['ringkasan'] as $r): ?>
                        <tr>
                            <td><?= e($r['nama']) ?></td>
                            <td><span class="badge badge-<?= e($r['jenis']) ?>"><?= e(JENIS_KEGIATAN[$r['jenis']] ?? $r['jenis']) ?></span></td>
                            <td><?php if (!empty($r['fleksibel'])): ?>Fleksibel<?php else: ?><?= e(formatTanggal(parseTanggal($r['deadline']) ?? new DateTimeImmutable($r['deadline']))) ?><?php endif; ?></td>
                            <td><?= e($r['kesulitan']) ?>/5</td>
                            <td><?= e(formatDurasi((float) $r['dibutuhkan'])) ?></td>
                            <td><?= e(formatDurasi((float) $r['teralokasi'])) ?></td>
                            <td class="status-<?= e($r['status']) ?>">
                                <?= $r['status'] === 'cukup' ? '✓ Cukup' : '✗ Kurang ' . e(formatDurasi((float) $r['kurang'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php elseif ($sudahSubmit && $errors === []): ?>
        <section class="card"><p>Jadwal belum bisa disusun. Periksa kembali inputmu.</p></section>
    <?php endif; ?>

</div>

<script>
// Tenggat hanya wajib selain jenis Umum. Untuk Umum boleh kosong
// (otomatis 14 hari dari tanggal mulai) dan teks bantuannya berubah.
function perbaruiTenggat(selectJenis) {
    const baris = selectJenis.closest('.activity-row');
    const inputTenggat = baris.querySelector('.deadline-input');
    const hint = baris.querySelector('.tenggat-hint');
    if (selectJenis.value === 'umum') {
        inputTenggat.removeAttribute('required');
        hint.textContent = 'Opsional untuk Umum — kosong berarti 14 hari dari tanggal mulai.';
    } else {
        inputTenggat.setAttribute('required', '');
        hint.textContent = 'Wajib diisi.';
    }
}

// Tambah/hapus baris kegiatan tanpa mengirim ulang halaman.
let jumlahBaris = <?= count($kegiatanForm) ?>;

function tambahBaris() {
    const wadah = document.getElementById('daftar-kegiatan');
    const barisBaru = wadah.querySelector('.activity-row').cloneNode(true);
    const i = jumlahBaris++;
    barisBaru.querySelectorAll('input, select').forEach(function (el) {
        el.value = el.tagName === 'SELECT' ? 'ujian' : '';
        const cocok = el.name.match(/\[(\w+)\](\[\w+\])$/);
        if (cocok) {
            el.name = el.name.replace(/\d+/, i);
            el.id = el.id.replace(/\d+/, i);
        }
    });
    // Label juga perlu id baru agar for-nya tetap menunjuk input yang benar.
    barisBaru.querySelectorAll('label').forEach(function (label) {
        if (label.htmlFor) label.htmlFor = label.htmlFor.replace(/\d+/, i);
    });
    wadah.appendChild(barisBaru);
    // Samakan status wajib/kosong tenggat dengan jenis bawaan baris baru.
    const selectBaru = barisBaru.querySelector('.jenis-select');
    if (selectBaru) perbaruiTenggat(selectBaru);
}

function hapusBaris(tombol) {
    const wadah = document.getElementById('daftar-kegiatan');
    if (wadah.children.length <= 1) {
        alert('Minimal satu baris kegiatan harus ada.');
        return;
    }
    tombol.closest('.activity-row').remove();
    // Nomor baris harus rapat kembali (0,1,2,...) agar PHP membaca urutan yang benar.
    wadah.querySelectorAll('.activity-row').forEach(function (baris, i) {
        baris.querySelectorAll('input, select').forEach(function (el) {
            el.name = el.name.replace(/kegiatan\[\d+\]/, 'kegiatan[' + i + ']');
            if (el.id) el.id = el.id.replace(/\d+/, i);
        });
        baris.querySelectorAll('label').forEach(function (label) {
            if (label.htmlFor) label.htmlFor = label.htmlFor.replace(/\d+/, i);
        });
    });
    jumlahBaris = wadah.children.length;
}
</script>
</body>
</html>
