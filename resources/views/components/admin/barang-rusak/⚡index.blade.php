<?php
use Livewire\Component;
use App\Models\BarangRusak;
use App\Models\Barang;
use App\Models\DisasterEvent;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

new class extends Component {
    use WithPagination;

    protected $listeners = [
        'disaster-event-changed' => '$refresh',
    ];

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

    public function with() {
        $event = $this->currentEvent();
        $query = BarangRusak::with(['barang', 'user'])->latest();
        if ($event) {
            $query->where('disaster_event_id', $event->id);
        } else {
            $query->whereRaw('1=0');
        }

        return [
            'event' => $event,
            'eventLocked' => !$event || $event->status !== 'active',
            'rusaks' => $query->paginate(10),
        ];
    }

    public function delete(string $id): void
    {
        $rusak = BarangRusak::with('barang')->find($id);
        if (!$rusak) {
            return;
        }

        $event = DisasterEvent::find($rusak->disaster_event_id);
        if (!$event || $event->status !== 'active') {
            session()->flash('error', 'Tidak bisa menghapus data karena event sudah diarsipkan atau tidak ditemukan.');
            return;
        }

        DB::transaction(function () use ($rusak) {
            $eventId = (int) $rusak->disaster_event_id;
            $barangId = (string) $rusak->barang_id;
            $rusak->delete();

            Barang::recalculateStockForEvent($eventId, $barangId);
        });

        session()->flash('message', 'Barang rusak berhasil dihapus dan stok per event diperbarui otomatis.');
    }
};
?>
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Barang Rusak / Expired</h1>
            <p class="text-slate-500 text-sm">Riwayat barang yang rusak, expired, atau hilang.</p>
        </div>
        <a href="{{ route('barang-rusak.create') }}" wire:navigate @class([
            'bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-xl font-bold transition-all shadow-lg shadow-amber-100 flex items-center gap-2 text-sm',
            'opacity-50 pointer-events-none' => $eventLocked,
        ])>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Catat Barang Rusak
        </a>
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
        <div class="bg-white border border-slate-200 text-slate-700 px-4 py-3 rounded-xl font-semibold shadow-sm">
            Peristiwa: <span class="font-extrabold">{{ $event->name }}</span>
        </div>
    @endif

    @if (session()->has('message'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl font-semibold">
            {{ session('message') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-400 uppercase font-bold text-[10px] tracking-wider border-b border-slate-100">
                <tr>
                    <th class="px-6 py-4">Tanggal</th>
                    <th class="px-6 py-4">Nama Barang</th>
                    <th class="px-6 py-4">Kategori</th>
                    <th class="px-6 py-4 text-center">Jumlah</th>
                    <th class="px-6 py-4">Keterangan</th>
                    <th class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse($rusaks as $rusak)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="px-6 py-4 text-slate-500 font-medium">{{ $rusak->tanggal_rusak }}</td>
                    <td class="px-6 py-4 font-bold text-slate-700">{{ $rusak->barang->nama_barang }}</td>
                    <td class="px-6 py-4">
                        <span @class([
                            'px-3 py-1 rounded-full font-bold text-xs',
                            'bg-red-100 text-red-700' => $rusak->kategori === 'rusak',
                            'bg-orange-100 text-orange-700' => $rusak->kategori === 'expired',
                            'bg-yellow-100 text-yellow-700' => $rusak->kategori === 'hilang',
                            'bg-slate-100 text-slate-700' => $rusak->kategori === 'lainnya',
                        ])>
                            {{ strtoupper($rusak->kategori) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <span class="bg-amber-50 text-amber-600 px-3 py-1 rounded-full font-bold">-{{ $rusak->jumlah_rusak }} {{ $rusak->barang->satuan->nama_satuan }}</span>
                    </td>
                    <td class="px-6 py-4 text-slate-500">{{ $rusak->keterangan ?? '-' }}</td>
                    <td class="px-6 py-4 text-right">
                        <button wire:click="delete('{{ $rusak->id }}')" wire:confirm="Yakin ingin menghapus data ini? Stok akan dikembalikan." @class([
                            'text-red-600 hover:text-red-700 font-bold text-xs uppercase',
                            'opacity-50 pointer-events-none' => $eventLocked,
                        ])>Hapus</button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center">
                        <div class="flex flex-col items-center gap-2">
                            <svg class="w-12 h-12 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            <p class="text-slate-500 font-medium">Belum ada data barang rusak.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-6 border-t border-slate-50">
            {{ $rusaks->links() }}
        </div>
    </div>
</div>
