<?php

use Livewire\Component;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangRusak;
use App\Models\DisasterEvent;
use App\Models\EventBarangStok;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    use WithPagination;

    protected $listeners = [
        'disaster-event-changed' => '$refresh',
    ];

    public $kategori = null;
    public $expandedBarangId = null;

    public function updatingKategori(): void
    {
        $this->resetPage();
    }

    public function toggleExpiryDetail(string $id): void
    {
        $this->expandedBarangId = $this->expandedBarangId === $id ? null : $id;
    }

    private function currentEvent(): ?DisasterEvent
    {
        $selected = session('admin_disaster_event_id');
        if ($selected) {
            return DisasterEvent::find((int) $selected);
        }

        $fallbackId = DisasterEvent::active()->value('id') ?: DisasterEvent::orderByDesc('id')->value('id');
        if ($fallbackId) {
            session(['admin_disaster_event_id' => (int) $fallbackId]);
            return DisasterEvent::find((int) $fallbackId);
        }

        return null;
    }

    public function with()
    {
        $event = $this->currentEvent();

        $baseQuery = Barang::with(['jenis', 'satuan', 'barangMasuks', 'barangRusaks']);

        if ($this->kategori) {
            $baseQuery->whereHas('jenis', function($q) {
                $q->where('kategori', $this->kategori);
            });
        }

        if ($event) {
            Barang::recalculateStockForEvent((int) $event->id);

            try {
                // Auto add expired items to barang_rusak berdasarkan batch masuk yang masih tersisa
                $barangsForExpiry = Barang::with('barangMasuks')
                    ->whereExists(function ($q) use ($event) {
                        $q->select(DB::raw(1))
                            ->from('event_barang_stok ebs')
                            ->whereRaw('ebs.barang_id = barangs.id')
                            ->where('ebs.disaster_event_id', $event->id)
                            ->where('ebs.sisa_stok', '>', 0);
                    })
                    ->get();

                foreach ($barangsForExpiry as $barang) {
                    $expiredQty = $this->expiredRemainingStock($barang, (int) $event->id);
                    if ($expiredQty <= 0) continue;

                    $alreadyExpired = BarangRusak::where('disaster_event_id', $event->id)
                        ->where('barang_id', $barang->id)
                        ->where('kategori', 'expired')
                        ->sum('jumlah_rusak');

                    $toExpire = max($expiredQty - (int) $alreadyExpired, 0);

                    if ($toExpire > 0) {
                        BarangRusak::create([
                            'disaster_event_id' => $event->id,
                            'barang_id' => $barang->id,
                            'user_id' => auth()->id(),
                            'jumlah_rusak' => $toExpire,
                            'tanggal_rusak' => now(),
                            'kategori' => 'expired',
                            'keterangan' => 'Barang kadaluarsa otomatis',
                        ]);
                    }
                }
                Barang::recalculateStockForEvent((int) $event->id);
            } catch (\Throwable $e) {
            }

            // Query dengan LEFT JOIN pivot agar bisa sort: STOK ADA > 0 di ATAS, lalu urut stok DESC, lalu nama ASC
            $query = clone $baseQuery;
            $query->leftJoin('event_barang_stok AS ebs', function ($join) use ($event) {
                $join->on('ebs.barang_id', '=', 'barangs.id')
                    ->where('ebs.disaster_event_id', '=', (int) $event->id);
            })
            ->select('barangs.*', DB::raw('COALESCE(ebs.sisa_stok, 0) AS _event_sisa_stok'))
            ->orderByRaw('CASE WHEN COALESCE(ebs.sisa_stok, 0) > 0 THEN 1 ELSE 2 END')
            ->orderByRaw('COALESCE(ebs.sisa_stok, 0) DESC')
            ->orderBy('barangs.nama_barang', 'ASC');

            $barangsRaw = $query->paginate(10);
            $barangStocks = EventBarangStok::where('disaster_event_id', $event->id)
                ->whereIn('barang_id', $barangsRaw->pluck('id'))
                ->get()
                ->keyBy('barang_id');
            $barangs = $barangsRaw->through(function (Barang $b) use ($barangStocks) {
                $stock = $barangStocks[$b->id] ?? null;
                $b->setAttribute('event_stok', $stock ? (int) $stock->sisa_stok : 0);
                $b->setAttribute('event_status_stok', $stock ? $stock->status_stok : 'Habis');
                return $b;
            });
        } else {
            // No event: show all master barang sort by nama
            $query = clone $baseQuery;
            $query->orderBy('nama_barang', 'ASC');
            $barangs = $query->paginate(10)->through(function (Barang $b) {
                $b->setAttribute('event_stok', 0);
                $b->setAttribute('event_status_stok', '-');
                return $b;
            });
        }

        return [
            'event' => $event,
            'eventLocked' => !$event || $event->status !== 'active',
            'barangs' => $barangs,
            'kategoriOptions' => [
                ['value' => '', 'label' => 'Semua Kategori'],
                ['value' => 'medis', 'label' => 'Medis'],
                ['value' => 'non-medis', 'label' => 'Non-Medis'],
            ],
        ];
    }

    public function delete($id)
    {
        $barang = Barang::find($id);
        if (!$barang) return;
        $barang->delete();
        session()->flash('message', 'Master barang berhasil dihapus.');
    }

    private function expiredRemainingStock(Barang $barang, int $eventId): int
    {
        $lots = BarangMasuk::query()
            ->where('disaster_event_id', $eventId)
            ->where('barang_id', $barang->id)
            ->orderByRaw('CASE WHEN tanggal_kadaluarsa IS NULL THEN 1 ELSE 0 END')
            ->orderBy('tanggal_kadaluarsa')
            ->orderBy('tanggal_masuk')
            ->get();

        $consumed = (int) DB::table('barang_keluars')
            ->where('disaster_event_id', $eventId)
            ->where('barang_id', $barang->id)
            ->sum('jumlah_keluar');

        $manualRusak = (int) BarangRusak::query()
            ->where('disaster_event_id', $eventId)
            ->where('barang_id', $barang->id)
            ->where('kategori', '!=', 'expired')
            ->sum('jumlah_rusak');

        $consumed += $manualRusak;
        $expiredQty = 0;

        foreach ($lots as $lot) {
            $qty = (int) $lot->jumlah_masuk;
            $allocated = min($consumed, $qty);
            $consumed -= $allocated;
            $remaining = $qty - $allocated;

            if ($remaining > 0 && $lot->tanggal_kadaluarsa && now()->greaterThanOrEqualTo($lot->tanggal_kadaluarsa)) {
                $expiredQty += $remaining;
            }
        }

        return $expiredQty;
    }
};
?>

    <div class="space-y-6">
        <div class="flex flex-wrap justify-between items-center gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Data Logistik (Master Global)</h1>
                <p class="text-slate-500">
                    Data master daftar inventaris logistik (SAMA untuk SEMUA event).
                    Stok di bawah adalah per-event yang dipilih.
                </p>
            </div>
            <div class="flex items-center gap-4">
                <a href="/barang/create" class="bg-mdmc-700 hover:bg-mdmc-800 text-white px-4 py-2 rounded-xl font-medium transition-colors flex items-center gap-2 shadow-sm shadow-mdmc-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Master Logistik
                </a>
            </div>
        </div>

        @if(!$event)
            <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl font-semibold">
                Belum ada peristiwa bencana. Buat peristiwa terlebih dahulu di menu Manajemen Bencana.
            </div>
        @elseif($eventLocked)
            <div class="bg-slate-50 border border-slate-200 text-slate-700 px-4 py-3 rounded-xl font-semibold">
                Event terpilih diarsipkan. Input data baru dinonaktifkan.
            </div>
        @else
            <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-xl font-semibold shadow-sm flex items-start gap-3">
                <svg class="w-6 h-6 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <div>
                    <p>
                        <span class="font-extrabold text-base">Peristiwa: {{ $event->name }}</span>
                        — Stok yang ditampilkan di tabel di bawah = khusus event <span class="font-extrabold">INI SAJA</span>.
                    </p>
                    <p class="text-sm mt-0.5 font-medium opacity-90">
                        Master barang tetap GLOBAL (sama untuk event Longsor Solo, Banjir dll) — yang BERBEDA setiap event adalah stok masuk / keluar / sisa stok.
                    </p>
                </div>
            </div>
        @endif

        @if (session()->has('message'))
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl flex items-center gap-3">
                <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ session('message') }}
            </div>
        @endif

        @if (session()->has('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <div class="flex justify-start">
            <div class="flex items-center gap-3">
                <label for="filter-kategori" class="text-sm text-slate-500">Kategori</label>
                <select id="filter-kategori" wire:model.live="kategori" class="min-w-[200px] px-3 py-2 rounded-lg border border-slate-200 bg-white text-sm text-slate-700 focus:ring-2 focus:ring-mdmc-600 focus:border-mdmc-600 outline-none transition-all">
                    @foreach($kategoriOptions as $opt)
                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-xs font-bold">
                        <tr>
                            <th class="px-6 py-4">ID</th>
                            <th class="px-6 py-4">Nama Barang (Master)</th>
                            <th class="px-6 py-4">Kategori</th>
                            <th class="px-6 py-4">Jenis</th>
                            <th class="px-6 py-4">Stok Peristiwa Ini</th>
                            <th class="px-6 py-4">Status Stok</th>
                            <th class="px-6 py-4">Detail Kadaluarsa</th>
                            <th class="px-6 py-4">Stok Kadaluarsa (Peristiwa)</th>
                            <th class="px-6 py-4">Satuan</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($barangs as $barang)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 font-mono text-slate-500">{{ $barang->id }}</td>
                                <td class="px-6 py-4 font-medium text-slate-900">{{ $barang->nama_barang }}</td>
                                <td class="px-6 py-4">
                                    <span @class([
                                        'px-2.5 py-1 rounded-full text-xs font-medium',
                                        'bg-blue-100 text-blue-700' => optional($barang->jenis)->kategori === 'medis',
                                        'bg-green-100 text-green-700' => optional($barang->jenis)->kategori === 'non-medis',
                                        'bg-slate-100 text-slate-600' => !optional($barang->jenis)->kategori,
                                    ])>
                                        {{ optional($barang->jenis)->kategori ? ucfirst(optional($barang->jenis)->kategori) : '-' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-medium">
                                        {{ optional($barang->jenis)->nama_jenis ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span @class([
                                        'font-bold text-lg',
                                        'text-red-600' => ($barang->event_stok ?? 0) <= 5,
                                        'text-green-700' => ($barang->event_stok ?? 0) > 20,
                                        'text-amber-700' => ($barang->event_stok ?? 0) > 5 && ($barang->event_stok ?? 0) <= 20,
                                        'text-slate-900' => !$event,
                                    ])>
                                        {{ $event ? ($barang->event_stok ?? 0) : '-' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    @if(!$event)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">N/A</span>
                                    @elseif(($barang->event_stok ?? 0) > 0)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-green-50 text-green-700 text-xs font-bold">Tersedia</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-red-50 text-red-700 text-xs font-bold">Habis</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <button
                                        type="button"
                                        wire:click="toggleExpiryDetail('{{ $barang->id }}')"
                                        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                                    >
                                        <svg class="h-4 w-4 text-mdmc-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        {{ $expandedBarangId === $barang->id ? 'Tutup Detail' : 'Lihat Detail' }}
                                    </button>
                                </td>
                                <td class="px-6 py-4">
                                    @if(!$event)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">-</span>
                                    @elseif($barang->expired_stock > 0)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-red-50 text-red-700 text-xs font-bold">
                                            {{ $barang->expired_stock }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">0</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-slate-500">{{ optional($barang->satuan)->nama_satuan ?? '-' }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-center items-center gap-2">
                                        <a href="/barang/edit/{{ $barang->id }}" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit Master">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>
                                        <button wire:click="delete('{{ $barang->id }}')" wire:confirm="Apakah Anda yakin ingin menghapus MASTER barang ini? Akan mempengaruhi stok di SEMUA event!" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Master">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @if($expandedBarangId === $barang->id)
                                <tr class="bg-slate-50/80">
                                    <td colspan="10" class="px-6 py-5">
                                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                                            <div class="mb-3 flex items-center justify-between gap-4">
                                                <div>
                                                    <h3 class="text-sm font-bold text-slate-900">Detail Kadaluarsa {{ $barang->nama_barang }} @if($event)<span class="text-xs font-semibold text-slate-500">(Peristiwa: {{ $event->name }})</span>@endif</h3>
                                                    <p class="text-xs text-slate-500">Menampilkan jumlah masuk, sisa batch saat ini, dan status tiap batch di peristiwa terpilih.</p>
                                                </div>
                                            </div>

                                            @if(count($barang->batch_expiry_details))
                                                <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                                    @foreach($barang->batch_expiry_details as $detail)
                                                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                                                            <div class="text-[11px] font-bold uppercase tracking-wide text-slate-400">
                                                                Batch {{ $detail['batch'] }}
                                                            </div>
                                                            <div class="mt-1 text-sm font-semibold text-slate-800">
                                                                Masuk {{ $detail['jumlah_masuk'] }} {{ optional($barang->satuan)->nama_satuan ?? '' }}
                                                            </div>
                                                            <div class="mt-1 text-xs text-slate-600">
                                                                Sisa batch: <span class="font-semibold text-slate-800">{{ $detail['sisa'] }} {{ optional($barang->satuan)->nama_satuan ?? '' }}</span>
                                                            </div>
                                                            @if($detail['dipindah_expired'] > 0)
                                                                <div class="mt-1 text-xs text-orange-600">
                                                                    Tercatat expired: {{ $detail['dipindah_expired'] }} {{ optional($barang->satuan)->nama_satuan ?? '' }}
                                                                </div>
                                                            @endif
                                                            <div class="mt-1 text-xs text-slate-500">
                                                                Kadaluarsa: {{ $detail['tanggal_kadaluarsa']?->format('d/m/Y') ?? '-' }}
                                                            </div>
                                                            <div class="mt-2">
                                                                <span @class([
                                                                    'inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold',
                                                                    'bg-green-100 text-green-700' => $detail['status_color'] === 'green',
                                                                    'bg-red-100 text-red-700' => $detail['status_color'] === 'red',
                                                                    'bg-orange-100 text-orange-700' => $detail['status_color'] === 'orange',
                                                                    'bg-slate-200 text-slate-700' => $detail['status_color'] === 'slate',
                                                                ])>
                                                                    {{ $detail['status'] }}
                                                                </span>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                                                    Belum ada data batch tanggal kadaluarsa untuk barang ini pada event terpilih.
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center gap-2">
                                        <svg class="w-12 h-12 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                        </svg>
                                        <p class="text-slate-500 font-medium">Belum ada data logistik.</p>
                                        <a href="/barang/create" class="text-mdmc-700 font-medium hover:underline">Tambah data pertama</a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">
                {{ $barangs->links() }}
            </div>
        </div>
    </div>
