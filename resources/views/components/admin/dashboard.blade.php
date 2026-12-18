<?php

use Livewire\Component;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use App\Models\BarangRusak;
use App\Models\DisasterEvent;
use App\Models\Kebutuhan;
use App\Models\BantuanRequest;
use App\Models\Supplier;
use App\Models\User;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    protected $listeners = [
        'disaster-event-changed' => '$refresh',
    ];

    private function currentEventId(): ?int
    {
        $selected = session('admin_disaster_event_id');
        if ($selected) {
            return (int) $selected;
        }

        return DisasterEvent::active()->value('id') ?: DisasterEvent::orderByDesc('id')->value('id');
    }

    public function with()
    {
        $eventId = $this->currentEventId();
        if ($eventId) {
            try {
                Barang::recalculateStockForEvent((int) $eventId);
            } catch (\Throwable $e) {
            }
        }

        $masukQuery = $eventId ? BarangMasuk::query()->where('disaster_event_id', $eventId) : BarangMasuk::query()->whereRaw('1=0');
        $keluarQuery = $eventId ? BarangKeluar::query()->where('disaster_event_id', $eventId) : BarangKeluar::query()->whereRaw('1=0');
        $kebutuhanQuery = $eventId ? Kebutuhan::query()->where('disaster_event_id', $eventId) : Kebutuhan::query()->whereRaw('1=0');
        $requestQuery = $eventId ? BantuanRequest::query()->where('disaster_event_id', $eventId) : BantuanRequest::query()->whereRaw('1=0');
        $rusakQuery = $eventId ? BarangRusak::query()->where('disaster_event_id', $eventId) : BarangRusak::query()->whereRaw('1=0');

        $pivotQuery = $eventId
            ? DB::table('event_barang_stok')->where('disaster_event_id', (int) $eventId)
            : DB::table('event_barang_stok')->whereRaw('1=0');

        $totalMasukQty = (int) $masukQuery->sum('jumlah_masuk');
        $totalKeluarQty = (int) $keluarQuery->sum('jumlah_keluar');
        $totalRusakQty = (int) $rusakQuery->sum('jumlah_rusak');
        $stokMinimumCount = (int) $pivotQuery->clone()->where('sisa_stok', '<=', 5)->count();

        $kebutuhanMenungguCount = (int) $kebutuhanQuery->clone()->where('status', 0)->count();
        $kebutuhanTerpenuhiCount = (int) $kebutuhanQuery->clone()->where('status', 1)->count();

        $permintaanPendingCount = (int) $requestQuery->clone()->where('status', 'pending')->count();
        $permintaanApprovedCount = (int) $requestQuery->clone()->where('status', 'approved')->count();

        $totalPenerimaManfaat = (int) $requestQuery->clone()->where('status', 'approved')->sum('jumlah_korban');

        $rusakByCategory = $rusakQuery->clone()->select('kategori', DB::raw('SUM(jumlah_rusak) as total'))->groupBy('kategori')->orderBy('total', 'desc')->get();

        $totalDefisit = 0;
        if ($eventId) {
            $def = DB::table('kebutuhans')
                ->leftJoin('event_barang_stok', function ($join) use ($eventId) {
                    $join->on('event_barang_stok.barang_id', '=', 'kebutuhans.barang_id')
                        ->where('event_barang_stok.disaster_event_id', '=', (int) $eventId);
                })
                ->where('kebutuhans.disaster_event_id', (int) $eventId)
                ->selectRaw('COALESCE(SUM(GREATEST(kebutuhans.butuh_barang - COALESCE(event_barang_stok.sisa_stok, 0), 0)), 0) AS defisit')
                ->value('defisit');
            $totalDefisit = (int) ($def ?? 0);
        }

        $totalBarangCount = $eventId ? (int) Barang::count() : 0;
        $totalStok = (int) $pivotQuery->sum('sisa_stok');

        $topStok = $eventId
            ? DB::table('event_barang_stok')
                ->join('barangs', 'barangs.id', '=', 'event_barang_stok.barang_id')
                ->where('event_barang_stok.disaster_event_id', (int) $eventId)
                ->select('barangs.id', 'barangs.nama_barang', 'event_barang_stok.sisa_stok AS stok')
                ->orderByDesc('sisa_stok')
                ->take(5)
                ->get()
            : collect();

        $stokMinimum = $eventId
            ? DB::table('event_barang_stok')
                ->join('barangs', 'barangs.id', '=', 'event_barang_stok.barang_id')
                ->where('event_barang_stok.disaster_event_id', (int) $eventId)
                ->where('event_barang_stok.sisa_stok', '<=', 5)
                ->select('barangs.id', 'barangs.nama_barang', 'event_barang_stok.sisa_stok AS stok')
                ->orderBy('sisa_stok')
                ->take(5)
                ->get()
            : collect();

        $urgentKebutuhan = $eventId
            ? Kebutuhan::query()
                ->where('kebutuhans.disaster_event_id', (int) $eventId)
                ->where('kebutuhans.status', 0)
                ->leftJoin('event_barang_stok', function ($join) use ($eventId) {
                    $join->on('event_barang_stok.barang_id', '=', 'kebutuhans.barang_id')
                        ->where('event_barang_stok.disaster_event_id', '=', (int) $eventId);
                })
                ->select('kebutuhans.*')
                ->selectRaw('COALESCE(event_barang_stok.sisa_stok, 0) AS stok_barang')
                ->selectRaw('GREATEST(kebutuhans.butuh_barang - COALESCE(event_barang_stok.sisa_stok, 0), 0) AS defisit')
                ->orderByDesc('defisit')
                ->orderByDesc('kebutuhans.butuh_barang')
                ->take(5)
                ->get()
            : collect();

        return [
            'activeEvent' => $eventId ? DisasterEvent::find($eventId) : null,
            'totalBarang' => $totalBarangCount,
            'totalDonatur' => (int) Supplier::query()->where('disaster_event_id', (int) $eventId)->count(),
            'totalStok' => $totalStok,
            'totalUser' => User::count(),
            'totalMasukQty' => $totalMasukQty,
            'totalKeluarQty' => $totalKeluarQty,
            'stokMinimumCount' => $stokMinimumCount,
            'totalDefisit' => $totalDefisit,
            'kebutuhanMenungguCount' => $kebutuhanMenungguCount,
            'kebutuhanTerpenuhiCount' => $kebutuhanTerpenuhiCount,
            'permintaanPendingCount' => $permintaanPendingCount,
            'permintaanApprovedCount' => $permintaanApprovedCount,
            'topStok' => $topStok,
            'urgentKebutuhan' => $urgentKebutuhan,
            'recentRequests' => $requestQuery->clone()->where('status', 'pending')->latest()->take(5)->get(),
            'recentMasuk' => $masukQuery->with(['barang', 'supplier'])->latest()->take(5)->get(),
            'recentKeluar' => $keluarQuery->with(['barang', 'lokasi'])->latest()->take(5)->get(),
            'stokMinimum' => $stokMinimum,

            'inOutChart' => $this->getInOutChartData(),
            'donutData' => [
                'masuk' => $totalMasukQty,
                'keluar' => $totalKeluarQty,
            ],
            'kebutuhanDonut' => [
                'menunggu' => $kebutuhanMenungguCount,
                'terpenuhi' => $kebutuhanTerpenuhiCount,
            ],
            'permintaanDonut' => [
                'pending' => $permintaanPendingCount,
                'approved' => $permintaanApprovedCount,
            ],
            'totalRusakQty' => $totalRusakQty,
            'totalPenerimaManfaat' => $totalPenerimaManfaat,
            'rusakByCategory' => $rusakByCategory,
            'recentRusak' => $rusakQuery->with(['barang'])->latest()->take(5)->get(),
        ];
    }

    private function getInOutChartData(): array
    {
        $eventId = $this->currentEventId();
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $masuk = [];
        $keluar = [];
        for ($i = 1; $i <= 12; $i++) {
            $masuk[] = (int) BarangMasuk::query()
                ->where('disaster_event_id', $eventId)
                ->whereYear('tanggal_masuk', date('Y'))
                ->whereMonth('tanggal_masuk', $i)
                ->sum('jumlah_masuk');

            $keluar[] = (int) BarangKeluar::query()
                ->where('disaster_event_id', $eventId)
                ->whereYear('tanggal_keluar', date('Y'))
                ->whereMonth('tanggal_keluar', $i)
                ->sum('jumlah_keluar');
        }
        return ['labels' => $months, 'masuk' => $masuk, 'keluar' => $keluar];
    }

    #[On('echo:logistik,BarangAdded')]
    public function notifyBarangAdded($event)
    {
        $this->dispatch('show-visual-alert', [
            'title' => 'Logistik Baru!',
            'message' => 'Barang ' . $event['nama_barang'] . ' telah ditambahkan.',
            'type' => 'success'
        ]);
    }
};
?>

<div x-data="{ 
        visualAlert: null, 
        showFlash: false
    }" 
    x-on:show-visual-alert.window="
        visualAlert = $event.detail;
        if(localStorage.getItem('visual-mode') === 'true') {
            showFlash = true;
            setTimeout(() => showFlash = false, 500);
        }
        setTimeout(() => visualAlert = null, 5000);
    "
    class="space-y-8 relative">
    
    <!-- Accessibility Flash Overlay -->
    <div x-show="showFlash" 
        x-transition:enter="transition opacity-0 duration-100"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-30"
        x-transition:leave="transition opacity-30 duration-300"
        x-transition:leave-start="opacity-30"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-yellow-400 z-[9999] pointer-events-none" 
        style="display: none;"></div>

    <!-- Visual Notification Toast -->
    <div x-show="visualAlert" 
        x-transition:enter="transition transform ease-out duration-300"
        x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
        x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed top-20 right-8 z-50 w-full max-w-sm bg-white rounded-2xl shadow-2xl border-l-4 border-green-500 p-4"
        style="display: none;">
        <div class="flex items-start gap-3">
            <div class="bg-green-100 p-2 rounded-lg text-green-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="flex-1">
                <h4 class="font-bold text-slate-900" x-text="visualAlert?.title"></h4>
                <p class="text-sm text-slate-600" x-text="visualAlert?.message"></p>
            </div>
            <button @click="visualAlert = null" class="text-slate-400 hover:text-slate-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
            <p class="text-slate-500">Ringkasan operasional logistik MDMC DIY.</p>
            @if($activeEvent)
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-2">Peristiwa: {{ $activeEvent->name }}</p>
            @else
                <p class="text-xs font-bold text-amber-600 uppercase tracking-widest mt-2">Belum ada peristiwa bencana. Buat peristiwa untuk mulai input data.</p>
            @endif
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Total Barang -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-blue-600"></div>
            <div>
                <p class="text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-1">Total Data Logistik</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $totalBarang }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-blue-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                </svg>
            </div>
        </div>

        <!-- Data Donatur -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-emerald-500"></div>
            <div>
                <p class="text-[10px] font-bold text-emerald-500 uppercase tracking-wider mb-1">Data Donatur</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $totalDonatur }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-emerald-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
        </div>

        <!-- Total Stok -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-cyan-500"></div>
            <div>
                <p class="text-[10px] font-bold text-cyan-500 uppercase tracking-wider mb-1">Total Stok Logistik</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $totalStok }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-cyan-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
        </div>

        <!-- Total User -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-amber-500"></div>
            <div>
                <p class="text-[10px] font-bold text-amber-500 uppercase tracking-wider mb-1">Total User</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $totalUser }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-amber-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-emerald-600"></div>
            <div>
                <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider mb-1">Total Masuk (Qty)</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $totalMasukQty }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-emerald-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2a1 1 0 011 1v10.586l3.293-3.293a1 1 0 011.414 1.414l-5 5a1 1 0 01-1.414 0l-5-5a1 1 0 011.414-1.414L11 13.586V3a1 1 0 011-1zM4 20a2 2 0 002 2h12a2 2 0 002-2v-2H4v2z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-red-500"></div>
            <div>
                <p class="text-[10px] font-bold text-red-500 uppercase tracking-wider mb-1">Total Keluar (Qty)</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $totalKeluarQty }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-red-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 22a1 1 0 01-1-1V10.414L7.707 13.707a1 1 0 01-1.414-1.414l5-5a1 1 0 011.414 0l5 5a1 1 0 01-1.414 1.414L13 10.414V21a1 1 0 01-1 1zM4 6h18V4H4v2z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-amber-600"></div>
            <div>
                <p class="text-[10px] font-bold text-amber-600 uppercase tracking-wider mb-1">Stok Minimum</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $stokMinimumCount }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-amber-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2a10 10 0 100 20 10 10 0 000-20zm1 14h-2v-2h2v2zm0-4h-2V6h2v6z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-orange-600"></div>
            <div>
                <p class="text-[10px] font-bold text-orange-600 uppercase tracking-wider mb-1">Kebutuhan Menunggu</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $kebutuhanMenungguCount }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-orange-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M7 2a1 1 0 00-1 1v18a1 1 0 001 1h10a1 1 0 001-1V7.414a1 1 0 00-.293-.707l-3.414-3.414A1 1 0 0013.586 3H7zm7 2.414L17.586 8H14a1 1 0 01-1-1V4.414z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-indigo-600"></div>
            <div>
                <p class="text-[10px] font-bold text-indigo-600 uppercase tracking-wider mb-1">Permintaan Pending</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $permintaanPendingCount }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-indigo-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2a10 10 0 00-7.07 17.07A10 10 0 1012 2zm1 11h4v2h-6V7h2v6z" />
                </svg>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-rose-600"></div>
            <div>
                <p class="text-[10px] font-bold text-rose-600 uppercase tracking-wider mb-1">Barang Rusak/Expired</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $totalRusakQty }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-rose-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center justify-between relative overflow-hidden group">
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-teal-600"></div>
            <div>
                <p class="text-[10px] font-bold text-teal-600 uppercase tracking-wider mb-1">Penerima Manfaat</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ $totalPenerimaManfaat }}</p>
            </div>
            <div class="bg-slate-50 p-3 rounded-xl text-slate-200 group-hover:text-teal-100 transition-colors">
                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div
        wire:key="dashboard-charts-{{ $activeEvent?->id ?? 'none' }}"
        x-data="{
            lineChart: null,
            donutChart: null,
            rusakChart: null,
            inOutChart: @js($inOutChart),
            donutData: @js($donutData),
            rusakData: @js($rusakByCategory),
            init() {
                this.renderCharts();
            },
            renderCharts() {
                if (!window.Chart) {
                    setTimeout(() => this.renderCharts(), 50);
                    return;
                }

                const lineCanvas = document.getElementById('lineChart');
                const donutCanvas = document.getElementById('donutChart');
                const rusakCanvas = document.getElementById('rusakChart');

                if (this.lineChart) {
                    this.lineChart.destroy();
                    this.lineChart = null;
                }
                if (this.donutChart) {
                    this.donutChart.destroy();
                    this.donutChart = null;
                }
                if (this.rusakChart) {
                    this.rusakChart.destroy();
                    this.rusakChart = null;
                }

                if (lineCanvas) {
                    this.lineChart = new Chart(lineCanvas, {
                        type: 'line',
                        data: {
                            labels: this.inOutChart.labels,
                            datasets: [
                                {
                                    label: 'Masuk (Qty)',
                                    data: this.inOutChart.masuk,
                                    borderColor: '#10b981',
                                    backgroundColor: 'rgba(16, 185, 129, 0.10)',
                                    fill: true,
                                    tension: 0.35,
                                    borderWidth: 3,
                                    pointRadius: 3,
                                    pointBackgroundColor: '#fff',
                                    pointBorderColor: '#10b981',
                                    pointBorderWidth: 2,
                                },
                                {
                                    label: 'Keluar (Qty)',
                                    data: this.inOutChart.keluar,
                                    borderColor: '#ef4444',
                                    backgroundColor: 'rgba(239, 68, 68, 0.10)',
                                    fill: true,
                                    tension: 0.35,
                                    borderWidth: 3,
                                    pointRadius: 3,
                                    pointBackgroundColor: '#fff',
                                    pointBorderColor: '#ef4444',
                                    pointBorderWidth: 2,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: true,
                                    labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle' },
                                },
                            },
                            scales: {
                                y: { beginAtZero: true, grid: { borderDash: [5, 5], color: '#f1f5f9' } },
                                x: { grid: { display: false } },
                            },
                        },
                    });
                }

                if (donutCanvas) {
                    this.donutChart = new Chart(donutCanvas, {
                        type: 'doughnut',
                        data: {
                            datasets: [{
                                data: [this.donutData.masuk, this.donutData.keluar],
                                backgroundColor: ['#2563eb', '#ef4444'],
                                borderWidth: 0,
                                hoverOffset: 10,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '75%',
                            plugins: { legend: { display: false } },
                        },
                    });
                }

                if (rusakCanvas) {
                    const categoryLabels = this.rusakData.map(item => item.kategori.charAt(0).toUpperCase() + item.kategori.slice(1));
                    const categoryData = this.rusakData.map(item => item.total);
                    const categoryColors = {
                        'rusak': '#ef4444',
                        'expired': '#f97316',
                        'hilang': '#eab308',
                        'lainnya': '#64748b'
                    };
                    
                    this.rusakChart = new Chart(rusakCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: categoryLabels,
                            datasets: [{
                                data: categoryData,
                                backgroundColor: this.rusakData.map(item => categoryColors[item.kategori] || '#64748b'),
                                borderWidth: 0,
                                hoverOffset: 10,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '75%',
                            plugins: { legend: { display: true, position: 'bottom' } },
                        },
                    });
                }
            },
        }"
        class="grid grid-cols-1 lg:grid-cols-3 gap-8"
    >
        <!-- Line Chart -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-50 bg-slate-50/50">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-slate-700 text-sm">Masuk vs Keluar (Qty) per Bulan — {{ date('Y') }}</h3>
                        <p class="text-xs text-slate-500 mt-1">Gunakan ini untuk melihat pola distribusi dan pasokan logistik.</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Saldo (Masuk-Keluar)</p>
                        <p class="text-lg font-extrabold text-slate-900">{{ (int) $totalMasukQty - (int) $totalKeluarQty }}</p>
                    </div>
                </div>
            </div>
            <div class="p-6 h-[340px]">
                <canvas id="lineChart" class="w-full h-full" wire:ignore></canvas>
            </div>
        </div>

        <!-- Donut Chart -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-50 bg-blue-600">
                <h3 class="font-bold text-white text-sm">Proporsi Masuk vs Keluar</h3>
            </div>
            <div class="p-6">
                <div class="h-[260px]">
                    <canvas id="donutChart" class="w-full h-full" wire:ignore></canvas>
                </div>
                <div class="mt-6 flex justify-center gap-6">
                    <div class="flex items-center gap-2">
                        <div class="w-3 h-3 rounded-full bg-blue-600"></div>
                        <span class="text-xs font-medium text-slate-500">Logistik Masuk</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-3 h-3 rounded-full bg-red-500"></div>
                        <span class="text-xs font-medium text-slate-500">Logistik Keluar</span>
                    </div>
                </div>
                <div class="mt-6 grid grid-cols-2 gap-3">
                    <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Masuk</p>
                        <p class="text-lg font-extrabold text-slate-900 mt-1">{{ $totalMasukQty }}</p>
                    </div>
                    <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Keluar</p>
                        <p class="text-lg font-extrabold text-slate-900 mt-1">{{ $totalKeluarQty }}</p>
                    </div>
                    <div class="bg-amber-50 border border-amber-100 rounded-2xl p-4 col-span-2">
                        <p class="text-[10px] font-bold text-amber-700 uppercase tracking-widest">Total Defisit Kebutuhan</p>
                        <p class="text-lg font-extrabold text-amber-900 mt-1">{{ $totalDefisit }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Barang Rusak & Penerima Manfaat -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Barang Rusak Chart -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-50 bg-slate-50/50">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-slate-700 text-sm">Barang Rusak / Expired per Kategori</h3>
                        <p class="text-xs text-slate-500 mt-1">Lacak barang yang tidak dapat didistribusikan.</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Rusak</p>
                        <p class="text-lg font-extrabold text-slate-900">{{ $totalRusakQty }}</p>
                    </div>
                </div>
            </div>
            <div class="p-6 h-[340px]">
                <canvas id="rusakChart" class="w-full h-full" wire:ignore></canvas>
            </div>
        </div>
        
        <!-- Penerima Manfaat -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-50 bg-teal-600">
                <h3 class="font-bold text-white text-sm">Penerima Manfaat</h3>
            </div>
            <div class="p-6">
                <div class="text-center">
                    <svg class="w-20 h-20 text-teal-200 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <p class="text-4xl font-extrabold text-slate-900">{{ $totalPenerimaManfaat }}</p>
                    <p class="text-sm text-slate-500 mt-2">Orang yang telah menerima bantuan</p>
                </div>
                
                <div class="mt-8 grid grid-cols-2 gap-3">
                    <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 text-center">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Disetujui</p>
                        <p class="text-lg font-extrabold text-slate-900 mt-1">{{ $permintaanApprovedCount }}</p>
                    </div>
                    <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 text-center">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Pending</p>
                        <p class="text-lg font-extrabold text-slate-900 mt-1">{{ $permintaanPendingCount }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Rusak & Existing Tables -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Recent Barang Rusak -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
            <div class="p-4 bg-rose-600 text-center flex items-center justify-between">
                <h3 class="font-bold text-white text-sm uppercase tracking-wider">Barang Rusak Terbaru</h3>
                <a href="{{ route('barang-rusak.index') }}" class="text-white/90 hover:text-white text-xs font-extrabold uppercase tracking-widest">Lihat</a>
            </div>
            <div class="flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3 text-center">Kategori</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($recentRusak as $rusak)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $rusak->tanggal_rusak }}</td>
                                <td class="px-4 py-3 font-medium text-slate-700">{{ $rusak->barang?->nama_barang }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span @class([
                                        'px-2 py-0.5 rounded-full font-bold text-[10px]',
                                        'bg-red-100 text-red-600' => $rusak->kategori === 'rusak',
                                        'bg-orange-100 text-orange-600' => $rusak->kategori === 'expired',
                                        'bg-yellow-100 text-yellow-600' => $rusak->kategori === 'hilang',
                                        'bg-slate-100 text-slate-600' => $rusak->kategori === 'lainnya',
                                    ])>
                                        {{ strtoupper($rusak->kategori) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">{{ $rusak->jumlah_rusak }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Stok Minimum -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
            <div class="p-4 bg-amber-500 text-center flex items-center justify-between">
                <h3 class="font-bold text-white text-sm uppercase tracking-wider">Stok Minimum</h3>
                <a href="{{ route('barang-masuk.index') }}" class="text-white/90 hover:text-white text-xs font-extrabold uppercase tracking-widest">Pasok</a>
            </div>
            <div class="flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3 text-center">Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($stokMinimum as $barang)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-700">{{ $barang->nama_barang }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="bg-red-50 text-red-600 px-2 py-0.5 rounded-full font-bold">{{ $barang->stok }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-8 text-center text-slate-400">Semua stok mencukupi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Urgent Kebutuhan -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
            <div class="p-4 bg-orange-600 text-center flex items-center justify-between">
                <h3 class="font-bold text-white text-sm uppercase tracking-wider">Kebutuhan Mendesak</h3>
                <a href="{{ route('kebutuhan.index') }}" class="text-white/90 hover:text-white text-xs font-extrabold uppercase tracking-widest">Lihat</a>
            </div>
            <div class="flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3 text-center">Butuh</th>
                            <th class="px-4 py-3 text-center">Stok</th>
                            <th class="px-4 py-3 text-right">Defisit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($urgentKebutuhan as $row)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-700">{{ $row->nama_barang }}</p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">{{ $row->nama_lokasi }}</p>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-slate-900">{{ $row->butuh_barang }}</td>
                                <td class="px-4 py-3 text-center text-slate-500 font-semibold">{{ (int) ($row->stok_barang ?? 0) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <span class="bg-amber-50 text-amber-700 px-2 py-0.5 rounded-full font-extrabold">{{ (int) ($row->defisit ?? 0) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Tidak ada kebutuhan mendesak.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Permintaan Pending -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
            <div class="p-4 bg-indigo-600 text-center flex items-center justify-between">
                <h3 class="font-bold text-white text-sm uppercase tracking-wider">Permintaan Pending</h3>
                <a href="{{ route('bantuan-request.index') }}" class="text-white/90 hover:text-white text-xs font-extrabold uppercase tracking-widest">Review</a>
            </div>
            <div class="flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Pelapor</th>
                            <th class="px-4 py-3 text-right">Jenis</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($recentRequests as $req)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-700">{{ $req->nama_pelapor }}</p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">{{ \Illuminate\Support\Str::limit((string) $req->lokasi_detail, 42) }}</p>
                                </td>
                                <td class="px-4 py-3 text-right font-extrabold text-slate-900">{{ is_array($req->jenis_bantuan) ? count($req->jenis_bantuan) : 0 }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-8 text-center text-slate-400">Tidak ada pending.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
            <div class="p-4 bg-indigo-600 text-center flex items-center justify-between">
                <h3 class="font-bold text-white text-sm uppercase tracking-wider">Permintaan Pending</h3>
                <a href="{{ route('bantuan-request.index') }}" class="text-white/90 hover:text-white text-xs font-extrabold uppercase tracking-widest">Review</a>
            </div>
            <div class="flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Pelapor</th>
                            <th class="px-4 py-3 text-right">Jenis</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($recentRequests as $req)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-700">{{ $req->nama_pelapor }}</p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">{{ \Illuminate\Support\Str::limit((string) $req->lokasi_detail, 42) }}</p>
                                </td>
                                <td class="px-4 py-3 text-right font-extrabold text-slate-900">{{ is_array($req->jenis_bantuan) ? count($req->jenis_bantuan) : 0 }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-8 text-center text-slate-400">Tidak ada pending.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
            <div class="p-4 bg-emerald-500 text-center flex items-center justify-between">
                <h3 class="font-bold text-white text-sm uppercase tracking-wider">Transaksi Masuk Terakhir</h3>
                <a href="{{ route('barang-masuk.index') }}" class="text-white/90 hover:text-white text-xs font-extrabold uppercase tracking-widest">Lihat</a>
            </div>
            <div class="flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3">Donatur</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($recentMasuk as $masuk)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $masuk->tanggal_masuk }}</td>
                                <td class="px-4 py-3 font-medium text-slate-700">{{ $masuk->barang?->nama_barang }}</td>
                                <td class="px-4 py-3 text-slate-500 font-semibold">{{ $masuk->supplier?->nama_supplier }}</td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">{{ $masuk->jumlah_masuk }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
            <div class="p-4 bg-red-500 text-center flex items-center justify-between">
                <h3 class="font-bold text-white text-sm uppercase tracking-wider">Transaksi Keluar Terakhir</h3>
                <a href="{{ route('barang-keluar.index') }}" class="text-white/90 hover:text-white text-xs font-extrabold uppercase tracking-widest">Lihat</a>
            </div>
            <div class="flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3">Lokasi</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($recentKeluar as $keluar)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $keluar->tanggal_keluar }}</td>
                                <td class="px-4 py-3 font-medium text-slate-700">{{ $keluar->barang?->nama_barang }}</td>
                                <td class="px-4 py-3 text-slate-500 font-semibold">{{ $keluar->lokasi?->nama_lokasi }}</td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">{{ $keluar->jumlah_keluar }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-8">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
            <div class="p-4 bg-slate-900 text-center flex items-center justify-between">
                <h3 class="font-bold text-white text-sm uppercase tracking-wider">Top Stok</h3>
                <a href="{{ route('barang.index') }}" class="text-white/90 hover:text-white text-xs font-extrabold uppercase tracking-widest">Data</a>
            </div>
            <div class="flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-bold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3 text-right">Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($topStok as $barang)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-700">{{ $barang->nama_barang }}</td>
                                <td class="px-4 py-3 text-right font-extrabold text-slate-900">{{ $barang->stok }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-8 text-center text-slate-400">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
