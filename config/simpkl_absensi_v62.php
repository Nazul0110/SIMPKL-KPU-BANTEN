<?php
/** Nilai bawaan; admin setting dari database sebaiknya mengambil alih di controller. */
return [
    'timezone' => 'Asia/Jakarta',
    'jam_masuk' => '08:00',
    'jam_pulang' => '16:00',
    'toleransi_menit' => 60,
    'pengganti_lupa_menit' => 60,
    'wa_notifikasi_aktif' => false, // harus dihubungkan ke WAHA yang telah diuji
];
