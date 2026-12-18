<?php
use Livewire\Component;
use App\Models\Video;
use App\Models\VideoComment;
use Livewire\WithPagination;
use Livewire\Attributes\Validate;

new class extends Component {
    use WithPagination;

    public Video $video;
    public $mainEmbedUrl;
    public $bisindoEmbedUrl;

    #[Validate('nullable|string|max:80')]
    public $nama;

    #[Validate('required|string|min:2|max:1000')]
    public $komentar;

    public function mount($id)
    {
        $this->video = Video::query()->where('is_active', true)->findOrFail($id);
        $this->mainEmbedUrl = $this->video->video_embed_url ? $this->normalizeEmbedUrl((string) $this->video->video_embed_url) : '';
        $this->bisindoEmbedUrl = $this->video->bisindo_embed_url ? $this->normalizeEmbedUrl((string) $this->video->bisindo_embed_url) : null;

        $key = 'video_viewed_' . $this->video->id;
        if (!session()->has($key)) {
            $this->video->increment('views_count');
            session()->put($key, true);
            $this->video->refresh();
        }
    }

    private function normalizeEmbedUrl(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return $value;
        }

        $videoId = '';
        $baseUrl = 'https://www.youtube.com/embed/';

        if (str_contains($value, 'youtube.com/embed/') || str_contains($value, 'youtube-nocookie.com/embed/')) {
            preg_match('#/embed/([^/?]+)#', $value, $m);
            $videoId = $m[1] ?? '';
            if (str_contains($value, 'youtube-nocookie')) {
                $baseUrl = 'https://www.youtube-nocookie.com/embed/';
            }
        } else {
            $parts = parse_url($value);
            if (!is_array($parts)) {
                return $value;
            }

            $host = strtolower((string) ($parts['host'] ?? ''));
            $path = (string) ($parts['path'] ?? '');
            $query = (string) ($parts['query'] ?? '');

            if ($host === 'youtu.be') {
                $videoId = trim($path, '/');
            } else if ($host === 'www.youtube.com' || $host === 'youtube.com' || $host === 'm.youtube.com') {
                if (str_starts_with($path, '/watch')) {
                    parse_str($query, $qs);
                    $videoId = (string) ($qs['v'] ?? '');
                } elseif (preg_match('#^/shorts/([^/?]+)#', $path, $m)) {
                    $videoId = $m[1];
                }
            }
        }

        if ($videoId === '') {
            return $value;
        }

        $params = [
            'autoplay' => 0,
            'cc_load_policy' => 0,
            'controls' => 1,
            'enablejsapi' => 1,
            'hl' => 'id',
            'modestbranding' => 1,
            'playsinline' => 1,
            'rel' => 0,
        ];

        return $baseUrl . $videoId . '?' . http_build_query($params);
    }

    public function addComment()
    {
        $this->validate();

        VideoComment::create([
            'video_id' => $this->video->id,
            'nama' => $this->nama ?: null,
            'komentar' => $this->komentar,
            'is_approved' => true,
        ]);

        $this->reset('komentar');
        $this->resetPage();
        $this->dispatch('visual-feedback', message: 'Komentar berhasil dikirim!');
    }

    public function with()
    {
        return [
            'comments' => VideoComment::query()
                ->where('video_id', $this->video->id)
                ->where('is_approved', true)
                ->latest()
                ->paginate(8),
        ];
    }
};
?>

<div class="min-h-screen bg-[#F6F9FF]" x-data="{
    fullscreen(el) {
        if (!document.fullscreenElement) {
            el.requestFullscreen?.();
        } else {
            document.exitFullscreen?.();
        }
    },
    subtitlesOn: true,
    baseMainUrl: '{{ $mainEmbedUrl }}',
    baseBisindoUrl: @json($bisindoEmbedUrl),
    get mainUrl() {
        return this.baseMainUrl;
    },
    get bisindoUrl() {
        if (!this.baseBisindoUrl) return '';
        return this.baseBisindoUrl;
    },
    visualMode: localStorage.getItem('visual-mode') === 'true',
    highContrast: localStorage.getItem('high-contrast') === 'true',
    largeText: localStorage.getItem('large-text') === 'true',
    zoomLevel: parseInt(localStorage.getItem('zoom-level') || '100'),
    readingMode: localStorage.getItem('reading-mode') === 'true',

    toggleVisual() {
        this.visualMode = !this.visualMode;
        localStorage.setItem('visual-mode', this.visualMode);
        window.dispatchEvent(new CustomEvent('visual-feedback', { detail: { message: 'Mode Visual ' + (this.visualMode ? 'Aktif' : 'Nonaktif') } }));
    },

    toggleReadingMode() {
        this.readingMode = !this.readingMode;
        localStorage.setItem('reading-mode', this.readingMode);
        window.dispatchEvent(new CustomEvent('visual-feedback', { detail: { message: this.readingMode ? 'Mode Baca aktif' : 'Mode Baca nonaktif' } }));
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

        .youtube-fullscreen-wrapper {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            background: #000;
            border-radius: 16px;
            overflow: hidden;
        }

        .youtube-frame-wrapper,
        #youtube-player {
            width: 100%;
            height: 100%;
        }

        #html5-player {
            width: 100%;
            height: 100%;
        }

        .youtube-subtitle-panel {
            width: 100%;
            margin-top: 12px;
            padding: 12px 16px;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.96);
            color: #ffffff;
            font-size: clamp(16px, 1.8vw, 22px);
            font-weight: 700;
            line-height: 1.45;
            text-align: center;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.18);
        }

        .youtube-subtitle-panel:empty {
            display: none;
        }

        .youtube-subtitle-overlay {
            display: none;
        }

        .youtube-subtitle-overlay:empty {
            display: none;
        }

        .youtube-fullscreen-wrapper:fullscreen {
            width: 100vw;
            height: 100vh;
            aspect-ratio: auto;
            border-radius: 0;
        }

        .youtube-fullscreen-wrapper:fullscreen .youtube-frame-wrapper,
        .youtube-fullscreen-wrapper:fullscreen #youtube-player {
            width: 100vw;
            height: 100vh;
        }

        .youtube-fullscreen-wrapper:fullscreen .youtube-subtitle-overlay {
            display: block;
            position: absolute;
            left: 50%;
            bottom: 8vh;
            transform: translateX(-50%);
            width: min(88vw, 1200px);
            padding: 16px 24px;
            border-radius: 14px;
            background: rgba(0, 0, 0, 0.78);
            color: #ffffff;
            font-size: clamp(24px, 3vw, 46px);
            font-weight: 800;
            line-height: 1.35;
            text-align: center;
            z-index: 20;
            pointer-events: none;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.9);
        }

        .youtube-fullscreen-wrapper:fullscreen + .youtube-subtitle-panel {
            display: none;
        }

        .youtube-exit-fullscreen {
            display: none;
            position: absolute;
            top: 16px;
            right: 16px;
            z-index: 30;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.92);
            color: #ffffff;
            font-weight: 800;
            font-size: 14px;
            line-height: 1;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .youtube-fullscreen-wrapper:fullscreen .youtube-exit-fullscreen {
            display: inline-flex;
        }

        .video-action-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
            align-items: center;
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
                <a href="/layanan" class="text-blue-100 hover:text-white font-bold text-sm">Layanan</a>
                <a href="/berita" class="text-blue-100 hover:text-white font-bold text-sm">Berita</a>
                <a href="/galeri" class="text-blue-100 hover:text-white font-bold text-sm">Galeri</a>
                <a href="/donasi" class="text-blue-100 hover:text-white font-bold text-sm">Donasi</a>
                <a href="/video" class="text-white font-extrabold text-sm border-b-2 border-white pb-1">Video</a>
                
            </div>

            <div class="hidden lg:flex items-center gap-3">
                {{-- <a href="/donasi" class="inline-flex items-center gap-2 bg-[#1E66FF] hover:bg-[#175AE2] text-white px-5 py-2.5 rounded-xl font-extrabold text-sm transition-all shadow-lg shadow-blue-900/25">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    Donasi Sekarang
                </a> --}}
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
                    <a href="/layanan" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Layanan</a>
                    <a href="/berita" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Berita</a>
                    <a href="/galeri" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Galeri</a>
                    <a href="/donasi" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Donasi</a>
                    <a href="/video" class="block px-3 py-2 rounded-xl font-bold text-white bg-white/10">Video</a>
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
            <p class="text-blue-100/80 text-xs font-extrabold uppercase tracking-widest">Detail Video</p>
            <h1 class="mt-2 text-2xl lg:text-4xl font-extrabold text-white">{{ $video->judul }}</h1>
            <p class="mt-3 text-blue-100/90 font-semibold">{{ number_format($video->views_count) }} tayangan</p>
        </div>
    </header>

    <main class="px-6 lg:px-12 py-10">
        <!-- Banner Aksesibilitas Subtitle -->
        <div class="max-w-[1280px] mx-auto mb-6">
            @if($video->has_accessible_subtitle)
                <div class="bg-gradient-to-r from-yellow-400 via-orange-400 to-red-500 rounded-3xl p-6 shadow-xl">
                    <div class="flex items-center gap-4">
                        <div class="bg-white rounded-full p-4">
                            <svg class="w-8 h-8 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path></svg>
                        </div>
                        <div class="flex-1">
                            <p class="text-lg lg:text-xl font-extrabold text-white">Subtitle Tersedia</p>
                            <p class="text-sm text-white/95">
                                @if($video->uses_youtube_auto_subtitle)
                                    Video YouTube ini memakai subtitle otomatis bawaan YouTube di player.
                                @else
                                    Video ini dilengkapi subtitle Bahasa Indonesia untuk aksesibilitas yang lebih baik.
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="bg-white text-yellow-700 px-4 py-2 rounded-xl font-extrabold text-xs uppercase">Aktif</span>
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="bg-slate-100 rounded-full p-4">
                            <svg class="w-8 h-8 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <p class="text-lg font-extrabold text-slate-900">Subtitle Belum Tersedia</p>
                            <p class="text-sm text-slate-600">Kami sarankan menggunakan BISINDO (jika tersedia) atau membaca transkrip saat sudah ditambahkan.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="bg-slate-100 text-slate-700 px-4 py-2 rounded-xl font-extrabold text-xs uppercase">Belum</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="max-w-[1280px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="space-y-6" :class="readingMode ? 'lg:col-span-12' : 'lg:col-span-8'">
                <div class="bg-white rounded-3xl border border-slate-100 p-4">
                    <div class="video-wrapper">
                        @if($video->video_file_path)
                            <div id="youtubeFullscreenWrapper" class="youtube-fullscreen-wrapper" x-ref="player">
                                <div class="youtube-frame-wrapper">
                                    <video id="html5-player" class="absolute inset-0 w-full h-full object-contain" controls src="{{ $video->video_url }}">
                                        Browser Anda tidak mendukung video.
                                    </video>
                                </div>

                                <div id="custom-subtitle-overlay" class="youtube-subtitle-overlay" role="region" aria-label="Subtitle video" aria-live="polite"></div>
                                <button id="youtubeExitFullscreenButton" type="button" class="youtube-exit-fullscreen" aria-label="Keluar dari mode layar penuh">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                                    </svg>
                                    Exit Full Screen
                                </button>
                            </div>
                        @else
                            <div id="youtubeFullscreenWrapper" class="youtube-fullscreen-wrapper" x-ref="player">
                                <div class="youtube-frame-wrapper">
                                    <iframe id="youtube-player" class="absolute inset-0 w-full h-full" :src="mainUrl" title="Video Utama" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>

                                    @if($bisindoEmbedUrl)
                                        <div class="absolute right-3 bottom-3 w-[38%] max-w-[280px] min-w-[160px] aspect-video rounded-xl overflow-hidden border-2 border-white/70 shadow-2xl">
                                            <iframe class="w-full h-full" :src="bisindoUrl" title="Translate BISINDO" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                        </div>
                                    @endif
                                </div>

                                <div id="custom-subtitle-overlay" class="youtube-subtitle-overlay" role="region" aria-label="Subtitle video" aria-live="polite"></div>
                                <button id="youtubeExitFullscreenButton" type="button" class="youtube-exit-fullscreen" aria-label="Keluar dari mode layar penuh">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                                    </svg>
                                    Exit Full Screen
                                </button>
                            </div>
                        @endif
                        <div id="custom-subtitle-panel" class="youtube-subtitle-panel" role="region" aria-label="Subtitle video" aria-live="polite"></div>

                        <div class="video-action-bar">
                            @if($video->has_local_subtitle_content)
                                <button id="toggleSubtitle" type="button" @click="subtitlesOn = !subtitlesOn; window.dispatchEvent(new CustomEvent('yt-subtitle-toggle', { detail: { enabled: subtitlesOn } }))" :aria-pressed="subtitlesOn ? 'true' : 'false'" class="bg-gradient-to-r from-yellow-400 to-orange-500 hover:from-yellow-500 hover:to-orange-600 text-slate-900 px-4 py-2.5 rounded-xl font-extrabold text-sm flex items-center gap-2 shadow-lg transition-all">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path></svg>
                                    <span x-text="subtitlesOn ? 'Subtitle: ON' : 'Subtitle: OFF'"></span>
                                </button>
                            @endif
                            <button id="customFullscreenButton" type="button" class="bg-white/95 hover:bg-white text-slate-900 px-4 py-2.5 rounded-xl font-extrabold text-sm flex items-center gap-2 shadow-lg transition-all">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path></svg>
                                Full Screen
                            </button>
                        </div>
                    </div>

                    <div class="mt-4">
                        <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Deskripsi</p>
                        <p class="mt-2 text-slate-600 leading-relaxed">{{ $video->deskripsi }}</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-slate-100 p-8 space-y-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Aksesibilitas</p>
                            <h2 class="mt-2 text-xl font-extrabold text-slate-900">Transkrip</h2>
                            <p class="mt-1 text-sm text-slate-500 font-semibold">Teks lengkap dari subtitle agar mudah dibaca tanpa suara.</p>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-2">
                            <button type="button" @click="toggleReadingMode()" :aria-pressed="readingMode ? 'true' : 'false'" class="inline-flex items-center justify-center rounded-2xl px-5 py-3 text-sm font-extrabold transition-colors bg-[#3155A6] text-white hover:bg-[#27488F]">
                                <span x-text="readingMode ? 'Keluar Mode Baca' : 'Mode Baca'"></span>
                            </button>

                            <button id="downloadTranscript" type="button" @disabled(!$video->has_local_subtitle_content) @class([
                                'inline-flex items-center justify-center rounded-2xl px-5 py-3 text-sm font-extrabold transition-colors',
                                'bg-white border border-slate-200 text-slate-900 hover:bg-slate-50' => $video->has_local_subtitle_content,
                                'bg-slate-200 text-slate-500 cursor-not-allowed border border-slate-200' => !$video->has_local_subtitle_content,
                            ])>
                                Unduh Transkrip
                            </button>

                            <button id="copyTranscript" type="button" @disabled(!$video->has_local_subtitle_content) @class([
                                'inline-flex items-center justify-center rounded-2xl px-5 py-3 text-sm font-extrabold transition-colors',
                                'bg-slate-900 text-white hover:bg-slate-800' => $video->has_local_subtitle_content,
                                'bg-slate-200 text-slate-500 cursor-not-allowed' => !$video->has_local_subtitle_content,
                            ])>
                                Salin Transkrip
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        <div class="md:col-span-9">
                            <input id="transcriptSearch" type="text" placeholder="Cari kata di transkrip..." class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all text-sm font-semibold">
                        </div>
                        <div class="md:col-span-3">
                            <button id="clearTranscriptSearch" type="button" class="w-full inline-flex items-center justify-center rounded-2xl bg-slate-100 px-5 py-3 text-sm font-extrabold text-slate-700 hover:bg-slate-200">
                                Reset Pencarian
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <p class="text-xs font-extrabold uppercase tracking-widest text-slate-400">Sinkronisasi</p>
                        <label class="inline-flex items-center gap-3 select-none">
                            <span class="text-sm font-extrabold text-slate-700">Follow</span>
                            <button id="toggleTranscriptFollow" type="button" aria-pressed="true" class="relative inline-flex h-7 w-12 items-center rounded-full bg-emerald-500 transition-colors">
                                <span class="sr-only">Toggle follow transkrip</span>
                                <span id="toggleTranscriptFollowKnob" class="inline-block h-6 w-6 translate-x-5 transform rounded-full bg-white transition-transform"></span>
                            </button>
                        </label>
                    </div>

                    <div id="transcriptMeta" class="text-sm text-slate-500 font-semibold"></div>

                    <div id="transcriptContainer" class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5 overflow-auto" :class="readingMode ? 'max-h-[70vh]' : 'max-h-[520px]'">
                        @if(!$video->has_local_subtitle_content)
                            <div class="text-slate-600 font-semibold">
                                @if($video->uses_youtube_auto_subtitle)
                                    Video ini memakai subtitle otomatis bawaan YouTube. Transkrip file belum disimpan lokal di sistem.
                                @else
                                    Transkrip akan tersedia setelah subtitle ditambahkan.
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-slate-100 p-8 space-y-6" x-show="!readingMode" x-cloak>
                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Komentar</p>
                            <p class="mt-2 text-slate-500 text-sm font-semibold">Tulis komentar untuk diskusi dan masukan.</p>
                        </div>
                        <span class="text-xs font-mono text-slate-400">{{ $comments->total() }} komentar</span>
                    </div>

                    <form wire:submit="addComment" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="md:col-span-1 space-y-2">
                                <label class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest ml-1">Nama (opsional)</label>
                                <input wire:model="nama" type="text" class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-[#1E66FF]/10 focus:border-[#1E66FF] outline-none transition-all">
                            </div>
                            <div class="md:col-span-2 space-y-2">
                                <label class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest ml-1">Komentar</label>
                                <textarea wire:model="komentar" rows="3" class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-[#1E66FF]/10 focus:border-[#1E66FF] outline-none transition-all"></textarea>
                                @error('komentar') <span class="text-red-600 text-[10px] font-extrabold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="bg-[#1E66FF] hover:bg-[#175AE2] text-white px-6 py-3 rounded-2xl font-extrabold transition-all shadow-lg shadow-blue-900/15">
                                Kirim Komentar
                            </button>
                        </div>
                    </form>

                    <div class="space-y-4">
                        @foreach($comments as $c)
                            <div class="rounded-3xl border border-slate-100 bg-slate-50/50 p-5">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-extrabold text-slate-900">{{ $c->nama ?: 'Anonim' }}</p>
                                    <p class="text-xs font-mono text-slate-400">{{ $c->created_at->format('Y-m-d H:i') }}</p>
                                </div>
                                <p class="mt-2 text-slate-600 leading-relaxed">{{ $c->komentar }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-2">
                        {{ $comments->links() }}
                    </div>
                </div>
            </div>

            <aside class="lg:col-span-4 space-y-6" x-show="!readingMode" x-cloak>
                <div class="bg-gradient-to-br from-[#142B63] via-[#233876] to-[#142B63] text-white rounded-3xl p-6 shadow-[0_20px_60px_rgba(35,56,118,0.22)]">
                    <p class="text-xs font-extrabold uppercase tracking-widest text-blue-100/80">Aksesibilitas</p>
                    <div class="mt-4 space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="bg-yellow-400 rounded-full p-2 mt-0.5">
                                <svg class="w-4 h-4 text-yellow-900" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path></svg>
                            </div>
                            <div>
                                <p class="font-extrabold">Subtitle Otomatis</p>
                                <p class="text-sm text-blue-100/90">
                                    @if($video->uses_youtube_auto_subtitle)
                                        Subtitle otomatis bawaan YouTube aktif di player untuk kemudahan akses.
                                    @else
                                        Subtitle Bahasa Indonesia otomatis aktif untuk kemudahan akses.
                                    @endif
                                </p>
                            </div>
                        </div>
                        
                        @if($bisindoEmbedUrl)
                            <div class="flex items-start gap-3">
                                <div class="bg-emerald-400 rounded-full p-2 mt-0.5">
                                    <svg class="w-4 h-4 text-emerald-900" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </div>
                                <div>
                                    <p class="font-extrabold">Video BISINDO</p>
                                    <p class="text-sm text-blue-100/90">Tersedia video terjemahan Bahasa Isyarat Indonesia di pojok kanan bawah.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-slate-100 p-6">
                    <p class="text-xs font-extrabold text-slate-400 uppercase tracking-widest">Keterangan</p>
                    <div class="mt-3 space-y-2 text-sm text-slate-600">
                        <p><span class="font-extrabold">Full Screen:</span> gunakan tombol Full Screen pada video.</p>
                        <p><span class="font-extrabold">Toggle Subtitle:</span> gunakan tombol kuning-orange untuk mengaktifkan/menonaktifkan subtitle.</p>
                        <a href="/video" wire:navigate class="inline-flex items-center gap-2 text-[#3155A6] font-extrabold mt-3">
                            Kembali ke daftar video
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        </a>
                    </div>
                </div>
            </aside>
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
                    <p>info@mdmcdiy.org</p>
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

    @if(!$video->video_file_path && $video->has_local_subtitle_content)
        <script src="https://www.youtube.com/iframe_api"></script>
    @endif

    @if($video->has_local_subtitle_content)
        <script>
            (function () {
                const iframeId = 'youtube-player';
                const overlayId = 'custom-subtitle-overlay';
                const panelId = 'custom-subtitle-panel';
                const transcriptContainerId = 'transcriptContainer';
                const transcriptMetaId = 'transcriptMeta';
                const copyTranscriptId = 'copyTranscript';
                const downloadTranscriptId = 'downloadTranscript';
                const transcriptSearchId = 'transcriptSearch';
                const clearTranscriptSearchId = 'clearTranscriptSearch';
                const toggleTranscriptFollowId = 'toggleTranscriptFollow';
                const toggleTranscriptFollowKnobId = 'toggleTranscriptFollowKnob';
                const subtitleUrl = @json($video->subtitle_file_path ? $video->download_url : null);
                const subtitleInline = @json($video->subtitle_text ?: null);
                const subtitleFormat = @json(strtolower((string) ($video->subtitle_format ?: 'vtt')));
                const html5Video = document.getElementById('html5-player');
                const isYouTube = !!document.getElementById(iframeId);

                const overlayEl = document.getElementById(overlayId);
                const panelEl = document.getElementById(panelId);
                const transcriptEl = document.getElementById(transcriptContainerId);
                const transcriptMetaEl = document.getElementById(transcriptMetaId);
                const copyBtn = document.getElementById(copyTranscriptId);
                const downloadBtn = document.getElementById(downloadTranscriptId);
                const searchInput = document.getElementById(transcriptSearchId);
                const clearSearchBtn = document.getElementById(clearTranscriptSearchId);
                const followBtn = document.getElementById(toggleTranscriptFollowId);
                const followKnob = document.getElementById(toggleTranscriptFollowKnobId);
                if (!overlayEl && !panelEl && !transcriptEl) return;

                let cues = [];
                let player = null;
                let enabled = true;
                let timer = null;
                let activeTranscriptKey = null;
                let followTranscript = true;

                function parseTimestamp(value) {
                    const cleaned = (value || '').trim().replace(',', '.');
                    const full = cleaned.match(/^(\d{2,}):(\d{2}):(\d{2})\.(\d{3})$/);
                    if (full) {
                        const h = Number(full[1]);
                        const m = Number(full[2]);
                        const s = Number(full[3]);
                        const ms = Number(full[4]);
                        return h * 3600 + m * 60 + s + ms / 1000;
                    }

                    const short = cleaned.match(/^(\d{1,2}):(\d{2})\.(\d{3})$/);
                    if (short) {
                        const m = Number(short[1]);
                        const s = Number(short[2]);
                        const ms = Number(short[3]);
                        return m * 60 + s + ms / 1000;
                    }

                    return null;
                }

                function parseVtt(text) {
                    const raw = (text || '').replace(/\r/g, '');
                    const lines = raw.split('\n');
                    const parsed = [];

                    let i = 0;
                    if (lines[i] && lines[i].trim().startsWith('WEBVTT')) {
                        i++;
                    }

                    while (i < lines.length) {
                        while (i < lines.length && lines[i].trim() === '') i++;
                        if (i >= lines.length) break;

                        if (lines[i] && !lines[i].includes('-->') && lines[i + 1] && lines[i + 1].includes('-->')) {
                            i++;
                        }

                        const timeLine = (lines[i] || '').trim();
                        if (!timeLine.includes('-->')) {
                            i++;
                            continue;
                        }

                        const [startRaw, endRaw] = timeLine.split('-->').map(v => (v || '').trim().split(' ')[0]);
                        const start = parseTimestamp(startRaw);
                        const end = parseTimestamp(endRaw);
                        i++;

                        const cueLines = [];
                        while (i < lines.length && lines[i].trim() !== '') {
                            cueLines.push(lines[i]);
                            i++;
                        }

                        const cueText = cueLines.join('\n').trim();
                        if (start !== null && end !== null && cueText !== '') {
                            parsed.push({ start, end, text: cueText });
                        }
                    }

                    return parsed;
                }

                function parseSrt(text) {
                    const raw = (text || '').replace(/\r/g, '').trim();
                    if (!raw) return [];

                    const blocks = raw.split(/\n\n+/);
                    const parsed = [];

                    for (const block of blocks) {
                        const lines = block.split('\n').filter(Boolean);
                        if (!lines.length) continue;

                        let timeLineIndex = 0;
                        if (!lines[0].includes('-->') && lines[1] && lines[1].includes('-->')) {
                            timeLineIndex = 1;
                        }

                        const timeLine = lines[timeLineIndex] || '';
                        if (!timeLine.includes('-->')) continue;

                        const [startRaw, endRaw] = timeLine.split('-->').map(v => (v || '').trim().split(' ')[0]);
                        const start = parseTimestamp(startRaw);
                        const end = parseTimestamp(endRaw);
                        if (start === null || end === null) continue;

                        const cueText = lines.slice(timeLineIndex + 1).join('\n').trim();
                        if (cueText !== '') {
                            parsed.push({ start, end, text: cueText });
                        }
                    }

                    return parsed;
                }

                function parseSubtitle(text) {
                    if (subtitleFormat === 'srt') return parseSrt(text);
                    return parseVtt(text);
                }

                function formatTime(seconds) {
                    const s = Math.max(0, Math.floor(seconds || 0));
                    const h = Math.floor(s / 3600);
                    const m = Math.floor((s % 3600) / 60);
                    const r = s % 60;
                    if (h > 0) return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
                    return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
                }

                function cueTextPlain(text) {
                    return (text || '')
                        .replace(/<[^>]*>/g, '')
                        .replace(/\s+/g, ' ')
                        .trim();
                }

                function currentQuery() {
                    return (searchInput ? String(searchInput.value || '') : '').trim();
                }

                function filteredCues() {
                    const q = currentQuery();
                    if (q === '') return cues;
                    const needle = q.toLowerCase();
                    return cues.filter(c => cueTextPlain(c.text).toLowerCase().includes(needle));
                }

                function seekTo(seconds) {
                    const t = Math.max(0, Number(seconds || 0));
                    if (isYouTube) {
                        if (player && typeof player.seekTo === 'function') {
                            try { player.seekTo(t, true); } catch (e) {}
                        }
                        return;
                    }
                    if (html5Video && typeof html5Video.currentTime === 'number') {
                        html5Video.currentTime = t;
                        try { html5Video.play?.(); } catch (e) {}
                    }
                }

                function renderTranscript() {
                    if (!transcriptEl) return;

                    if (!cues.length) {
                        transcriptEl.innerHTML = '<div class="text-slate-600 font-semibold">Transkrip belum tersedia.</div>';
                        if (transcriptMetaEl) transcriptMetaEl.textContent = '';
                        if (copyBtn) copyBtn.disabled = true;
                        if (downloadBtn) downloadBtn.disabled = true;
                        if (searchInput) searchInput.disabled = true;
                        if (clearSearchBtn) clearSearchBtn.disabled = true;
                        return;
                    }

                    const shown = filteredCues();
                    const q = currentQuery();

                    if (searchInput) searchInput.disabled = false;
                    if (clearSearchBtn) clearSearchBtn.disabled = false;
                    if (clearSearchBtn) clearSearchBtn.disabled = q === '';

                    const hasShown = shown.length > 0;
                    if (copyBtn) copyBtn.disabled = !hasShown;
                    if (downloadBtn) downloadBtn.disabled = !hasShown;

                    if (transcriptMetaEl) {
                        transcriptMetaEl.textContent = q === ''
                            ? (cues.length + ' baris')
                            : ('Hasil: ' + shown.length + ' dari ' + cues.length + ' baris');
                    }

                    const fragment = document.createDocumentFragment();
                    const list = document.createElement('div');
                    list.className = 'divide-y divide-slate-200';

                    if (!hasShown) {
                        const empty = document.createElement('div');
                        empty.className = 'text-slate-600 font-semibold';
                        empty.textContent = 'Tidak ada hasil untuk pencarian ini.';
                        fragment.appendChild(empty);
                        transcriptEl.innerHTML = '';
                        transcriptEl.appendChild(fragment);
                        return;
                    }

                    shown.forEach(function (cue, idx) {
                        const row = document.createElement('button');
                        row.type = 'button';
                        row.className = 'w-full text-left py-3 px-2 rounded-xl hover:bg-white/70 transition-colors';
                        row.dataset.transcriptStart = String(cue.start);
                        row.setAttribute('aria-label', 'Lompat ke ' + formatTime(cue.start));
                        row.addEventListener('click', function () {
                            seekTo(cue.start);
                            setActiveTranscript(cue.start);
                        });

                        const top = document.createElement('div');
                        top.className = 'flex items-center justify-between gap-3';

                        const time = document.createElement('div');
                        time.className = 'text-xs font-mono text-slate-500';
                        time.textContent = formatTime(cue.start);

                        const no = document.createElement('div');
                        no.className = 'text-[10px] font-extrabold uppercase tracking-widest text-slate-400';
                        no.textContent = '#' + String(idx + 1);

                        top.appendChild(time);
                        top.appendChild(no);

                        const text = document.createElement('div');
                        text.className = 'mt-1 text-slate-700 font-semibold leading-relaxed';
                        text.textContent = cueTextPlain(cue.text);

                        row.appendChild(top);
                        row.appendChild(text);
                        list.appendChild(row);
                    });

                    fragment.appendChild(list);
                    transcriptEl.innerHTML = '';
                    transcriptEl.appendChild(fragment);
                }

                function updateSubtitleText(text) {
                    const value = text || '';
                    if (!enabled || value === '') {
                        if (panelEl) panelEl.textContent = '';
                        if (overlayEl) overlayEl.textContent = '';
                        return;
                    }

                    if (panelEl) panelEl.textContent = value;
                    if (overlayEl) overlayEl.textContent = value;
                }

                function setActiveTranscript(startSeconds) {
                    if (!transcriptEl) return;
                    const key = typeof startSeconds === 'number' ? String(startSeconds) : null;
                    if (key === activeTranscriptKey) return;

                    if (activeTranscriptKey) {
                        const prev = transcriptEl.querySelector('[data-transcript-start="' + activeTranscriptKey + '"]');
                        if (prev) {
                            prev.classList.remove('bg-blue-50');
                            prev.classList.remove('ring-2');
                            prev.classList.remove('ring-blue-200');
                        }
                    }

                    activeTranscriptKey = key;
                    if (!key) return;

                    const el = transcriptEl.querySelector('[data-transcript-start="' + key + '"]');
                    if (!el) return;
                    el.classList.add('bg-blue-50', 'ring-2', 'ring-blue-200');
                    try {
                        if (followTranscript) {
                            el.scrollIntoView({ block: 'nearest' });
                        }
                    } catch (e) {}
                }

                function findActiveCue(t) {
                    for (let i = 0; i < cues.length; i++) {
                        const cue = cues[i];
                        if (t >= cue.start && t <= cue.end) return cue;
                    }
                    return null;
                }

                function tick() {
                    if (!enabled) {
                        updateSubtitleText('');
                        setActiveTranscript(null);
                        return;
                    }
                    if (!cues.length) return;

                    if (isYouTube) {
                        if (!player || typeof player.getCurrentTime !== 'function') return;
                    } else {
                        if (!html5Video || typeof html5Video.currentTime !== 'number') return;
                    }

                    const t = isYouTube ? player.getCurrentTime() : html5Video.currentTime;
                    const cue = findActiveCue(t);
                    updateSubtitleText(cue ? cue.text : '');
                    setActiveTranscript(cue ? cue.start : null);
                }

                function start() {
                    if (timer) return;
                    timer = window.setInterval(tick, 300);
                }

                async function loadCues() {
                    try {
                        if (subtitleUrl) {
                            const response = await fetch(subtitleUrl, { cache: 'no-store' });
                            if (!response.ok) throw new Error('fetch failed');
                            cues = parseSubtitle(await response.text());
                            return;
                        }
                    } catch (e) {}

                    if (subtitleInline) {
                        cues = parseSubtitle(subtitleInline);
                    }
                }

                function initPlayer() {
                    if (player) return;
                    if (!window.YT || typeof window.YT.Player !== 'function') return;
                    player = new window.YT.Player(iframeId, {
                        events: {
                            onReady: function () {
                                start();
                                renderTranscript();
                            },
                        },
                    });
                }

                window.addEventListener('yt-subtitle-toggle', (e) => {
                    enabled = !!(e && e.detail && e.detail.enabled);
                    if (!enabled) updateSubtitleText('');
                });

                const previous = window.onYouTubeIframeAPIReady;
                window.onYouTubeIframeAPIReady = function () {
                    if (typeof previous === 'function') {
                        try { previous(); } catch (e) {}
                    }
                    initPlayer();
                };

                loadCues().then(() => {
                    if (!isYouTube) {
                        start();
                        renderTranscript();
                        return;
                    }
                    if (window.YT && typeof window.YT.Player === 'function') {
                        initPlayer();
                    }
                });

                if (copyBtn) {
                    copyBtn.addEventListener('click', async () => {
                        try {
                            const shown = filteredCues();
                            if (!shown.length) return;
                            const text = shown
                                .map(c => '[' + formatTime(c.start) + '] ' + cueTextPlain(c.text))
                                .join('\n');

                            await navigator.clipboard.writeText(text);
                            copyBtn.textContent = 'Tersalin';
                            window.setTimeout(() => {
                                copyBtn.textContent = 'Salin Transkrip';
                            }, 1200);
                        } catch (e) {}
                    });
                }

                if (downloadBtn) {
                    downloadBtn.addEventListener('click', () => {
                        try {
                            const shown = filteredCues();
                            if (!shown.length) return;
                            const title = @json($video->judul);
                            const safe = String(title || 'transkrip')
                                .replace(/[\\/:*?"<>|]+/g, '-')
                                .replace(/\s+/g, ' ')
                                .trim()
                                .slice(0, 80) || 'transkrip';

                            const text = shown
                                .map(c => '[' + formatTime(c.start) + '] ' + cueTextPlain(c.text))
                                .join('\n');

                            const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
                            const url = URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.href = url;
                            a.download = safe + ' — transkrip.txt';
                            document.body.appendChild(a);
                            a.click();
                            a.remove();
                            URL.revokeObjectURL(url);
                        } catch (e) {}
                    });
                }

                if (searchInput) {
                    searchInput.addEventListener('input', () => {
                        renderTranscript();
                    });
                }

                if (clearSearchBtn) {
                    clearSearchBtn.addEventListener('click', () => {
                        if (searchInput) searchInput.value = '';
                        renderTranscript();
                    });
                }

                function syncFollowUI() {
                    if (!followBtn || !followKnob) return;
                    followBtn.setAttribute('aria-pressed', followTranscript ? 'true' : 'false');
                    followBtn.classList.toggle('bg-emerald-500', followTranscript);
                    followBtn.classList.toggle('bg-slate-300', !followTranscript);
                    followKnob.classList.toggle('translate-x-5', followTranscript);
                    followKnob.classList.toggle('translate-x-1', !followTranscript);
                }

                try {
                    const stored = localStorage.getItem('transcript-follow');
                    if (stored === 'false') followTranscript = false;
                    if (stored === 'true') followTranscript = true;
                } catch (e) {}

                syncFollowUI();

                if (followBtn) {
                    followBtn.addEventListener('click', () => {
                        followTranscript = !followTranscript;
                        try { localStorage.setItem('transcript-follow', String(followTranscript)); } catch (e) {}
                        syncFollowUI();
                        window.dispatchEvent(new CustomEvent('visual-feedback', { detail: { message: followTranscript ? 'Follow transkrip aktif' : 'Follow transkrip nonaktif' } }));
                    });
                }

                window.addEventListener('beforeunload', () => {
                    if (timer) window.clearInterval(timer);
                    timer = null;
                });
            })();
        </script>
    @endif

    <script>
        (function () {
            const customFullscreenButton = document.getElementById('customFullscreenButton');
            const fullscreenWrapper = document.getElementById('youtubeFullscreenWrapper');
            const youtubeExitFullscreenButton = document.getElementById('youtubeExitFullscreenButton');

            if (customFullscreenButton && fullscreenWrapper) {
                customFullscreenButton.addEventListener('click', async () => {
                    try {
                        if (!document.fullscreenElement) {
                            await fullscreenWrapper.requestFullscreen();
                            customFullscreenButton.textContent = 'Exit Full Screen';
                        } else {
                            await document.exitFullscreen();
                            customFullscreenButton.textContent = 'Full Screen';
                        }
                    } catch (e) {}
                });

                document.addEventListener('fullscreenchange', () => {
                    customFullscreenButton.textContent = document.fullscreenElement ? 'Exit Full Screen' : 'Full Screen';
                });
            }

            if (youtubeExitFullscreenButton) {
                youtubeExitFullscreenButton.addEventListener('click', async () => {
                    try {
                        if (document.fullscreenElement) {
                            await document.exitFullscreen();
                        }
                    } catch (e) {}
                });
            }
        })();
    </script>
</div>
