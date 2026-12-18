@php($isMobile = $mobile ?? false)

<div class="p-6 border-b border-white/10 flex items-center gap-3">
    <img src="{{ asset('images/logo.webp') }}" class="w-10 h-10" alt="MDMC DIY Logo">
    <div class="leading-tight">
        <h1 class="font-extrabold text-sm tracking-wide text-white">MDMC</h1>
        <h1 class="font-extrabold text-lg tracking-tight text-blue-200">DIY</h1>
    </div>
    @if($isMobile)
        <button type="button" class="ml-auto inline-flex items-center justify-center w-10 h-10 rounded-lg hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70" aria-label="Tutup menu" @click="sidebarOpen = false">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    @endif
</div>

<nav class="flex-grow py-6 overflow-y-auto px-4 space-y-8">
    <div class="space-y-1">
        <a href="/dashboard" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('dashboard') ? 'bg-white/10 text-white' : '' }}">
            <svg class="w-5 h-5 {{ request()->is('dashboard') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            Dashboard
        </a>
    </div>

    <div class="space-y-2">
        <p class="px-4 text-[10px] font-bold text-slate-300/80 uppercase tracking-wider">Manajemen Bencana</p>
        <div class="space-y-1">
            <a href="/disaster-events" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('disaster-events*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('disaster-events*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 01.553-.894L9 2m0 18l6-3m-6 3V2m6 15l5.447 2.724A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 2" />
                </svg>
                Peristiwa Bencana
            </a>
            <a href="/disaster-events/history" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('disaster-events/history') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('disaster-events/history') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                History
            </a>
        </div>
    </div>

    <div class="space-y-2">
        <p class="px-4 text-[10px] font-bold text-slate-300/80 uppercase tracking-wider">Data Master</p>
        <div class="space-y-1">
            <a href="/donatur" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('donatur*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('donatur*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                Donatur
            </a>
            <a href="/barang" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('barang') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('barang') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                Logistik
            </a>
            <a href="/lokasi" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('lokasi*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('lokasi*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Lokasi Bencana
            </a>
        </div>
    </div>

    <div class="space-y-2">
        <p class="px-4 text-[10px] font-bold text-slate-300/80 uppercase tracking-wider">Manajemen Logistik</p>
        <div class="space-y-1">
            <a href="/barang-masuk" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('barang-masuk*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('barang-masuk*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12" />
                </svg>
                Logistik Masuk
            </a>
            <a href="/barang-keluar" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('barang-keluar*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('barang-keluar*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6" />
                </svg>
                Logistik Keluar
            </a>
            <a href="/kebutuhan" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('kebutuhan*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('kebutuhan*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                </svg>
                Logistik Kebutuhan
            </a>
            <a href="/admin/bantuan-request" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('admin/bantuan-request*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('admin/bantuan-request*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                Permintaan Masyarakat
            </a>
            <a href="/barang-rusak" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('barang-rusak*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('barang-rusak*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                Barang Rusak/Expired
            </a>
        </div>
    </div>

    <div class="space-y-2">
        <p class="px-4 text-[10px] font-bold text-slate-300/80 uppercase tracking-wider">Report</p>
        <div class="space-y-1">
            <a href="/laporan" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('laporan*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('laporan*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Cetak Laporan
            </a>
        </div>
    </div>

    <div class="space-y-2">
        <p class="px-4 text-[10px] font-bold text-slate-300/80 uppercase tracking-wider">Settings</p>
        <div class="space-y-1">
            <a href="/settings" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('settings*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('settings*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Pengaturan Beranda
            </a>
            <a href="/settings/profil" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('settings/profil') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('settings/profil') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14a7 7 0 100-14 7 7 0 000 14z" />
                </svg>
                Pengaturan Profil
            </a>
            <a href="/settings/layanan" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('settings/layanan') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('settings/layanan') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Pengaturan Layanan
            </a>
            <a href="/settings/berita" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('settings/berita') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('settings/berita') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                Pengaturan Berita
            </a>
            <a href="/settings/galeri" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('settings/galeri') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('settings/galeri') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                Pengaturan Galeri
            </a>
            <a href="/settings/donasi" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('settings/donasi') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('settings/donasi') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-10V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Pengaturan Donasi
            </a>
            <a href="/admin/video" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('admin/video*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('admin/video*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14m-6 4h6a2 2 0 002-2V8a2 2 0 00-2-2H9a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                Konten Video
            </a>
            <a href="/user" class="flex items-center gap-3 px-4 py-2 rounded-lg transition-colors font-semibold text-slate-200 hover:bg-white/10 hover:text-white {{ request()->is('user*') ? 'bg-white/10 text-white' : '' }}">
                <svg class="w-5 h-5 {{ request()->is('user*') ? 'text-white' : 'text-slate-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                User Management
            </a>
        </div>
    </div>
</nav>
