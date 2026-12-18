<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BarangRusak extends Model
{
    use HasFactory;

    protected $fillable = [
        'disaster_event_id',
        'barang_id',
        'user_id',
        'jumlah_rusak',
        'tanggal_rusak',
        'kategori',
        'keterangan',
    ];

    public function event()
    {
        return $this->belongsTo(DisasterEvent::class, 'disaster_event_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
