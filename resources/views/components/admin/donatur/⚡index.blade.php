<?php
use Livewire\Component;
use App\Models\Supplier;
use App\Models\DisasterEvent;
use App\Models\BarangMasuk;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public function with() {
        $eventId = session('admin_disaster_event_id');
        $event = $eventId ? DisasterEvent::find((int) $eventId) : DisasterEvent::active()->first();
        if ($event && !$eventId) {
            session(['admin_disaster_event_id' => $event->id]);
        }

        return [
            'event' => $event,
            'donaturs' => $event ? Supplier::where('disaster_event_id', $event->id)->latest()->paginate(10) : Supplier::query()->whereRaw('1=0')->paginate(10),
        ];
    }

    public function delete($id) {
        $supplier = Supplier::findOrFail((int) $id);

        $hasBarangMasuk = (bool) BarangMasuk::query()
            ->where('supplier_id', $supplier->id)
            ->exists();

        if ($hasBarangMasuk) {
            session()->flash('error', 'Donatur tidak dapat dihapus karena masih terhubung dengan data logistik masuk. Silakan hapus logistik masuk terkait terlebih dahulu.');
            return;
        }

        $supplier->delete();
        session()->flash('message', 'Donatur berhasil dihapus.');
    }
};
?>
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Data Donatur</h1>
            <p class="text-slate-500 text-sm">Kelola daftar donatur dan supplier logistik.</p>
        </div>
        <a href="/donatur/create{{ $event?->id ? ('?event_id=' . $event->id) : '' }}" wire:navigate class="bg-mdmc-700 hover:bg-mdmc-800 text-white px-4 py-2 rounded-xl font-bold transition-all shadow-lg shadow-mdmc-100 flex items-center gap-2 text-sm">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Donatur
        </a>
    </div>

    @if (session()->has('message'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('message') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl flex items-center gap-3">
            <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-400 uppercase font-bold text-[10px] tracking-wider border-b border-slate-100">
                <tr>
                    <th class="px-6 py-4">Nama Donatur</th>
                    <th class="px-6 py-4">Nomor Telepon</th>
                    <th class="px-6 py-4">Alamat</th>
                    <th class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach($donaturs as $donatur)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="px-6 py-4 font-bold text-slate-700">{{ $donatur->nama_supplier }}</td>
                    <td class="px-6 py-4 text-slate-500 font-medium">{{ $donatur->no_telp }}</td>
                    <td class="px-6 py-4 text-slate-500">{{ $donatur->alamat }}</td>
                    <td class="px-6 py-4 text-right">
                        <a href="/donatur/edit/{{ $donatur->id }}{{ $event?->id ? ('?event_id=' . $event->id) : '' }}" wire:navigate class="text-blue-600 hover:text-blue-700 font-bold text-xs uppercase mr-3">Edit</a>
                        <button wire:click="delete({{ $donatur->id }})" wire:confirm="Yakin ingin menghapus donatur ini?" class="text-red-600 hover:text-red-700 font-bold text-xs uppercase">Hapus</button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-6 border-t border-slate-50">
            {{ $donaturs->links() }}
        </div>
    </div>
</div>
