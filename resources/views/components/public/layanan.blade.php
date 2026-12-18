<?php
use Livewire\Component;
use App\Models\Setting;

new class extends Component {
    public function with() {
        $cards = json_decode(Setting::get('guest.services_cards', ''), true);
        if (!is_array($cards) || count($cards) === 0) {
            $cards = [
                ['label' => 'Info Logistik', 'title' => 'Ketersediaan Stok', 'desc' => 'Pantau ringkas ketersediaan barang dan prioritas kebutuhan.'],
                ['label' => 'Mitigasi', 'title' => 'Panduan Siaga', 'desc' => 'Video dan ringkasan langkah cepat untuk berbagai skenario bencana.'],
                ['label' => 'Kontak', 'title' => 'Koordinasi Relawan', 'desc' => 'Informasi koordinasi dan komunikasi untuk mitra lapangan.'],
            ];
        }

        return [
            'emergencyMode' => Setting::get('emergency_mode', 'off') === 'on',
            'title' => Setting::get('guest.services_title', 'Layanan Informasi'),
            'excerpt' => Setting::get('guest.services_excerpt', 'Ringkasan layanan untuk kebutuhan tanggap darurat.'),
            'videoUrl' => Setting::get('guest.video_url', 'https://www.youtube.com/embed/ysz5S6PUM-U'),
            'cards' => $cards,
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
}" x-init="init">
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
    <nav class="bg-gradient-to-b from-[#0B1B43]/95 via-[#162E67]/95 to-[#233876]/95 backdrop-blur-md sticky top-0 z-50 border-b border-white/10">
        <div class="max-w-[1280px] mx-auto px-6 lg:px-12 h-20 flex items-center justify-between" x-data="{ open: false }">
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
                <a href="/layanan" class="text-white font-extrabold text-sm border-b-2 border-white pb-1">Layanan</a>
                <a href="/berita" class="text-blue-100 hover:text-white font-bold text-sm">Berita</a>
                <a href="/galeri" class="text-blue-100 hover:text-white font-bold text-sm">Galeri</a>
                <a href="/donasi" class="text-blue-100 hover:text-white font-bold text-sm">Donasi</a>
                <a href="/video" class="text-blue-100 hover:text-white font-bold text-sm">Video</a>
                {{-- <a href="/belajar-bisindo" class="text-blue-100 hover:text-white font-bold text-sm">BISINDO</a> --}}
            </div>

            <div class="hidden lg:flex items-center gap-3">
                <button type="button" class="p-2 rounded-xl bg-white/10 hover:bg-white/15 transition-colors" aria-label="Search">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/></svg>
                </button>
                <a href="/login" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/15 text-white px-5 py-2.5 rounded-xl font-bold text-sm transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2m9-10a4 4 0 100-8 4 4 0 000 8m11 10v-2a4 4 0 00-3-3.87"/></svg>
                    Login
                </a>
            </div>

            <button class="lg:hidden p-2 rounded-xl bg-white/10 hover:bg-white/15 transition-colors" @click="open = !open" aria-label="Menu" :aria-expanded="open ? 'true' : 'false'" aria-controls="mobileMenu">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <div id="mobileMenu" x-show="open" x-cloak @keydown.escape.window="open = false" class="absolute top-20 left-0 right-0 bg-[#233876] border-b border-white/10 lg:hidden">
                <div class="px-6 py-4 space-y-2">
                    <a href="/" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Beranda</a>
                    <a href="/profil" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Profil</a>
                    <a href="/layanan" class="block px-3 py-2 rounded-xl font-bold text-white bg-white/10">Layanan</a>
                    <a href="/berita" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Berita</a>
                    <a href="/galeri" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Galeri</a>
                    <a href="/donasi" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Donasi</a>
                    <a href="/video" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Video</a>
                    {{-- <a href="/belajar-bisindo" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">BISINDO</a> --}}
                    <div class="pt-2 grid grid-cols-2 gap-2">
                        <a href="/donasi" class="px-4 py-3 rounded-xl font-extrabold text-sm text-white bg-[#1E66FF] text-center">Donasi</a>
                        <a href="/login" class="px-4 py-3 rounded-xl font-bold text-sm text-white bg-white/10 text-center">Login</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <header class="bg-gradient-to-br from-[#142B63] via-[#233876] to-[#142B63]">
        <div class="max-w-[1280px] mx-auto px-6 lg:px-12 py-10">
            <p class="text-blue-100/80 text-xs font-extrabold uppercase tracking-widest">Layanan</p>
            <h1 class="mt-2 text-3xl lg:text-4xl font-extrabold text-white">{{ $title }}</h1>
            <p class="mt-3 text-blue-100/90 font-semibold max-w-3xl">{{ $excerpt }}</p>
        </div>
    </header>

    <main class="px-6 lg:px-12 py-10">
        <div class="max-w-[1280px] mx-auto space-y-8">
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                <div class="lg:col-span-7 bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
                    <div class="p-8 lg:p-10">
                        <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Layanan Publik</p>
                        <h2 class="mt-3 text-3xl lg:text-4xl font-extrabold text-slate-900 leading-tight max-w-3xl">
                            Akses layanan kebencanaan yang cepat, informatif, dan mudah dipahami.
                        </h2>
                        <p class="mt-5 text-slate-600 font-semibold leading-8 max-w-3xl">
                            Halaman ini merangkum layanan utama MDMC DIY untuk mendukung masyarakat, relawan, dan mitra dalam memperoleh informasi logistik, edukasi mitigasi, serta koordinasi bantuan secara terintegrasi.
                        </p>

                        <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="rounded-3xl bg-[#EAF3FF] border border-[#CFE3FF] px-5 py-5">
                                <p class="text-[10px] font-extrabold text-[#1E66FF] uppercase tracking-widest">Kartu Layanan</p>
                                <p class="mt-3 text-3xl font-extrabold text-slate-900">{{ count($cards) }}</p>
                                <p class="mt-1 text-sm font-semibold text-slate-500">Informasi utama</p>
                            </div>
                            <div class="rounded-3xl bg-[#ECFDF5] border border-[#C7F5DD] px-5 py-5">
                                <p class="text-[10px] font-extrabold text-emerald-700 uppercase tracking-widest">Video</p>
                                <p class="mt-3 text-3xl font-extrabold text-slate-900">1</p>
                                <p class="mt-1 text-sm font-semibold text-slate-500">Mitigasi unggulan</p>
                            </div>
                            <div class="rounded-3xl bg-[#FFF4E8] border border-[#F6D9C5] px-5 py-5">
                                <p class="text-[10px] font-extrabold text-[#C2410C] uppercase tracking-widest">Status</p>
                                <p class="mt-3 text-lg font-extrabold text-slate-900">{{ $emergencyMode ? 'Darurat Aktif' : 'Mode Normal' }}</p>
                                <p class="mt-1 text-sm font-semibold text-slate-500">Akses bantuan</p>
                            </div>
                        </div>

                        <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="rounded-3xl bg-slate-50 border border-slate-100 px-5 py-4">
                                <p class="text-sm font-extrabold text-slate-900">Informasi Logistik</p>
                                <p class="mt-1 text-sm font-semibold text-slate-500 leading-6">Pantau ketersediaan dan kebutuhan secara cepat.</p>
                            </div>
                            <div class="rounded-3xl bg-slate-50 border border-slate-100 px-5 py-4">
                                <p class="text-sm font-extrabold text-slate-900">Edukasi Mitigasi</p>
                                <p class="mt-1 text-sm font-semibold text-slate-500 leading-6">Akses video dan materi siaga bencana.</p>
                            </div>
                            <div class="rounded-3xl bg-slate-50 border border-slate-100 px-5 py-4">
                                <p class="text-sm font-extrabold text-slate-900">Koordinasi Bantuan</p>
                                <p class="mt-1 text-sm font-semibold text-slate-500 leading-6">Layanan pendukung untuk masyarakat dan relawan.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <aside class="lg:col-span-5 space-y-6">
                    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
                        <div class="p-6 border-b border-slate-100">
                            <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Video</p>
                            <p class="mt-2 text-xl font-extrabold text-slate-900">Video Mitigasi</p>
                            <p class="mt-2 text-sm text-slate-500 font-semibold">Highlight video untuk edukasi kesiapsiagaan.</p>
                        </div>
                        <div class="aspect-video bg-black">
                            <iframe class="w-full h-full" src="{{ $videoUrl }}" title="Video Mitigasi" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                        </div>
                    </div>

                    <div class="bg-gradient-to-br from-[#142B63] via-[#233876] to-[#142B63] text-white rounded-[2rem] p-6 shadow-[0_20px_60px_rgba(35,56,118,0.22)]">
                        <p class="text-xs font-extrabold uppercase tracking-widest text-blue-100/80">Emergency</p>
                        <p class="mt-2 text-xl font-extrabold leading-tight">Emergency Call / Request Bantuan</p>
                        <p class="mt-2 text-sm text-blue-100/90 font-semibold">Jika mode bencana aktif, Anda bisa mengirim permintaan bantuan melalui form resmi.</p>
                        <div class="mt-5">
                            @if($emergencyMode)
                                <a href="/request-bantuan" class="block bg-red-600 hover:bg-red-700 text-white text-center px-6 py-4 rounded-2xl font-extrabold transition-all shadow-lg shadow-red-900/25">
                                    Request Bantuan
                                </a>
                            @else
                                <div class="bg-white/10 border border-white/10 text-blue-100 px-6 py-4 rounded-2xl font-extrabold text-center">
                                    Mode Normal (Nonaktif)
                                </div>
                            @endif
                        </div>
                    </div>
                </aside>
            </section>

            <section>
                <div class="text-center">
                    <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Daftar Layanan</p>
                    <h2 class="mt-3 text-3xl lg:text-4xl font-extrabold text-slate-900">Pilihan layanan utama MDMC DIY</h2>
                    <p class="mt-3 text-slate-500 font-semibold max-w-3xl mx-auto leading-7">
                        Setiap layanan dirancang untuk memudahkan publik mengakses informasi yang relevan dalam situasi normal maupun darurat.
                    </p>
                </div>

                @php
                    $serviceAccents = [
                        ['bg' => 'from-[#EAF3FF] to-white', 'border' => 'border-[#CFE3FF]', 'badge' => 'text-[#1E66FF] bg-[#EAF3FF]', 'iconBg' => 'bg-[#1E66FF]'],
                        ['bg' => 'from-[#ECFDF5] to-white', 'border' => 'border-[#C7F5DD]', 'badge' => 'text-emerald-700 bg-emerald-50', 'iconBg' => 'bg-emerald-600'],
                        ['bg' => 'from-[#FFF4E8] to-white', 'border' => 'border-[#F6D9C5]', 'badge' => 'text-[#C2410C] bg-[#FFF4E8]', 'iconBg' => 'bg-[#F97316]'],
                    ];
                @endphp

                <div class="mt-8 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 items-stretch">
                    @foreach($cards as $index => $card)
                        @php
                            $accent = $serviceAccents[$index % count($serviceAccents)];
                        @endphp
                        <div class="group bg-gradient-to-br {{ $accent['bg'] }} rounded-[2rem] border {{ $accent['border'] }} p-7 shadow-sm hover:shadow-md transition-all h-full flex flex-col">
                            <div>
                                <span class="inline-flex items-center rounded-full px-4 py-1.5 text-[10px] font-extrabold uppercase tracking-widest {{ $accent['badge'] }}">
                                    {{ $card['label'] ?? 'Layanan' }}
                                </span>
                                <p class="mt-4 text-xl font-extrabold text-slate-900 leading-snug">{{ $card['title'] ?? '-' }}</p>
                            </div>
                            <p class="mt-5 text-slate-600 font-semibold leading-7 flex-1 text-left md:text-justify">
    {{ $card['desc'] ?? '' }}
</p>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </main>

    <footer class="bg-[#233876] text-white">
        <div class="max-w-[1280px] mx-auto px-6 lg:px-12 py-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-4">
                <p class="font-extrabold text-xl">MDMC DIY</p>
                <p class="mt-2 text-blue-100/90 font-semibold">Muhammadiyah Disaster Management Center — koordinasi logistik, informasi, dan layanan kebencanaan.</p>
            </div>
            <div class="lg:col-span-3">
                <p class="text-xs font-extrabold text-blue-100/80 uppercase tracking-widest">Kontak</p>
                <div class="mt-3 space-y-2 text-blue-100/90 font-semibold">
                    <p>Yogyakarta, DIY</p>
                    <p>mdmc.diy@gmail.com</p>
                    <p>+62 812-3456-7890</p>
                </div>
            </div>
            <div class="lg:col-span-3">
                <p class="text-xs font-extrabold text-blue-100/80 uppercase tracking-widest">Tautan Cepat</p>
                <div class="mt-3 grid grid-cols-2 gap-2 text-blue-100/90 font-semibold">
                    <a href="/profil" class="hover:text-white">Profil</a>
                    <a href="/layanan" class="hover:text-white">Layanan</a>
                    <a href="/berita" class="hover:text-white">Berita</a>
                    <a href="/galeri" class="hover:text-white">Galeri</a>
                    <a href="/donasi" class="hover:text-white">Donasi</a>
                    <a href="/video" class="hover:text-white">Video</a>
                </div>
            </div>
            <div class="lg:col-span-2">
                <p class="text-xs font-extrabold text-blue-100/80 uppercase tracking-widest">Aksesibilitas</p>
                <div class="mt-3 space-y-2">
                    <a href="/belajar-bisindo" class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/15 border border-white/10 px-4 py-3 rounded-2xl font-extrabold text-sm transition-colors">
                        BISINDO
                    </a>
                    <p class="text-blue-100/80 text-sm font-semibold">Gunakan widget aksesibilitas untuk zoom/kontras/typografi.</p>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="max-w-[1280px] mx-auto px-6 lg:px-12 py-6 text-blue-100/80 text-sm font-semibold flex flex-col md:flex-row items-center justify-between gap-3">
                <p>&copy; {{ date('Y') }} MDMC DIY</p>
                <p>Ramah difabel tunarungu • Visual-first</p>
            </div>
        </div>
    </footer>
</div>
