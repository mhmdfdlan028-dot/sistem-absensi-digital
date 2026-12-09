<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMasterTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'nama' => 'Administrator',
            'email' => 'admin@miftahulhuda.sch.id',
            'pin' => '123456',
            'role' => 'admin',
        ]);
    }

    public function test_deteksi_jadwal_bentrok_guru_dan_kelas(): void
    {
        $admin = $this->buatAdmin();

        $u1 = User::create(['nama' => 'Guru 1', 'email' => 'g1@test.id', 'pin' => '123456', 'role' => 'guru']);
        $u2 = User::create(['nama' => 'Guru 2', 'email' => 'g2@test.id', 'pin' => '123456', 'role' => 'guru']);
        $g1 = Guru::create(['id_user' => $u1->id_user, 'nama' => 'Guru 1']);
        $g2 = Guru::create(['id_user' => $u2->id_user, 'nama' => 'Guru 2']);

        $k1 = Kelas::create(['nama_kelas' => 'VII A', 'tingkat' => 'VII']);
        $k2 = Kelas::create(['nama_kelas' => 'VII B', 'tingkat' => 'VII']);
        $m1 = MataPelajaran::create(['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK']);

        $jadwal = JadwalPelajaran::create([
            'id_kelas' => $k1->id_kelas,
            'id_mapel' => $m1->id_mapel,
            'id_guru' => $g1->id_guru,
            'hari' => 'Senin',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '08:30:00',
        ]);

        // Guru sama di kelas berbeda pada jam beririsan -> ditolak
        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                'id_kelas' => $k2->id_kelas,
                'id_mapel' => $m1->id_mapel,
                'id_guru' => $g1->id_guru,
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '09:00',
            ])
            ->assertSessionHasErrors('id_guru');

        // Kelas sama dengan guru berbeda pada jam beririsan -> ditolak
        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                'id_kelas' => $k1->id_kelas,
                'id_mapel' => $m1->id_mapel,
                'id_guru' => $g2->id_guru,
                'hari' => 'Senin',
                'jam_mulai' => '07:30',
                'jam_selesai' => '09:00',
            ])
            ->assertSessionHasErrors('id_kelas');

        // Edit jadwal sendiri dengan jam yang sama -> berhasil
        $this->actingAs($admin)
            ->put(route('admin.jadwal.update', $jadwal), [
                'id_kelas' => $k1->id_kelas,
                'id_mapel' => $m1->id_mapel,
                'id_guru' => $g1->id_guru,
                'hari' => 'Senin',
                'jam_mulai' => '07:00',
                'jam_selesai' => '08:30',
            ])
            ->assertRedirect(route('admin.jadwal.index'));
    }

    public function test_hapus_mapel_ditolak_jika_masih_dipakai_di_jadwal(): void
    {
        $admin = $this->buatAdmin();
        $u1 = User::create(['nama' => 'Guru 1', 'email' => 'g1@test.id', 'pin' => '123456', 'role' => 'guru']);
        $g1 = Guru::create(['id_user' => $u1->id_user, 'nama' => 'Guru 1']);
        $k1 = Kelas::create(['nama_kelas' => 'VII A', 'tingkat' => 'VII']);
        $m1 = MataPelajaran::create(['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK']);

        JadwalPelajaran::create([
            'id_kelas' => $k1->id_kelas,
            'id_mapel' => $m1->id_mapel,
            'id_guru' => $g1->id_guru,
            'hari' => 'Senin',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '08:30:00',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.mapel.destroy', $m1))
            ->assertRedirect()
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('mata_pelajaran', ['id_mapel' => $m1->id_mapel]);
    }

    public function test_pindah_kelas_massal_siswa(): void
    {
        $admin = $this->buatAdmin();
        $k1 = Kelas::create(['nama_kelas' => 'VII A', 'tingkat' => 'VII']);
        $k2 = Kelas::create(['nama_kelas' => 'VIII A', 'tingkat' => 'VIII']);

        $s1 = Siswa::create(['nis' => '1001', 'nama' => 'Siswa 1', 'id_kelas' => $k1->id_kelas]);
        $s2 = Siswa::create(['nis' => '1002', 'nama' => 'Siswa 2', 'id_kelas' => $k1->id_kelas]);

        $this->actingAs($admin)
            ->post(route('admin.siswa.pindah-massal'), [
                'ids' => [$s1->id_siswa, $s2->id_siswa],
                'id_kelas_tujuan' => $k2->id_kelas,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('siswa', ['id_siswa' => $s1->id_siswa, 'id_kelas' => $k2->id_kelas]);
        $this->assertDatabaseHas('siswa', ['id_siswa' => $s2->id_siswa, 'id_kelas' => $k2->id_kelas]);
    }

    public function test_aktifkan_tahun_ajaran_dan_buka_rekap(): void
    {
        $admin = $this->buatAdmin();
        $t1 = TahunAjaran::create([
            'tahun_ajaran' => '2025/2026',
            'semester' => 'Genap',
            'tanggal_mulai' => '2026-01-05',
            'tanggal_selesai' => '2026-06-20',
            'is_aktif' => true,
        ]);
        $t2 = TahunAjaran::create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_aktif' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.tahun-ajaran.aktifkan', $t2))
            ->assertRedirect();

        $this->assertFalse($t1->fresh()->is_aktif);
        $this->assertTrue($t2->fresh()->is_aktif);

        Kelas::create(['nama_kelas' => 'VII A', 'tingkat' => 'VII']);

        $this->actingAs($admin)->get(route('rekap'))->assertOk();
    }
}
