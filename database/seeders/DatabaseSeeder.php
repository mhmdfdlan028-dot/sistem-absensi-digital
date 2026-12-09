<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Data contoh: tahun ajaran, 10 guru (6 di antaranya wali kelas), 6 kelas (VII-IX),
 * 120 siswa, 10 mata pelajaran, jadwal Senin-Jumat, dan riwayat absensi 4 minggu terakhir.
 *
 * Semua akun contoh memakai PIN: 123456
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026); // hasil acak yang konsisten

        $this->tahunAjaran();

        // ---- Administrator (tanpa record di tabel guru) ----
        User::create([
            'nama' => 'Administrator',
            'email' => 'admin@miftahulhuda.sch.id',
            'pin' => '123456',
            'role' => 'admin',
        ]);

        // ---- Mata pelajaran ----
        $mapelData = [
            ['Matematika', 'MTK'], ['Bahasa Indonesia', 'BIN'], ['IPA', 'IPA'], ['IPS', 'IPS'],
            ['Bahasa Inggris', 'BIG'], ['Pendidikan Agama Islam', 'PAI'], ['PPKn', 'PKN'],
            ['Seni Budaya', 'SBD'], ['PJOK', 'PJK'], ['Informatika', 'INF'],
        ];
        $mapel = [];
        foreach ($mapelData as [$nama, $kode]) {
            $mapel[] = MataPelajaran::create(['nama_mapel' => $nama, 'kode_mapel' => $kode]);
        }

        // ---- Guru (index sama dengan index mapel yang diajar) ----
        $guruData = [
            ['Ahmad Syarif, S.Pd', 'walikelas@miftahulhuda.sch.id', 'wali_kelas'],
            ['Siti Aminah, S.Pd', 'guru2@miftahulhuda.sch.id', 'wali_kelas'],
            ['Dewi Anggraini, S.Si', 'guru3@miftahulhuda.sch.id', 'wali_kelas'],
            ['Rizky Maulana, S.Pd', 'guru4@miftahulhuda.sch.id', 'wali_kelas'],
            ['Fajar Pratama, S.Pd', 'guru5@miftahulhuda.sch.id', 'wali_kelas'],
            ['Nurhaliza, S.Pd.I', 'guru6@miftahulhuda.sch.id', 'wali_kelas'],
            ['Hendra Gunawan, S.Pd', 'guru7@miftahulhuda.sch.id', 'guru'],
            ['Rina Marlina, S.Sn', 'guru8@miftahulhuda.sch.id', 'guru'],
            ['Budi Santoso, S.Pd', 'guru9@miftahulhuda.sch.id', 'guru'],
            ['Lukman Hakim, S.Kom', 'guru@miftahulhuda.sch.id', 'guru'],
        ];
        $guru = [];
        foreach ($guruData as [$nama, $email, $role]) {
            $user = User::create(['nama' => $nama, 'email' => $email, 'pin' => '123456', 'role' => $role]);
            $guru[] = Guru::create(['id_user' => $user->id_user, 'nama' => $nama]);
        }

        // ---- Kelas + wali kelas ----
        $kelasData = [['VII A', 'VII'], ['VII B', 'VII'], ['VIII A', 'VIII'], ['VIII B', 'VIII'], ['IX A', 'IX'], ['IX B', 'IX']];
        $kelas = [];
        foreach ($kelasData as $i => [$nama, $tingkat]) {
            $kelas[] = Kelas::create(['nama_kelas' => $nama, 'tingkat' => $tingkat, 'id_wali_guru' => $guru[$i]->id_guru]);
        }

        // ---- Siswa (20 per kelas) ----
        $depanL = ['Ahmad', 'Muhammad', 'Rizky', 'Fajar', 'Dimas', 'Farhan', 'Rafi', 'Bagas', 'Alif', 'Yusuf', 'Ilham', 'Raka', 'Zaki', 'Naufal', 'Hafiz', 'Akbar', 'Aditya', 'Reza', 'Galih', 'Arya'];
        $depanP = ['Siti', 'Nur', 'Dewi', 'Aisyah', 'Putri', 'Salsabila', 'Nabila', 'Khairunnisa', 'Zahra', 'Annisa', 'Fatimah', 'Rahma', 'Alya', 'Syifa', 'Intan', 'Amelia', 'Najwa', 'Kirana', 'Mawar', 'Laila'];
        $belakang = ['Fauzi', 'Hidayat', 'Maulana', 'Pratama', 'Anggraini', 'Nurhaliza', 'Ramadhan', 'Saputra', 'Wijaya', 'Lestari', 'Permata', 'Kusuma', 'Firmansyah', 'Hakim', 'Aulia', 'Rahmawati', 'Setiawan', 'Syahputra', 'Utami', 'Mulyani', 'Nugraha', 'Santoso', 'Hasanah', 'Zulkarnain'];

        $dipakai = [];
        $no = 1;
        foreach ($kelas as $k) {
            for ($i = 0; $i < 20; $i++) {
                do {
                    $depan = mt_rand(0, 1) ? $depanL[mt_rand(0, 19)] : $depanP[mt_rand(0, 19)];
                    $nama = $depan.' '.$belakang[mt_rand(0, count($belakang) - 1)];
                } while (isset($dipakai[$nama]));
                $dipakai[$nama] = true;

                Siswa::create(['nis' => sprintf('25%04d', $no++), 'nama' => $nama, 'id_kelas' => $k->id_kelas]);
            }
        }

        // ---- Jadwal Senin-Jumat, 4 jam pelajaran per hari ----
        // Rumus mapel dibuat sedemikian rupa sehingga tidak ada guru yang bentrok jadwal.
        $slot = [['07:00', '08:30'], ['08:30', '10:00'], ['10:15', '11:45'], ['12:30', '14:00']];
        $hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        foreach ($kelas as $c => $k) {
            foreach ($hari as $d => $namaHari) {
                foreach ($slot as $s => [$mulai, $selesai]) {
                    $m = ($d * 4 + $s + $c) % 10;
                    JadwalPelajaran::create([
                        'id_mapel' => $mapel[$m]->id_mapel,
                        'id_kelas' => $k->id_kelas,
                        'id_guru' => $guru[$m]->id_guru,
                        'hari' => $namaHari,
                        'jam_mulai' => $mulai.':00',
                        'jam_selesai' => $selesai.':00',
                    ]);
                }
            }
        }

        $this->call(AbsensiSeeder::class);
    }

    /** Membuat tahun ajaran sebelumnya, berjalan (aktif), dan berikutnya berdasarkan tanggal hari ini. */
    private function tahunAjaran(): void
    {
        $now = Carbon::today();
        // Tahun ajaran dimulai Juli
        $awal = $now->month >= 7 ? $now->year : $now->year - 1;
        $genap = $now->month < 7; // Jan-Jun = semester genap

        $semua = [];
        foreach ([$awal - 1, $awal, $awal + 1] as $y) {
            $label = $y.'/'.($y + 1);
            $semua[] = [$label, 'Ganjil', "$y-07-13", "$y-12-19"];
            $semua[] = [$label, 'Genap', ($y + 1).'-01-05', ($y + 1).'-06-27'];
        }

        foreach ($semua as [$label, $semester, $mulai, $selesai]) {
            TahunAjaran::create([
                'tahun_ajaran' => $label,
                'semester' => $semester,
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
                'is_aktif' => $label === $awal.'/'.($awal + 1) && $semester === ($genap ? 'Genap' : 'Ganjil'),
            ]);
        }
    }
}
