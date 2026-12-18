<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lokasi extends Model
{
    protected $fillable = ['disaster_event_id', 'nama_lokasi', 'alamat', 'latitude', 'longitude'];

    public function disasterEvent()
    {
        return $this->belongsTo(DisasterEvent::class);
    }

    public function barangKeluars()
    {
        return $this->hasMany(BarangKeluar::class);
    }
}
