# TugasIPPL_Afriansyah531424008
# JadwalBelajar

**JadwalBelajar** adalah aplikasi web untuk membuat jadwal belajar harian mahasiswa secara otomatis. Pengguna mengisi daftar kegiatan akademiknya — ujian, tugas, kuis, proyek, dan kegiatan umum — lengkap dengan tenggat, tingkat kesulitan, dan perkiraan total jam yang dibutuhkan; aplikasi lalu membagi jam belajar yang tersedia per hari sampai tenggat masing-masing kegiatan, sehingga belajar tidak menumpuk di menit terakhir.

## Masalah dan Pengguna

Mahasiswa sering punya banyak kegiatan akademik sekaligus — ujian, tugas, kuis, proyek, dan kegiatan umum (belajar mandiri, kursus online, latihan skill, membaca) — dengan tenggat dan tingkat kesulitan yang berbeda-beda. Menyusun jadwal belajar harian yang realistis untuk semua itu secara manual melelahkan dan mudah salah hitung, akibatnya belajar menumpuk di menit terakhir menjelang tenggat. Pengguna JadwalBelajar adalah mahasiswa yang ingin punya rencana belajar harian yang realistis tanpa menyusunnya manual.

## Fitur Utama

Fitur utama JadwalBelajar adalah **pembagian jam belajar per hari sampai tenggat**. Cara kerjanya secara singkat:

- Setiap hari dari tanggal mulai sampai tenggat terakhir, jam belajar yang tersedia dibagi ke kegiatan yang masih aktif sesuai **bobot prioritas** — bobot dihitung dari jenis kegiatan, tingkat kesulitan (1–5), kedekatan tenggat, dan sisa jam yang masih dibutuhkan. Ujian dan proyek dicicil sejak jauh hari; tugas dan kuis lebih condong dikerjakan mendekati tenggat. Setiap kegiatan bertenggat juga dijamin mendapat laju minimum hari itu (sisa jam ÷ sisa hari belajar sampai tenggat) agar tidak kehabisan waktu.
- **Hari libur belajar** (dipilih lewat centang Senin–Minggu) dilewati dan tidak pernah dijadwalkan.
- Bila jam yang tersedia tidak cukup sampai tenggat, aplikasi menampilkan **peringatan per kegiatan** yang menyebutkan kurangnya berapa lama, dan ringkasan menandainya dengan status "Kurang …".
- Semua durasi ditampilkan mudah dibaca manusia — misalnya **"1 jam 30 menit"**, "30 menit", atau "2 jam" — tanpa angka desimal. Alokasi per kegiatan per hari dibulatkan ke kelipatan 15 menit di dalam scheduler, bukan hanya saat ditampilkan.
- Jenis **Umum** punya tenggat **fleksibel**: boleh dikosongkan, dan bila kosong aplikasi memakai tenggat default 14 hari dari tanggal mulai (ditandai "Fleksibel" di ringkasan). Umum dibagi merata per hari dan hanya mengisi sisa jam setelah kegiatan bertenggat terpenuhi, sehingga tidak pernah membuat kegiatan lain kekurangan jam.
- Form kegiatan bisa ditambah/dihapus barisnya; jadwal bisa dicetak atau disimpan sebagai PDF lewat tombol "Cetak / Simpan sebagai PDF" (dialog cetak browser).

Aplikasi bisa dicoba **tanpa login** dan **tidak menyimpan data apa pun** — tidak ada database, cookie, atau penyimpanan di server; semua input hanya dipakai sekali untuk menyusun jadwal pada halaman yang sama.

## Persyaratan

- **PHP 8.0 atau lebih baru**
- Tidak memerlukan database, Composer, atau library eksternal apa pun.

## Cara Menjalankan

### 1. Clone repositori

```bash
git clone <URL-REPO>
cd JadwalBelajar
```

(Ganti `<URL-REPO>` dengan URL repositori ini, lalu masuk ke folder proyeknya.)

### 2. Jalankan server bawaan PHP

```bash
php -S localhost:8000
```

### 3. Buka di browser

```
http://localhost:8000
```

### Alternatif: XAMPP / Laragon (htdocs)

Salin folder proyek ke folder `htdocs` (XAMPP) atau `www` (Laragon), misalnya menjadi `htdocs/jadwalbelajar/`, lalu buka:

```
http://localhost/jadwalbelajar/
```

### Catatan jika `php` tidak dikenali

Bila terminal menampilkan pesan seperti `php: command not found` (atau "php tidak dikenali sebagai perintah internal" di Windows), berarti PHP belum terpasang atau folder PHP belum masuk ke `PATH` sistem. Pasang PHP 8.0+ terlebih dahulu (atau pakai XAMPP/Laragon), lalu pastikan folder instalasi PHP (mis. `C:\php` di Windows) sudah ditambahkan ke variabel lingkungan `PATH` dan terminal dibuka ulang. Cek instalasi dengan perintah berikut — harus menampilkan versi PHP 8.x:

```bash
php -v
```

## Cara Mencoba Fitur

1. Buka halaman utama, lalu klik **"Isi data contoh"**. Form akan terisi 7 kegiatan realistis mahasiswa Sistem Informasi (Ujian Basis Data, Proyek Sistem Informasi Akademik, Tugas Pemrograman Web, Kuis Jaringan Komputer, Ujian Pemrograman Berorientasi Objek, plus dua kegiatan Umum tanpa tenggat: Belajar Dasar Keamanan Siber dan Latihan Soal Logika), dan jadwalnya langsung disusun.
2. Atau isi form sendiri (nama, jenis, tenggat, kesulitan, perkiraan jam; tombol "+ Tambah kegiatan" untuk menambah baris), lalu klik tombol **"Susun Jadwal"**.
3. Lihat **tabel jadwal harian** (tanggal, kegiatan beserta durasinya, dan total jam per hari dalam format seperti "1 jam 30 menit") dan **ringkasan per kegiatan** (dibutuhkan, teralokasi, status cukup/kurang).
4. Untuk melihat kasus jam tidak cukup: setelah mengisi data contoh, ubah kolom **jam belajar tersedia per hari menjadi 1**, lalu klik **"Susun Jadwal"** lagi. Peringatan "Jam belajar tidak cukup sampai tenggat" akan muncul per kegiatan yang kurang, beserta berapa jam lagi yang kurang sampai tenggatnya.

## Struktur Proyek

```
JadwalBelajar/
├── index.php        # Halaman utama: form input kegiatan dan tampilan hasil jadwal + ringkasan
├── scheduler.php    # Logika penjadwalan: validasi input, bobot prioritas, dan pembagian jam per hari
├── helpers.php      # Helper formatDurasi(): mengubah jam menjadi teks "1 jam 30 menit"
├── sample-data.php  # Data contoh 7 kegiatan untuk tombol "Isi data contoh"
├── style.css        # Gaya tampilan responsif dan gaya cetak (print CSS)
└── README.md        # Dokumen ini
```

## Bukti Fitur Berjalan

Form input:

<img width="716" height="446" alt="Screenshot 2026-12-11 165122" src="https://github.com/user-attachments/assets/e7560c45-9536-4cf5-81b7-c09eb31a5408" />
<img width="707" height="441" alt="Screenshot 2026-12-11 165134" src="https://github.com/user-attachments/assets/a88f456c-1ff6-451c-8fd5-9771a5b994ec" />
<img width="733" height="452" alt="image" src="https://github.com/user-attachments/assets/40bd2576-44c1-4633-92b1-76b2558c6856" />
<img width="731" height="448" alt="image" src="https://github.com/user-attachments/assets/db8d403e-b5b7-4002-83e1-07c96dac1581" />
<img width="722" height="454" alt="image" src="https://github.com/user-attachments/assets/8e5a529f-4c5c-4809-ba4b-23f3505d64cc" />
<img width="731" height="224" alt="image" src="https://github.com/user-attachments/assets/6712c082-eec5-4e89-a031-e2357a0eed70" />
<img width="1920" height="1080" alt="image" src="https://github.com/user-attachments/assets/7a582cbc-b235-4b5b-80dc-b1c42b620879" />
<img width="761" height="168" alt="image" src="https://github.com/user-attachments/assets/6e50f8c6-a152-48a4-94f3-1d4664e89b8a" />






Hasil jadwal dan ringkasan:

![Hasil jadwal dan ringkasan JadwalBelajar](docs/screenshot-hasil.png)

[Tautan demo: ISI JIKA SUDAH DI-DEPLOY]


## Penggunaan LLM

Aplikasi ini dibuat dengan bantuan **Freebuff** dan LLM lain, termasuk untuk merancang logika penjadwalan di `scheduler.php`, menulis kode PHP native, dan menyusun dokumentasi ini. [Tautan sesi chat: ISI TAUTAN FILE DI REPO]


## Identitas Pembuat

- Nama: [Afriansyah]
- NIM: [531424008]
- Mata kuliah: [Implementasi dan Pengujian Perangkat Lunak]

## Catatan Privasi

**Tidak ada data yang disimpan.** Aplikasi ini tidak memakai database, cookie, atau penyimpanan apa pun di server — semua input hanya dipakai sekali untuk menyusun jadwal pada halaman yang sama, lalu hilang saat halaman ditutup atau dimuat ulang.
