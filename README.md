# Sistem Absensi Pembelajaran Digital
**SMP Islam Miftahul Huda — Megamendung, Bogor** · Laravel 13 · MySQL

Digitalisasi absensi pembelajaran per mata pelajaran, per hari: guru input & edit absensi,
wali kelas memvalidasi ketidakhadiran, rekap per semester + export PDF/Excel.
Desain mengikuti `docs/Referensi-Desain-UI.png`, struktur data mengikuti ERD di `docs/Dokumentasi-Project.pdf`.

---

## 1. Kebutuhan
| Kebutuhan | Keterangan |
|---|---|
| **PHP 8.3+** | wajib (Laravel 13). Cek: `php -v` |
| Ekstensi PHP | `mbstring`, `xml`, `zip`, `gd`, `pdo_mysql`, `fileinfo` (aktifkan di `php.ini`, hapus `;` di depan `extension=gd` dan `extension=zip`) |
| Composer 2 | https://getcomposer.org |
| MySQL / MariaDB | bisa dari XAMPP / Laragon |
| Internet | saat pertama kali jalan (font Google & Chart.js dari CDN) |

> Node.js / npm **tidak perlu**. CSS & JS sudah ada di folder `public/`.

## 2. Cara Install (±5 menit)

```bash
# 1. Ekstrak zip, masuk ke foldernya
cd sistem-absensi

# 2. Pasang dependency
composer install

# 3. Buat database kosong di MySQL (lewat phpMyAdmin atau command ini)
mysql -u root -e "CREATE DATABASE absensi_miftahul_huda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Cek file .env  -> DB_USERNAME / DB_PASSWORD sesuaikan dengan MySQL kamu
#    (file .env sudah disertakan lengkap dengan APP_KEY)

# 5. Buat tabel + isi data contoh
php artisan migrate --seed

# 6. Jalankan
php artisan serve
```
Buka **http://localhost:8000**

Kalau `.env` tidak ada: `cp .env.example .env` lalu `php artisan key:generate`.

### Mau tanpa MySQL? Pakai SQLite
Di `.env` ganti `DB_CONNECTION=sqlite` (hapus baris DB_HOST/PORT/DATABASE/USERNAME/PASSWORD),
lalu `touch database/database.sqlite` dan jalankan `php artisan migrate --seed`.

### Reset database ke awal
`php artisan migrate:fresh --seed`

## 3. Akun Contoh  (PIN semua akun: **123456**)
| Peran | Email | Keterangan |
|---|---|---|
| Wali Kelas | `walikelas@miftahulhuda.sch.id` | Guru Matematika, wali kelas VII A |
| Wali Kelas | `guru2@…` s.d. `guru6@miftahulhuda.sch.id` | wali kelas VII B, VIII A, VIII B, IX A, IX B |
| Guru | `guru@miftahulhuda.sch.id` | Guru Informatika (bukan wali kelas) |
| Guru | `guru7@…` s.d. `guru9@miftahulhuda.sch.id` | guru lain |
| Tamu | tombol **Masuk sebagai Tamu** di halaman login | hanya lihat dashboard & rekap |

Data contoh: 6 kelas (VII A – IX B) × 20 siswa, 10 mapel, jadwal Senin–Jumat (4 jam/hari),
dan riwayat absensi 4 minggu terakhir. Absensi yang lebih baru dari 7 hari sengaja dibiarkan
**belum divalidasi** supaya halaman Validasi langsung ada isinya.

## 4. Fitur
- **Beranda & Login** (Email + PIN, PIN disimpan ter-hash, ada batas percobaan login, tombol tamu)
- **Dashboard** — total siswa, hadir/izin/sakit, grafik 7 hari terakhir, jadwal mengajar
- **Jadwal Pelajaran** — tab per hari, detail jadwal + riwayat pertemuan, tombol *Mulai Absensi*
- **Daftar Siswa** — filter kelas, pencarian nama/NIS, pagination, % kehadiran semester
- **Absensi** — pilih kelas → mapel → tanggal; status Hadir / Izin / Sakit / Alpa / Dispen + keterangan;
  bisa diedit kapan saja bila ada salah input; penanda **Terlambat** otomatis
- **Validasi** (khusus wali kelas) — daftar ketidakhadiran kelasnya, ubah status, tambah keterangan, simpan
- **Rekap** — filter kelas, semester, tahun ajaran (+ mapel opsional); kartu persentase, grafik, tabel per siswa;
  **Export PDF & Excel (.xlsx)**
- **Pengaturan** — profil & ubah PIN · **Konfirmasi keluar** · tampilan responsif (HP: bottom navigation)

### Hak akses (sesuai dokumen)
| Fitur | Guru | Wali Kelas | Tamu |
|---|:-:|:-:|:-:|
| Lihat kelas yang diajar, absensi, edit absensi | ✅ | ✅ | ❌ |
| Validasi absensi kelas sendiri | ❌ | ✅ | ❌ |
| Rekap semester | ✅ (dari jadwalnya) | ✅ (seluruh mapel kelasnya) | ✅ lihat saja |
| Export PDF/Excel | ✅ | ✅ | ❌ |

## 5. Struktur Database (mengikuti ERD)
`users` · `guru` · `kelas` · `siswa` · `mata_pelajaran` · `jadwal_pelajaran` · `tahun_ajaran` · `absensi_pembelajaran`

Tambahan kecil di luar ERD (diperlukan agar fitur jalan):
- `kelas.id_wali_guru` → menentukan wali kelas yang berhak validasi
- `tahun_ajaran.tanggal_mulai / tanggal_selesai / is_aktif` → rentang tanggal untuk rekap semester
- `absensi_pembelajaran`: unique `(id_jadwal, id_siswa, tanggal)` agar tidak dobel
- `users.pin` panjang 255 karena berisi hash (bukan 10 karakter polos)

## 6. Keputusan sementara untuk poin "To Be Discussed" di dokumen
| Poin | Yang dipakai sekarang | Ubah di |
|---|---|---|
| Batas toleransi keterlambatan | **10 menit** setelah jam mulai. Jika absensi dicatat lebih dari itu (di hari yang sama), kolom `keterlambatan` terisi menit keterlambatannya | `.env` → `ABSENSI_TOLERANSI_MENIT` |
| Guru edit setelah validasi | **Boleh**. Jika guru mengubah *status*, validasi sebelumnya dibatalkan dan masuk antrean validasi wali kelas lagi | `AbsensiController@store` |
| Alur Dispen | Status biasa, ikut antrean validasi wali kelas | `config/absensi.php` |
| Field `validator` | Berisi `id_user` wali kelas + `waktu_validasi` | migrasi absensi |
| Pengelolaan jadwal | Lewat seeder / database dulu (belum ada halaman admin) | `database/seeders` |
| Format PDF/Excel | Satu tabel rekap per kelas (A4 landscape) | `resources/views/rekap/pdf.blade.php`, `app/Exports/RekapExcel.php` |

## 7. Struktur Folder Penting
```
app/Http/Controllers/   Auth, Dashboard, Jadwal, Siswa, Absensi, Validasi, Rekap, Pengaturan
app/Models/             User, Guru, Kelas, Siswa, MataPelajaran, JadwalPelajaran, TahunAjaran, Absensi
app/Support/            Akses.php (aturan hak akses data), Statistik.php (hitung rekap)
app/Exports/            RekapExcel.php
database/migrations/    8 tabel sesuai ERD
database/seeders/       data contoh
resources/views/        Blade (layouts, dashboard, absensi, validasi, rekap, ...)
public/css|js|images/   tampilan, logo & foto sekolah
config/absensi.php      pengaturan status & toleransi
docs/                   dokumentasi PDF & referensi desain
```

## 8. Troubleshooting
- **`Your requirements could not be resolved ... php ^8.3`** → versi PHP kamu < 8.3, update PHP (Laragon: pilih PHP 8.3+).
- **`ext-gd` / `ext-zip` missing** → aktifkan di `php.ini`, restart terminal.
- **`SQLSTATE[HY000] [1049] Unknown database`** → database belum dibuat (langkah 3).
- **`Access denied for user 'root'`** → isi `DB_PASSWORD` di `.env`.
- **Halaman tanpa gaya / error 404 CSS** → buka lewat `php artisan serve` (bukan folder `public` langsung dari browser).
- Setelah ubah `.env`: `php artisan config:clear`


## Fitur Administrator (`/admin`)

- **Dashboard Admin**: ringkasan jumlah guru, kelas, siswa, mata pelajaran, tahun ajaran aktif, serta peringatan data (belum ada tahun ajaran aktif, kelas tanpa wali kelas, kelas tanpa siswa, kelas tanpa jadwal, guru tanpa jadwal).
- **Kelola Guru**: CRUD guru (`users` + `guru` dalam transaksi DB), pencarian & pagination, reset PIN (acak 6 digit ditampilkan sekali atau manual 4–10 angka).
- **Kelola Kelas**: CRUD kelas, penunjukan wali kelas (1 guru maksimal 1 kelas, role otomatis berubah antara `wali_kelas` dan `guru`).
- **Kelola Siswa**: CRUD siswa, filter kelas, pencarian nama/NIS, pindah kelas massal (naik kelas), serta import Excel/CSV (`.xlsx`, `.xls`, `.csv`) dengan template unduhan dan laporan error per baris.
- **Kelola Mata Pelajaran**: CRUD mata pelajaran dengan `kode_mapel` unik.
- **Kelola Jadwal Pelajaran**: CRUD jadwal (Senin–Sabtu) dengan filter kelas/guru/hari dan validasi anti-bentrok untuk guru maupun kelas.
- **Kelola Tahun Ajaran**: CRUD tahun ajaran & semester (`Ganjil`/`Genap`), validasi rentang tanggal tidak tumpang tindih, dan tombol **Jadikan Aktif**.
- **Rekap & Pengaturan**: Admin dapat melihat Rekap semua kelas (read-only + export PDF/Excel) dan mengubah PIN akunnya sendiri di Pengaturan.

### Aturan Hapus Data Master & Riwayat Absensi
- **Guru**: ditolak jika masih memiliki jadwal pelajaran, masih menjadi wali kelas, merupakan akun sendiri, atau merupakan administrator terakhir.
- **Kelas**: ditolak jika masih memiliki siswa atau jadwal pelajaran.
- **Mata Pelajaran**: ditolak jika masih digunakan pada jadwal pelajaran.
- **Tahun Ajaran**: ditolak jika sedang aktif atau sudah memiliki data absensi pada rentang tanggalnya.
- **Siswa & Jadwal**: dapat dihapus dengan konfirmasi peringatan bahwa riwayat absensi terkait akan ikut terhapus.
- **Catatan**: Riwayat absensi yang sudah tercatat tetap tersimpan aman selama data siswa dan jadwalnya tidak dihapus; perubahan tahun ajaran aktif atau perpindahan kelas siswa tidak menghapus riwayat absensi sebelumnya.
