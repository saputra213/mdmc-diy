<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kebutuhan extends Model
{
    protected $fillable = [
        'disaster_event_id',
        'lokasi_id',
        'barang_id',
        'nama_lokasi',
        'jumlah_korban',
        'nama_barang',
        'butuh_barang',
        'status',
        'status_penyaluran',
    ];

    public function disasterEvent()
    {
        return $this->belongsTo(DisasterEvent::class);
    }

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id', 'id');
    }
}
