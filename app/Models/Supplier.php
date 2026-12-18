<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = ['disaster_event_id', 'nama_supplier', 'no_telp', 'alamat'];

    public function disasterEvent()
    {
        return $this->belongsTo(DisasterEvent::class);
    }

    public function barangMasuks()
    {
        return $this->hasMany(BarangMasuk::class);
    }
}
