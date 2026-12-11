<?php
/**
 * helpers.php — Fungsi bantuan tampilan JadwalBelajar.
 *
 * Dipisah dari scheduler.php supaya fungsi format bisa dipakai semua tempat
 * yang menampilkan durasi (jadwal per hari, total harian, ringkasan).
 */

declare(strict_types=1);

/**
 * Ubah jumlah jam menjadi teks durasi yang mudah dibaca manusia.
 *
 * Aturan: ubah ke menit dulu (dibulatkan), lalu pisahkan jam dan menit.
 * - hanya menit  -> "30 menit"
 * - hanya jam    -> "2 jam"
 * - keduanya     -> "1 jam 30 menit"
 *
 * Tidak pernah ada desimal ("0,5 jam") dan tidak ada bagian nol yang
 * ditampilkan di samping bagian lain ("2 jam 0 menit" tidak akan muncul).
 */
function formatDurasi(float $jam): string
{
    $totalMenit = max(0, (int) round($jam * 60));
    if ($totalMenit === 0) {
        return '0 menit';
    }

    $jamPenuh = intdiv($totalMenit, 60);
    $sisaMenit = $totalMenit % 60;

    if ($jamPenuh === 0) {
        return $sisaMenit . ' menit';
    }
    if ($sisaMenit === 0) {
        return $jamPenuh . ' jam';
    }
    return $jamPenuh . ' jam ' . $sisaMenit . ' menit';
}
