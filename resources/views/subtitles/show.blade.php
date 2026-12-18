@component('layouts.app')
    <div class="space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
            <div>
                <div class="text-sm text-slate-500 font-semibold">
                    Dashboard / Settings / Konten Video / Status Subtitle
                </div>
                <h1 class="mt-3 text-2xl font-extrabold text-slate-900">Status Konversi Subtitle</h1>
                <p class="mt-1 text-slate-500">Pantau proses subtitle otomatis dari AssemblyAI atau subtitle otomatis YouTube untuk konten video.</p>
            </div>

            <a href="{{ route('admin.video.index') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-100 px-4 py-3 text-sm font-extrabold text-slate-700 hover:bg-slate-200 w-full sm:w-auto">
                ← Kembali ke Konten Video
            </a>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 px-6 py-5 flex items-center justify-between gap-4">
                <h2 class="text-lg font-extrabold text-slate-900">Detail Subtitle</h2>
                <span id="statusBadge" class="inline-flex rounded-full px-3 py-1 text-xs font-extrabold
                    @if($video->status === 'completed') bg-emerald-50 text-emerald-700
                    @elseif($video->status === 'failed') bg-red-50 text-red-700
                    @elseif($video->status === 'processing') bg-blue-50 text-blue-700
                    @else bg-yellow-50 text-yellow-700
                    @endif">
                    {{ ucfirst($video->status) }}
                </span>
            </div>

            <div class="p-6 space-y-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-widest text-slate-400">Nama File</p>
                        <p class="mt-2 font-extrabold text-slate-900 break-words">{{ $video->file_name }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-widest text-slate-400">Format Subtitle</p>
                        <p class="mt-2 font-extrabold uppercase text-slate-900">{{ $video->subtitle_format ?: '-' }}</p>
                    </div>

                    <div class="md:col-span-2">
                        <p class="text-xs font-extrabold uppercase tracking-widest text-slate-400">Path Subtitle</p>
                        <p class="mt-2 break-all text-sm text-slate-600 font-semibold">{{ $video->subtitle_file_path ?: '-' }}</p>
                    </div>
                </div>

                <div class="space-y-4">
                    @if($video->status === 'completed')
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-700 font-semibold">
                            @if($video->uses_youtube_auto_subtitle)
                                ✓ Subtitle otomatis YouTube aktif dan siap digunakan di player video.
                            @else
                                ✓ Subtitle berhasil dibuat dan siap digunakan.
                            @endif
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3">
                            @if($video->subtitle_file_path)
                                <a href="{{ route('subtitles.download', $video) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-extrabold text-white hover:bg-emerald-700">
                                    Download Subtitle ({{ strtoupper($video->subtitle_format ?: 'SRT') }})
                                </a>
                            @endif

                            <a href="{{ route('admin.video.edit', $video->id) }}" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-extrabold text-white hover:bg-blue-700">
                                Upload Subtitle Baru
                            </a>
                        </div>

                        @if($video->subtitle_file_path)
                            <form action="{{ route('admin.video.save-subtitle', $video) }}" method="POST">
                                @csrf
                                <input type="hidden" name="subtitle_path" value="{{ $video->subtitle_file_path }}">
                                <input type="hidden" name="subtitle_format" value="{{ strtolower((string) ($video->subtitle_format ?: 'vtt')) }}">
                                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#233876] px-5 py-3 text-sm font-extrabold text-white hover:bg-[#1C2F66] w-full sm:w-auto">
                                    Simpan sebagai Subtitle Video
                                </button>
                            </form>
                        @elseif($video->uses_youtube_auto_subtitle)
                            <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-blue-700 font-semibold">
                                Subtitle ini memakai caption bawaan YouTube, sehingga tidak ada file subtitle lokal yang dapat diunduh.
                            </div>
                        @endif
                    @elseif($video->status === 'failed')
                        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-red-700 font-semibold">
                            Konversi subtitle gagal.
                            <div class="mt-2 text-sm font-normal break-words">
                                {{ $video->error_message ?? 'Tidak ada detail error.' }}
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3">
                            <a href="{{ route('admin.video.edit', $video->id) }}" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-extrabold text-white hover:bg-blue-700">
                                Konversi Ulang
                            </a>
                        </div>
                    @else
                        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-blue-700 font-semibold">
                            Subtitle sedang diproses. Status akan diperbarui otomatis.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        const currentStatus = @json($video->status);
        if (!['completed', 'failed'].includes(currentStatus)) {
            const statusUrl = @json(route('subtitles.status', $video));
            setInterval(async () => {
                try {
                    const response = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                    const data = await response.json();
                    if (data.status === 'completed' || data.status === 'failed') {
                        window.location.reload();
                    }
                } catch (e) {}
            }, 3000);
        }
    </script>
@endcomponent
