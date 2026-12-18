<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Barang extends Model
{
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $casts = [
        'tanggal_kadaluarsa' => 'date',
    ];

    protected $fillable = [
        'id',
        'nama_barang',
        'tanggal_kadaluarsa',
        'satuan_id',
        'jenis_id',
    ];

    public function eventStocks()
    {
        return $this->hasMany(EventBarangStok::class, 'barang_id', 'id');
    }

    public function stockForEvent(?int $disasterEventId)
    {
        if (!$disasterEventId) {
            return null;
        }
        return $this->hasOne(EventBarangStok::class, 'barang_id', 'id')
            ->where('disaster_event_id', $disasterEventId);
    }

    public function barangRusaks()
    {
        return $this->hasMany(BarangRusak::class);
    }

    public function barangMasuks()
    {
        return $this->hasMany(BarangMasuk::class, 'barang_id', 'id');
    }

    public function satuan()
    {
        return $this->belongsTo(Satuan::class);
    }

    public function jenis()
    {
        return $this->belongsTo(Jenis::class);
    }

    public static function recalculateStockForEvent(int $disasterEventId, ?string $barangId = null): void
    {
        $query = DB::table('barangs')
            ->selectRaw('
                barangs.id AS barang_id,
                COALESCE(SUM(CASE WHEN barang_masuks.disaster_event_id = ? THEN barang_masuks.jumlah_masuk ELSE 0 END), 0) AS total_masuk,
                COALESCE(SUM(CASE WHEN barang_keluars.disaster_event_id = ? THEN barang_keluars.jumlah_keluar ELSE 0 END), 0) AS total_keluar,
                COALESCE(SUM(CASE WHEN barang_rusaks.disaster_event_id = ? THEN barang_rusaks.jumlah_rusak ELSE 0 END), 0) AS total_rusak
            ', [$disasterEventId, $disasterEventId, $disasterEventId])
            ->leftJoin('barang_masuks', 'barang_masuks.barang_id', '=', 'barangs.id')
            ->leftJoin('barang_keluars', 'barang_keluars.barang_id', '=', 'barangs.id')
            ->leftJoin('barang_rusaks', 'barang_rusaks.barang_id', '=', 'barangs.id');

        if ($barangId) {
            $query->where('barangs.id', $barangId);
        }

        $results = $query->groupBy('barangs.id')->get();

        foreach ($results as $row) {
            $sisa = max(0, ((int)$row->total_masuk) - ((int)$row->total_keluar) - ((int)$row->total_rusak));
            $status = $sisa > 0 ? 'Tersedia' : 'Habis';
            DB::table('event_barang_stok')->updateOrInsert(
                ['disaster_event_id' => $disasterEventId, 'barang_id' => $row->barang_id],
                [
                    'total_masuk' => (int)$row->total_masuk,
                    'total_keluar' => (int)$row->total_keluar,
                    'total_rusak' => (int)$row->total_rusak,
                    'sisa_stok' => $sisa,
                    'status_stok' => $status,
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function getIsExpiredAttribute()
    {
        $eventId = session('admin_disaster_event_id');
        foreach ($this->remainingBatches($eventId) as $batch) {
            if ($batch['tanggal_kadaluarsa'] && now()->greaterThanOrEqualTo($batch['tanggal_kadaluarsa'])) {
                return true;
            }
        }
        return false;
    }

    public function getExpiredStatusAttribute()
    {
        if ($this->is_expired) {
            return 'Kadaluarsa';
        } elseif ($this->next_expiry_date) {
            return 'Aman';
        }
        return null;
    }

    public function getExpiredStockAttribute(): int
    {
        $eventId = session('admin_disaster_event_id');
        if (!$eventId) {
            return 0;
        }

        $expiredItems = $this->relationLoaded('barangRusaks')
            ? $this->barangRusaks
            : $this->barangRusaks()->get();

        return (int) $expiredItems
            ->where('disaster_event_id', $eventId)
            ->where('kategori', 'expired')
            ->sum('jumlah_rusak');
    }

    public function getRemainingExpiredStockAttribute(): int
    {
        $eventId = session('admin_disaster_event_id');
        $expired = 0;
        foreach ($this->remainingBatches($eventId) as $batch) {
            if ($batch['tanggal_kadaluarsa'] && now()->greaterThanOrEqualTo($batch['tanggal_kadaluarsa'])) {
                $expired += (int) $batch['jumlah'];
            }
        }
        return $expired;
    }

    public function getNextExpiryDateAttribute()
    {
        $eventId = session('admin_disaster_event_id');
        foreach ($this->remainingBatches($eventId) as $batch) {
            if ($batch['tanggal_kadaluarsa']) {
                return $batch['tanggal_kadaluarsa'];
            }
        }
        return null;
    }

    public function getBatchExpiryDetailsAttribute(): array
    {
        $eventId = session('admin_disaster_event_id');
        $lots = $this->sortedLots($eventId);

        $consumedOperational = (int) DB::table('barang_keluars')
            ->where('disaster_event_id', $eventId)
            ->where('barang_id', $this->id)
            ->sum('jumlah_keluar');

        $consumedOperational += (int) DB::table('barang_rusaks')
            ->where('disaster_event_id', $eventId)
            ->where('barang_id', $this->id)
            ->where('kategori', '!=', 'expired')
            ->sum('jumlah_rusak');

        $expiredRecorded = (int) DB::table('barang_rusaks')
            ->where('disaster_event_id', $eventId)
            ->where('barang_id', $this->id)
            ->where('kategori', 'expired')
            ->sum('jumlah_rusak');

        $details = [];

        foreach ($lots as $index => $lot) {
            $qty = (int) $lot->jumlah_masuk;
            $allocatedOperational = min($consumedOperational, $qty);
            $consumedOperational -= $allocatedOperational;

            $remainingAfterOperational = $qty - $allocatedOperational;
            $expiredTaken = 0;
            $isExpiredByDate = $lot->tanggal_kadaluarsa && now()->greaterThanOrEqualTo($lot->tanggal_kadaluarsa);

            if ($isExpiredByDate && $remainingAfterOperational > 0) {
                $expiredTaken = min($expiredRecorded, $remainingAfterOperational);
                $expiredRecorded -= $expiredTaken;
            }

            $remainingNow = $remainingAfterOperational - $expiredTaken;

            if ($remainingNow <= 0 && $expiredTaken > 0) {
                $status = 'Sudah dicatat expired';
                $statusColor = 'orange';
            } elseif ($remainingNow <= 0) {
                $status = 'Sudah habis';
                $statusColor = 'slate';
            } elseif ($isExpiredByDate) {
                $status = 'Masih tersisa dan expired';
                $statusColor = 'red';
            } else {
                $status = 'Aman';
                $statusColor = 'green';
            }

            $details[] = [
                'batch' => $index + 1,
                'jumlah_masuk' => $qty,
                'sisa' => max($remainingNow, 0),
                'dipindah_expired' => $expiredTaken,
                'tanggal_kadaluarsa' => $lot->tanggal_kadaluarsa,
                'is_expired_by_date' => $isExpiredByDate,
                'status' => $status,
                'status_color' => $statusColor,
            ];
        }

        return $details;
    }

    private function remainingBatches(?int $disasterEventId): array
    {
        $lots = $this->sortedLots($disasterEventId);

        $consumed = (int) DB::table('barang_keluars')
            ->where('disaster_event_id', $disasterEventId)
            ->where('barang_id', $this->id)
            ->sum('jumlah_keluar');

        $consumed += (int) DB::table('barang_rusaks')
            ->where('disaster_event_id', $disasterEventId)
            ->where('barang_id', $this->id)
            ->sum('jumlah_rusak');

        $remaining = [];

        foreach ($lots as $lot) {
            $qty = (int) $lot->jumlah_masuk;
            $allocated = min($consumed, $qty);
            $consumed -= $allocated;
            $sisa = $qty - $allocated;

            if ($sisa > 0) {
                $remaining[] = [
                    'jumlah' => $sisa,
                    'tanggal_kadaluarsa' => $lot->tanggal_kadaluarsa,
                ];
            }
        }

        return $remaining;
    }

    private function sortedLots(?int $disasterEventId)
    {
        $lots = $this->relationLoaded('barangMasuks')
            ? $this->barangMasuks
            : $this->barangMasuks()->get();

        if ($disasterEventId) {
            $lots = $lots->where('disaster_event_id', $disasterEventId);
        }

        return $lots
            ->sortBy(function ($lot) {
                return ($lot->tanggal_kadaluarsa?->timestamp ?? PHP_INT_MAX) . '-' . ($lot->tanggal_masuk?->timestamp ?? 0);
            })
            ->values();
    }
}
