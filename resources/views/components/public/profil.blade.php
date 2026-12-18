<?php
use Livewire\Component;
use App\Models\Setting;

new class extends Component {
    public function with() {
        $focus = json_decode(Setting::get('guest.profile_focus', ''), true);
        if (!is_array($focus) || count($focus) === 0) {
            $focus = [
                'Manajemen logistik tanggap darurat yang transparan dan terukur.',
                'Edukasi mitigasi berbasis komunitas untuk meningkatkan kesiapsiagaan.',
                'Koordinasi cepat lintas mitra dalam situasi darurat.',
            ];
        }

        $mission = json_decode(Setting::get('guest.profile_mission', ''), true);
        if (!is_array($mission) || count($mission) === 0) {
            $mission = [
                'Menyediakan layanan kebencanaan yang cepat, terkoordinasi, dan tepat sasaran.',
                'Menguatkan edukasi mitigasi dan kesiapsiagaan berbasis masyarakat.',
                'Mendorong kolaborasi dengan mitra untuk memperluas manfaat kemanusiaan.',
            ];
        }

        return [
            'emergencyMode' => Setting::get('emergency_mode', 'off') === 'on',
            'title' => Setting::get('guest.profile_title', 'Profil MDMC DIY'),
            'excerpt' => Setting::get('guest.profile_excerpt', 'Mengenal peran, fokus, dan cara kerja MDMC DIY dalam kesiapsiagaan dan respons bencana.'),
            'body' => Setting::get('guest.profile_body', 'MDMC DIY berfokus pada kesiapsiagaan, respons, dan pemulihan bencana melalui koordinasi relawan, pengelolaan logistik, serta edukasi mitigasi untuk masyarakat.'),
            'vision' => Setting::get('guest.profile_vision', 'Menjadi pusat layanan kebencanaan yang tangguh, inklusif, dan responsif bagi masyarakat.'),
            'focus' => $focus,
            'mission' => $mission,
            'structurePdfPath' => Setting::get('guest.profile_structure_pdf_path'),
            'profileBannerPath' => Setting::get('guest.hero_image_path') ?: Setting::get('guest.poster_path'),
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
                <a href="/profil" class="text-white font-extrabold text-sm border-b-2 border-white pb-1">Profil</a>
                <a href="/layanan" class="text-blue-100 hover:text-white font-bold text-sm">Layanan</a>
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
                    <a href="/profil" class="block px-3 py-2 rounded-xl font-bold text-white bg-white/10">Profil</a>
                    <a href="/layanan" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Layanan</a>
                    <a href="/berita" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Berita</a>
                    <a href="/galeri" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Galeri</a>
                    <a href="/donasi" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Donasi</a>
                    <a href="/video" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Video</a>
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
            <p class="text-blue-100/80 text-xs font-extrabold uppercase tracking-widest">Profil</p>
            <h1 class="mt-2 text-3xl lg:text-4xl font-extrabold text-white">{{ $title }}</h1>
            <p class="mt-3 text-blue-100/90 font-semibold max-w-3xl">{{ $excerpt }}</p>
        </div>
    </header>

    <main class="px-6 lg:px-12 py-10">
        <div class="max-w-[1280px] mx-auto space-y-10">
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                <div class="lg:col-span-12 bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
                    <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
    <div class="lg:col-span-7">
        <div class="p-8 lg:py-10">
            <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Tentang Kami</p>
            <h2 class="mt-3 text-3xl font-extrabold text-slate-900">MDMC DIY</h2>
            <div class="mt-4 w-20 h-1 rounded-full bg-[#1E66FF]"></div>

            <p class="mt-6 text-slate-600 leading-8 font-semibold text-left md:text-justify">
                {{ $body }}
            </p>
        </div>
    </div>

    <div class="lg:col-span-5 p-8 lg:pl-0 flex items-center">
        @php
            $profileBannerUrl = $profileBannerPath
                ? ((str_starts_with($profileBannerPath, 'http://') || str_starts_with($profileBannerPath, 'https://'))
                    ? $profileBannerPath
                    : asset($profileBannerPath))
                : asset('images/logo.webp');
        @endphp

        <div class="w-full rounded-[1.75rem] bg-white p-3 shadow-[0_18px_45px_rgba(15,23,42,0.16)] border border-slate-100">
            <div class="relative overflow-hidden rounded-[1.4rem] aspect-[4/3] bg-slate-100">
                <img src="{{ $profileBannerUrl }}" alt="Banner Profil MDMC DIY" class="absolute inset-0 w-full h-full object-cover">
            </div>

            <div class="px-2 pt-4 pb-2">
                <p class="text-sm font-extrabold text-slate-900">Dokumentasi Profil MDMC DIY</p>
                <p class="mt-1 text-sm text-slate-500 font-semibold leading-6">
                    Visual organisasi dan layanan kemanusiaan yang merepresentasikan peran MDMC DIY untuk masyarakat.
                </p>
            </div>
        </div>
    </div>

    <div class="lg:col-span-12 px-8 pb-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 w-full">
            <div class="rounded-3xl bg-slate-50 border border-slate-100 px-5 py-5 w-full">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-[#1E66FF] text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>

                    <div>
                        <p class="text-sm font-extrabold text-slate-900">Respons Cepat</p>
                        <p class="mt-1 text-xs font-semibold text-slate-500 leading-5">
                            Koordinasi tanggap darurat yang sigap.
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl bg-slate-50 border border-slate-100 px-5 py-5 w-full">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-[#1E66FF] text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-10V6m0 12v-2"/>
                        </svg>
                    </div>

                    <div>
                        <p class="text-sm font-extrabold text-slate-900">Transparan</p>
                        <p class="mt-1 text-xs font-semibold text-slate-500 leading-5">
                            Pengelolaan logistik yang terukur.
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl bg-slate-50 border border-slate-100 px-5 py-5 w-full">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-[#1E66FF] text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5V4H2v16h5m10 0v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6m10 0H7"/>
                        </svg>
                    </div>

                    <div>
                        <p class="text-sm font-extrabold text-slate-900">Kolaboratif</p>
                        <p class="mt-1 text-xs font-semibold text-slate-500 leading-5">
                            Berkolaborasi dengan banyak mitra.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
                </div>
            </section>

            <section class="text-center">
                <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Visi & Misi</p>
                <h2 class="mt-3 text-3xl lg:text-4xl font-extrabold text-slate-900">Arah dan Komitmen MDMC DIY</h2>
                <p class="mt-3 text-slate-500 font-semibold max-w-3xl mx-auto leading-7">
                    Komitmen kami untuk menghadirkan layanan kebencanaan yang tangguh, kolaboratif, dan berdampak bagi masyarakat.
                </p>
            </section>

            <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
                <div class="bg-white rounded-[2rem] border-t-4 border-rose-500 shadow-sm border-x border-b border-slate-100 overflow-hidden">
                    <div class="p-8">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="inline-flex items-center rounded-full bg-rose-50 px-4 py-1.5 text-xs font-extrabold uppercase tracking-widest text-rose-600">Visi</span>
                                <h3 class="mt-4 text-2xl font-extrabold text-slate-900">Arah Gerak MDMC DIY</h3>
                            </div>
                            <div class="w-12 h-12 rounded-2xl bg-rose-500 text-white flex items-center justify-center shadow-lg shadow-rose-200">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0020 6.618V5a1 1 0 00-1-1h-1.382a1 1 0 00-.894.553L14.447 9H10l-2.276-4.447A1 1 0 006.829 4H5.447a1 1 0 00-.894.553L2.276 9H2a1 1 0 00-1 1v1.382a1 1 0 00.553.894L6 14.553V19a1 1 0 001 1h1.382a1 1 0 00.894-.553L11.553 15h4.894l2.276 4.447a1 1 0 00.894.553H21a1 1 0 001-1v-1.382a1 1 0 00-.553-.894L17 15.447V11z"/></svg>
                            </div>
                        </div>
                        <p class="mt-8 text-slate-600 leading-8 font-semibold text-left md:text-justify">
                            {{ $vision }}
                        </p>
                    </div>
                </div>

                <div class="bg-white rounded-[2rem] border-t-4 border-emerald-500 shadow-sm border-x border-b border-slate-100 overflow-hidden">
                    <div class="p-8">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-4 py-1.5 text-xs font-extrabold uppercase tracking-widest text-emerald-700">Misi</span>
                                <h3 class="mt-4 text-2xl font-extrabold text-slate-900">Langkah Strategis</h3>
                            </div>
                            <div class="w-12 h-12 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shadow-lg shadow-emerald-200">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                        </div>
                        <ul class="mt-8 space-y-5">
                            @foreach($mission as $index => $item)
                                <li class="flex items-start gap-4">
                                    <span class="mt-0.5 inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-50 text-emerald-700 text-xs font-extrabold shrink-0">
                                        {{ $index + 1 }}
                                    </span>
                                    <span class="text-slate-600 leading-7 font-semibold">{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </section>

            <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                <div class="lg:col-span-5 h-full bg-[#142B63] rounded-[2rem] p-8 text-white shadow-[0_20px_60px_rgba(35,56,118,0.22)] flex flex-col">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-extrabold text-blue-100/80 uppercase tracking-widest">Fokus</p>
                            <h3 class="mt-3 text-2xl font-extrabold">Program Prioritas</h3>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-white/10 border border-white/10 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-10V6m0 12v-2m9-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                    <p class="mt-4 text-blue-100/85 font-semibold leading-7">
                        Program kerja utama yang menjadi fokus layanan dan penguatan kapasitas MDMC DIY.
                    </p>
                    <ul class="mt-6 space-y-4 text-blue-50/95 font-semibold flex-1">
                        @foreach($focus as $item)
                            <li class="flex items-start gap-4 rounded-3xl bg-white/5 border border-white/10 px-4 py-4">
                                <span class="mt-1.5 w-3 h-3 rounded-full bg-[#4DA8FF] ring-4 ring-white/10 shrink-0"></span>
                                <span class="leading-7">{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="lg:col-span-4 h-full bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden flex flex-col">
                    <div class="p-8 border-b border-slate-100">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Struktur Pimpinan</p>
                                <h3 class="mt-3 text-2xl font-extrabold text-slate-900">Dokumen Organisasi</h3>
                            </div>
                            <div class="w-12 h-12 rounded-2xl bg-[#EAF3FF] text-[#1E66FF] flex items-center justify-center shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7V3m10 4V3m-9 8h8m-8 4h5m5 5H6a2 2 0 01-2-2V7a2 2 0 012-2h12a2 2 0 012 2v11a2 2 0 01-2 2z"/></svg>
                            </div>
                        </div>
                    </div>
                    <div class="p-8 space-y-5 flex-1 flex flex-col">
                        <p class="text-slate-600 leading-7 font-semibold">
                            Dokumen ini memuat struktur anggota pimpinan MDMC DIY yang dapat dibuka langsung maupun diunduh oleh publik.
                        </p>
                        @if($structurePdfPath)
                            <div class="mt-auto grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <a href="{{ asset($structurePdfPath) }}" target="_blank" class="inline-flex items-center justify-center bg-[#1E66FF] hover:bg-[#175AE2] text-white px-4 py-3 rounded-2xl font-extrabold transition-all shadow-lg shadow-blue-900/15">
                                    Lihat PDF
                                </a>
                                <a href="{{ asset($structurePdfPath) }}" download class="inline-flex items-center justify-center bg-[#F6F9FF] hover:bg-slate-50 text-slate-800 px-4 py-3 rounded-2xl font-extrabold transition-all border border-slate-100">
                                    Download PDF
                                </a>
                            </div>
                        @else
                            <div class="mt-auto rounded-3xl bg-slate-50 border border-dashed border-slate-200 p-5">
                                <p class="text-sm text-slate-500 font-semibold">Dokumen struktur pimpinan belum tersedia.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-3 h-full bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden flex flex-col">
                    <div class="p-8 border-b border-slate-100">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Aksi Cepat</p>
                                <h3 class="mt-3 text-2xl font-extrabold text-slate-900">Butuh Informasi?</h3>
                            </div>
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-4 4v-4z"/></svg>
                            </div>
                        </div>
                    </div>
                    <div class="p-8 flex-1 flex flex-col">
                        <p class="text-slate-600 leading-7 font-semibold">
                            Akses halaman penting untuk layanan publik dan informasi terbaru MDMC DIY.
                        </p>
                        <div class="mt-6 grid grid-cols-1 gap-3">
                        <a href="/layanan" class="inline-flex items-center justify-center bg-[#1E66FF] hover:bg-[#175AE2] text-white px-4 py-3 rounded-2xl font-extrabold transition-all shadow-lg shadow-blue-900/15">Layanan</a>
                        <a href="/berita" class="inline-flex items-center justify-center bg-[#F6F9FF] hover:bg-slate-50 text-slate-800 px-4 py-3 rounded-2xl font-extrabold transition-all border border-slate-100">Berita</a>
                        </div>
                    </div>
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
