<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demo Subtitle YouTube — {{ config('app.name', 'MDMC DIY') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-950 via-[#142B63] to-slate-950 text-slate-100 antialiased">
    <main class="px-6 lg:px-12 py-10">
        <div class="max-w-5xl mx-auto space-y-6">
            <header class="space-y-2">
                <p class="text-xs font-extrabold text-blue-100/80 uppercase tracking-widest">Demo</p>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">YouTube + Subtitle Overlay (WebVTT)</h1>
                <p class="text-blue-100/85 font-semibold max-w-3xl">Subtitle diambil dari file publik <span class="text-white font-extrabold">/subtitles/demo.vtt</span> dan disinkronkan dengan waktu video menggunakan YouTube IFrame API.</p>
            </header>

            <section class="bg-white/5 border border-white/10 rounded-3xl shadow-[0_30px_90px_rgba(0,0,0,0.45)] overflow-hidden">
                <div class="p-6 border-b border-white/10 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-extrabold text-blue-100/80 uppercase tracking-widest">Kontrol Subtitle</p>
                        <p class="text-blue-100/85 font-semibold">Aktifkan subtitle, atur ukuran, dan mode kontras untuk kenyamanan tunarungu.</p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3 sm:items-center">
                        <button id="toggleSubtitles" type="button" class="inline-flex items-center justify-center rounded-2xl bg-amber-400 text-slate-950 px-5 py-3 font-extrabold shadow-lg shadow-amber-900/20 hover:bg-amber-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80">
                            Subtitle: Aktif
                        </button>
                        <div class="flex gap-3">
                            <label class="flex flex-col gap-1 text-xs font-extrabold text-blue-100/80 uppercase tracking-widest">
                                Ukuran
                                <select id="subtitleSize" class="rounded-2xl bg-slate-950/60 border border-white/10 text-slate-100 px-4 py-3 text-sm font-extrabold focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                                    <option value="sm">Kecil</option>
                                    <option value="md" selected>Sedang</option>
                                    <option value="lg">Besar</option>
                                </select>
                            </label>
                            <label class="flex flex-col gap-1 text-xs font-extrabold text-blue-100/80 uppercase tracking-widest">
                                Mode
                                <select id="subtitleMode" class="rounded-2xl bg-slate-950/60 border border-white/10 text-slate-100 px-4 py-3 text-sm font-extrabold focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                                    <option value="normal" selected>Normal</option>
                                    <option value="hc">Kontras Tinggi</option>
                                </select>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <div class="relative w-full aspect-video bg-black rounded-3xl overflow-hidden border border-white/10">
                        <div id="yt-player" class="absolute inset-0"></div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-extrabold text-blue-100/80 uppercase tracking-widest">Subtitle</p>
                        <div id="subtitleBox" role="region" aria-label="Subtitle video" aria-live="polite" class="rounded-3xl border border-white/10 px-6 py-5 bg-black/60">
                            <p id="subtitleText" class="whitespace-pre-line font-extrabold tracking-tight leading-snug text-[clamp(1rem,1.2vw+0.7rem,1.6rem)]">Memuat subtitle…</p>
                        </div>
                        <p id="subtitleHint" class="text-blue-100/80 text-sm font-semibold">Jika tidak tampil, pastikan file <span class="text-white font-extrabold">public/subtitles/demo.vtt</span> tersedia dan format WebVTT valid.</p>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script src="https://www.youtube.com/iframe_api"></script>
    <script>
        (function () {
            const subtitleFileUrl = '/subtitles/demo.vtt';
            const playerElementId = 'yt-player';
            const youtubeVideoId = 'dQw4w9WgXcQ';

            const toggleButton = document.getElementById('toggleSubtitles');
            const sizeSelect = document.getElementById('subtitleSize');
            const modeSelect = document.getElementById('subtitleMode');
            const subtitleBox = document.getElementById('subtitleBox');
            const subtitleText = document.getElementById('subtitleText');

            let cues = [];
            let subtitlesEnabled = true;
            let intervalId = null;
            let player = null;

            const sizeClassMap = {
                sm: 'text-[clamp(0.95rem,1.0vw+0.65rem,1.25rem)]',
                md: 'text-[clamp(1rem,1.2vw+0.7rem,1.6rem)]',
                lg: 'text-[clamp(1.15rem,1.6vw+0.75rem,2rem)]',
            };

            function setSubtitleStyle() {
                const sizeKey = sizeSelect.value || 'md';
                subtitleText.className = `whitespace-pre-line font-extrabold tracking-tight leading-snug ${sizeClassMap[sizeKey] || sizeClassMap.md}`;

                const mode = modeSelect.value || 'normal';
                if (mode === 'hc') {
                    subtitleBox.classList.remove('bg-black/60', 'border-white/10');
                    subtitleBox.classList.add('bg-black', 'border-white/30');
                    subtitleText.classList.remove('text-slate-100');
                    subtitleText.classList.add('text-white');
                } else {
                    subtitleBox.classList.remove('bg-black', 'border-white/30');
                    subtitleBox.classList.add('bg-black/60', 'border-white/10');
                    subtitleText.classList.remove('text-white');
                    subtitleText.classList.add('text-slate-100');
                }
            }

            function timestampToSeconds(value) {
                const cleaned = (value || '').trim();
                const match = cleaned.match(/^(\d{2,}):(\d{2}):(\d{2})\.(\d{3})$/) || cleaned.match(/^(\d{1,2}):(\d{2})\.(\d{3})$/);
                if (!match) return null;

                if (match.length === 5) {
                    const h = Number(match[1]);
                    const m = Number(match[2]);
                    const s = Number(match[3]);
                    const ms = Number(match[4]);
                    return h * 3600 + m * 60 + s + ms / 1000;
                }

                const m = Number(match[1]);
                const s = Number(match[2]);
                const ms = Number(match[3]);
                return m * 60 + s + ms / 1000;
            }

            function parseVtt(vttText) {
                const text = (vttText || '').replace(/\r/g, '');
                const lines = text.split('\n');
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
                    const start = timestampToSeconds(startRaw);
                    const end = timestampToSeconds(endRaw);
                    i++;

                    if (start === null || end === null) {
                        while (i < lines.length && lines[i].trim() !== '') i++;
                        continue;
                    }

                    const cueLines = [];
                    while (i < lines.length && lines[i].trim() !== '') {
                        cueLines.push(lines[i]);
                        i++;
                    }

                    const cueText = cueLines.join('\n').trim();
                    if (cueText !== '') {
                        parsed.push({ start, end, text: cueText });
                    }
                }

                return parsed;
            }

            function setSubtitleText(value) {
                subtitleText.textContent = value || '';
            }

            function findActiveCue(currentTime) {
                for (let i = 0; i < cues.length; i++) {
                    const cue = cues[i];
                    if (currentTime >= cue.start && currentTime <= cue.end) {
                        return cue;
                    }
                }
                return null;
            }

            function startSync() {
                if (intervalId) return;
                intervalId = window.setInterval(() => {
                    if (!subtitlesEnabled) {
                        setSubtitleText('');
                        return;
                    }
                    if (!player || typeof player.getCurrentTime !== 'function') {
                        return;
                    }
                    if (!cues.length) {
                        return;
                    }

                    const currentTime = player.getCurrentTime();
                    const active = findActiveCue(currentTime);
                    setSubtitleText(active ? active.text : '');
                }, 300);
            }

            function stopSync() {
                if (intervalId) {
                    window.clearInterval(intervalId);
                    intervalId = null;
                }
            }

            async function loadSubtitles() {
                try {
                    setSubtitleText('Memuat subtitle…');
                    const response = await fetch(subtitleFileUrl, { cache: 'no-store' });
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }
                    const text = await response.text();
                    cues = parseVtt(text);
                    setSubtitleText(cues.length ? '' : 'Subtitle tidak ditemukan di file demo.vtt.');
                } catch (e) {
                    cues = [];
                    setSubtitleText('Gagal memuat subtitle. Periksa file demo.vtt.');
                }
            }

            function updateToggleLabel() {
                toggleButton.textContent = subtitlesEnabled ? 'Subtitle: Aktif' : 'Subtitle: Nonaktif';
                toggleButton.classList.toggle('bg-amber-400', subtitlesEnabled);
                toggleButton.classList.toggle('hover:bg-amber-300', subtitlesEnabled);
                toggleButton.classList.toggle('bg-slate-200/15', !subtitlesEnabled);
                toggleButton.classList.toggle('hover:bg-slate-200/20', !subtitlesEnabled);
                toggleButton.classList.toggle('text-slate-950', subtitlesEnabled);
                toggleButton.classList.toggle('text-white', !subtitlesEnabled);
            }

            toggleButton.addEventListener('click', () => {
                subtitlesEnabled = !subtitlesEnabled;
                updateToggleLabel();
                if (!subtitlesEnabled) {
                    setSubtitleText('');
                }
            });

            sizeSelect.addEventListener('change', setSubtitleStyle);
            modeSelect.addEventListener('change', setSubtitleStyle);

            setSubtitleStyle();
            updateToggleLabel();
            loadSubtitles();

            window.onYouTubeIframeAPIReady = function () {
                player = new window.YT.Player(playerElementId, {
                    videoId: youtubeVideoId,
                    playerVars: {
                        autoplay: 0,
                        controls: 1,
                        rel: 0,
                        modestbranding: 1,
                        playsinline: 1,
                    },
                    events: {
                        onReady: function () {
                            startSync();
                        },
                    },
                });
            };

            window.addEventListener('beforeunload', () => {
                stopSync();
            });
        })();
    </script>
</body>
</html>
