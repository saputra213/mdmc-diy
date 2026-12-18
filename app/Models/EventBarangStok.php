<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventBarangStok extends Model
{
    protected $table = 'event_barang_stok';
    protected $fillable = [
        'disaster_event_id',
        'barang_id',
        'stok_awal',
        'total_masuk',
        'total_keluar',
        'total_rusak',
        'sisa_stok',
        'status_stok',
    ];

    protected $casts = [
        'stok_awal'    => 'integer',
        'total_masuk'  => 'integer',
        'total_keluar' => 'integer',
        'total_rusak'  => 'integer',
        'sisa_stok'    => 'integer',
    ];

    public function disasterEvent()
    {
        return $this->belongsTo(DisasterEvent::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id', 'id');
    }

    public function recalculate(): void
    {
        $this->total_masuk  = (int) BarangMasuk::where('disaster_event_id', $this->disaster_event_id)->where('barang_id', $this->barang_id)->sum('jumlah_masuk');
        $this->total_keluar = (int) BarangKeluar::where('disaster_event_id', $this->disaster_event_id)->where('barang_id', $this->barang_id)->sum('jumlah_keluar');
        $this->total_rusak  = (int) BarangRusak::where('disaster_event_id', $this->disaster_event_id)->where('barang_id', $this->barang_id)->sum('jumlah_rusak');
        $this->sisa_stok    = max(0, $this->stok_awal + $this->total_masuk - $this->total_keluar - $this->total_rusak);
        $this->status_stok  = $this->sisa_stok > 0 ? 'Tersedia' : 'Habis';
        $this->save();
    }
}
