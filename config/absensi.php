<?php

return [
    /*
    | Batas toleransi keterlambatan (menit).
    | Jika absensi dicatat lebih dari X menit setelah jam mulai pelajaran,
    | sistem menandai "Terlambat" dan mengisi kolom keterlambatan (menit).
    | (Poin "Batas toleransi keterlambatan" di dokumen masih To Be Discussed,
    |  jadi nilainya dibuat bisa diubah lewat .env)
    */
    'toleransi_menit' => (int) env('ABSENSI_TOLERANSI_MENIT', 10),

    // Status utama absensi. "Terlambat" bukan status, hanya penanda waktu.
    'status' => [
        'hadir' => 'Hadir',
        'izin'  => 'Izin',
        'sakit' => 'Sakit',
        'alpa'  => 'Alpa',
        'dispen' => 'Dispen',
    ],

    // Status yang perlu divalidasi oleh wali kelas (tidak hadir)
    'perlu_validasi' => ['izin', 'sakit', 'alpa', 'dispen'],

    'hari' => [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'],
];
