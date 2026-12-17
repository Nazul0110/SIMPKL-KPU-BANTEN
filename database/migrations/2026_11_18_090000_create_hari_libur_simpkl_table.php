<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hari_libur_simpkl', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('nama', 120);
            $table->enum('sumber', ['nasional', 'kantor'])->default('kantor');
            $table->timestamps();
        });
        // Hari Libur Nasional berdasarkan SKB Tiga Menteri 2026 & 2027;
        // cuti bersama tidak termasuk otomatis karena perlu keputusan KPU.
        $dates = [
            // 2026
            '2026-01-01' => 'Tahun Baru Masehi',
            '2026-01-16' => 'Isra Mikraj Nabi Muhammad SAW',
            '2026-02-17' => 'Tahun Baru Imlek',
            '2026-03-19' => 'Hari Suci Nyepi',
            '2026-03-21' => 'Idul Fitri',
            '2026-03-22' => 'Idul Fitri',
            '2026-04-03' => 'Wafat Yesus Kristus',
            '2026-04-05' => 'Paskah',
            '2026-05-01' => 'Hari Buruh',
            '2026-05-14' => 'Kenaikan Yesus Kristus',
            '2026-05-27' => 'Idul Adha',
            '2026-05-31' => 'Hari Raya Waisak',
            '2026-06-01' => 'Hari Lahir Pancasila',
            '2026-06-16' => 'Tahun Baru Islam',
            '2026-08-17' => 'Hari Kemerdekaan RI',
            '2026-08-25' => 'Maulid Nabi Muhammad SAW',
            '2026-12-25' => 'Hari Natal',
            // 2027
            '2027-01-01' => 'Tahun Baru Masehi',
            '2027-01-05' => 'Isra Mikraj Nabi Muhammad SAW',
            '2027-02-06' => 'Tahun Baru Imlek',
            '2027-03-08' => 'Hari Suci Nyepi',
            '2027-03-10' => 'Idul Fitri',
            '2027-03-11' => 'Idul Fitri',
            '2027-03-26' => 'Wafat Yesus Kristus',
            '2027-03-28' => 'Paskah',
            '2027-05-01' => 'Hari Buruh',
            '2027-05-06' => 'Kenaikan Yesus Kristus',
            '2027-05-17' => 'Idul Adha',
            '2027-05-20' => 'Hari Raya Waisak',
            '2027-06-01' => 'Hari Lahir Pancasila',
            '2027-06-06' => 'Tahun Baru Islam',
            '2027-08-15' => 'Maulid Nabi Muhammad SAW',
            '2027-08-17' => 'Hari Kemerdekaan RI',
            '2027-12-25' => 'Hari Natal',
            '2027-12-26' => 'Isra Mikraj Nabi Muhammad SAW',
        ];
        $now = now();
        $rows = [];
        foreach ($dates as $date => $nama) {
            $rows[] = ['tanggal' => $date, 'nama' => $nama, 'sumber' => 'nasional', 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('hari_libur_simpkl')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_libur_simpkl');
    }
};
