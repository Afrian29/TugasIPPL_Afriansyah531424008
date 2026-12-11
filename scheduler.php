<?php
/**
 * scheduler.php — Logika penjadwalan JadwalBelajar.
 *
 * File ini sengaja dipisah dari tampilan (index.php) supaya mudah dibaca
 * dan mudah diuji: fungsi di sini menerima data mentah, lalu mengembalikan
 * jadwal per hari + ringkasan per kegiatan.
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/** Daftar jenis kegiatan yang dikenal aplikasi. */
const JENIS_KEGIATAN = [
    'ujian'  => 'Ujian',
    'tugas'  => 'Tugas',
    'kuis'   => 'Kuis',
    'proyek' => 'Proyek',
    'umum'   => 'Umum',
];

/**
 * Jenis Umum (belajar mandiri, kursus online, latihan skill, membaca):
 * tenggatnya opsional — bila kosong dipakai 14 hari setelah tanggal mulai
 * dan ditandai fleksibel di ringkasan. Berbeda dengan ujian/kuis, sesi Umum
 * boleh dijadwalkan sampai hari tenggatnya (inklusif).
 */
const JENIS_UMUM = 'umum';
const HARI_DEFAULT_UMUM = 14;

/** Nama hari berdasarkan format 'N' PHP: 1 = Senin ... 7 = Minggu. */
const NAMA_HARI = [
    1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
    5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
];

/** Buang spasi di ujung string; dipakai untuk semua input teks. */
function bersih(string $teks): string
{
    return trim($teks);
}

/** Escape output HTML — selalu pakai ini saat menampilkan input pengguna. */
function e(mixed $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

/** Ubah string tanggal "YYYY-MM-DD" menjadi DateTimeImmutable, atau null bila tidak valid. */
function parseTanggal(string $tanggal): ?DateTimeImmutable
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', bersih($tanggal));
    if ($d === false) {
        return null;
    }
    // createFromFormat menerima tanggal mustahil (mis. 30 Feb) dengan_rollover;
    // cek round-trip supaya tanggal seperti itu tetap ditolak.
    return $d->format('Y-m-d') === bersih($tanggal) ? $d : null;
}

/** Format tanggal untuk tampilan, mis. "Senin, 14 Des 2026". */
function formatTanggal(DateTimeImmutable $t): string
{
    // Nama bulan/hari ditulis manual supaya tidak bergantung locale sistem.
    $bulan = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',
              7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
    $hari  = NAMA_HARI[(int) $t->format('N')];
    return $hari . ', ' . $t->format('d') . ' ' . $bulan[(int) $t->format('n')] . ' ' . $t->format('Y');
}

/**
 * Tentukan tenggat efektif satu kegiatan.
 *
 * Untuk Umum tanpa tenggat, tenggat default = tanggal mulai + 14 hari dan
 * ditandai fleksibel. Kegiatan lain wajib punya tenggat (sudah divalidasi
 * sebelum fungsi ini dipanggil).
 *
 * @return array{0: DateTimeImmutable, 1: bool} [tenggat efektif, pakaiDefault]
 */
function tenggatEfektif(array $kegiatan, DateTimeImmutable $tanggalMulai): array
{
    $deadline = parseTanggal($kegiatan['deadline'] ?? '');
    if ($deadline !== null) {
        return [$deadline, false];
    }
    return [$tanggalMulai->modify('+' . HARI_DEFAULT_UMUM . ' days'), true];
}

/**
 * Bulatkan perkiraan total jam ke kelipatan 15 menit terdekat (minimal 15 menit).
 *
 * Input pengguna boleh desimal (mis. 1,5), tetapi kebutuhan disimpan sebagai
 * kelipatan 15 menit supaya semua alokasi harian nanti juga kelipatan 15 menit
 * dan total teralokasi bisa tepat sama dengan yang dibutuhkan.
 */
function perkiraanJam15(float $jam): float
{
    $slot = max(1, (int) round($jam * 4)); // 1 slot = 15 menit = 0,25 jam
    return $slot / 4;
}

/**
 * Bulatkan alokasi satu hari ke kelipatan 15 menit.
 *
 * Setiap kegiatan diturunkan (floor) ke slot 15 menit terdekat. Sisa slot
 * pembulatan diberikan satu per satu ke kegiatan berprioritas tertinggi hari
 * itu (deadline paling dekat, bukan Umum, kesulitan tertinggi, alokasi
 * terbesar) — tanpa melebihi sisa kebutuhannya — sampai total harian kembali
 * menyamai jam yang memang dialokasikan hari itu (tidak melebihi jam tersedia).
 * Kegiatan yang jatahnya di bawah 15 menit mendapat 0 slot dan dilewati hari
 * ini; jamnya tetap tersisa untuk hari berikutnya.
 *
 * @param array $alokasiHari indeks kegiatan => jam (hasil tahap laju minimum
 *                           + Umum merata + proporsional)
 * @param array $sisaAwalHari indeks kegiatan => sisa jam sebelum hari ini
 * @return array indeks kegiatan => jam, semuanya kelipatan 0,25 jam
 */
function bulatkanAlokasiHari(array $alokasiHari, array $kegiatanList, array $sisaAwalHari, float $kapasitasHari): array
{
    if ($alokasiHari === []) {
        return [];
    }

    // Urutan prioritas hari ini: yang lebih dulu mendapat sisa slot pembulatan.
    $urutan = array_keys($alokasiHari);
    usort($urutan, static function (int $a, int $b) use ($kegiatanList, $alokasiHari): int {
        $ka = $kegiatanList[$a];
        $kb = $kegiatanList[$b];
        $c = $ka['_deadline'] <=> $kb['_deadline']; // tenggat terdekat lebih dulu
        if ($c !== 0) {
            return $c;
        }
        $c = ($ka['jenis'] === JENIS_UMUM) <=> ($kb['jenis'] === JENIS_UMUM); // Umum terakhir
        if ($c !== 0) {
            return $c;
        }
        $c = $kb['kesulitan'] <=> $ka['kesulitan'];
        if ($c !== 0) {
            return $c;
        }
        return $alokasiHari[$b] <=> $alokasiHari[$a];
    });

    // Mulai dari lantai 15 menit tiap kegiatan (di bawah 15 menit = 0 slot).
    $slot = [];
    foreach ($alokasiHari as $i => $jam) {
        $slot[$i] = (int) floor($jam * 4 + 1e-9);
    }

    // Target slot hari ini: jumlah yang benar-benar dialokasikan hari ini,
    // dibulatkan ke slot terdekat dan tidak melebihi jam tersedia per hari.
    $totalAlokasi = array_sum($alokasiHari);
    $targetSlot = (int) round(min($kapasitasHari, $totalAlokasi) * 4);
    $maksSlot = [];
    foreach ($slot as $i => $s) {
        $maksSlot[$i] = (int) round(($sisaAwalHari[$i] ?? 0.0) * 4);
    }

    // Sisa slot pembulatan -> prioritas tertinggi, bergiliran, dibatasi kebutuhan.
    while (array_sum($slot) < $targetSlot) {
        $bertambah = false;
        foreach ($urutan as $i) {
            if (array_sum($slot) >= $targetSlot) {
                break;
            }
            if ($slot[$i] < $maksSlot[$i]) {
                $slot[$i]++;
                $bertambah = true;
            }
        }
        if (!$bertambah) {
            break;
        }
    }
    // Bila lantai justru melebihi target (kapasitas tidak kelipatan 15 menit),
    // kurangi dari prioritas terendah.
    while (array_sum($slot) > $targetSlot) {
        $berkurang = false;
        foreach (array_reverse($urutan) as $i) {
            if (array_sum($slot) <= $targetSlot) {
                break;
            }
            if ($slot[$i] > 0) {
                $slot[$i]--;
                $berkurang = true;
            }
        }
        if (!$berkurang) {
            break;
        }
    }

    $hasil = [];
    foreach ($slot as $i => $s) {
        if ($s > 0) {
            $hasil[$i] = $s / 4;
        }
    }
    return $hasil;
}

/**
 * Faktor jenis kegiatan pada satu hari tertentu.
 *
 * Ujian dan proyek dicicil sejak jauh hari (faktor awal besar, lalu turun pelan),
 * sedangkan tugas dan kuis lebih condong dikerjakan mendekati tenggat
 * (faktor awal kecil, lalu naik saat tenggat dekat).
 *
 * @param float $kemajuan 0 di tanggal mulai, 1 di hari tenggat.
 */
function faktorJenis(string $jenis, float $kemajuan): float
{
    $kemajuan = max(0.0, min(1.0, $kemajuan));
    return match ($jenis) {
        'ujian', 'proyek' => 1.25 - 0.25 * $kemajuan, // 1,25 -> 1,00
        JENIS_UMUM        => 0.2, // Umum tetap: tanpa kenaikan mendekati tenggat dan selalu rendah
        default           => 0.45 + 1.15 * $kemajuan, // tugas/kuis: 0,45 -> 1,60
    };
}

/**
 * Hitung bobot prioritas satu kegiatan pada satu hari.
 *
 * Bobot makin besar = jatah jam hari itu makin besar, bila dibagi proporsional.
 * Bobot = kesulitan x kedekatan tenggat x faktor jenis x sisa kebutuhan.
 */
function hitungBobot(array $kegiatan, DateTimeImmutable $hariIni, DateTimeImmutable $tanggalMulai, float $sisaJam): float
{
    $sisaHari  = max(0, (int) $hariIni->diff($kegiatan['_deadline'])->format('%a'));
    $rentang   = max(0, (int) $tanggalMulai->diff($kegiatan['_deadline'])->format('%a'));
    $kemajuan  = $rentang === 0 ? 1.0 : (int) $tanggalMulai->diff($hariIni)->format('%a') / $rentang;

    // Makin dekat tenggat, makin besar urgensi. 0 hari lagi = 1, 20 hari lagi ~ 0,25.
    $faktorUrgensi = 1 / (1 + 0.15 * $sisaHari);

    // Kegiatan yang hampir selesai bobotnya mengecil supaya kegiatan lain kebagian.
    $rasioSisa = $kegiatan['jam'] > 0 ? $sisaJam / $kegiatan['jam'] : 0.0;
    $faktorSisa = 0.3 + 0.7 * max(0.0, min(1.0, $rasioSisa));

    return $kegiatan['kesulitan']
        * $faktorUrgensi
        * faktorJenis($kegiatan['jenis'], $kemajuan)
        * $faktorSisa;
}

/**
 * Hitung jumlah hari belajar dari $dari sampai $sampai (inklusif),
 * tidak termasuk hari libur belajar.
 */
function hariBelajarTersisa(DateTimeImmutable $dari, DateTimeImmutable $sampai, array $hariLibur): int
{
    $jumlah = 0;
    for ($d = $dari; $d <= $sampai; $d = $d->modify('+1 day')) {
        if (!in_array((int) $d->format('N'), $hariLibur, true)) {
            $jumlah++;
        }
    }
    return $jumlah;
}

/**
 * Validasi input mentah dari form.
 *
 * @param array $semuaKegiatan daftar kegiatan (hasil filter baris kosong)
 * @return string[] daftar pesan error (kosong = valid)
 */
function validasiInput(array $semuaKegiatan, string $tanggalMulaiStr, float $jamPerHari, array $hariLibur): array
{
    $errors = [];

    $tanggalMulai = parseTanggal($tanggalMulaiStr);
    if ($tanggalMulai === null) {
        $errors[] = 'Tanggal mulai belum diisi atau formatnya salah.';
    }

    if ($jamPerHari <= 0) {
        $errors[] = 'Jam belajar per hari harus lebih dari 0.';
    } elseif ($jamPerHari > 24) {
        $errors[] = 'Jam belajar per hari tidak boleh lebih dari 24.';
    }

    foreach ($hariLibur as $hari) {
        if (!isset(NAMA_HARI[(int) $hari])) {
            $errors[] = 'Hari libur belajar tidak valid.';
            break;
        }
    }

    if ($semuaKegiatan === []) {
        $errors[] = 'Tambahkan minimal satu kegiatan.';
    }

    foreach ($semuaKegiatan as $i => $k) {
        $label = 'Kegiatan ke-' . ($i + 1);

        if (bersih($k['nama'] ?? '') === '') {
            $errors[] = $label . ': nama kegiatan belum diisi.';
        }
        if (!isset(JENIS_KEGIATAN[$k['jenis'] ?? ''])) {
            $errors[] = $label . ': jenis kegiatan tidak valid.';
        }

        $deadlineStr = bersih($k['deadline'] ?? '');
        $deadline = $deadlineStr === '' ? null : parseTanggal($deadlineStr);
        $jenisValid = isset(JENIS_KEGIATAN[$k['jenis'] ?? '']);
        if ($deadlineStr === '') {
            // Tenggat kosong hanya boleh untuk jenis Umum (pakai default 14 hari).
            if (!($jenisValid && ($k['jenis'] ?? '') === JENIS_UMUM)) {
                $errors[] = $label . ': tenggat wajib diisi untuk jenis ini. Khusus Umum boleh dikosongkan (default 14 hari).';
            }
        } elseif ($deadline === null) {
            $errors[] = $label . ': format tenggat salah.';
        } elseif ($tanggalMulai !== null && $deadline < $tanggalMulai) {
            $errors[] = $label . ' (' . e($k['nama'] ?? '') . '): tenggat tidak boleh sebelum tanggal mulai.';
        }

        $kesulitan = $k['kesulitan'] ?? '';
        if (!is_numeric($kesulitan) || (float) $kesulitan < 1 || (float) $kesulitan > 5) {
            $errors[] = $label . ': tingkat kesulitan harus antara 1 sampai 5.';
        }

        $jam = $k['jam'] ?? '';
        if (!is_numeric($jam) || (float) $jam < 0) {
            $errors[] = $label . ': perkiraan jam tidak boleh negatif.';
        } elseif ((float) $jam === 0.0) {
            $errors[] = $label . ': perkiraan jam harus lebih dari 0.';
        }
    }

    return $errors;
}

/**
 * Susun jadwal harian.
 *
 * Algoritma sederhana, dibaca dari atas ke bawah:
 * 1. Siapkan kegiatan terstruktur (deadline sebagai DateTimeImmutable).
 * 2. Telusuri hari demi hari dari tanggal mulai sampai tenggat terakhir,
 *    lewati hari libur belajar.
 * 3. Setiap hari, bagi jam tersedia ke kegiatan yang masih aktif dan masih
 *    butuh jam, secara proporsional sesuai bobot prioritas — tidak pernah
 *    melebihi jam tersedia per hari dan tidak melebihi kebutuhan kegiatan.
 *    Sebelum pembagian proporsional, setiap kegiatan dijamin mendapat laju
 *    minimum hari itu (sisa jam dibagi sisa hari belajar sampai tenggat),
 *    dengan prioritas tenggat paling dekat. Jaminan ini mencegah kegiatan
 *    bertenggat dekat kehabisan waktu hanya karena bobotnya kalah besar.
 *    Kegiatan Umum adalah pengecualian terakhir: ia dibagi merata per hari
 *    dan hanya mengambil sisa kapasitas setelah laju minimum kegiatan
 *    bertenggat terpenuhi, sehingga tidak pernah membuat kegiatan lain
 *    kekurangan jam. Bila satu kegiatan selesai sebelum jatahnya habis, sisa jamnya
 *    dialihkan ke kegiatan aktif lain pada hari yang sama.
 *
 * @return array{jadwal: array, ringkasan: array, peringatan: array}
 */
function susunJadwal(array $semuaKegiatan, string $tanggalMulaiStr, float $jamPerHari, array $hariLibur): array
{
    $tanggalMulai = parseTanggal($tanggalMulaiStr);
    assert($tanggalMulai !== null, 'susunJadwal hanya boleh dipanggil setelah validasi lolos');

    $hariLibur = array_map('intval', $hariLibur);

    // Siapkan kegiatan: indeks awal dipertahankan untuk mencocokkan ringkasan.
    // Umum tanpa tenggat memakai tenggat default (tanggal mulai + 14 hari).
    $kegiatanList = [];
    $deadlineTerakhir = $tanggalMulai;
    foreach (array_values($semuaKegiatan) as $i => $k) {
        [$deadline, $pakaiDefault] = tenggatEfektif($k, $tanggalMulai);
        $kegiatanList[] = [
            'nama'       => bersih($k['nama']),
            'jenis'      => $k['jenis'],
            'deadline'   => $deadline->format('Y-m-d'),
            '_deadline'  => $deadline,
            '_fleksibel' => $pakaiDefault,
            'kesulitan'  => (float) $k['kesulitan'],
            // Kebutuhan disimpan sebagai kelipatan 15 menit (input desimal tetap
            // boleh, mis. 1,5) agar alokasi 15-menitan di bawah bisa tepat pas.
            'jam'        => perkiraanJam15((float) $k['jam']),
            '_teralokasi' => 0.0,
        ];
        if ($deadline > $deadlineTerakhir) {
            $deadlineTerakhir = $deadline;
        }
    }

    $jadwal = [];

    for ($hari = $tanggalMulai; $hari <= $deadlineTerakhir; $hari = $hari->modify('+1 day')) {
        // Lewati hari libur belajar.
        if (in_array((int) $hari->format('N'), $hariLibur, true)) {
            continue;
        }

        // Kegiatan yang boleh dikerjakan hari ini: sudah mulai, belum lewat tenggat, masih butuh jam.
        // Umum boleh dijadwalkan sampai hari tenggatnya (inklusif), seperti kegiatan lain di sini.
        $sisaPerKegiatan = [];
        $sisaBertenggat = [];
        $sisaUmum = [];
        foreach ($kegiatanList as $i => $k) {
            $sisa = $k['jam'] - $k['_teralokasi'];
            if ($hari <= $k['_deadline'] && $sisa > 0.001) {
                $sisaPerKegiatan[$i] = $sisa;
                if ($k['jenis'] === JENIS_UMUM) {
                    $sisaUmum[$i] = $sisa;
                } else {
                    $sisaBertenggat[$i] = $sisa;
                }
            }
        }
        if ($sisaPerKegiatan === []) {
            continue; // tidak ada kegiatan aktif hari ini
        }
        $sisaAwalHari = $sisaPerKegiatan; // dipakai pembulatan 15 menit di akhir hari

        $kapasitas = $jamPerHari;
        $alokasiHari = [];

        // 1) Laju minimum kegiatan BERTENGGAT: jamin tiap kegiatan bertenggat
        //    tidak tertinggal dari jadwal rata-ratanya sampai tenggat. Tenggat
        //    terdekat didahulukan bila total laju minimum melebihi jam tersedia.
        //    Umum SENGAJA tidak ikut tahap ini agar tidak pernah mengambil
        //    jatah yang dibutuhkan kegiatan bertenggat.
        $urutanTenggat = array_keys($sisaBertenggat);
        usort($urutanTenggat, static fn(int $a, int $b): int => $kegiatanList[$a]['_deadline'] <=> $kegiatanList[$b]['_deadline']);
        foreach ($urutanTenggat as $i) {
            if ($kapasitas <= 0.001) {
                break;
            }
            $sisaHariBelajar = hariBelajarTersisa($hari, $kegiatanList[$i]['_deadline'], $hariLibur);
            if ($sisaHariBelajar <= 0) {
                continue;
            }
            $lajuMinimum = $sisaBertenggat[$i] / $sisaHariBelajar;
            $diberikan = min($lajuMinimum, $sisaBertenggat[$i], $kapasitas);
            if ($diberikan > 0.001) {
                $alokasiHari[$i] = ($alokasiHari[$i] ?? 0.0) + $diberikan;
                $kapasitas -= $diberikan;
                $sisaBertenggat[$i] -= $diberikan;
                $sisaPerKegiatan[$i] -= $diberikan;
                if ($sisaBertenggat[$i] <= 0.001) {
                    unset($sisaBertenggat[$i]);
                }
                if ($sisaPerKegiatan[$i] <= 0.001) {
                    unset($sisaPerKegiatan[$i]);
                }
            }
        }

        // 2) Umum: dibagi merata per hari (sisa jam / sisa hari belajar sampai
        //    tenggat inklusif), hanya dari sisa kapasitas setelah laju minimum
        //    kegiatan bertenggat. Bila beberapa Umum aktif, sisa itu dibagi
        //    mengikuti laju merata masing-masing.
        if ($sisaUmum !== [] && $kapasitas > 0.001) {
            $lajuUmum = [];
            $totalLajuUmum = 0.0;
            foreach (array_keys($sisaUmum) as $i) {
                $sisaHariBelajar = hariBelajarTersisa($hari, $kegiatanList[$i]['_deadline'], $hariLibur);
                if ($sisaHariBelajar <= 0) {
                    continue;
                }
                $lajuUmum[$i] = $sisaUmum[$i] / $sisaHariBelajar;
                $totalLajuUmum += $lajuUmum[$i];
            }
            if ($totalLajuUmum > 0) {
                $anggaranUmum = min($kapasitas, $totalLajuUmum);
                foreach ($lajuUmum as $i => $laju) {
                    $diberikan = min($anggaranUmum * ($laju / $totalLajuUmum), $sisaUmum[$i]);
                    if ($diberikan > 0.001) {
                        $alokasiHari[$i] = ($alokasiHari[$i] ?? 0.0) + $diberikan;
                        $kapasitas -= $diberikan;
                        $sisaUmum[$i] -= $diberikan;
                        $sisaPerKegiatan[$i] -= $diberikan;
                        if ($sisaPerKegiatan[$i] <= 0.001) {
                            unset($sisaPerKegiatan[$i]);
                        }
                    }
                }
            }
        }

        // 3) Bagi proporsional kegiatan bertenggat; ulangi bila ada kegiatan
        //    yang jatahnya dipotong karena kebutuhannya habis, supaya jamnya
        //    tidak terbuang. Umum tidak ikut tahap ini (sudah ditangani merata
        //    di tahap 2), jadi sisa kapasitas di sini hanya untuk bertenggat.
        $sisaProporsional = $sisaBertenggat;
        for ($putaran = 0; $putaran < 100 && $kapasitas > 0.001 && $sisaProporsional !== []; $putaran++) {
            $bobotTotal = 0.0;
            $bobot = [];
            foreach (array_keys($sisaProporsional) as $i) {
                $bobot[$i] = hitungBobot(
                    $kegiatanList[$i],
                    $hari,
                    $tanggalMulai,
                    $kegiatanList[$i]['jam'] - $kegiatanList[$i]['_teralokasi'] - ($alokasiHari[$i] ?? 0.0)
                );
                $bobotTotal += $bobot[$i];
            }
            if ($bobotTotal <= 0) {
                break;
            }

            $kapasitasAwal = $kapasitas;
            foreach ($bobot as $i => $b) {
                $jatah = $kapasitasAwal * ($b / $bobotTotal);
                $sisaKebutuhan = $sisaProporsional[$i];
                $diberikan = min($jatah, $sisaKebutuhan);

                if ($diberikan > 0.001) {
                    $alokasiHari[$i] = ($alokasiHari[$i] ?? 0.0) + $diberikan;
                    $kapasitas -= $diberikan;
                    $sisaProporsional[$i] -= $diberikan;
                    $sisaPerKegiatan[$i] -= $diberikan;
                    if ($sisaProporsional[$i] <= 0.001) {
                        unset($sisaProporsional[$i]); // kebutuhan habis hari ini
                    }
                    if ($sisaPerKegiatan[$i] <= 0.001) {
                        unset($sisaPerKegiatan[$i]);
                    }
                }
            }
        }

        // Bulatkan ke kelipatan 15 menit sebelum dicatat/ditampilkan: tidak ada
        // durasi aneh seperti 8 atau 27 menit. Kegiatan di bawah 15 menit
        // dilewati hari ini dan jamnya digabung ke hari berikutnya.
        $alokasiHari = bulatkanAlokasiHari($alokasiHari, $kegiatanList, $sisaAwalHari, $jamPerHari);

        if ($alokasiHari !== []) {
            foreach ($alokasiHari as $i => $jam) {
                $kegiatanList[$i]['_teralokasi'] += $jam;
            }
            $jadwal[] = [
                'tanggal' => $hari->format('Y-m-d'),
                'label'   => formatTanggal($hari),
                'item'    => $alokasiHari, // indeks kegiatan => jam
                'total'   => array_sum($alokasiHari),
            ];
        }
    }

    // Ringkasan per kegiatan + peringatan bila jam tidak cukup sampai tenggat.
    $ringkasan = [];
    $peringatan = [];
    foreach ($kegiatanList as $k) {
        $teralokasi = round($k['_teralokasi'], 2);
        $kurang = max(0.0, round($k['jam'] - $teralokasi, 2));
        $status = $kurang <= 0.001 ? 'cukup' : 'kurang';

        $ringkasan[] = [
            'nama'        => $k['nama'],
            'jenis'       => $k['jenis'],
            'deadline'    => $k['deadline'],
            // Tenggat default Umum (14 hari) ditandai fleksibel di tampilan.
            'fleksibel'   => $k['_fleksibel'] ?? false,
            'kesulitan'   => (int) $k['kesulitan'],
            'dibutuhkan'  => $k['jam'],
            'teralokasi'  => $teralokasi,
            'kurang'      => $kurang,
            'status'      => $status,
        ];

        if ($status === 'kurang') {
            $labelTenggat = ($k['_fleksibel'] ?? false)
                ? 'tenggat fleksibel ' . formatTanggal($k['_deadline'])
                : 'tenggat ' . formatTanggal($k['_deadline']);
            $peringatan[] = 'Kegiatan "' . $k['nama'] . '" kurang ' . formatDurasi($kurang)
                . ' sampai ' . $labelTenggat
                . '. Tambah jam belajar per harinya atau kurangi hari liburnya.';
        }
    }

    return [
        'jadwal'     => $jadwal,
        'ringkasan'  => $ringkasan,
        'peringatan' => $peringatan,
    ];
}
