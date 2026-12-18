<?php
use Livewire\Component;
use App\Models\Video;
use Livewire\Attributes\Validate;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use App\Jobs\ProcessSubtitleJob;

new class extends Component {
    use WithFileUploads;

    public Video $video;

    #[Validate('required|string|min:3|max:120')]
    public $judul;

    #[Validate('nullable|string|max:2000')]
    public $deskripsi;

    #[Validate('nullable|string|max:255')]
    public $video_embed_url;

    #[Validate('nullable|mimes:mp4,webm,ogg|max:102400')]
    public $video_file;

    #[Validate('nullable|string|max:255')]
    public $bisindo_embed_url;

    #[Validate('nullable|mimes:vtt,srt|max:10240')]
    public $subtitle_file;

    #[Validate('nullable|string|max:50000')]
    public $subtitle_text;

    public $is_active = true;
    public $generate_subtitle_on_save = false;
    public $subtitle_format = 'vtt';

    public function mount($id)
    {
        $this->video = Video::findOrFail($id);
        $this->judul = $this->video->judul;
        $this->deskripsi = $this->video->deskripsi;
        $this->video_embed_url = $this->video->video_embed_url;
        $this->bisindo_embed_url = $this->video->bisindo_embed_url;
        
        // Load subtitle text from file if available and subtitle_text is empty
        if ($this->video->uses_youtube_auto_subtitle) {
            $this->subtitle_text = '';
        } elseif (empty($this->video->subtitle_text) && $this->video->subtitle_file_path) {
            try {
                $this->subtitle_text = Storage::disk('public')->get($this->video->subtitle_file_path);
            } catch (\Exception $e) {
                // If file read fails, leave it empty
            }
        } else {
            $this->subtitle_text = $this->video->subtitle_text;
        }
        
        $this->is_active = (bool) $this->video->is_active;
        $this->subtitle_format = $this->video->subtitle_format ?? 'vtt';
    }

    public function save()
    {
        $this->validate([
            'judul' => 'required|string|min:3|max:120',
            'deskripsi' => 'nullable|string|max:2000',
            'video_embed_url' => 'nullable|string|max:255',
            'video_file' => 'nullable|mimes:mp4,webm,ogg|max:102400',
            'bisindo_embed_url' => 'nullable|string|max:255',
            'subtitle_file' => 'nullable|mimes:vtt,srt|max:10240',
            'subtitle_text' => 'nullable|string|max:50000',
        ]);

        if ($this->generate_subtitle_on_save && !$this->hasVideoSource()) {
            $this->addError('generate_subtitle_on_save', 'Silakan upload file video atau masukkan link YouTube terlebih dahulu sebelum mengaktifkan generate subtitle otomatis.');
            return;
        }

        $videoFilePath = $this->video->video_file_path;
        $fileName = $this->video->file_name;
        if ($this->video_file) {
            $filename = 'video_' . time() . '_' . uniqid() . '.' . $this->video_file->getClientOriginalExtension();
            $videoFilePath = $this->video_file->storeAs('videos', $filename, 'public');
            $fileName = $this->video_file->getClientOriginalName();
        }

        $subtitleFilePath = $this->video->subtitle_file_path;
        if ($this->subtitle_file) {
            $filename = 'subtitle_' . time() . '_' . uniqid() . '.' . $this->subtitle_file->getClientOriginalExtension();
            $subtitleFilePath = $this->subtitle_file->storeAs('subtitles', $filename, 'public');
        }

        $videoEmbedUrl = $this->video_embed_url ? $this->normalizeEmbedUrl((string) $this->video_embed_url) : null;
        $bisindoEmbedUrl = $this->bisindo_embed_url ? $this->normalizeEmbedUrl((string) $this->bisindo_embed_url) : null;

        $subtitleText = $this->subtitle_text;
        if (
            $this->video->uses_youtube_auto_subtitle
            && !$this->subtitle_file
            && trim((string) $subtitleText) === ''
        ) {
            $subtitleText = Video::YOUTUBE_AUTO_SUBTITLE_TOKEN;
        }

        [$status, $errorMessage] = $this->resolveSubtitleState($subtitleFilePath, $subtitleText);

        $this->video->update([
            'judul' => $this->judul,
            'deskripsi' => $this->deskripsi,
            'video_embed_url' => $videoEmbedUrl,
            'video_file_path' => $videoFilePath,
            'bisindo_embed_url' => $bisindoEmbedUrl,
            'subtitle_file_path' => $subtitleFilePath,
            'subtitle_text' => $subtitleText,
            'subtitle_format' => $this->subtitle_format,
            'file_name' => $fileName,
            'status' => $status,
            'error_message' => $errorMessage,
            'is_active' => (bool) $this->is_active,
        ]);

        if ($this->generate_subtitle_on_save) {
            ProcessSubtitleJob::dispatch($this->video->fresh());
            $this->dispatch('visual-feedback', message: 'Perubahan video berhasil disimpan dan generate subtitle otomatis sudah dijadwalkan.');
        } else {
            $this->dispatch('visual-feedback', message: 'Video berhasil diperbarui!');
        }

        return redirect('/admin/video');
    }

    private function hasVideoSource(): bool
    {
        $hasStoredVideoFile = (bool) ($this->video->video_file_path && Storage::disk('public')->exists($this->video->video_file_path));
        $hasYoutubeUrl = trim((string) ($this->video_embed_url ?: $this->video->video_embed_url)) !== '';

        return $hasStoredVideoFile || (bool) $this->video_file || $hasYoutubeUrl;
    }

    private function resolveSubtitleState(?string $subtitleFilePath, mixed $subtitleText): array
    {
        if ($this->generate_subtitle_on_save) {
            return ['pending', null];
        }

        if ($subtitleFilePath || trim((string) $subtitleText) !== '') {
            return ['completed', null];
        }

        return [$this->video->status, $this->video->error_message];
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
            } elseif ($host === 'www.youtube.com' || $host === 'youtube.com' || $host === 'm.youtube.com') {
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
            'cc_load_policy' => 1,
            'cc_lang_pref' => 'id',
            'hl' => 'id',
            'rel' => 0,
        ];

        return $baseUrl . $videoId . '?' . http_build_query($params);
    }
};
?>

<div class="max-w-5xl" x-data="subtitleHandler()">
    <div class="mb-8">
        <h1 class="text-2xl font-extrabold text-slate-900">Edit Video</h1>
        <p class="text-slate-500 text-sm mt-1">Ubah data video, upload file, atau edit subtitle untuk aksesibilitas yang lebih baik.</p>
    </div>

    <div class="space-y-6">
        <form wire:submit="save" class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 space-y-6">
            <div class="space-y-2">
                <label class="text-xs font-extrabold text-slate-400 uppercase tracking-widest ml-1">Judul</label>
                <input wire:model="judul" type="text" class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                @error('judul') <span class="text-red-500 text-[10px] font-extrabold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-xs font-extrabold text-slate-400 uppercase tracking-widest ml-1">Deskripsi</label>
                <textarea wire:model="deskripsi" rows="4" class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all"></textarea>
                @error('deskripsi') <span class="text-red-500 text-[10px] font-extrabold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label class="text-xs font-extrabold text-slate-400 uppercase tracking-widest ml-1">Embed URL Video Utama (YouTube)</label>
                    <input wire:model="video_embed_url" type="text" placeholder="https://www.youtube.com/embed/..." class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                    @error('video_embed_url') <span class="text-red-500 text-[10px] font-extrabold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-extrabold text-slate-400 uppercase tracking-widest ml-1">Atau Upload File Video</label>
                    <input wire:model="video_file" type="file" accept="video/mp4,video/webm,video/ogg" class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                    @error('video_file') <span class="text-red-500 text-[10px] font-extrabold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                    @if($this->video->video_file_path)
                        <p class="text-sm text-slate-500 mt-2">File saat ini: <span class="font-extrabold text-slate-700">{{ $this->video->video_file_path }}</span></p>
                    @endif
                    @if($video_file)
                        <p class="text-sm text-emerald-600 mt-2 font-extrabold">Baru: {{ $video_file->getClientOriginalName() }}</p>
                    @endif
                </div>
            </div>

            <div class="space-y-2">
                <label class="text-xs font-extrabold text-slate-400 uppercase tracking-widest ml-1">Embed URL Video BISINDO (opsional)</label>
                <input wire:model="bisindo_embed_url" type="text" placeholder="https://www.youtube.com/embed/..." class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                @error('bisindo_embed_url') <span class="text-red-500 text-[10px] font-extrabold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>

            <div class="bg-slate-50 border border-slate-100 rounded-3xl p-6 flex items-center justify-between">
                <div>
                    <p class="font-extrabold text-slate-900">Status Video</p>
                    <p class="text-sm text-slate-500">Jika nonaktif, tidak tampil di publik.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" wire:model="is_active" class="sr-only peer">
                    <div class="w-14 h-8 bg-slate-200 rounded-full peer peer-checked:bg-red-500 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-7 after:w-7 after:transition-all peer-checked:after:translate-x-6"></div>
                </label>
            </div>

            <div class="flex gap-3 pt-2">
                <a href="/admin/video" wire:navigate class="flex-1 bg-slate-50 hover:bg-slate-100 text-slate-700 py-4 rounded-2xl font-extrabold text-center border border-slate-100 transition-all">Batal</a>
                <button type="submit" class="flex-1 bg-red-500 hover:bg-red-600 text-white py-4 rounded-2xl font-extrabold transition-all shadow-xl shadow-red-100">Simpan Perubahan</button>
            </div>
        </form>

        <div id="subtitle-section" class="bg-gradient-to-br from-yellow-50 via-orange-50 to-red-50 border border-yellow-100 rounded-3xl p-8 shadow-sm scroll-mt-24">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-3">
                    <div class="bg-gradient-to-br from-yellow-400 to-orange-500 rounded-full p-3">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path></svg>
                    </div>
                    <div>
                        <p class="text-xl font-extrabold text-slate-900">Edit Subtitle</p>
                        <p class="text-sm text-slate-600">Koreksi subtitle untuk aksesibilitas yang lebih baik. Jika generate otomatis diaktifkan, proses baru dijalankan saat perubahan disimpan.</p>
                    </div>
                </div>
                <label class="inline-flex items-center gap-3 rounded-2xl border border-yellow-200 bg-white px-4 py-3 cursor-pointer shadow-sm">
                    <input type="checkbox" wire:model="generate_subtitle_on_save" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                    <span class="text-sm font-extrabold text-slate-700">Generate subtitle otomatis saat simpan</span>
                </label>
            </div>
            @error('generate_subtitle_on_save') <span class="text-red-500 text-[10px] font-extrabold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="space-y-3">
                    <label class="text-xs font-extrabold text-slate-500 uppercase tracking-widest ml-1">Upload File Subtitle (.vtt/.srt)</label>
                    <input 
                        wire:model="subtitle_file" 
                        type="file" 
                        accept=".vtt,.srt" 
                        x-on:change="readSubtitleFile($event)"
                        class="w-full px-5 py-4 rounded-2xl border border-yellow-200 bg-white focus:ring-4 focus:ring-yellow-400/20 focus:border-yellow-500 outline-none transition-all"
                    >
                    @error('subtitle_file') <span class="text-red-500 text-[10px] font-extrabold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                    @if($this->video->subtitle_file_path)
                        <div class="bg-white rounded-xl p-4 border border-yellow-200">
                            <p class="text-xs font-extrabold text-yellow-700 uppercase tracking-wider mb-1">File saat ini</p>
                            <p class="text-sm text-slate-700">{{ $this->video->subtitle_file_path }}</p>
                        </div>
                    @endif
                </div>

                <div class="space-y-3">
                    <label class="text-xs font-extrabold text-slate-500 uppercase tracking-widest ml-1">Atau Teks Subtitle Manual (.vtt format)</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" x-on:click="@this.set('subtitle_text', (@this.get('subtitle_text') || '') + '\n\n[MUSIK]')" class="bg-white border border-yellow-200 hover:bg-yellow-50 text-yellow-800 px-3 py-2 rounded-xl font-extrabold text-xs">
                            Tambah [MUSIK]
                        </button>
                        <button type="button" x-on:click="@this.set('subtitle_text', (@this.get('subtitle_text') || '') + '\n\n[APLAUS]')" class="bg-white border border-yellow-200 hover:bg-yellow-50 text-yellow-800 px-3 py-2 rounded-xl font-extrabold text-xs">
                            Tambah [APLAUS]
                        </button>
                        <button type="button" x-on:click="@this.set('subtitle_text', (@this.get('subtitle_text') || '') + '\n\n[SIRENE]')" class="bg-white border border-yellow-200 hover:bg-yellow-50 text-yellow-800 px-3 py-2 rounded-xl font-extrabold text-xs">
                            Tambah [SIRENE]
                        </button>
                    </div>
                    <textarea wire:model="subtitle_text" rows="10" class="w-full px-5 py-4 rounded-2xl border border-yellow-200 bg-white focus:ring-4 focus:ring-yellow-400/20 focus:border-yellow-500 outline-none transition-all font-mono text-xs leading-relaxed" placeholder="WEBVTT

00:00:00.000 --> 00:00:03.000
Selamat datang di video edukasi bencana

00:00:03.500 --> 00:00:07.000
Kami akan belajar tentang penanggulangan bencana"></textarea>
                    @error('subtitle_text') <span class="text-red-500 text-[10px] font-extrabold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="mt-6 bg-white rounded-2xl p-5 border border-yellow-200">
                <p class="text-sm font-extrabold text-yellow-800 mb-3 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Panduan Format Subtitle
                </p>
                <div class="text-xs text-slate-700 space-y-1">
                    <p><span class="font-extrabold">Format Waktu:</span> HH:MM:SS.fff --> HH:MM:SS.fff</p>
                    <p><span class="font-extrabold">Contoh:</span> 00:00:00.000 --> 00:00:03.000</p>
                    <p><span class="font-extrabold">Saran:</span> Gunakan font tebal, kontras tinggi, dan waktu tampil cukup lama (2-4 detik)</p>
                </div>
            </div>

            <div class="mt-4 bg-white rounded-2xl p-5 border border-yellow-200">
                <p class="text-sm font-extrabold text-slate-900 mb-3">Checklist Kualitas Subtitle</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm text-slate-700 font-semibold">
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 text-emerald-600 font-extrabold">•</span>
                        Teks mudah dipahami tanpa audio
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 text-emerald-600 font-extrabold">•</span>
                        Sinkron dengan ucapan (timing tidak terlalu cepat)
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 text-emerald-600 font-extrabold">•</span>
                        Istilah penting ditulis konsisten
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5 text-emerald-600 font-extrabold">•</span>
                        Suara non-verbal penting ditandai (contoh: [MUSIK], [SIRENE])
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" wire:click="save" class="bg-gradient-to-r from-yellow-400 to-orange-500 hover:from-yellow-500 hover:to-orange-600 text-slate-900 px-8 py-3 rounded-xl font-extrabold text-sm flex items-center gap-2 transition-all shadow-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Simpan Perubahan Subtitle
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('subtitleHandler', () => ({
        readSubtitleFile(event) {
            const file = event.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = (e) => {
                const content = e.target.result;
                // Update Livewire's subtitle_text
                @this.set('subtitle_text', content);
            };
            reader.readAsText(file);
        }
    }));
});
</script>
