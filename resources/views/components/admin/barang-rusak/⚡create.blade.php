<?php
use Livewire\Component;
use App\Models\BarangRusak;
use App\Models\Barang;
use App\Models\DisasterEvent;
use Livewire\Attributes\Validate;
use Illuminate\Support\Facades\DB;

new class extends Component {
    protected $listeners = [
        'disaster-event-changed' => '$refresh',
    ];

    #[Validate('required')]
    public $barang_id;

    #[Validate('required|numeric|min:1')]
    public $jumlah_rusak;

    #[Validate('required|date')]
    public $tanggal_rusak;

    #[Validate('required|in:rusak,expired,hilang,lainnya')]
    public $kategori;

    public $keterangan;

    public function mount() {
        $this->tanggal_rusak = date('Y-m-d');
        $this->kategori = 'rusak';
    }

    public function with() {
        $eventId = session('admin_disaster_event_id');
        $event = $eventId ? DisasterEvent::find((int) $eventId) : DisasterEvent::active()->first();
        if ($event && !$eventId) {
            session(['admin_disaster_event_id' => $event->id]);
        }

        $barangList = Barang::with(['jenis', 'satuan'])->orderBy('nama_barang')->get();

        if ($event) {
            $stocks = DB::table('event_barang_stok')
                ->where('disaster_event_id', (int)$event->id)
                ->pluck('sisa_stok', 'barang_id');
            $barangList = $barangList->map(function ($b) use ($stocks) {
                $b->stok = (int) ($stocks[$b->id] ?? 0);
                return $b;
            })->filter(fn($b) => $b->stok > 0)->values();
        } else {
            $barangList = collect();
        }

        return [
            'event' => $event,
            'barangs' => $barangList,
        ];
    }

    public function save() {
        $this->validate();

        $eventId = session('admin_disaster_event_id');
        $event = $eventId ? DisasterEvent::find((int) $eventId) : DisasterEvent::active()->first();
        if (!$event) {
            session()->flash('error', 'Buat dan pilih peristiwa bencana terlebih dahulu.');
            return;
        }
        if ($event->status !== 'active') {
            session()->flash('error', 'Event terpilih sudah diarsipkan. Pilih event yang Active untuk input data baru.');
            return;
        }

        $barang = Barang::find((string) $this->barang_id);
        if (!$barang) {
            session()->flash('error', 'Barang tidak ditemukan.');
            return;
        }

        $availableStock = (int) DB::table('event_barang_stok')
            ->where('disaster_event_id', (int) $event->id)
            ->where('barang_id', (string) $barang->id)
            ->value('sisa_stok');

        if ($availableStock < (int) $this->jumlah_rusak) {
            $this->addError('jumlah_rusak', 'Stok event ini tidak mencukupi (Tersedia: ' . $availableStock . ').');
            return;
        }

        DB::transaction(function() use ($event, $barang) {
            BarangRusak::create([
                'disaster_event_id' => $event->id,
                'barang_id' => (string) $barang->id,
                'user_id' => auth()->id() ?? 1,
                'jumlah_rusak' => $this->jumlah_rusak,
                'tanggal_rusak' => $this->tanggal_rusak,
                'kategori' => $this->kategori,
                'keterangan' => $this->keterangan,
            ]);

            Barang::recalculateStockForEvent((int) $event->id, (string) $barang->id);
        });

        session()->flash('message', 'Barang rusak berhasil dicatat dan stok per event diperbarui otomatis.');
        return $this->redirect(route('barang-rusak.index'), navigate: true);
    }
};
?>
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('barang-rusak.index') }}" wire:navigate class="p-2 text-slate-500 hover:bg-slate-100 rounded-xl transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Catat Barang Rusak</h1>
            <p class="text-slate-500 text-sm">Input data barang yang rusak, expired, atau hilang.</p>
        </div>
    </div>

    @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl font-semibold">
            {{ session('error') }}
        </div>
    @endif

    @if($event)
        <div class="bg-white border border-slate-200 text-slate-700 px-4 py-3 rounded-xl font-semibold shadow-sm">
            Peristiwa: <span class="font-extrabold">{{ $event->name }}</span>
        </div>
    @endif

    <form wire:submit="save" class="bg-white p-8 lg:p-12 rounded-[2.5rem] shadow-sm border border-slate-100 space-y-8">
        <div class="space-y-2">
            <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Pilih Barang</label>
            <select wire:model="barang_id" class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-amber-500/10 focus:border-amber-500 outline-none transition-all appearance-none">
                <option value="">Pilih Barang...</option>
                @foreach($barangs as $barang)
                    <option value="{{ $barang->id }}">{{ $barang->nama_barang }} (Stok: {{ $barang->stok }})</option>
                @endforeach
            </select>
            @error('barang_id') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Jumlah</label>
                <input wire:model="jumlah_rusak" type="number" placeholder="0" class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-amber-500/10 focus:border-amber-500 outline-none transition-all">
                @error('jumlah_rusak') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Tanggal</label>
                <input wire:model="tanggal_rusak" type="date" class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-amber-500/10 focus:border-amber-500 outline-none transition-all">
                @error('tanggal_rusak') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="space-y-2">
            <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Kategori</label>
            <div class="grid grid-cols-2 gap-4">
                <label class="flex items-center gap-3 p-4 rounded-2xl border border-slate-100 cursor-pointer hover:bg-slate-50 transition-all">
                    <input type="radio" wire:model="kategori" value="rusak" class="w-4 h-4 text-amber-600">
                    <span class="font-bold text-slate-700">Rusak</span>
                </label>
                <label class="flex items-center gap-3 p-4 rounded-2xl border border-slate-100 cursor-pointer hover:bg-slate-50 transition-all">
                    <input type="radio" wire:model="kategori" value="expired" class="w-4 h-4 text-amber-600">
                    <span class="font-bold text-slate-700">Expired</span>
                </label>
                <label class="flex items-center gap-3 p-4 rounded-2xl border border-slate-100 cursor-pointer hover:bg-slate-50 transition-all">
                    <input type="radio" wire:model="kategori" value="hilang" class="w-4 h-4 text-amber-600">
                    <span class="font-bold text-slate-700">Hilang</span>
                </label>
                <label class="flex items-center gap-3 p-4 rounded-2xl border border-slate-100 cursor-pointer hover:bg-slate-50 transition-all">
                    <input type="radio" wire:model="kategori" value="lainnya" class="w-4 h-4 text-amber-600">
                    <span class="font-bold text-slate-700">Lainnya</span>
                </label>
            </div>
            @error('kategori') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
        </div>

        <div class="space-y-2">
            <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Keterangan (Opsional)</label>
            <textarea wire:model="keterangan" rows="3" placeholder="Keterangan tambahan..." class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-amber-500/10 focus:border-amber-500 outline-none transition-all"></textarea>
        </div>

        <div class="pt-4 flex gap-4">
            <button type="submit" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white py-5 rounded-2xl font-bold text-lg transition-all shadow-xl shadow-amber-100 flex items-center justify-center gap-3">
                Simpan Data
            </button>
            <a href="{{ route('barang-rusak.index') }}" wire:navigate class="px-8 py-5 border border-slate-200 text-slate-600 rounded-2xl font-bold hover:bg-slate-50 transition-colors">Batal</a>
        </div>
    </form>
</div>
