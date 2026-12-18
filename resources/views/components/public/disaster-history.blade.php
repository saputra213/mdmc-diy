<?php

use App\Models\DisasterEvent;
use App\Models\BantuanRequest;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use App\Models\BarangRusak;
use App\Models\DisasterEventPhoto;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $showInfografis = false;
    public $infografisEvent = null;
    public $infografisSummary = null;
    public $infografisDonasi = [];
    public $infografisSisa = [];
    public $infografisBarangMasuk = [];
    public $infografisBarangKeluar = [];
    public $infografisBarangTersisa = [];
    public $infografisPhotos = [];

    public function with(): array
    {
        $events = DisasterEvent::query()
            ->where('status', 'archived')
            ->withCount([
                'bantuanRequests as bantuan_requests_count',
                'bantuanRequests as bantuan_approved_count' => fn ($q) => $q->where('status', 'approved'),
            ])
            ->withSum('barangMasuks as total_masuk', 'jumlah_masuk')
            ->withSum('barangKeluars as total_keluar', 'jumlah_keluar')
            ->orderByDesc('updated_at')
            ->paginate(9);

        return [
            'events' => $events,
        ];
    }

    public function openInfografis($eventId): void
    {
        $event = DisasterEvent::query()
            ->where('status', 'archived')
            ->findOrFail((int) $eventId);

        $approvedRequestQuery = BantuanRequest::query()
            ->where('disaster_event_id', $event->id)
            ->where('status', 'approved');

        $masukByBarang = BarangMasuk::query()
            ->where('barang_masuks.disaster_event_id', $event->id)
            ->leftJoin('barangs', 'barangs.id', '=', 'barang_masuks.barang_id')
            ->leftJoin('satuan', 'satuan.id', '=', 'barangs.satuan_id')
            ->selectRaw('COALESCE(barangs.nama_barang, "Barang") as nama_barang')
            ->selectRaw('COALESCE(satuan.nama_satuan, "Unit") as nama_satuan')
            ->selectRaw('SUM(barang_masuks.jumlah_masuk) as total')
            ->groupByRaw('COALESCE(barangs.nama_barang, "Barang"), COALESCE(satuan.nama_satuan, "Unit")')
            ->orderByDesc('total')
            ->get();

        $keluarByBarang = BarangKeluar::query()
            ->where('barang_keluars.disaster_event_id', $event->id)
            ->leftJoin('barangs', 'barangs.id', '=', 'barang_keluars.barang_id')
            ->leftJoin('satuan', 'satuan.id', '=', 'barangs.satuan_id')
            ->selectRaw('COALESCE(barangs.nama_barang, "Barang") as nama_barang')
            ->selectRaw('COALESCE(satuan.nama_satuan, "Unit") as nama_satuan')
            ->selectRaw('SUM(barang_keluars.jumlah_keluar) as total')
            ->groupByRaw('COALESCE(barangs.nama_barang, "Barang"), COALESCE(satuan.nama_satuan, "Unit")')
            ->orderByDesc('total')
            ->get();

        $rusakByBarang = BarangRusak::query()
            ->where('barang_rusaks.disaster_event_id', $event->id)
            ->leftJoin('barangs', 'barangs.id', '=', 'barang_rusaks.barang_id')
            ->leftJoin('satuan', 'satuan.id', '=', 'barangs.satuan_id')
            ->selectRaw('COALESCE(barangs.nama_barang, "Barang") as nama_barang')
            ->selectRaw('COALESCE(satuan.nama_satuan, "Unit") as nama_satuan')
            ->selectRaw('SUM(barang_rusaks.jumlah_rusak) as total')
            ->groupByRaw('COALESCE(barangs.nama_barang, "Barang"), COALESCE(satuan.nama_satuan, "Unit")')
            ->orderByDesc('total')
            ->get();

        $sisaIndex = [];
        foreach ($masukByBarang as $row) {
            $key = $row->nama_barang . '||' . $row->nama_satuan;
            $sisaIndex[$key] = [
                'nama_barang' => $row->nama_barang,
                'nama_satuan' => $row->nama_satuan,
                'masuk' => (int) $row->total,
                'keluar' => 0,
                'rusak' => 0,
            ];
        }
        foreach ($keluarByBarang as $row) {
            $key = $row->nama_barang . '||' . $row->nama_satuan;
            $sisaIndex[$key] = $sisaIndex[$key] ?? [
                'nama_barang' => $row->nama_barang,
                'nama_satuan' => $row->nama_satuan,
                'masuk' => 0,
                'keluar' => 0,
                'rusak' => 0,
            ];
            $sisaIndex[$key]['keluar'] = (int) $row->total;
        }
        foreach ($rusakByBarang as $row) {
            $key = $row->nama_barang . '||' . $row->nama_satuan;
            $sisaIndex[$key] = $sisaIndex[$key] ?? [
                'nama_barang' => $row->nama_barang,
                'nama_satuan' => $row->nama_satuan,
                'masuk' => 0,
                'keluar' => 0,
                'rusak' => 0,
            ];
            $sisaIndex[$key]['rusak'] = (int) $row->total;
        }

        $sisaByBarang = collect(array_values($sisaIndex))
            ->map(function ($row) {
                $sisa = (int) $row['masuk'] - (int) $row['keluar'] - (int) $row['rusak'];
                $row['sisa'] = $sisa > 0 ? $sisa : 0;
                return $row;
            })
            ->sortByDesc('sisa')
            ->values();

        $donationRecap = BarangMasuk::query()
            ->where('barang_masuks.disaster_event_id', $event->id)
            ->leftJoin('suppliers', 'suppliers.id', '=', 'barang_masuks.supplier_id')
            ->selectRaw('COALESCE(suppliers.nama_supplier, "Donatur Umum") as nama_donatur')
            ->selectRaw('COUNT(barang_masuks.id) as total_transaksi')
            ->selectRaw('SUM(barang_masuks.jumlah_masuk) as total_logistik')
            ->groupByRaw('COALESCE(suppliers.nama_supplier, "Donatur Umum")')
            ->orderByDesc('total_logistik')
            ->get();

        $summary = [
            'totalRequests' => (int) BantuanRequest::where('disaster_event_id', $event->id)->count(),
            'approvedRequests' => (int) BantuanRequest::where('disaster_event_id', $event->id)->where('status', 'approved')->count(),
            'rejectedRequests' => (int) BantuanRequest::where('disaster_event_id', $event->id)->where('status', 'rejected')->count(),
            'totalMasuk' => (int) ($event->barangMasuks()->sum('jumlah_masuk') ?? 0),
            'totalKeluar' => (int) ($event->barangKeluars()->sum('jumlah_keluar') ?? 0),
            'totalPenerimaManfaat' => (int) ($approvedRequestQuery->sum('jumlah_korban') ?? 0),
            'totalSisaQty' => (int) $sisaByBarang->sum('sisa'),
            'totalDonatur' => (int) ($event->barangMasuks()->distinct('supplier_id')->whereNotNull('supplier_id')->count('supplier_id') ?? 0),
        ];

        $this->infografisEvent = [
            'id' => (int) $event->id,
            'name' => (string) $event->name,
            'location' => (string) ($event->location ?: '-'),
            'updated_at' => optional($event->updated_at)->format('Y-m-d H:i'),
        ];
        $this->infografisSummary = $summary;
        $this->infografisDonasi = $donationRecap->map(fn ($r) => [
            'nama_donatur' => (string) $r->nama_donatur,
            'total_transaksi' => (int) $r->total_transaksi,
            'total_logistik' => (int) $r->total_logistik,
        ])->toArray();
        $this->infografisPhotos = DisasterEventPhoto::query()
            ->where('disaster_event_id', $event->id)
            ->orderByDesc('id')
            ->take(4)
            ->get()
            ->map(fn ($photo) => [
                'image_path' => (string) $photo->image_path,
                'description' => (string) ($photo->description ?: 'Dokumentasi lapangan'),
            ])->toArray();
        $this->infografisSisa = $sisaByBarang->map(fn ($r) => [
            'nama_barang' => (string) $r['nama_barang'],
            'nama_satuan' => (string) $r['nama_satuan'],
            'masuk' => (int) $r['masuk'],
            'keluar' => (int) $r['keluar'],
            'sisa' => (int) $r['sisa'],
        ])->toArray();
        $this->infografisBarangMasuk = $masukByBarang
            ->pluck('nama_barang')
            ->filter()
            ->unique()
            ->values()
            ->take(12)
            ->toArray();
        $this->infografisBarangKeluar = $keluarByBarang
            ->pluck('nama_barang')
            ->filter()
            ->unique()
            ->values()
            ->take(12)
            ->toArray();
        $this->infografisBarangTersisa = $sisaByBarang
            ->filter(fn ($r) => (int) $r['sisa'] > 0)
            ->pluck('nama_barang')
            ->filter()
            ->unique()
            ->values()
            ->take(12)
            ->toArray();

        $this->showInfografis = true;
    }

    public function closeInfografis(): void
    {
        $this->showInfografis = false;
    }
};

?>

<div class="min-h-screen bg-[#F6F9FF]" x-data="{
    visualMode: localStorage.getItem('visual-mode') === 'true',
    highContrast: localStorage.getItem('high-contrast') === 'true',
    largeText: localStorage.getItem('large-text') === 'true',
    zoomLevel: parseInt(localStorage.getItem('zoom-level') || '100'),

    toggleVisual() {
        this.visualMode = !this.visualMode;
        localStorage.setItem('visual-mode', this.visualMode);
        window.dispatchEvent(new CustomEvent('visual-feedback', { detail: { message: 'Mode Visual ' + (this.visualMode ? 'Aktif' : 'Nonaktif') } }));
    },

    toggleHighContrast() {
        this.highContrast = !this.highContrast;
        localStorage.setItem('high-contrast', this.highContrast);
        document.body.classList.toggle('high-contrast', this.highContrast);
    },

    toggleLargeText() {
        this.largeText = !this.largeText;
        localStorage.setItem('large-text', this.largeText);
        document.body.classList.toggle('text-large', this.largeText);
    },

    increaseZoom() {
        if (this.zoomLevel < 150) {
            this.zoomLevel += 10;
            localStorage.setItem('zoom-level', this.zoomLevel);
            document.body.style.zoom = `${this.zoomLevel}%`;
        }
    },

    decreaseZoom() {
        if (this.zoomLevel > 70) {
            this.zoomLevel -= 10;
            localStorage.setItem('zoom-level', this.zoomLevel);
            document.body.style.zoom = `${this.zoomLevel}%`;
        }
    },

    resetAccessibility() {
        this.visualMode = false;
        this.highContrast = false;
        this.largeText = false;
        this.zoomLevel = 100;
        localStorage.removeItem('visual-mode');
        localStorage.removeItem('high-contrast');
        localStorage.removeItem('large-text');
        localStorage.removeItem('zoom-level');
        document.body.classList.remove('high-contrast', 'text-large');
        document.body.style.zoom = '100%';
    },

    init() {
        document.body.classList.toggle('high-contrast', this.highContrast);
        document.body.classList.toggle('text-large', this.largeText);
        document.body.style.zoom = `${this.zoomLevel}%`;
    }
}" x-init="init()">
    <style>
        .high-contrast a {
            text-decoration: underline;
            text-decoration-thickness: 2px;
            text-underline-offset: 3px;
        }

        .text-large main,
        .text-large article,
        .text-large section,
        .text-large .content,
        .text-large .page-content {
            font-size: clamp(17px, 1.15vw, 19px);
        }
    </style>
    <nav class="bg-gradient-to-b from-[#0B1B43]/95 via-[#162E67]/95 to-[#233876]/95 backdrop-blur-md sticky top-0 z-50 border-b border-white/10" x-data="{ open: false }">
        <div class="max-w-[1280px] mx-auto px-6 lg:px-12 h-20 flex items-center justify-between">
            <a href="/" class="flex items-center gap-3">
                <img src="{{ asset('images/logo.webp') }}" class="w-12 h-12" alt="MDMC DIY Logo">
                <div class="leading-tight">
                    <p class="font-extrabold text-white text-lg tracking-tight">mdmc <span class="text-blue-200">DIY</span></p>
                    <p class="text-[10px] text-blue-100/80 font-bold uppercase tracking-widest">Muhammadiyah Disaster Management Center</p>
                </div>
            </a>

            <div class="hidden lg:flex items-center gap-7">
                <a href="/" class="text-blue-100 hover:text-white font-bold text-sm">Beranda</a>
                <a href="/profil" class="text-blue-100 hover:text-white font-bold text-sm">Profil</a>
                <a href="/layanan" class="text-blue-100 hover:text-white font-bold text-sm">Layanan</a>
                <a href="/berita" class="text-blue-100 hover:text-white font-bold text-sm">Berita</a>
                <a href="/galeri" class="text-blue-100 hover:text-white font-bold text-sm">Galeri</a>
                <a href="/donasi" class="text-blue-100 hover:text-white font-bold text-sm">Donasi</a>
                <a href="/video" class="text-blue-100 hover:text-white font-bold text-sm">Video</a>
                {{-- <a href="/belajar-bisindo" class="text-blue-100 hover:text-white font-bold text-sm">BISINDO</a> --}}
                <a href="/history-bencana" class="text-white font-extrabold text-sm border-b-2 border-white pb-1">History</a>
            </div>

            <div class="hidden lg:flex items-center gap-3">
                <a href="/login" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/15 text-white px-5 py-2.5 rounded-xl font-bold text-sm transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2m9-10a4 4 0 100-8 4 4 0 000 8m11 10v-2a4 4 0 00-3-3.87"/></svg>
                    Login
                </a>
            </div>

            <button class="lg:hidden p-2 rounded-xl bg-white/10 hover:bg-white/15 transition-colors" @click="open = !open" aria-label="Menu" :aria-expanded="open ? 'true' : 'false'" aria-controls="mobileMenu">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>

        <div id="mobileMenu" x-show="open" x-cloak @keydown.escape.window="open = false" class="lg:hidden border-t border-white/10 bg-[#233876]">
            <div class="max-w-[1280px] mx-auto px-6 py-4 space-y-2">
                <a href="/" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Beranda</a>
                <a href="/profil" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Profil</a>
                <a href="/layanan" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Layanan</a>
                <a href="/berita" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Berita</a>
                <a href="/galeri" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Galeri</a>
                <a href="/donasi" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Donasi</a>
                <a href="/video" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Video</a>
                <a href="/history-bencana" class="block px-3 py-2 rounded-xl font-bold text-white bg-white/10">History</a>
                <div class="pt-2 grid grid-cols-2 gap-2">
                    <a href="/donasi" class="px-4 py-3 rounded-xl font-extrabold text-sm text-white bg-[#1E66FF] text-center">Donasi</a>
                    <a href="/login" class="px-4 py-3 rounded-xl font-bold text-sm text-white bg-white/10 text-center">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <header class="bg-gradient-to-br from-[#142B63] via-[#233876] to-[#142B63]">
        <div class="max-w-[1280px] mx-auto px-6 lg:px-12 py-10">
            <p class="text-blue-100/80 text-xs font-extrabold uppercase tracking-widest">History</p>
            <h1 class="mt-2 text-3xl lg:text-4xl font-extrabold text-white">History Bencana</h1>
            <p class="mt-3 text-blue-100/90 font-semibold max-w-3xl">Rekam jejak peristiwa yang telah selesai. Ringkasan ini membantu publik melihat jumlah permintaan dan distribusi.</p>
        </div>
    </header>

    <main class="px-6 lg:px-12 py-10">
        <div class="max-w-[1280px] mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($events as $event)
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden hover:shadow-md transition-shadow">
                        <div class="p-6 border-b border-slate-100">
                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Peristiwa</p>
                            <a href="/history-bencana/{{ $event->id }}" class="inline-block">
                                <h2 class="mt-2 text-xl font-extrabold text-slate-900 hover:underline">{{ $event->name }}</h2>
                            </a>
                            <p class="mt-2 text-sm text-slate-500 font-semibold">{{ $event->location ?: '-' }}</p>
                        </div>
                        <div class="p-6 space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4">
                                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Permintaan</p>
                                    <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ (int) $event->bantuan_requests_count }}</p>
                                    <p class="text-xs text-slate-500 font-semibold mt-1">Approved: {{ (int) $event->bantuan_approved_count }}</p>
                                </div>
                                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4">
                                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Distribusi</p>
                                    <p class="mt-2 text-sm font-extrabold text-slate-900">Masuk: {{ (int) ($event->total_masuk ?? 0) }}</p>
                                    <p class="mt-1 text-sm font-extrabold text-slate-900">Keluar: {{ (int) ($event->total_keluar ?? 0) }}</p>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs text-slate-400 font-semibold">Diarsip: {{ optional($event->updated_at)->format('Y-m-d H:i') }}</p>
                                <div class="flex items-center gap-2">
                                    <a href="/history-bencana/{{ $event->id }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-extrabold transition-colors">
                                        Detail
                                    </a>
                                    <button type="button" wire:click="openInfografis({{ (int) $event->id }})" class="px-3 py-2 rounded-xl bg-[#1E66FF] hover:bg-[#1A57DB] text-white text-xs font-extrabold transition-colors">
                                        Infografis
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white rounded-3xl shadow-sm border border-slate-200 p-10 text-center">
                        <p class="text-slate-600 font-semibold">Belum ada history bencana yang ditampilkan.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-8">
                {{ $events->links() }}
            </div>
        </div>

        @if($showInfografis && $infografisEvent && $infografisSummary)
            <div class="fixed inset-0 z-[60]" wire:keydown.escape.window="closeInfografis" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-slate-900/60" wire:click="closeInfografis"></div>
                <div class="relative mx-auto max-w-[1380px] px-4 lg:px-6 py-8">
                    <div class="bg-[#FFF6ED] rounded-3xl shadow-xl border border-slate-100 overflow-hidden max-h-[90vh] flex flex-col">
                        <div class="relative px-7 py-6 bg-gradient-to-r from-[#233876] via-[#1E66FF] to-[#233876]">
                            <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-white/10"></div>
                            <div class="absolute -left-12 -bottom-12 w-48 h-48 rounded-full bg-white/10"></div>
                            <div class="relative flex items-start justify-between gap-4">
                                <div class="flex items-start gap-4">
                                    <div class="w-12 h-12 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center">
                                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 01.553-.894L9 2m0 18l6-3m-6 3V2m6 15l5.447 2.724A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-extrabold text-blue-100/90 uppercase tracking-widest">Infografis History Bencana</p>
                                        <h3 class="mt-1 text-2xl font-extrabold text-white leading-tight">{{ $infografisEvent['name'] }}</h3>
                                        <p class="mt-1 text-sm text-blue-100/90 font-semibold">{{ $infografisEvent['location'] }}</p>
                                    </div>
                                </div>
                                <button type="button" wire:click="closeInfografis" class="p-2 rounded-xl bg-white/10 hover:bg-white/15 text-white transition-colors" aria-label="Tutup">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="p-7 overflow-y-auto">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                                <div class="lg:col-span-12">
                                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                                        <div class="lg:col-span-7 relative rounded-[2rem] overflow-hidden min-h-[320px] bg-slate-200">
                                            @php
                                                $heroPhoto = $infografisPhotos[0] ?? null;
                                                $heroSrc = $heroPhoto
                                                    ? ((str_starts_with($heroPhoto['image_path'], 'http://') || str_starts_with($heroPhoto['image_path'], 'https://'))
                                                        ? $heroPhoto['image_path']
                                                        : asset($heroPhoto['image_path']))
                                                    : null;
                                            @endphp
                                            @if($heroSrc)
                                                <img src="{{ $heroSrc }}" alt="{{ $heroPhoto['description'] }}" class="absolute inset-0 w-full h-full object-cover">
                                            @else
                                                <div class="absolute inset-0 bg-gradient-to-br from-[#233876] via-[#1E66FF] to-[#0F172A]"></div>
                                            @endif
                                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-900/30 to-transparent"></div>
                                            <div class="relative h-full flex flex-col justify-end p-8">
                                                <p class="text-xs font-extrabold uppercase tracking-[0.25em] text-blue-100/90">Dokumentasi Bencana</p>
                                                <h4 class="mt-2 text-3xl lg:text-4xl font-extrabold text-white leading-tight">{{ $infografisEvent['name'] }}</h4>
                                                <p class="mt-2 text-sm lg:text-base font-semibold text-blue-50/90 max-w-2xl">
                                                    {{ $heroPhoto['description'] ?? 'Ringkasan visual kondisi lapangan, distribusi bantuan, dan sisa logistik pada peristiwa ini.' }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="lg:col-span-5 grid grid-cols-2 gap-4">
                                            @forelse(array_slice($infografisPhotos, 1, 3) as $photo)
                                                @php
                                                    $photoSrc = (str_starts_with($photo['image_path'], 'http://') || str_starts_with($photo['image_path'], 'https://'))
                                                        ? $photo['image_path']
                                                        : asset($photo['image_path']);
                                                @endphp
                                                <div class="rounded-[1.75rem] overflow-hidden border border-slate-100 bg-white shadow-sm {{ $loop->first ? 'col-span-2' : '' }}">
                                                    <div class="{{ $loop->first ? 'aspect-[16/8]' : 'aspect-[4/4]' }} bg-slate-100">
                                                        <img src="{{ $photoSrc }}" alt="{{ $photo['description'] }}" class="w-full h-full object-cover">
                                                    </div>
                                                    <div class="px-4 py-3">
                                                        <p class="text-xs font-semibold text-slate-600 line-clamp-2">{{ $photo['description'] }}</p>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="col-span-2 rounded-[1.75rem] border border-dashed border-slate-300 bg-white/70 p-8 flex flex-col items-center justify-center text-center">
                                                    <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center">
                                                        <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-10h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                    </div>
                                                    <p class="mt-4 text-sm font-extrabold text-slate-700">Belum ada foto galeri untuk peristiwa ini</p>
                                                    <p class="mt-1 text-xs font-semibold text-slate-500">Tambahkan dokumentasi di galeri agar infografis publik lebih visual.</p>
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>

                                <div class="lg:col-span-12">
                                    <div class="relative bg-white rounded-3xl border border-slate-100 overflow-hidden">
                                        <div class="px-7 py-6 border-b border-slate-100">
                                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Ringkasan</p>
                                            <p class="mt-1 text-sm text-slate-600 font-semibold">Angka utama dari peristiwa yang diarsipkan.</p>
                                        </div>
                                        <div class="p-7 space-y-5">
                                            <div class="flex items-center justify-between gap-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-10 h-10 rounded-2xl bg-amber-50 border border-amber-100 flex items-center justify-center">
                                                        <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-5-5H5a2 2 0 01-2-2V7a2 2 0 012-2h14a2 2 0 012 2v6a2 2 0 01-2 2h-3l-5 5z"/></svg>
                                                    </div>
                                                    <div>
                                                        <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Permintaan</p>
                                                        <p class="text-3xl font-extrabold text-slate-900">{{ (int) $infografisSummary['totalRequests'] }}</p>
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <p class="text-xs font-extrabold text-emerald-700 uppercase tracking-widest">Approved</p>
                                                    <p class="text-2xl font-extrabold text-emerald-800">{{ (int) $infografisSummary['approvedRequests'] }}</p>
                                                    <p class="mt-1 text-xs font-extrabold text-rose-700 uppercase tracking-widest">Rejected</p>
                                                    <p class="text-2xl font-extrabold text-rose-800">{{ (int) $infografisSummary['rejectedRequests'] }}</p>
                                                </div>
                                            </div>

                                            <div class="h-px bg-slate-100"></div>

                                            <div class="grid grid-cols-2 gap-4">
                                                <div class="rounded-3xl bg-blue-50 border border-blue-100 p-5">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div>
                                                            <p class="text-[10px] font-extrabold text-blue-700 uppercase tracking-widest">Masuk</p>
                                                            <p class="mt-2 text-3xl font-extrabold text-blue-900">{{ (int) $infografisSummary['totalMasuk'] }}</p>
                                                        </div>
                                                        <svg class="w-7 h-7 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                                    </div>
                                                </div>
                                                <div class="rounded-3xl bg-slate-50 border border-slate-100 p-5">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div>
                                                            <p class="text-[10px] font-extrabold text-slate-500 uppercase tracking-widest">Keluar</p>
                                                            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ (int) $infografisSummary['totalKeluar'] }}</p>
                                                        </div>
                                                        <svg class="w-7 h-7 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                                                    </div>
                                                </div>
                                                <div class="rounded-3xl bg-indigo-50 border border-indigo-100 p-5 col-span-2">
                                                    <div class="flex items-center justify-between gap-4">
                                                        <div>
                                                            <p class="text-[10px] font-extrabold text-indigo-700 uppercase tracking-widest">Sisa Logistik</p>
                                                            <p class="mt-2 text-4xl font-extrabold text-indigo-900">{{ (int) $infografisSummary['totalSisaQty'] }}</p>
                                                        </div>
                                                        <div class="text-right">
                                                            <p class="text-[10px] font-extrabold text-teal-700 uppercase tracking-widest">Penerima Manfaat</p>
                                                            <p class="mt-2 text-3xl font-extrabold text-teal-900">{{ (int) $infografisSummary['totalPenerimaManfaat'] }}</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="lg:col-span-12 space-y-6">
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div class="rounded-3xl bg-[#FFF0E3] border border-[#F6D9C5] p-6 min-h-[160px]">
                                            <p class="text-[10px] font-extrabold text-[#C2410C] uppercase tracking-widest">Penerima Manfaat</p>
                                            <p class="mt-2 text-4xl font-extrabold text-slate-900">{{ (int) $infografisSummary['totalPenerimaManfaat'] }}</p>
                                            <p class="mt-2 text-xs font-semibold text-slate-600">Diambil dari permintaan bantuan yang berstatus approved.</p>
                                        </div>
                                        <div class="rounded-3xl bg-[#E9F2FF] border border-[#CFE3FF] p-6 min-h-[160px]">
                                            <p class="text-[10px] font-extrabold text-[#1E66FF] uppercase tracking-widest">Total Donatur</p>
                                            <p class="mt-2 text-4xl font-extrabold text-slate-900">{{ (int) $infografisSummary['totalDonatur'] }}</p>
                                            <p class="mt-2 text-xs font-semibold text-slate-600">Jumlah donatur unik yang tercatat pada logistik masuk.</p>
                                        </div>
                                        <div class="rounded-3xl bg-[#ECFDF5] border border-[#C7F5DD] p-6 min-h-[160px]">
                                            <p class="text-[10px] font-extrabold text-emerald-700 uppercase tracking-widest">Status Arsip</p>
                                            <p class="mt-2 text-2xl font-extrabold text-slate-900">Selesai</p>
                                            <p class="mt-2 text-xs font-semibold text-slate-600">Peristiwa telah diarsipkan pada {{ $infografisEvent['updated_at'] ?: '-' }}.</p>
                                        </div>
                                    </div>

                                    <div class="relative bg-white rounded-3xl border border-slate-100 overflow-hidden">
                                        <div class="px-7 py-6 border-b border-slate-100 flex items-center justify-between gap-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center">
                                                    <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-10V6m0 12v-2m9-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                </div>
                                                <div>
                                                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Peta Logistik & Donasi</p>
                                                    <p class="text-sm font-semibold text-slate-600">Ringkasan visual barang dan dukungan donatur.</p>
                                                </div>
                                            </div>
                                            <div class="rounded-2xl bg-slate-50 border border-slate-100 px-4 py-3">
                                                <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Lokasi</p>
                                                <p class="mt-1 text-xs font-extrabold text-slate-700">{{ $infografisEvent['location'] ?: '-' }}</p>
                                            </div>
                                        </div>
                                        <div class="p-7">
                                            <div class="rounded-[2rem] bg-gradient-to-br from-[#FFF9F2] via-[#FFF6ED] to-[#FDF2E7] border border-[#F2DEC8] p-6">
                                                <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
                                                    <div>
                                                        <p class="text-[10px] font-extrabold text-[#9A3412] uppercase tracking-[0.28em]">Infografis Logistik</p>
                                                        <h4 class="mt-2 text-2xl font-extrabold text-slate-900 leading-tight">Penyajian barang bantuan secara ringkas dan visual</h4>
                                                        <p class="mt-2 text-sm font-semibold text-slate-600 max-w-2xl">Nama barang ditampilkan dalam format kolom seperti poster infografis agar publik lebih cepat memahami jenis bantuan yang masuk, tersalurkan, dan masih tersedia.</p>
                                                    </div>
                                                    <div class="flex items-center gap-3">
                                                        <div class="rounded-2xl bg-white/90 border border-[#F2DEC8] px-4 py-3 shadow-sm">
                                                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Update</p>
                                                            <p class="mt-1 text-xs font-extrabold text-slate-700">{{ $infografisEvent['updated_at'] ?: '-' }}</p>
                                                        </div>
                                                        <div class="rounded-2xl bg-white/90 border border-[#F2DEC8] px-4 py-3 shadow-sm">
                                                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Donatur</p>
                                                            <p class="mt-1 text-xs font-extrabold text-slate-700">{{ (int) $infografisSummary['totalDonatur'] }} pihak</p>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="mt-6 grid grid-cols-1 lg:grid-cols-4 gap-4">
                                                    <div class="rounded-[1.75rem] bg-white/80 border border-[#F2DEC8] p-5 shadow-sm min-h-[460px]">
                                                        <div class="flex items-center justify-between gap-3">
                                                            <p class="text-sm font-extrabold text-slate-900">Donatur Pendukung</p>
                                                            <svg class="w-5 h-5 text-[#C2410C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c1.657 0 3-1.343 3-3S13.657 2 12 2 9 3.343 9 5s1.343 3 3 3zm0 0c-3.866 0-7 2.239-7 5v3h14v-3c0-2.761-3.134-5-7-5z"/></svg>
                                                        </div>
                                                        <div class="mt-4 space-y-3">
                                                            @forelse(array_slice($infografisDonasi, 0, 6) as $row)
                                                                <div class="flex items-start gap-3">
                                                                    <div class="mt-1 w-2.5 h-2.5 rounded-full bg-[#F97316] shrink-0"></div>
                                                                    <p class="text-sm font-bold text-slate-700 leading-6">{{ $row['nama_donatur'] }}</p>
                                                                </div>
                                                            @empty
                                                                <p class="text-sm text-slate-600 font-semibold">Belum ada data donatur.</p>
                                                            @endforelse
                                                        </div>
                                                    </div>

                                                    <div class="lg:col-span-3 grid grid-cols-1 md:grid-cols-3 gap-4">
                                                        <div class="relative rounded-[1.75rem] bg-white/90 border border-[#CFE3FF] p-5 shadow-sm overflow-hidden min-h-[460px]">
                                                            <div class="absolute top-0 left-10 bottom-0 border-l-2 border-dashed border-[#BFDBFE]"></div>
                                                            <div class="relative">
                                                                <div class="inline-flex items-center rounded-full bg-[#DCEBFF] px-4 py-2 text-sm font-extrabold text-[#1E3A8A] shadow-sm">
                                                                    Barang Masuk
                                                                </div>
                                                                <div class="mt-5 space-y-4">
                                                                    @forelse($infografisBarangMasuk as $namaBarang)
                                                                        <div class="flex items-start gap-3">
                                                                            <div class="relative z-10 mt-1 w-5 h-5 rounded-full bg-[#1E66FF] border-4 border-[#EAF3FF] shrink-0"></div>
                                                                            <div>
                                                                                <p class="text-sm font-extrabold text-slate-900 leading-6">{{ $namaBarang }}</p>
                                                                                <p class="text-xs font-semibold text-slate-500">Masuk ke gudang bantuan</p>
                                                                            </div>
                                                                        </div>
                                                                    @empty
                                                                        <p class="text-sm text-slate-600 font-semibold">Belum ada barang masuk.</p>
                                                                    @endforelse
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="relative rounded-[1.75rem] bg-white/90 border border-slate-200 p-5 shadow-sm overflow-hidden min-h-[460px]">
                                                            <div class="absolute top-0 left-10 bottom-0 border-l-2 border-dashed border-slate-300"></div>
                                                            <div class="relative">
                                                                <div class="inline-flex items-center rounded-full bg-slate-200 px-4 py-2 text-sm font-extrabold text-slate-800 shadow-sm">
                                                                    Barang Tersalurkan
                                                                </div>
                                                                <div class="mt-5 space-y-4">
                                                                    @forelse($infografisBarangKeluar as $namaBarang)
                                                                        <div class="flex items-start gap-3">
                                                                            <div class="relative z-10 mt-1 w-5 h-5 rounded-full bg-slate-700 border-4 border-slate-100 shrink-0"></div>
                                                                            <div>
                                                                                <p class="text-sm font-extrabold text-slate-900 leading-6">{{ $namaBarang }}</p>
                                                                                <p class="text-xs font-semibold text-slate-500">Sudah disalurkan ke penerima</p>
                                                                            </div>
                                                                        </div>
                                                                    @empty
                                                                        <p class="text-sm text-slate-600 font-semibold">Belum ada barang tersalurkan.</p>
                                                                    @endforelse
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="relative rounded-[1.75rem] bg-white/90 border border-[#CFF4E1] p-5 shadow-sm overflow-hidden min-h-[460px]">
                                                            <div class="absolute top-0 left-10 bottom-0 border-l-2 border-dashed border-[#A7F3D0]"></div>
                                                            <div class="relative">
                                                                <div class="inline-flex items-center rounded-full bg-[#DCFCE7] px-4 py-2 text-sm font-extrabold text-emerald-800 shadow-sm">
                                                                    Barang Tersedia
                                                                </div>
                                                                <div class="mt-5 space-y-4">
                                                                    @forelse($infografisBarangTersisa as $namaBarang)
                                                                        <div class="flex items-start gap-3">
                                                                            <div class="relative z-10 mt-1 w-5 h-5 rounded-full bg-emerald-600 border-4 border-[#ECFDF5] shrink-0"></div>
                                                                            <div>
                                                                                <p class="text-sm font-extrabold text-slate-900 leading-6">{{ $namaBarang }}</p>
                                                                                <p class="text-xs font-semibold text-slate-500">Masih tersedia dalam stok bantuan</p>
                                                                            </div>
                                                                        </div>
                                                                    @empty
                                                                        <p class="text-sm text-slate-600 font-semibold">Belum ada barang yang tersisa.</p>
                                                                    @endforelse
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-7 py-5 border-t border-slate-100 bg-white/70 backdrop-blur flex items-center justify-end gap-2">
                            <a href="/history-bencana/{{ (int) $infografisEvent['id'] }}" class="px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-900 text-sm font-extrabold transition-colors">
                                Lihat Detail
                            </a>
                            <button type="button" wire:click="closeInfografis" class="px-4 py-2.5 rounded-xl bg-[#1E66FF] hover:bg-[#1A57DB] text-white text-sm font-extrabold transition-colors">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </main>

    <footer class="bg-[#233876] text-white">
        <div class="border-t border-white/10">
            <div class="max-w-[1280px] mx-auto px-6 lg:px-12 py-6 text-blue-100/80 text-sm font-semibold flex flex-col md:flex-row items-center justify-between gap-3">
                <p>&copy; {{ date('Y') }} MDMC DIY</p>
                <p>Ramah difabel tunarungu • Visual-first</p>
            </div>
        </div>
    </footer>
</div>
