<?php

use App\Models\BantuanRequest;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BarangRusak;
use App\Models\DisasterEvent;
use Livewire\Component;

new class extends Component
{
    public $event;

    public function mount($id): void
    {
        $event = DisasterEvent::findOrFail((int) $id);
        if ($event->status !== 'archived') {
            abort(404);
        }
        $this->event = $event;
    }

    public function with(): array
    {
        $event = $this->event;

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

        $totalRusakQty = (int) BarangRusak::query()
            ->where('disaster_event_id', $event->id)
            ->sum('jumlah_rusak');

        $rusakList = BarangRusak::query()
            ->where('barang_rusaks.disaster_event_id', $event->id)
            ->leftJoin('barangs', 'barangs.id', '=', 'barang_rusaks.barang_id')
            ->leftJoin('satuan', 'satuan.id', '=', 'barangs.satuan_id')
            ->leftJoin('users', 'users.id', '=', 'barang_rusaks.user_id')
            ->selectRaw('barang_rusaks.tanggal_rusak as tanggal_rusak')
            ->selectRaw('COALESCE(barangs.nama_barang, "Barang") as nama_barang')
            ->selectRaw('COALESCE(satuan.nama_satuan, "Unit") as nama_satuan')
            ->selectRaw('barang_rusaks.kategori as kategori')
            ->selectRaw('barang_rusaks.jumlah_rusak as jumlah_rusak')
            ->selectRaw('barang_rusaks.keterangan as keterangan')
            ->selectRaw('COALESCE(users.name, "Sistem") as nama_user')
            ->orderByDesc('barang_rusaks.tanggal_rusak')
            ->orderByDesc('barang_rusaks.id')
            ->get();

        $donationRecap = BarangMasuk::query()
            ->where('barang_masuks.disaster_event_id', $event->id)
            ->leftJoin('suppliers', 'suppliers.id', '=', 'barang_masuks.supplier_id')
            ->selectRaw('COALESCE(suppliers.nama_supplier, "Donatur Umum") as nama_donatur')
            ->selectRaw('COUNT(barang_masuks.id) as total_transaksi')
            ->selectRaw('SUM(barang_masuks.jumlah_masuk) as total_logistik')
            ->groupByRaw('COALESCE(suppliers.nama_supplier, "Donatur Umum")')
            ->orderByDesc('total_logistik')
            ->get();

        return [
            'totalRequests' => BantuanRequest::where('disaster_event_id', $event->id)->count(),
            'approvedRequests' => BantuanRequest::where('disaster_event_id', $event->id)->where('status', 'approved')->count(),
            'rejectedRequests' => BantuanRequest::where('disaster_event_id', $event->id)->where('status', 'rejected')->count(),
            'totalMasuk' => (int) ($event->barangMasuks()->sum('jumlah_masuk') ?? 0),
            'totalKeluar' => (int) ($event->barangKeluars()->sum('jumlah_keluar') ?? 0),
            'totalPenerimaManfaat' => (int) ($approvedRequestQuery->sum('jumlah_korban') ?? 0),
            'totalDonatur' => (int) ($event->barangMasuks()->distinct('supplier_id')->whereNotNull('supplier_id')->count('supplier_id') ?? 0),
            'donationRecap' => $donationRecap,
            'masukByBarang' => $masukByBarang,
            'keluarByBarang' => $keluarByBarang,
            'rusakByBarang' => $rusakByBarang,
            'rusakList' => $rusakList,
            'sisaByBarang' => $sisaByBarang,
            'totalSisaQty' => (int) $sisaByBarang->sum('sisa'),
            'totalRusakQty' => $totalRusakQty,
        ];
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
            <a href="/history-bencana" class="inline-flex items-center gap-2 text-blue-100/80 hover:text-white font-extrabold text-xs uppercase tracking-widest">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Kembali ke History
            </a>
            <h1 class="mt-4 text-3xl lg:text-4xl font-extrabold text-white">{{ $event->name }}</h1>
            <p class="text-blue-100/90 mt-3 font-semibold">{{ $event->location ?: '-' }}</p>
        </div>
    </header>

    <main class="px-6 lg:px-12 py-10">
        <div id="infografis" class="max-w-[1280px] mx-auto space-y-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-8 gap-4">
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6">
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Permintaan</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ (int) $totalRequests }}</p>
                </div>
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6">
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Approved</p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-700">{{ (int) $approvedRequests }}</p>
                </div>
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6">
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Rejected</p>
                    <p class="mt-2 text-3xl font-extrabold text-rose-700">{{ (int) $rejectedRequests }}</p>
                </div>
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6">
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Distribusi Masuk</p>
                    <p class="mt-2 text-3xl font-extrabold text-blue-700">{{ (int) $totalMasuk }}</p>
                </div>
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6">
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Distribusi Keluar</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ (int) $totalKeluar }}</p>
                </div>
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6">
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Rusak/Expired</p>
                    <p class="mt-2 text-3xl font-extrabold text-orange-700">{{ (int) $totalRusakQty }}</p>
                </div>
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6">
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Penerima Manfaat</p>
                    <p class="mt-2 text-3xl font-extrabold text-teal-700">{{ (int) $totalPenerimaManfaat }}</p>
                </div>
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6">
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Sisa Logistik</p>
                    <p class="mt-2 text-3xl font-extrabold text-indigo-700">{{ (int) $totalSisaQty }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8 lg:col-span-1">
                    <h2 class="text-lg font-extrabold text-slate-900">Histori Bencana</h2>
                    <div class="mt-5 space-y-4 text-sm">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-semibold">Nama Peristiwa</span>
                            <span class="text-right font-extrabold text-slate-900">{{ $event->name }}</span>
                        </div>
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-semibold">Lokasi</span>
                            <span class="text-right font-extrabold text-slate-900">{{ $event->location ?: '-' }}</span>
                        </div>
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-semibold">Warga Terdampak</span>
                            <span class="text-right font-extrabold text-slate-900">{{ (int) ($event->affected_people ?? 0) }}</span>
                        </div>
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-semibold">Rumah Terdampak</span>
                            <span class="text-right font-extrabold text-slate-900">{{ (int) ($event->affected_houses ?? 0) }}</span>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <span class="text-slate-500 font-semibold">Diarsipkan</span>
                            <span class="text-right font-extrabold text-slate-900">{{ optional($event->updated_at)->format('d M Y H:i') ?: '-' }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8 lg:col-span-2">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">Rekapitulasi Donasi</h2>
                            <p class="text-sm text-slate-500 mt-1">Ringkasan donasi logistik yang masuk ke peristiwa ini.</p>
                        </div>
                        <div class="inline-flex items-center rounded-2xl bg-slate-50 border border-slate-100 px-4 py-3">
                            <div>
                                <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Total Donatur</p>
                                <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ (int) $totalDonatur }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-xs font-extrabold">
                                <tr>
                                    <th class="px-4 py-3">Donatur</th>
                                    <th class="px-4 py-3 text-right">Transaksi</th>
                                    <th class="px-4 py-3 text-right">Total Donasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($donationRecap as $donasi)
                                    <tr>
                                        <td class="px-4 py-4 font-extrabold text-slate-900">{{ $donasi->nama_donatur }}</td>
                                        <td class="px-4 py-4 text-right font-semibold text-slate-600">{{ (int) $donasi->total_transaksi }}</td>
                                        <td class="px-4 py-4 text-right font-extrabold text-blue-700">{{ (int) $donasi->total_logistik }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-10 text-center text-slate-500 font-semibold">Belum ada data donasi untuk peristiwa ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-8 border-b border-slate-100">
                        <h2 class="text-lg font-extrabold text-slate-900">Total Logistik Masuk</h2>
                        <p class="text-sm text-slate-500 mt-1">Diklasifikasikan secara fisik per barang dan satuan.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-xs font-extrabold">
                                <tr>
                                    <th class="px-6 py-4">Barang</th>
                                    <th class="px-6 py-4">Satuan</th>
                                    <th class="px-6 py-4 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($masukByBarang as $item)
                                    <tr>
                                        <td class="px-6 py-4 font-extrabold text-slate-900">{{ $item->nama_barang }}</td>
                                        <td class="px-6 py-4 text-slate-600 font-semibold">{{ $item->nama_satuan }}</td>
                                        <td class="px-6 py-4 text-right font-extrabold text-blue-700">{{ (int) $item->total }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-6 py-10 text-center text-slate-500 font-semibold">Belum ada data logistik masuk.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-8 border-b border-slate-100">
                        <h2 class="text-lg font-extrabold text-slate-900">Total Logistik Keluar</h2>
                        <p class="text-sm text-slate-500 mt-1">Diklasifikasikan secara fisik per barang dan satuan.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-xs font-extrabold">
                                <tr>
                                    <th class="px-6 py-4">Barang</th>
                                    <th class="px-6 py-4">Satuan</th>
                                    <th class="px-6 py-4 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($keluarByBarang as $item)
                                    <tr>
                                        <td class="px-6 py-4 font-extrabold text-slate-900">{{ $item->nama_barang }}</td>
                                        <td class="px-6 py-4 text-slate-600 font-semibold">{{ $item->nama_satuan }}</td>
                                        <td class="px-6 py-4 text-right font-extrabold text-slate-900">{{ (int) $item->total }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-6 py-10 text-center text-slate-500 font-semibold">Belum ada data logistik keluar.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="p-8 border-b border-slate-100">
                    <h2 class="text-lg font-extrabold text-slate-900">Sisa Logistik</h2>
                    <p class="text-sm text-slate-500 mt-1">Sisa dihitung dari total masuk dikurangi total keluar dan barang rusak/expired.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-xs font-extrabold">
                            <tr>
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4">Satuan</th>
                                <th class="px-6 py-4 text-right">Sisa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($sisaByBarang as $item)
                                <tr>
                                    <td class="px-6 py-4 font-extrabold text-slate-900">{{ $item['nama_barang'] }}</td>
                                    <td class="px-6 py-4 text-slate-600 font-semibold">{{ $item['nama_satuan'] }}</td>
                                    <td class="px-6 py-4 text-right font-extrabold text-indigo-700">{{ (int) $item['sisa'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-slate-500 font-semibold">Belum ada data sisa logistik.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="p-8 border-b border-slate-100">
                    <h2 class="text-lg font-extrabold text-slate-900">Total Barang Rusak/Expired</h2>
                    <p class="text-sm text-slate-500 mt-1">Rekapitulasi barang yang dicatat sebagai rusak, expired, hilang, atau lainnya selama peristiwa.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-xs font-extrabold">
                            <tr>
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4">Satuan</th>
                                <th class="px-6 py-4 text-right">Total Rusak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($rusakByBarang as $item)
                                <tr>
                                    <td class="px-6 py-4 font-extrabold text-slate-900">{{ $item->nama_barang }}</td>
                                    <td class="px-6 py-4 text-slate-600 font-semibold">{{ $item->nama_satuan }}</td>
                                    <td class="px-6 py-4 text-right font-extrabold text-orange-700">{{ (int) $item->total }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-slate-500 font-semibold">Belum ada data barang rusak untuk peristiwa ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="p-8 border-b border-slate-100">
                    <h2 class="text-lg font-extrabold text-slate-900">Daftar Logistik Rusak</h2>
                    <p class="text-sm text-slate-500 mt-1">Detail transaksi pencatatan barang rusak, expired, hilang, dan lainnya beserta keterangan.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-xs font-extrabold">
                            <tr>
                                <th class="px-6 py-4">Tanggal</th>
                                <th class="px-6 py-4">Barang</th>
                                <th class="px-6 py-4">Kategori</th>
                                <th class="px-6 py-4">Jumlah</th>
                                <th class="px-6 py-4">Keterangan</th>
                                <th class="px-6 py-4">Dicatat Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($rusakList as $r)
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-slate-700">{{ \Carbon\Carbon::parse($r->tanggal_rusak)->format('d M Y') }}</td>
                                    <td class="px-6 py-4">
                                        <div class="font-extrabold text-slate-900">{{ $r->nama_barang }}</div>
                                        <div class="text-xs text-slate-500 font-semibold mt-0.5">Satuan: {{ $r->nama_satuan }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        @php
                                            $kategori = (string) $r->kategori;
                                            $badgeClass = match ($kategori) {
                                                'rusak' => 'bg-orange-50 text-orange-700 border border-orange-100',
                                                'expired' => 'bg-rose-50 text-rose-700 border border-rose-100',
                                                'hilang' => 'bg-amber-50 text-amber-700 border border-amber-100',
                                                'lainnya' => 'bg-slate-100 text-slate-700 border border-slate-200',
                                                default => 'bg-slate-100 text-slate-700 border border-slate-200',
                                            };
                                            $label = match ($kategori) {
                                                'rusak' => 'Rusak',
                                                'expired' => 'Expired',
                                                'hilang' => 'Hilang',
                                                'lainnya' => 'Lainnya',
                                                default => $kategori !== '' ? ucfirst($kategori) : '-',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-extrabold {{ $badgeClass }}">
                                            {{ $label }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-extrabold text-slate-900">{{ (int) $r->jumlah_rusak }} {{ $r->nama_satuan }}</td>
                                    <td class="px-6 py-4 text-slate-600 font-semibold max-w-xs">
                                        {{ $r->keterangan ?: '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-700 font-semibold">{{ $r->nama_user }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-slate-500 font-semibold">Belum ada catatan logistik rusak untuk peristiwa ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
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
