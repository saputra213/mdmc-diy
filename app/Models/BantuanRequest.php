<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BantuanRequest extends Model
{
    protected $fillable = [
        'disaster_event_id',
        'nama_pelapor',
        'no_hp',
        'jumlah_korban',
        'lokasi_detail',
        'jenis_bantuan',
        'jumlah_barang',
        'latitude',
        'longitude',
        'status',
        'synced_to_kebutuhan',
    ];

    protected $casts = [
        'jenis_bantuan' => 'array',
        'jumlah_korban' => 'integer',
        'jumlah_barang' => 'integer',
        'synced_to_kebutuhan' => 'boolean',
    ];

    public function disasterEvent()
    {
        return $this->belongsTo(DisasterEvent::class);
    }
}
