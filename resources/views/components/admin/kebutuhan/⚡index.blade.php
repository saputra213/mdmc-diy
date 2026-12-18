<?php
use Livewire\Component;
use App\Models\Kebutuhan;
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

    public function delete($id)
    {
        $kebutuhan = Kebutuhan::findOrFail($id);
        $event = DisasterEvent::find($kebutuhan->disaster_event_id);
        if (!$event || $event->status !== 'active') {
            session()->flash('error', 'Tidak bisa menghapus data karena event sudah diarsipkan atau tidak ditemukan.');
            return;
        }
        $kebutuhan->delete();

        // Visual Feedback for Deaf Users
        $this->dispatch('visual-feedback', message: 'Data Kebutuhan Berhasil Dihapus!');
    }

    public function markPenyaluran($id): void
    {
        $kebutuhan = Kebutuhan::findOrFail($id);
        $event = DisasterEvent::find($kebutuhan->disaster_event_id);
        if (!$event || $event->status !== 'active') {
            session()->flash('error', 'Tidak bisa mengubah status penyaluran karena event sudah diarsipkan atau tidak ditemukan.');
            return;
        }

        $kebutuhan->update([
            'status_penyaluran' => true,
        ]);

        $this->dispatch('visual-feedback', message: 'Status penyaluran diubah menjadi sudah tersalurkan!');
    }

    public function with() {
        $event = $this->currentEvent();
        $query = Kebutuhan::query()->with(['lokasi', 'barang'])->latest();
        if ($event) {
            DB::statement("
                UPDATE kebutuhans k
                LEFT JOIN event_barang_stok ebs ON ebs.barang_id = k.barang_id AND ebs.disaster_event_id = k.disaster_event_id
                SET k.status = CASE WHEN COALESCE(ebs.sisa_stok, 0) >= k.butuh_barang THEN 1 ELSE 0 END
                WHERE k.disaster_event_id = ?
            ", [(int) $event->id]);

            $query->where('disaster_event_id', $event->id);
        } else {
            $query->whereRaw('1=0');
        }

        return [
            'event' => $event,
            'eventLocked' => !$event || $event->status !== 'active',
            'kebutuhans' => $query->paginate(10),
        ];
    }
};
?>
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Logistik Kebutuhan</h1>
            <p class="text-slate-500 text-sm">Daftar kebutuhan logistik di lokasi bencana.</p>
        </div>
        <a href="{{ route('kebutuhan.create') }}" wire:navigate @class([
            'bg-mdmc-700 hover:bg-mdmc-800 text-white px-4 py-2 rounded-xl font-bold transition-all shadow-lg shadow-mdmc-100 flex items-center gap-2 text-sm',
            'opacity-50 pointer-events-none' => $eventLocked,
        ])>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Kebutuhan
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

    @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-400 uppercase font-bold text-[10px] tracking-wider border-b border-slate-100">
                <tr>
                    <th class="px-6 py-4">Lokasi</th>
                    <th class="px-6 py-4 text-center">Jml Korban</th>
                    <th class="px-6 py-4">Barang Dibutuhkan</th>
                    <th class="px-6 py-4 text-center">Jumlah</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Penyaluran</th>
                    <th class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach($kebutuhans as $kebutuhan)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="px-6 py-4 font-bold text-slate-700">{{ $kebutuhan->lokasi?->nama_lokasi ?? $kebutuhan->nama_lokasi }}</td>
                    <td class="px-6 py-4 text-center text-slate-500 font-medium">{{ $kebutuhan->jumlah_korban }} Jiwa</td>
                    <td class="px-6 py-4 text-slate-500 font-medium">{{ $kebutuhan->barang?->nama_barang ?? $kebutuhan->nama_barang }}</td>
                    <td class="px-6 py-4 text-center">
                        <span class="font-bold text-slate-900">{{ $kebutuhan->butuh_barang }}</span>
                    </td>
                    <td class="px-6 py-4">
                        @if($kebutuhan->status)
                            <span class="bg-emerald-50 text-emerald-600 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider">Terpenuhi</span>
                        @else
                            <span class="bg-amber-50 text-amber-600 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider">Menunggu</span>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        @if($kebutuhan->status_penyaluran)
                            <span class="bg-emerald-50 text-emerald-600 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider">Sudah</span>
                        @else
                            <span class="bg-slate-50 text-slate-600 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider">Belum</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right flex items-center justify-end gap-3">
                        <a href="{{ route('kebutuhan.edit', $kebutuhan->id) }}" wire:navigate class="text-blue-600 hover:text-blue-700 font-bold text-xs uppercase">Edit</a>
                        @if(!$kebutuhan->status_penyaluran)
                            <button
                                type="button"
                                x-data
                                @click="
                                    Swal.fire({
                                        title: 'Tersalurkan?',
                                        text: 'Status penyaluran akan diubah menjadi sudah tersalurkan.',
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonColor: '#22c55e',
                                        cancelButtonColor: '#64748b',
                                        confirmButtonText: 'Ya, Tersalurkan!',
                                        cancelButtonText: 'Batal',
                                        zIndex: 99999
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            $wire.markPenyaluran({{ $kebutuhan->id }});
                                        }
                                    })
                                "
                                class="text-emerald-600 hover:text-emerald-700 font-bold text-xs uppercase"
                            >Tersalurkan</button>
                        @endif
                        <button 
                            wire:click="delete({{ $kebutuhan->id }})" 
                            wire:confirm="Yakin ingin menghapus data ini?"
                            class="text-red-600 hover:text-red-700 font-bold text-xs uppercase"
                        >Hapus</button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-6 border-t border-slate-50">
            {{ $kebutuhans->links() }}
        </div>
    </div>
</div>
