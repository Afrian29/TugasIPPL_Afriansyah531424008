<?php
/**
 * sample-data.php — Data contoh untuk tombol "Isi data contoh".
 *
 * Mengembalikan daftar 7 kegiatan realistis mahasiswa Sistem Informasi,
 * dengan tenggat yang dihitung relatif terhadap hari ini supaya contohnya
 * tidak pernah kedaluwarsa. Dua kegiatan terakhir berjenis Umum tanpa
 * tenggat (fleksibel, default 14 hari) sebagai contoh belajar mandiri.
 *
 * @return array{0: array, 1: array} [kegiatan, pengaturan]
 *         kegiatan:   list of ['nama','jenis','deadline','kesulitan','jam']
 *         pengaturan: ['mulai' => 'YYYY-MM-DD', 'jam_per_hari' => float, 'hari_libur' => int[]]
 */
declare(strict_types=1);

function dataContoh(): array
{
    $hariIni = new DateTimeImmutable('today');

    // Helper kecil: tanggal $n hari dari hari ini, format untuk <input type="date">.
    $relatif = static fn(int $n): string => $hariIni->modify("+{$n} days")->format('Y-m-d');

    $kegiatan = [
        [
            'nama'      => 'Ujian Basis Data',
            'jenis'     => 'ujian',
            'deadline'  => $relatif(14),
            'kesulitan' => 5,
            'jam'       => 12,
        ],
        [
            'nama'      => 'Proyek Sistem Informasi Akademik',
            'jenis'     => 'proyek',
            'deadline'  => $relatif(18),
            'kesulitan' => 4,
            'jam'       => 15,
        ],
        [
            'nama'      => 'Tugas Pemrograman Web',
            'jenis'     => 'tugas',
            'deadline'  => $relatif(10),
            'kesulitan' => 3,
            'jam'       => 6,
        ],
        [
            'nama'      => 'Kuis Jaringan Komputer',
            'jenis'     => 'kuis',
            'deadline'  => $relatif(6),
            'kesulitan' => 2,
            'jam'       => 3,
        ],
        [
            'nama'      => 'Ujian Pemrograman Berorientasi Objek',
            'jenis'     => 'ujian',
            'deadline'  => $relatif(21),
            'kesulitan' => 4,
            'jam'       => 10,
        ],
        // Umum tanpa tenggat: fleksibel, default 14 hari dari tanggal mulai.
        // Jamnya sengaja kecil: Umum hanya mengisi sisa jam setelah kegiatan
        // bertenggat terpenuhi, jadi contoh ini harus tetap realistis tercukupi.
        [
            'nama'      => 'Belajar Dasar Keamanan Siber',
            'jenis'     => 'umum',
            'deadline'  => '',
            'kesulitan' => 3,
            'jam'       => 0.5,
        ],
        [
            'nama'      => 'Latihan Soal Logika',
            'jenis'     => 'umum',
            'deadline'  => '',
            'kesulitan' => 2,
            'jam'       => 0.4,
        ],
    ];

    $pengaturan = [
        'mulai'        => $hariIni->format('Y-m-d'),
        'jam_per_hari' => 3.0,
        'hari_libur'   => [7], // Minggu libur
    ];

    return [$kegiatan, $pengaturan];
}
