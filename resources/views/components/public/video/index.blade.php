<?php
use Livewire\Component;
use App\Models\Video;

new class extends Component {
    public function with()
    {
        return [
            'videos' => Video::query()->where('is_active', true)->latest()->paginate(12),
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
                <a href="/layanan" class="text-blue-100 hover:text-white font-bold text-sm">Layanan</a>
                <a href="/berita" class="text-blue-100 hover:text-white font-bold text-sm">Berita</a>
                <a href="/galeri" class="text-blue-100 hover:text-white font-bold text-sm">Galeri</a>
                <a href="/donasi" class="text-blue-100 hover:text-white font-bold text-sm">Donasi</a>
                <a href="/video" class="text-white font-extrabold text-sm border-b-2 border-white pb-1">Video</a>
                {{-- <a href="/belajar-bisindo" class="text-blue-100 hover:text-white font-bold text-sm">BISINDO</a> --}}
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
            <p class="text-blue-100/80 text-xs font-extrabold uppercase tracking-widest">Video</p>
            <h1 class="mt-2 text-3xl lg:text-4xl font-extrabold text-white">Video Edukasi & Mitigasi</h1>
            <p class="mt-3 text-blue-100/90 font-semibold max-w-3xl">Pilih video untuk melihat pemutar dengan inset BISINDO.</p>
        </div>
    </header>

    <main class="px-6 lg:px-12 py-10">
        <div class="max-w-[1280px] mx-auto space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($videos as $video)
                    @php
                        $fallbackThumb = 'https://images.unsplash.com/photo-1593113598332-cd288d649433?w=1200&q=80&sig=' . ((int) $video->id * 11);
                        $embed = trim((string) ($video->video_embed_url ?? ''));
                        $videoId = null;

                        if ($embed !== '') {
                            if (preg_match('#youtube(?:-nocookie)?\.com/embed/([^?&/]+)#i', $embed, $m)) {
                                $videoId = $m[1];
                            } elseif (preg_match('#youtu\.be/([^?&/]+)#i', $embed, $m)) {
                                $videoId = $m[1];
                            } elseif (preg_match('#youtube\.com/watch\?[^#]*v=([^&]+)#i', $embed, $m)) {
                                $videoId = $m[1];
                            } elseif (preg_match('#youtube\.com/shorts/([^?&/]+)#i', $embed, $m)) {
                                $videoId = $m[1];
                            }
                        }

                        $isLocal = !empty($video->video_file_path);
                        $localVideoSrc = $isLocal ? $video->video_url : null;
                        $thumb = $videoId ? ('https://i.ytimg.com/vi/' . $videoId . '/hqdefault.jpg') : $fallbackThumb;
                    @endphp
                    <a href="/video/{{ $video->id }}" wire:navigate class="group bg-white rounded-3xl border border-slate-100 overflow-hidden hover:shadow-md transition-all">
                        <div class="relative aspect-video overflow-hidden">
                            <img
                                src="{{ $thumb }}"
                                @if($localVideoSrc)
                                    data-local-video-src="{{ $localVideoSrc }}"
                                @endif
                                onerror="this.onerror=null;this.src='{{ $fallbackThumb }}';"
                                alt="{{ $video->judul }}"
                                class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                            >
                            <div class="absolute inset-0 bg-[#0B1635]/25"></div>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <div class="w-12 h-12 rounded-full bg-white/85 backdrop-blur border border-white/50 flex items-center justify-center shadow-lg shadow-black/20">
                                    <svg class="w-6 h-6 text-[#233876]" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                </div>
                            </div>
                        </div>
                        <div class="p-6">
                            <div class="flex flex-wrap items-center gap-2">
                                @if($video->subtitle_file_path || $video->subtitle_text)
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-[10px] font-extrabold uppercase tracking-widest text-green-700">Subtitle</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-extrabold uppercase tracking-widest text-slate-600">Tanpa Subtitle</span>
                                @endif

                                @if($video->bisindo_embed_url)
                                    <span class="rounded-full bg-blue-100 px-3 py-1 text-[10px] font-extrabold uppercase tracking-widest text-blue-700">BISINDO</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Views</span>
                                <span class="text-xs font-mono text-slate-500">{{ number_format($video->views_count) }}</span>
                            </div>
                            <p class="mt-3 text-lg font-extrabold text-slate-900 group-hover:text-[#3155A6] transition-colors leading-snug">{{ $video->judul }}</p>
                            <p class="mt-2 text-sm text-slate-500 line-clamp-3">{{ $video->deskripsi }}</p>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="bg-white rounded-3xl border border-slate-100 p-6">
                {{ $videos->links() }}
            </div>
        </div>
    </main>

    <script>
        (function () {
            function generateThumbnail(img) {
                const src = img.getAttribute('data-local-video-src');
                if (!src) return;
                if (img.dataset.thumbProcessed === '1') return;
                img.dataset.thumbProcessed = '1';

                const cacheKey = 'localVideoThumb:' + src;
                try {
                    const cached = sessionStorage.getItem(cacheKey);
                    if (cached) {
                        img.src = cached;
                        return;
                    }
                } catch (e) {}

                const video = document.createElement('video');
                video.src = src;
                video.muted = true;
                video.playsInline = true;
                video.preload = 'metadata';
                video.crossOrigin = 'anonymous';

                const cleanup = () => {
                    try {
                        video.removeAttribute('src');
                        video.load();
                    } catch (e) {}
                };

                const onError = () => {
                    cleanup();
                };

                video.addEventListener('error', onError, { once: true });
                video.addEventListener('loadeddata', () => {
                    let targetTime = 0.1;
                    if (Number.isFinite(video.duration) && video.duration > 0) {
                        targetTime = Math.min(1, Math.max(0.1, video.duration * 0.05));
                    }
                    try {
                        video.currentTime = targetTime;
                    } catch (e) {
                        onError();
                        return;
                    }

                    video.addEventListener('seeked', () => {
                        try {
                            const w = video.videoWidth || 1280;
                            const h = video.videoHeight || 720;
                            const maxW = 720;
                            const scale = Math.min(1, maxW / w);
                            const canvas = document.createElement('canvas');
                            canvas.width = Math.max(1, Math.round(w * scale));
                            canvas.height = Math.max(1, Math.round(h * scale));
                            const ctx = canvas.getContext('2d');
                            if (!ctx) {
                                onError();
                                return;
                            }
                            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                            const dataUrl = canvas.toDataURL('image/jpeg', 0.82);
                            img.src = dataUrl;
                            try { sessionStorage.setItem(cacheKey, dataUrl); } catch (e) {}
                            cleanup();
                        } catch (e) {
                            onError();
                        }
                    }, { once: true });
                }, { once: true });
            }

            function initLocalThumbs() {
                const imgs = Array.from(document.querySelectorAll('img[data-local-video-src]'));
                if (!imgs.length) return;

                if ('IntersectionObserver' in window) {
                    const io = new IntersectionObserver((entries) => {
                        for (const entry of entries) {
                            if (!entry.isIntersecting) continue;
                            io.unobserve(entry.target);
                            generateThumbnail(entry.target);
                        }
                    }, { rootMargin: '200px' });

                    imgs.forEach(img => io.observe(img));
                    return;
                }

                imgs.forEach(generateThumbnail);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initLocalThumbs, { once: true });
            } else {
                initLocalThumbs();
            }

            document.addEventListener('livewire:navigated', initLocalThumbs);
        })();
    </script>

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
</div>
