<?php

use Livewire\Component;
use App\Models\Kebutuhan;
use App\Models\DisasterEvent;
use App\Models\Lokasi;
use App\Models\Barang;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    protected $listeners = [
        'disaster-event-changed' => '$refresh',
    ];

    public $lokasi_id;
    public $jumlah_korban;
    public $barang_id;
    public $barang_manual = false;
    public $nama_barang_manual;
    public $butuh_barang;

    public function updatedBarangManual($value): void
    {
        $enabled = (bool) $value;
        $this->barang_manual = $enabled;

        if ($enabled) {
            $this->barang_id = null;
            return;
        }

        $this->nama_barang_manual = null;
    }

    public function save()
    {
        $this->validate([
            'lokasi_id' => 'required|integer|exists:lokasis,id',
            'jumlah_korban' => 'required|numeric',
            'butuh_barang' => 'required|numeric',
            'barang_manual' => 'boolean',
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

        $lokasi = Lokasi::query()
            ->whereKey((int) $this->lokasi_id)
            ->where('disaster_event_id', (int) $event->id)
            ->first();
        if (!$lokasi) {
            session()->flash('error', 'Lokasi tidak ditemukan.');
            return;
        }

        $barang = null;
        $namaBarang = null;
        if ((bool) $this->barang_manual) {
            $this->validate([
                'nama_barang_manual' => 'required|string|max:255',
            ]);

            $namaBarang = trim((string) $this->nama_barang_manual);
            if ($namaBarang === '') {
                session()->flash('error', 'Nama barang manual wajib diisi.');
                return;
            }
        } else {
            $this->validate([
                'barang_id' => 'required|string|exists:barangs,id',
            ]);

            $barang = Barang::query()->find((string) $this->barang_id);
            if (!$barang) {
                session()->flash('error', 'Barang tidak ditemukan.');
                return;
            }

            $namaBarang = (string) $barang->nama_barang;
        }

        $stockBarang = 0;
        if ($barang) {
            $stockBarang = (int) DB::table('event_barang_stok')
                ->where('disaster_event_id', (int) $event->id)
                ->where('barang_id', (string) $barang->id)
                ->value('sisa_stok');
        }
        $status = $stockBarang >= (int) $this->butuh_barang ? 1 : 0;

        Kebutuhan::create([
            'disaster_event_id' => $event->id,
            'lokasi_id' => $lokasi->id,
            'barang_id' => $barang?->id,
            'nama_lokasi' => $lokasi->nama_lokasi,
            'jumlah_korban' => $this->jumlah_korban,
            'nama_barang' => $namaBarang,
            'butuh_barang' => $this->butuh_barang,
            'status' => $status,
        ]);

        // Visual Feedback for Deaf Users
        $this->dispatch('visual-feedback', message: 'Data Kebutuhan Berhasil Ditambahkan!');

        return $this->redirect(route('kebutuhan.index'), navigate: true);
    }

    public function with(): array
    {
        $eventId = session('admin_disaster_event_id');
        $event = $eventId ? DisasterEvent::find((int) $eventId) : DisasterEvent::active()->first();

        $barangList = Barang::with(['jenis', 'satuan'])->orderBy('nama_barang')->get();
        if ($event) {
            $stocks = DB::table('event_barang_stok')
                ->where('disaster_event_id', (int) $event->id)
                ->pluck('sisa_stok', 'barang_id');
            $barangList = $barangList->map(function ($b) use ($stocks) {
                $b->stok = (int) ($stocks[$b->id] ?? 0);
                return $b;
            });
        } else {
            $barangList = collect();
        }

        return [
            'event' => $event,
            'lokasis' => $event
                ? Lokasi::query()->where('disaster_event_id', (int) $event->id)->orderBy('nama_lokasi')->get()
                : collect(),
            'barangs' => $barangList,
        ];
    }
};
?>

<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('kebutuhan.index') }}" wire:navigate class="p-2 hover:bg-slate-100 rounded-xl transition-colors">
            <svg class="w-6 h-6 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Tambah Kebutuhan</h1>
            <p class="text-slate-500 text-sm">Input kebutuhan logistik baru.</p>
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

    <form wire:submit="save" class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-2">
                <label class="text-sm font-bold text-slate-700 ml-1">Lokasi</label>
                <select wire:model="lokasi_id" class="w-full px-4 py-3 rounded-xl border-slate-200 focus:border-red-500 focus:ring-red-500 transition-all">
                    <option value="">Pilih Lokasi</option>
                    @foreach($lokasis as $lokasi)
                        <option value="{{ $lokasi->id }}">{{ $lokasi->nama_lokasi }}</option>
                    @endforeach
                </select>
                @error('lokasi_id') <span class="text-xs text-red-600 font-medium">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-sm font-bold text-slate-700 ml-1">Jumlah Korban (Jiwa)</label>
                <input type="number" wire:model="jumlah_korban" placeholder="0" 
                    class="w-full px-4 py-3 rounded-xl border-slate-200 focus:border-red-500 focus:ring-red-500 transition-all">
                @error('jumlah_korban') <span class="text-xs text-red-600 font-medium">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-sm font-bold text-slate-700 ml-1">Barang Dibutuhkan</label>
                <select wire:model="barang_id" @disabled($barang_manual) class="w-full px-4 py-3 rounded-xl border-slate-200 focus:border-red-500 focus:ring-red-500 transition-all">
                    <option value="">Pilih Barang (Peristiwa Terpilih)</option>
                    @foreach($barangs as $barang)
                        <option value="{{ $barang->id }}">{{ $barang->nama_barang }} (Stok: {{ $barang->stok }})</option>
                    @endforeach
                </select>
                @error('barang_id') <span class="text-xs text-red-600 font-medium">{{ $message }}</span> @enderror
                <label class="mt-2 flex items-center gap-2 text-xs font-bold text-slate-600">
                    <input type="checkbox" wire:model.live="barang_manual" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                    Barang tidak ada di daftar (isi manual)
                </label>
                @if($barang_manual)
                    <input type="text" wire:model.live="nama_barang_manual" placeholder="Nama barang manual" class="mt-2 w-full px-4 py-3 rounded-xl border-slate-200 focus:border-red-500 focus:ring-red-500 transition-all">
                    @error('nama_barang_manual') <span class="text-xs text-red-600 font-medium">{{ $message }}</span> @enderror
                @endif
            </div>

            <div class="space-y-2">
                <label class="text-sm font-bold text-slate-700 ml-1">Jumlah Dibutuhkan</label>
                <input type="number" wire:model="butuh_barang" placeholder="0" 
                    class="w-full px-4 py-3 rounded-xl border-slate-200 focus:border-red-500 focus:ring-red-500 transition-all">
                @error('butuh_barang') <span class="text-xs text-red-600 font-medium">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="pt-4">
            <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-4 rounded-2xl shadow-lg shadow-red-100 transition-all flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Simpan Data Kebutuhan
            </button>
        </div>
    </form>
</div>
