<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JenisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jenisList = [
            ['nama_jenis' => 'Obat-obatan', 'kategori' => 'medis'],
            ['nama_jenis' => 'Alat Medis', 'kategori' => 'medis'],
            ['nama_jenis' => 'Pangan', 'kategori' => 'non-medis'],
            ['nama_jenis' => 'Pakaian', 'kategori' => 'non-medis'],
            ['nama_jenis' => 'Peralatan Rumah Tangga', 'kategori' => 'non-medis'],
            ['nama_jenis' => 'Alat Bersih-bersih', 'kategori' => 'non-medis'],
            ['nama_jenis' => 'Mesin Pompa Air', 'kategori' => 'non-medis'],
        ];

        foreach ($jenisList as $jenis) {
            \App\Models\Jenis::firstOrCreate($jenis);
        }
    }
}
