<?php
use Livewire\Component;
use App\Models\BarangKeluar;
use App\Models\Barang;
use App\Models\Kebutuhan;
use App\Models\DisasterEvent;
use App\Models\Lokasi;
use App\Models\Jenis;
use App\Models\Satuan;
use Livewire\Attributes\Validate;
use Illuminate\Support\Facades\DB;

new class extends Component {
    protected $listeners = [
        'disaster-event-changed' => '$refresh',
    ];

    public $barang_id;

    public $barang_manual = false;

    public $nama_barang_manual;

    public $jenis_id;

    public $satuan_id;

    #[Validate('required')]
    public $lokasi_id;

    #[Validate('required|numeric|min:1')]
    public $jumlah_keluar;

    #[Validate('required|date')]
    public $tanggal_keluar;

    public function mount() {
        $this->tanggal_keluar = date('Y-m-d');
    }

    public function updatedBarangManual($value): void
    {
        $enabled = (bool) $value;
        $this->barang_manual = $enabled;

        if ($enabled) {
            $this->barang_id = null;
            return;
        }

        $this->nama_barang_manual = null;
        $this->jenis_id = null;
        $this->satuan_id = null;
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
            'lokasis' => $event ? Lokasi::where('disaster_event_id', $event->id)->get() : collect(),
            'jenisList' => Jenis::all(),
            'satuanList' => Satuan::all(),
        ];
    }

    private function syncKebutuhanStatusForBarang(int $eventId, string $barangId): void
    {
        $stok = (int) DB::table('event_barang_stok')
            ->where('disaster_event_id', $eventId)
            ->where('barang_id', $barangId)
            ->value('sisa_stok');

        Kebutuhan::query()
            ->where('disaster_event_id', $eventId)
            ->where('barang_id', $barangId)
            ->update([
                'status' => DB::raw('CASE WHEN ' . $stok . " >= butuh_barang THEN 1 ELSE 0 END"),
            ]);
    }

    private function generateBarangId(): string
    {
        $last = Barang::orderBy('id', 'desc')->value('id');
        if (!$last || !is_string($last) || $last === '') {
            return 'B000001';
        }

        $number = (int) substr($last, 1);
        $next = $number + 1;
        return 'B' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    private function resolveOrCreateBarang(DisasterEvent $event): Barang
    {
        if ((bool) $this->barang_manual) {
            $this->validate([
                'nama_barang_manual' => 'required|string|min:3|max:255',
                'jenis_id' => 'required|integer|exists:jenis,id',
                'satuan_id' => 'required|integer|exists:satuan,id',
            ]);

            $nama = trim((string) $this->nama_barang_manual);
            $existing = Barang::query()
                ->where('nama_barang', $nama)
                ->first();

            if ($existing) {
                return $existing;
            }

            return Barang::create([
                'id' => $this->generateBarangId(),
                'nama_barang' => $nama,
                'jenis_id' => (int) $this->jenis_id,
                'satuan_id' => (int) $this->satuan_id,
            ]);
        }

        $this->validate([
            'barang_id' => 'required|string|exists:barangs,id',
        ]);

        return Barang::findOrFail((string) $this->barang_id);
    }

    public function save() {
        if (!$this->barang_manual) {
            $this->validate([
                'barang_id' => 'required|string|exists:barangs,id',
            ]);
        }
        $this->validate([
            'lokasi_id' => 'required',
            'jumlah_keluar' => 'required|numeric|min:1',
            'tanggal_keluar' => 'required|date',
        ]);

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

        $lokasiOk = Lokasi::query()
            ->whereKey((int) $this->lokasi_id)
            ->where('disaster_event_id', (int) $event->id)
            ->exists();

        if (!$lokasiOk) {
            $this->addError('lokasi_id', 'Lokasi tidak valid untuk event terpilih.');
            return;
        }

        $barang = $this->resolveOrCreateBarang($event);

        $availableStock = (int) DB::table('event_barang_stok')
            ->where('disaster_event_id', (int) $event->id)
            ->where('barang_id', (string) $barang->id)
            ->value('sisa_stok');

        if ($availableStock < (int) $this->jumlah_keluar) {
            return $this->addError('jumlah_keluar', 'Stok event ini tidak mencukupi (Tersedia: ' . $availableStock . ').');
        }

        DB::transaction(function() use ($barang, $event) {
            $id = 'BK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            
            BarangKeluar::create([
                'id' => $id,
                'disaster_event_id' => $event->id,
                'barang_id' => (string) $barang->id,
                'lokasi_id' => $this->lokasi_id,
                'user_id' => auth()->id() ?? 1,
                'jumlah_keluar' => $this->jumlah_keluar,
                'tanggal_keluar' => $this->tanggal_keluar,
            ]);

            Barang::recalculateStockForEvent((int) $event->id, (string) $barang->id);
            $this->syncKebutuhanStatusForBarang((int) $event->id, (string) $barang->id);
        });

        session()->flash('message', 'Logistik keluar berhasil dicatat dan stok per event diperbarui otomatis.');
        return $this->redirect(route('barang-keluar.index'), navigate: true);
    }
};
?>
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('barang-keluar.index') }}" wire:navigate class="p-2 text-slate-500 hover:bg-slate-100 rounded-xl transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Catat Logistik Keluar</h1>
            <p class="text-slate-500 text-sm">Input data barang yang dikirim ke lokasi bencana.</p>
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
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Pilih Barang</label>
                <select wire:model="barang_id" @disabled($barang_manual) class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all appearance-none">
                    <option value="">Pilih Barang...</option>
                    @foreach($barangs as $barang)
                        <option value="{{ $barang->id }}">{{ $barang->nama_barang }} (Stok: {{ $barang->stok }})</option>
                    @endforeach
                </select>
                @error('barang_id') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                <label class="mt-2 flex items-center gap-2 text-xs font-bold text-slate-600">
                    <input type="checkbox" wire:model.live="barang_manual" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                    Barang tidak ada di daftar (isi manual)
                </label>
                @if($barang_manual)
                    <input wire:model.live="nama_barang_manual" type="text" placeholder="Nama barang manual" class="mt-2 w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                    @error('nama_barang_manual') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest ml-1">Jenis</label>
                            <select wire:model.live="jenis_id" class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all appearance-none">
                                <option value="">Pilih Jenis...</option>
                                @foreach($jenisList as $jenis)
                                    <option value="{{ $jenis->id }}">{{ $jenis->nama_jenis }}</option>
                                @endforeach
                            </select>
                            @error('jenis_id') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest ml-1">Satuan</label>
                            <select wire:model.live="satuan_id" class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all appearance-none">
                                <option value="">Pilih Satuan...</option>
                                @foreach($satuanList as $satuan)
                                    <option value="{{ $satuan->id }}">{{ $satuan->nama_satuan }}</option>
                                @endforeach
                            </select>
                            @error('satuan_id') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                @endif
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Pilih Lokasi</label>
                <select wire:model="lokasi_id" class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all appearance-none">
                    <option value="">Pilih Lokasi...</option>
                    @foreach($lokasis as $lokasi)
                        <option value="{{ $lokasi->id }}">{{ $lokasi->nama_lokasi }}</option>
                    @endforeach
                </select>
                @error('lokasi_id') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Jumlah Keluar</label>
                <input wire:model="jumlah_keluar" type="number" placeholder="0" class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                @error('jumlah_keluar') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Tanggal Keluar</label>
                <input wire:model="tanggal_keluar" type="date" class="w-full px-6 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                @error('tanggal_keluar') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="pt-4 flex gap-4">
            <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white py-5 rounded-2xl font-bold text-lg transition-all shadow-xl shadow-red-100 flex items-center justify-center gap-3 group">
                Catat Barang Keluar
                <svg class="w-6 h-6 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
            <a href="{{ route('barang-keluar.index') }}" wire:navigate class="px-8 py-5 border border-slate-200 text-slate-600 rounded-2xl font-bold hover:bg-slate-50 transition-colors">Batal</a>
        </div>
    </form>
</div>
