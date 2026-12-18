<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Barang;
use App\Models\Jenis;
use App\Models\Satuan;
use Illuminate\Support\Str;

class BarangMasterSeeder extends Seeder
{
    public function run(): void
    {
        $obat = Jenis::where('kategori', 'medis')->where('nama_jenis', 'Obat-obatan')->firstOrFail();
        $alatMedis = Jenis::where('kategori', 'medis')->where('nama_jenis', 'Alat Medis')->firstOrFail();
        $pangan = Jenis::where('kategori', 'non-medis')->where('nama_jenis', 'Pangan')->firstOrFail();
        $pakaian = Jenis::where('kategori', 'non-medis')->where('nama_jenis', 'Pakaian')->firstOrFail();
        $prt = Jenis::where('kategori', 'non-medis')->where('nama_jenis', 'Peralatan Rumah Tangga')->firstOrFail();
        $kebersihan = Jenis::where('kategori', 'non-medis')->where('nama_jenis', 'Alat Bersih-bersih')->firstOrFail();
        $pompaAir = Jenis::where('kategori', 'non-medis')->where('nama_jenis', 'Mesin Pompa Air')->firstOrFail();

        $kg = Satuan::where('nama_satuan', 'Kilogram')->firstOrFail()->id;
        $liter = Satuan::where('nama_satuan', 'Liter')->firstOrFail()->id;
        $buah = Satuan::where('nama_satuan', 'Buah')->firstOrFail()->id;
        $botol = Satuan::where('nama_satuan', 'Botol')->firstOrFail()->id;
        $kotak = Satuan::where('nama_satuan', 'Kotak')->firstOrFail()->id;
        $paket = Satuan::where('nama_satuan', 'Paket')->firstOrFail()->id;
        $lembar = Satuan::where('nama_satuan', 'Lembar')->firstOrFail()->id;
        $roll = Satuan::where('nama_satuan', 'Roll')->firstOrFail()->id;
        $pasang = Satuan::where('nama_satuan', 'Pasang')->firstOrFail()->id;
        $unit = Satuan::where('nama_satuan', 'Unit')->firstOrFail()->id;
        $kardus = Satuan::where('nama_satuan', 'Kardus')->firstOrFail()->id;

        $dataMaster = [
            // ============ MEDIS - OBAT-OBATAN (15 item) ============
            ['id' => 'B000001', 'nama_barang' => 'Paracetamol 500mg',            'jenis_id' => $obat->id,       'satuan_id' => $kotak],
            ['id' => 'B000002', 'nama_barang' => 'Ibuprofen 400mg',               'jenis_id' => $obat->id,       'satuan_id' => $kotak],
            ['id' => 'B000003', 'nama_barang' => 'Amoxicillin 500mg',             'jenis_id' => $obat->id,       'satuan_id' => $kotak],
            ['id' => 'B000004', 'nama_barang' => 'Ciprofloxacin 500mg',           'jenis_id' => $obat->id,       'satuan_id' => $kotak],
            ['id' => 'B000005', 'nama_barang' => 'Metformin 500mg',               'jenis_id' => $obat->id,       'satuan_id' => $kotak],
            ['id' => 'B000006', 'nama_barang' => 'Salbutamol Inhaler 100mcg',     'jenis_id' => $obat->id,       'satuan_id' => $buah],
            ['id' => 'B000007', 'nama_barang' => 'Oralit (Garam Rehidrasi)',      'jenis_id' => $obat->id,       'satuan_id' => $kotak],
            ['id' => 'B000008', 'nama_barang' => 'Obat Diare (Loperamide)',       'jenis_id' => $obat->id,       'satuan_id' => $kotak],
            ['id' => 'B000009', 'nama_barang' => 'Vitamin B Kompleks',            'jenis_id' => $obat->id,       'satuan_id' => $botol],
            ['id' => 'B000010', 'nama_barang' => 'Vitamin C 500mg',               'jenis_id' => $obat->id,       'satuan_id' => $botol],
            ['id' => 'B000011', 'nama_barang' => 'Minyak Kayu Putih',             'jenis_id' => $obat->id,       'satuan_id' => $botol],
            ['id' => 'B000012', 'nama_barang' => 'Betadine Antiseptik 60ml',      'jenis_id' => $obat->id,       'satuan_id' => $botol],
            ['id' => 'B000013', 'nama_barang' => 'Alkohol 70% 250ml',             'jenis_id' => $obat->id,       'satuan_id' => $botol],
            ['id' => 'B000014', 'nama_barang' => 'Salep Antibiotik (Neomycin)',   'jenis_id' => $obat->id,       'satuan_id' => $buah],
            ['id' => 'B000015', 'nama_barang' => 'Vaksin Tetanus Toksoid',        'jenis_id' => $obat->id,       'satuan_id' => $botol],

            // ============ MEDIS - ALAT MEDIS (10 item) ============
            ['id' => 'B000016', 'nama_barang' => 'Perban Kasa Rol 5cm',           'jenis_id' => $alatMedis->id,  'satuan_id' => $roll],
            ['id' => 'B000017', 'nama_barang' => 'Kasa Steril 10x10cm',           'jenis_id' => $alatMedis->id,  'satuan_id' => $paket],
            ['id' => 'B000018', 'nama_barang' => 'Plester Luka 1"',               'jenis_id' => $alatMedis->id,  'satuan_id' => $buah],
            ['id' => 'B000019', 'nama_barang' => 'Suntikan / Jarum Suntik 5ml',   'jenis_id' => $alatMedis->id,  'satuan_id' => $kotak],
            ['id' => 'B000020', 'nama_barang' => 'Tensimeter Digital',            'jenis_id' => $alatMedis->id,  'satuan_id' => $buah],
            ['id' => 'B000021', 'nama_barang' => 'Thermometer Digital',           'jenis_id' => $alatMedis->id,  'satuan_id' => $buah],
            ['id' => 'B000022', 'nama_barang' => 'Oksigen Konsentrator 5L',       'jenis_id' => $alatMedis->id,  'satuan_id' => $unit],
            ['id' => 'B000023', 'nama_barang' => 'Stetoskop',                     'jenis_id' => $alatMedis->id,  'satuan_id' => $buah],
            ['id' => 'B000024', 'nama_barang' => 'Sarung Tangan Medis Steril',    'jenis_id' => $alatMedis->id,  'satuan_id' => $kardus],
            ['id' => 'B000025', 'nama_barang' => 'Masker Bedah 3 Ply',            'jenis_id' => $alatMedis->id,  'satuan_id' => $kardus],

            // ============ NON-MEDIS - PANGAN (10 item kebutuhan pokok) ============
            ['id' => 'B000026', 'nama_barang' => 'Beras Premium',                 'jenis_id' => $pangan->id,     'satuan_id' => $kg],
            ['id' => 'B000027', 'nama_barang' => 'Minyak Goreng Kelapa Sawit',    'jenis_id' => $pangan->id,     'satuan_id' => $liter],
            ['id' => 'B000028', 'nama_barang' => 'Gula Pasir',                    'jenis_id' => $pangan->id,     'satuan_id' => $kg],
            ['id' => 'B000029', 'nama_barang' => 'Tepung Terigu',                 'jenis_id' => $pangan->id,     'satuan_id' => $kg],
            ['id' => 'B000030', 'nama_barang' => 'Mi Instan Goreng',              'jenis_id' => $pangan->id,     'satuan_id' => $kardus],
            ['id' => 'B000031', 'nama_barang' => 'Susu Bubuk Bayi & Balita',      'jenis_id' => $pangan->id,     'satuan_id' => $kotak],
            ['id' => 'B000032', 'nama_barang' => 'Garam Beryodium',               'jenis_id' => $pangan->id,     'satuan_id' => $kg],
            ['id' => 'B000033', 'nama_barang' => 'Kecap Manis Botol',             'jenis_id' => $pangan->id,     'satuan_id' => $botol],
            ['id' => 'B000034', 'nama_barang' => 'Air Mineral 600ml',             'jenis_id' => $pangan->id,     'satuan_id' => $kardus],
            ['id' => 'B000035', 'nama_barang' => 'Telur Ayam Negeri',             'jenis_id' => $pangan->id,     'satuan_id' => $kg],

            // ============ NON-MEDIS - PAKAIAN & SHELTER (8 item) ============
            ['id' => 'B000036', 'nama_barang' => 'Tenda Darurat Kapasitas 10 Orang', 'jenis_id' => $pakaian->id,  'satuan_id' => $buah],
            ['id' => 'B000037', 'nama_barang' => 'Selimut Bulu Sintetis',         'jenis_id' => $pakaian->id,    'satuan_id' => $buah],
            ['id' => 'B000038', 'nama_barang' => 'Matras Camping 2 Orang',        'jenis_id' => $pakaian->id,    'satuan_id' => $buah],
            ['id' => 'B000039', 'nama_barang' => 'Baju Dewasa Ukuran Seragam',    'jenis_id' => $pakaian->id,    'satuan_id' => $paket],
            ['id' => 'B000040', 'nama_barang' => 'Baju Anak Laki & Perempuan',    'jenis_id' => $pakaian->id,    'satuan_id' => $paket],
            ['id' => 'B000041', 'nama_barang' => 'Popok Bayi Sekali Pakai (M/L)', 'jenis_id' => $pakaian->id,    'satuan_id' => $kardus],
            ['id' => 'B000042', 'nama_barang' => 'Pembalut Wanita',               'jenis_id' => $pakaian->id,    'satuan_id' => $paket],
            ['id' => 'B000043', 'nama_barang' => 'Sandals Jepit Karet (Semua Ukuran)', 'jenis_id' => $pakaian->id,'satuan_id' => $pasang],

            // ============ NON-MEDIS - RUMAH TANGGA, KEBERSIHAN, POMPA (12 item) ============
            ['id' => 'B000044', 'nama_barang' => 'Kompor Portable Bensin',        'jenis_id' => $prt->id,        'satuan_id' => $buah],
            ['id' => 'B000045', 'nama_barang' => 'Galon Air Minum Kosong 19L',    'jenis_id' => $prt->id,        'satuan_id' => $buah],
            ['id' => 'B000046', 'nama_barang' => 'Plastik Sampah Hitam 40x60',    'jenis_id' => $kebersihan->id, 'satuan_id' => $kardus],
            ['id' => 'B000047', 'nama_barang' => 'Sabun Cuci Piring 800ml',       'jenis_id' => $kebersihan->id, 'satuan_id' => $botol],
            ['id' => 'B000048', 'nama_barang' => 'Sabun Mandi Batang',            'jenis_id' => $kebersihan->id, 'satuan_id' => $paket],
            ['id' => 'B000049', 'nama_barang' => 'Pembersih Lantai / Listerine Floor', 'jenis_id' => $kebersihan->id, 'satuan_id' => $botol],
            ['id' => 'B000050', 'nama_barang' => 'Sikat Gigi + Odol Paket',       'jenis_id' => $kebersihan->id, 'satuan_id' => $paket],
            ['id' => 'B000051', 'nama_barang' => 'Tisu Toilet 10 Roll',           'jenis_id' => $kebersihan->id, 'satuan_id' => $paket],
            ['id' => 'B000052', 'nama_barang' => 'Handuk Mandi Dewasa',           'jenis_id' => $prt->id,        'satuan_id' => $buah],
            ['id' => 'B000053', 'nama_barang' => 'Lampu Emergency + Baterai',     'jenis_id' => $prt->id,        'satuan_id' => $buah],
            ['id' => 'B000054', 'nama_barang' => 'Kantong Mayat / Jenazah',       'jenis_id' => $prt->id,        'satuan_id' => $buah],
            ['id' => 'B000055', 'nama_barang' => 'Pompa Air Celup 2" 750 Watt',   'jenis_id' => $pompaAir->id,   'satuan_id' => $unit],
        ];

        foreach ($dataMaster as $item) {
            Barang::updateOrCreate(
                ['id' => $item['id']],
                [
                    'nama_barang'       => $item['nama_barang'],
                    'jenis_id'          => $item['jenis_id'],
                    'satuan_id'         => $item['satuan_id'],
                    'tanggal_kadaluarsa' => null, // SESUAI PERMINTAAN: TIDAK DIISI
                ]
            );
        }
    }
}
