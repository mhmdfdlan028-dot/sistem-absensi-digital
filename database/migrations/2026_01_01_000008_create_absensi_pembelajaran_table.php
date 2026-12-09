<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_pembelajaran', function (Blueprint $table) {
            $table->id('id_absensi');
            $table->foreignId('id_jadwal')->constrained('jadwal_pelajaran', 'id_jadwal')->cascadeOnDelete();
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('status', 20);                // hadir | izin | sakit | alpa | dispen
            $table->time('jam_absen')->nullable();       // waktu absensi dicatat
            $table->unsignedInteger('keterlambatan')->default(0); // menit, 0 = tidak terlambat
            $table->text('keterangan')->nullable();
            // Wali kelas yang memvalidasi (id_user). Bentuk final field ini masih To Be Discussed.
            $table->foreignId('validator')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->dateTime('waktu_validasi')->nullable();
            $table->timestamps();

            // satu siswa hanya punya satu catatan per jadwal per tanggal
            $table->unique(['id_jadwal', 'id_siswa', 'tanggal']);
            $table->index(['tanggal', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_pembelajaran');
    }
};
