<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_mengakses_dashboard_admin(): void
    {
        $admin = User::create([
            'nama' => 'Administrator',
            'email' => 'admin@miftahulhuda.sch.id',
            'pin' => '123456',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard Admin');

        $this->actingAs($admin)->get('/admin/guru')->assertOk();
        $this->actingAs($admin)->get('/admin/kelas')->assertOk();
        $this->actingAs($admin)->get('/admin/siswa')->assertOk();
        $this->actingAs($admin)->get('/admin/mapel')->assertOk();
        $this->actingAs($admin)->get('/admin/jadwal')->assertOk();
        $this->actingAs($admin)->get('/admin/tahun-ajaran')->assertOk();
    }

    public function test_guru_ditolak_mengakses_admin(): void
    {
        $guru = User::create([
            'nama' => 'Guru Biasa',
            'email' => 'guru@miftahulhuda.sch.id',
            'pin' => '123456',
            'role' => 'guru',
        ]);

        $this->actingAs($guru)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admin_diarahkan_ke_admin_jika_buka_halaman_guru(): void
    {
        $admin = User::create([
            'nama' => 'Administrator',
            'email' => 'admin@miftahulhuda.sch.id',
            'pin' => '123456',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get('/jadwal')->assertRedirect('/admin');
        $this->actingAs($admin)->get('/absensi')->assertRedirect('/admin');
        $this->actingAs($admin)->get('/validasi')->assertRedirect('/admin');
    }

    public function test_hapus_guru_ditolak_jika_masih_punya_jadwal(): void
    {
        $admin = User::create([
            'nama' => 'Administrator',
            'email' => 'admin@miftahulhuda.sch.id',
            'pin' => '123456',
            'role' => 'admin',
        ]);

        $userGuru = User::create([
            'nama' => 'Guru Jadwal',
            'email' => 'gurujadwal@miftahulhuda.sch.id',
            'pin' => '123456',
            'role' => 'guru',
        ]);
        $guru = Guru::create(['id_user' => $userGuru->id_user, 'nama' => $userGuru->nama]);
        $kelas = Kelas::create(['nama_kelas' => 'VII A', 'tingkat' => 'VII']);
        $mapel = MataPelajaran::create(['nama_mapel' => 'Matematika', 'kode_mapel' => 'MTK']);

        JadwalPelajaran::create([
            'id_mapel' => $mapel->id_mapel,
            'id_kelas' => $kelas->id_kelas,
            'id_guru' => $guru->id_guru,
            'hari' => 'Senin',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '08:30:00',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.guru.destroy', $guru))
            ->assertRedirect()
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('guru', ['id_guru' => $guru->id_guru]);
    }
}
