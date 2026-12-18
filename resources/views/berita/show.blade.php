@component('layouts.app')
<div class="min-h-screen bg-[#F6F9FF]">
    <style>
        .article-content h1,
        .article-content h2,
        .article-content h3 {
            font-weight: 800;
            color: #0f172a;
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
        }
        .article-content p {
            margin-bottom: 1rem;
            line-height: 1.8;
            color: #334155;
        }
        .article-content ul,
        .article-content ol {
            margin-left: 1.5rem;
            margin-bottom: 1rem;
        }
        .article-content img {
            max-width: 100%;
            border-radius: 16px;
            margin: 1.5rem 0;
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
                <a href="/berita" class="text-white font-extrabold text-sm border-b-2 border-white pb-1">Berita</a>
                <a href="/galeri" class="text-blue-100 hover:text-white font-bold text-sm">Galeri</a>
                <a href="/donasi" class="text-blue-100 hover:text-white font-bold text-sm">Donasi</a>
                <a href="/video" class="text-blue-100 hover:text-white font-bold text-sm">Video</a>
            </div>

            <div class="flex items-center gap-3">
                <a href="/login" class="hidden lg:inline-flex px-4 py-2 rounded-xl font-bold text-sm text-white bg-white/10 hover:bg-white/15 transition-colors">Login</a>
                <button @click="open = !open" class="lg:hidden p-2 rounded-xl bg-white/10 hover:bg-white/15 transition-colors" aria-label="Menu">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>

            <div x-show="open" x-cloak class="absolute top-20 left-0 right-0 bg-[#233876] border-b border-white/10 lg:hidden">
                <div class="px-6 py-4 space-y-2">
                    <a href="/" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Beranda</a>
                    <a href="/profil" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Profil</a>
                    <a href="/layanan" class="block px-3 py-2 rounded-xl font-bold text-blue-100 hover:bg-white/10 hover:text-white">Layanan</a>
                    <a href="/berita" class="block px-3 py-2 rounded-xl font-bold text-white bg-white/10">Berita</a>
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
        <div class="max-w-[1280px] mx-auto px-6 lg:px-12 py-8">
            <p class="text-blue-100/80 text-xs font-extrabold uppercase tracking-widest">Berita</p>
            <h1 class="mt-2 text-2xl lg:text-3xl font-extrabold text-white leading-tight">{{ $berita['title'] ?? 'Detail Berita' }}</h1>
        </div>
    </header>

    <main class="px-6 lg:px-12 py-10">
        <div class="max-w-[1280px] mx-auto space-y-6">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <nav class="text-sm font-semibold text-slate-500">
                    <a href="/" class="hover:text-slate-700">Beranda</a>
                    <span class="mx-2 text-slate-300">/</span>
                    <a href="{{ route('berita') }}" class="hover:text-slate-700">Berita</a>
                    <span class="mx-2 text-slate-300">/</span>
                    <span class="text-slate-700">{{ $berita['title'] ?? '-' }}</span>
                </nav>

                <a href="{{ route('berita') }}" class="inline-flex items-center gap-2 font-extrabold text-sm text-[#233876] hover:text-[#1E66FF]">
                    <span aria-hidden="true">←</span>
                    Kembali ke Berita
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <article class="lg:col-span-8 bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="aspect-video bg-slate-100 overflow-hidden">
                        <img src="{{ $berita['img'] ?? 'https://images.unsplash.com/photo-1521737604893-d14cc237f11d?w=1200&q=80' }}" alt="" class="w-full h-full object-cover">
                    </div>
                    <div class="p-6 sm:p-8 space-y-5">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="bg-[#F6F9FF] border border-slate-200 text-slate-700 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-widest">
                                {{ $berita['category'] ?? 'Berita' }}
                            </span>
                            <span class="text-xs font-mono text-slate-400">
                                {{ \Carbon\Carbon::parse($berita['date'] ?? now())->format('Y-m-d') }}
                            </span>
                        </div>

                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">
                            {{ $berita['title'] ?? '-' }}
                        </h2>

                        <div class="article-content prose prose-slate max-w-none leading-relaxed">
                            {!! $berita['content'] ?? '' !!}
                        </div>
                    </div>
                </article>

                <aside class="lg:col-span-4 space-y-6">
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-5">
                            <h3 class="text-lg font-extrabold text-slate-900">
                                Berita Terbaru
                            </h3>
                            <span class="text-xs font-bold uppercase tracking-widest text-slate-400">
                                Terbaru
                            </span>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach($beritaTerbaru as $item)
                                <a href="{{ route('berita.show', $item['__slug'] ?? (string) ($item['__id'] ?? 0)) }}"
                                   class="block py-4 hover:text-blue-700">
                                    <h4 class="font-bold text-slate-900 leading-snug">
                                        {{ $item['title'] ?? '-' }}
                                    </h4>
                                    <p class="mt-1 text-sm text-slate-400">
                                        {{ \Carbon\Carbon::parse($item['date'] ?? now())->format('Y-m-d') }}
                                    </p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </aside>
            </div>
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
</div>
@endcomponent
