<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Satuan;

class SatuanSeeder extends Seeder
{
    public function run(): void
    {
        $satuans = [
            ['nama_satuan' => 'Kilogram'],
            ['nama_satuan' => 'Gram'],
            ['nama_satuan' => 'Liter'],
            ['nama_satuan' => 'Mililiter'],
            ['nama_satuan' => 'Meter'],
            ['nama_satuan' => 'Centimeter'],
            ['nama_satuan' => 'Buah'],
            ['nama_satuan' => 'Paket'],
            ['nama_satuan' => 'Botol'],
            ['nama_satuan' => 'Kotak'],
            ['nama_satuan' => 'Kardus'],
            ['nama_satuan' => 'Lembar'],
            ['nama_satuan' => 'Roll'],
            ['nama_satuan' => 'Pasang'],
            ['nama_satuan' => 'Unit'],
        ];

        foreach ($satuans as $satuan) {
            Satuan::firstOrCreate($satuan);
        }
    }
}
