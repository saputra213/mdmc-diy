<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MDMC DIY</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/logo.webp') }}">
    <link rel="shortcut icon" href="{{ asset('images/logo.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.webp') }}">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <style>
        body {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, "Apple Color Emoji", "Segoe UI Emoji";
        }
        [x-cloak] { display: none !important; }

        /* HIGH CONTRAST MODE — underline TEBAL semua link agar jelas tanpa warna */
        html body.high-contrast a,
        html body.high-contrast nav a,
        html body.high-contrast aside a,
        html body.high-contrast header a,
        html body.high-contrast footer a,
        html body.high-contrast table a,
        html body.high-contrast [class*="btn"] a,
        html body.high-contrast [role="button"] {
            text-decoration: underline !important;
            text-decoration-thickness: 2px !important;
            text-underline-offset: 4px !important;
        }

        /* LARGE TEXT MODE — sekarang MENCAKUP SEMUA AREA (bukan cuma main!) */
        html body.text-large,
        html body.text-large *:not(svg):not(path):not(circle):not(line):not(polyline):not(polygon):not(rect):not(ellipse):not(text):not(tspan):not(script):not(style):not(.swal2-timer-progress-bar):not(video):not(canvas):not(iframe):not(img) {
            font-size: clamp(18px, 1.25vw, 22px) !important;
            line-height: 1.65 !important;
            letter-spacing: 0.03em !important;
            word-spacing: 0.08em !important;
        }
        html body.text-large h1 { font-size: clamp(28px, 2.4vw, 38px) !important; font-weight: 900 !important; }
        html body.text-large h2 { font-size: clamp(24px, 2.1vw, 31px) !important; font-weight: 800 !important; }
        html body.text-large h3 { font-size: clamp(21px, 1.8vw, 27px) !important; font-weight: 800 !important; }
        html body.text-large h4,
        html body.text-large h5,
        html body.text-large h6 { font-size: clamp(19px, 1.45vw, 24px) !important; font-weight: 800 !important; }
        html body.text-large aside,
        html body.text-large header,
        html body.text-large nav,
        html body.text-large footer,
        html body.text-large nav a,
        html body.text-large aside a,
        html body.text-large header a,
        html body.text-large header p,
        html body.text-large footer p,
        html body.text-large nav span,
        html body.text-large aside span,
        html body.text-large [class*="sidebar"] a,
        html body.text-large [class*="sidebar"] span,
        html body.text-large [class*="breadcrumb"] *,
        html body.text-large table,
        html body.text-large table th,
        html body.text-large table td,
        html body.text-large [class*="card"] *,
        html body.text-large [class*="panel"] *,
        html body.text-large label,
        html body.text-large input,
        html body.text-large textarea,
        html body.text-large select,
        html body.text-large option,
        html body.text-large form,
        html body.text-large button,
        html body.text-large a,
        html body.text-large [class*="btn"] *,
        html body.text-large [class*="badge"],
        html body.text-large [class*="tag"],
        html body.text-large [class*="label"],
        html body.text-large small,
        html body.text-large .small,
        html body.text-large .text-xs,
        html body.text-large .text-sm,
        html body.text-large .swal2-title,
        html body.text-large .swal2-html-container,
        html body.text-large .swal2-popup,
        html body.text-large .swal2-toast,
        html body.text-large .alert,
        html body.text-large .error,
        html body.text-large .success,
        html body.text-large .warning,
        html body.text-large .info {
            font-size: clamp(17px, 1.18vw, 21px) !important;
            line-height: 1.6 !important;
            font-weight: 700 !important;
        }
        html body.text-large .swal2-checkbox,
        html body.text-large .swal2-checkbox input,
        html body.text-large .swal2-checkbox .swal2-label {
            display: none !important;
        }
        html body.text-large table th,
        html body.text-large label,
        html body.text-large [class*="badge"],
        html body.text-large [class*="tag"],
        html body.text-large .swal2-title {
            font-weight: 800 !important;
        }

        @font-face {
            font-family: 'BK Bisindo';
            src: url('{{ asset('fonts/bk-bisindo/BkBisindo-Regular.ttf') }}') format('truetype');
            font-display: swap;
        }

        .bisindo-font {
            font-family: 'BK Bisindo', Arial, sans-serif;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            font-size: 1.5rem;
        }
    </style>
</head>
<body @class([
    'bg-gray-100 text-slate-900 antialiased h-full overflow-hidden',
    'authenticated-admin-layout' => auth()->check(),
])>
    <div class="flex h-screen overflow-hidden" x-data="{ 
        sidebarOpen: false,
        visualMode: localStorage.getItem('visual-mode') === 'true',
        highContrast: localStorage.getItem('high-contrast') === 'true',
        largeText: localStorage.getItem('large-text') === 'true',
        zoomLevel: parseInt(localStorage.getItem('zoom-level') || '100'),
        accessibilityMenuOpen: false,
        flash: false,
        message: '',
        
        toggleVisual() {
            this.visualMode = !this.visualMode;
            localStorage.setItem('visual-mode', this.visualMode);
            Swal.fire({
                title: 'Mode Visual ' + (this.visualMode ? 'Aktif' : 'Nonaktif'),
                text: this.visualMode ? 'Layar akan berkedip kuning saat ada notifikasi baru.' : 'Notifikasi akan berjalan normal.',
                icon: 'info',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                zIndex: 99999
            });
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
            this.accessibilityMenuOpen = false;
        },

        init() {
            document.body.classList.toggle('high-contrast', this.highContrast);
            document.body.classList.toggle('text-large', this.largeText);
            document.body.style.zoom = `${this.zoomLevel}%`;

            const mq = window.matchMedia('(min-width: 1024px)');
            if (mq.matches) {
                this.sidebarOpen = false;
            }
            const onChange = (e) => {
                if (e.matches) {
                    this.sidebarOpen = false;
                }
            };
            if (typeof mq.addEventListener === 'function') {
                mq.addEventListener('change', onChange);
            } else if (typeof mq.addListener === 'function') {
                mq.addListener(onChange);
            }
        },

        triggerFlash(msg) {
            this.message = msg;
            const deafMode = localStorage.getItem('deafAccessibilityMode') === 'true';
            if (this.visualMode || deafMode) {
                this.flash = true;
                setTimeout(() => this.flash = false, deafMode ? 700 : 500);
            }

            Swal.fire({
                title: 'Notifikasi',
                text: msg,
                icon: 'success',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: deafMode ? 8000 : 4000,
                timerProgressBar: deafMode,
                zIndex: 99999
            });
        },

        logout() {
            Swal.fire({
                title: 'Logout?',
                text: 'Anda akan keluar dari sistem manajemen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Logout!',
                cancelButtonText: 'Batal',
                zIndex: 99999
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '/logout';
                }
            })
        }
    }" x-init="init" @visual-feedback.window="triggerFlash($event.detail.message)">
        
        <!-- Flash Overlay for Deaf Accessibility -->
        <div x-show="flash" 
             x-transition:enter="transition ease-out duration-100"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-yellow-400/40 z-[9000] pointer-events-none" 
             x-cloak>
        </div>

        <!-- SweetAlert2 z-index override (inline) - agar notifikasi selalu di atas flash kuning & floating button -->
        <style>
            .swal2-container,
            .swal2-container.swal2-shown,
            .swal2-container.swal2-top-end,
            .swal2-container.swal2-center {
                z-index: 99999 !important;
            }
            .swal2-popup.swal2-toast {
                z-index: 99999 !important;
                box-shadow: 0 20px 60px rgba(0,0,0,0.25) !important;
            }
        </style>

        <!-- Sidebar -->
        @auth
        <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 z-40 lg:hidden" x-cloak @click="sidebarOpen = false"></div>
        <aside x-show="sidebarOpen"
               x-transition:enter="transition ease-out duration-200"
               x-transition:enter-start="-translate-x-full"
               x-transition:enter-end="translate-x-0"
               x-transition:leave="transition ease-in duration-150"
               x-transition:leave-start="translate-x-0"
               x-transition:leave-end="-translate-x-full"
               class="fixed inset-y-0 left-0 w-72 max-w-[80vw] bg-[#001529] border-r border-white/10 text-white flex flex-col z-50 lg:hidden"
               x-cloak
               @keydown.escape.window="sidebarOpen = false">
            @include('layouts.partials.admin-sidebar', ['mobile' => true])
        </aside>

        <aside class="w-64 bg-[#001529] border-r border-white/10 text-white flex-shrink-0 flex flex-col hidden lg:flex">
            @include('layouts.partials.admin-sidebar', ['mobile' => false])
        </aside>
        @endauth

        <!-- Main Content -->
        <div class="flex-grow flex flex-col min-w-0 overflow-hidden">
            <!-- Header -->
            @auth
            @php
                $segment1 = request()->segment(1);
                $segment2 = request()->segment(2);

                $breadcrumbs = ['Dashboard'];
                $section = null;
                $page = null;

                $map = [
                    'donatur' => ['Data Master', 'Donatur'],
                    'barang' => ['Data Master', 'Data Logistik'],
                    'lokasi' => ['Data Master', 'Lokasi Bencana'],
                    'barang-masuk' => ['Manajemen Logistik', 'Logistik Masuk'],
                    'barang-keluar' => ['Manajemen Logistik', 'Logistik Keluar'],
                    'barang-rusak' => ['Manajemen Logistik', 'Barang Rusak/Expired'],
                    'kebutuhan' => ['Manajemen Logistik', 'Logistik Kebutuhan'],
                    'disaster-events' => ['Manajemen Bencana', 'Peristiwa Bencana'],
                    'laporan' => ['Report', 'Cetak Laporan'],
                    'settings' => ['Settings', 'Pengaturan'],
                    'user' => ['Settings', 'User Management'],
                ];

                if ($segment1 === 'admin') {
                    $mapAdmin = [
                        'video' => ['Settings', 'Konten Video'],
                        'bisindo' => ['Settings', 'Materi BISINDO'],
                        'bantuan-request' => ['Manajemen Logistik', 'Permintaan Masyarakat'],
                    ];
                    [$section, $page] = $mapAdmin[$segment2] ?? [null, null];
                } else {
                    [$section, $page] = $map[$segment1] ?? [null, null];
                }

                if ($segment1 === 'dashboard' || $segment1 === null) {
                    $section = null;
                    $page = 'Dashboard';
                }

                if ($segment1 === 'disaster-events' && $segment2 === 'history') {
                    $section = 'Manajemen Bencana';
                    $page = 'History Bencana';
                }

                if ($section) {
                    $breadcrumbs[] = $section;
                }
                if ($page && $page !== 'Dashboard') {
                    $breadcrumbs[] = $page;
                }
            @endphp

            <header class="h-16 bg-white shadow-sm flex items-center justify-between px-4 sm:px-6 lg:px-8 flex-shrink-0">
                <div class="flex items-center gap-3 lg:hidden min-w-0">
                    <button type="button" class="inline-flex items-center justify-center w-10 h-10 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-mdmc-600" aria-label="Buka menu" @click="sidebarOpen = true">
                        <svg class="w-6 h-6 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <p class="text-sm font-extrabold text-slate-900 truncate">{{ $page ?? 'Dashboard' }}</p>
                </div>

                <div class="hidden lg:flex items-center gap-6">
                    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm font-semibold text-slate-500">
                        @foreach($breadcrumbs as $i => $crumb)
                            <span class="{{ $i === count($breadcrumbs) - 1 ? 'text-slate-900' : '' }}">{{ $crumb }}</span>
                            @if($i < count($breadcrumbs) - 1)
                                <span class="text-slate-300">/</span>
                            @endif
                        @endforeach
                    </nav>
                    @livewire('admin-disaster-event-filter')
                </div>

                <div class="flex items-center gap-4 ml-auto">
                    <div class="flex items-center gap-3 border-l pl-4 sm:pl-6 border-slate-200">
                        <div class="text-right">
                            <p class="text-sm font-bold text-slate-900 leading-none">{{ auth()->user()->name ?? 'Administrator' }}</p>
                            <p class="text-xs text-slate-500 mt-1 hidden sm:block">{{ auth()->user()->email ?? 'admin@mdmc.id' }}</p>
                        </div>
                        <button @click="logout()" class="relative group">
                            <img class="h-10 w-10 rounded-xl bg-slate-100 border border-slate-200 group-hover:opacity-70 transition-opacity" src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name ?? 'Admin') }}&color=0837b4&background=dbe7ff" alt="">
                            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
                                <svg class="w-5 h-5 text-mdmc-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            </div>
                        </button>
                    </div>
                </div>
            </header>
            @endauth

            <!-- Page Content -->
            <main @class(['flex-grow overflow-y-auto bg-gray-100', 'p-4 sm:p-6 lg:p-8' => auth()->check()])>
                <div @class(['max-w-7xl mx-auto' => auth()->check(), 'w-full' => !auth()->check()])>
                    {{ $slot }}
                </div>
            </main>

            <!-- Footer -->
            <footer class="bg-white border-t border-slate-200 py-4 px-4 sm:px-6 lg:px-8">
                <p class="text-center text-slate-500 text-xs font-semibold">
                    &copy; {{ date('Y') }} MDMC DIY - Sistem Manajemen Logistik Tanggap Darurat
                </p>
            </footer>
        </div>
    </div>

    <div class="accessibility-floating-wrapper">
        <button type="button" class="accessibility-floating-btn" aria-label="Mode Ramah Tunarungu" title="Mode Ramah Tunarungu" aria-pressed="false">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="4.5" r="1.75"></circle>
                <path d="M7 8.5c1.8 1 3.3 1.5 5 1.5s3.2-.5 5-1.5"></path>
                <path d="M12 10v8"></path>
                <path d="M9 20l3-6 3 6"></path>
            </svg>
        </button>
    </div>

    @livewireScripts
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <script>
        const syncAdminEventToUrl = (e) => {
            const eventId = e?.detail?.eventId;
            const url = new URL(window.location.href);
            if (eventId) {
                url.searchParams.set('event_id', String(eventId));
            } else {
                url.searchParams.delete('event_id');
            }
            if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                window.Livewire.navigate(url.pathname + url.search + url.hash);
                return;
            }
            window.location.href = url.toString();
        };

        window.addEventListener('admin-event-changed', syncAdminEventToUrl);
        document.addEventListener('admin-event-changed', syncAdminEventToUrl);
    </script>
</body>
</html>
