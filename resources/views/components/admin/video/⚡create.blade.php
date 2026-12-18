<?php
use Livewire\Component;
use App\Models\Video;
use Livewire\Attributes\Validate;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use App\Jobs\ProcessSubtitleJob;

new class extends Component {
    use WithFileUploads;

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

        $videoFilePath = null;
        if ($this->video_file) {
            $filename = 'video_' . time() . '_' . uniqid() . '.' . $this->video_file->getClientOriginalExtension();
            $videoFilePath = $this->video_file->storeAs('videos', $filename, 'public');
        }

        $subtitleFilePath = null;
        if ($this->subtitle_file) {
            $filename = 'subtitle_' . time() . '_' . uniqid() . '.' . $this->subtitle_file->getClientOriginalExtension();
            $subtitleFilePath = $this->subtitle_file->storeAs('subtitles', $filename, 'public');
        }

        $videoEmbedUrl = $this->video_embed_url ? $this->normalizeEmbedUrl((string) $this->video_embed_url) : null;
        $bisindoEmbedUrl = $this->bisindo_embed_url ? $this->normalizeEmbedUrl((string) $this->bisindo_embed_url) : null;

        $video = Video::create([
            'judul' => $this->judul,
            'deskripsi' => $this->deskripsi,
            'video_embed_url' => $videoEmbedUrl,
            'video_file_path' => $videoFilePath,
            'bisindo_embed_url' => $bisindoEmbedUrl,
            'subtitle_file_path' => $subtitleFilePath,
            'subtitle_text' => $this->subtitle_text,
            'subtitle_format' => $this->subtitle_format,
            'file_name' => $this->video_file ? $this->video_file->getClientOriginalName() : null,
            'status' => $this->resolveSubtitleStatus($subtitleFilePath),
            'error_message' => null,
            'is_active' => (bool) $this->is_active,
        ]);

        if ($this->generate_subtitle_on_save) {
            ProcessSubtitleJob::dispatch($video);
            $this->dispatch('visual-feedback', message: 'Video berhasil ditambahkan dan generate subtitle otomatis sudah dijadwalkan.');
        } else {
            $this->dispatch('visual-feedback', message: 'Video berhasil ditambahkan!');
        }

        return redirect('/admin/video');
    }

    private function hasVideoSource(): bool
    {
        return (bool) $this->video_file || trim((string) $this->video_embed_url) !== '';
    }

    private function resolveSubtitleStatus(?string $subtitleFilePath): ?string
    {
        if ($this->generate_subtitle_on_save) {
            return 'pending';
        }

        if ($subtitleFilePath || trim((string) $this->subtitle_text) !== '') {
            return 'completed';
        }

        return null;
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
            'cc_load_policy' => 1,
            'cc_lang_pref' => 'id',
            'hl' => 'id',
            'rel' => 0,
        ];

        return $baseUrl . $videoId . '?' . http_build_query($params);
    }
};
?>

<div class="max-w-3xl" x-data="subtitleHandler()">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900">Tambah Video</h1>
        <p class="text-slate-500 text-sm">Tambahkan video utama (link YouTube atau upload file) dan video translate BISINDO.</p>
    </div>

    <form wire:submit="save" class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 space-y-6">
        <div class="space-y-2">
            <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Judul</label>
            <input wire:model="judul" type="text" class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
            @error('judul') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
        </div>

        <div class="space-y-2">
            <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Deskripsi</label>
            <textarea wire:model="deskripsi" rows="5" class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all"></textarea>
            @error('deskripsi') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Embed URL Video Utama (YouTube)</label>
                <input wire:model="video_embed_url" type="text" placeholder="https://www.youtube.com/embed/..." class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                @error('video_embed_url') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Atau Upload File Video</label>
                <input wire:model="video_file" type="file" accept="video/mp4,video/webm,video/ogg" class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                @error('video_file') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                @if($video_file)
                    <p class="text-sm text-slate-500 mt-2">Preview: {{ $video_file->getClientOriginalName() }}</p>
                @endif
            </div>
        </div>

        <div class="space-y-2">
            <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Embed URL Video BISINDO (opsional)</label>
            <input wire:model="bisindo_embed_url" type="text" placeholder="https://www.youtube.com/embed/..." class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
            @error('bisindo_embed_url') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
        </div>

        <div class="bg-gradient-to-br from-slate-50 to-slate-100 border border-slate-200 rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="font-bold text-slate-900">Subtitle</p>
                    <p class="text-sm text-slate-500">Upload file subtitle (.vtt/.srt), masukkan teks manual, atau aktifkan generate otomatis. Proses generate baru dijalankan saat tombol simpan ditekan.</p>
                </div>
                <div class="flex items-center gap-3">
                    <select wire:model="subtitle_format" class="text-xs font-bold px-3 py-2 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <option value="vtt">VTT (Recommended)</option>
                        <option value="srt">SRT</option>
                    </select>
                    <label class="inline-flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 cursor-pointer">
                        <input type="checkbox" wire:model="generate_subtitle_on_save" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span class="text-xs font-bold text-slate-700">Generate subtitle otomatis saat simpan</span>
                    </label>
                </div>
            </div>
            @error('generate_subtitle_on_save') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Upload File Subtitle (.vtt/.srt)</label>
                <input 
                    wire:model="subtitle_file" 
                    type="file" 
                    accept=".vtt,.srt" 
                    x-on:change="readSubtitleFile($event)"
                    class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all"
                >
                @error('subtitle_file') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Atau Teks Subtitle Manual (.vtt format)</label>
                <textarea wire:model="subtitle_text" rows="8" class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all font-mono text-xs"></textarea>
                @error('subtitle_text') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="bg-slate-50 border border-slate-100 rounded-3xl p-6 flex items-center justify-between">
            <div>
                <p class="font-bold text-slate-900">Status Video</p>
                <p class="text-sm text-slate-500">Jika nonaktif, tidak tampil di publik.</p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" wire:model="is_active" class="sr-only peer">
                <div class="w-12 h-7 bg-slate-200 rounded-full peer peer-checked:bg-red-600 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:after:translate-x-5"></div>
            </label>
        </div>

        <div class="flex gap-3">
            <a href="/admin/video" wire:navigate class="flex-1 bg-slate-50 hover:bg-slate-100 text-slate-700 py-4 rounded-2xl font-bold text-center border border-slate-100">Batal</a>
            <button type="submit" class="flex-1 bg-mdmc-700 hover:bg-mdmc-800 text-white py-4 rounded-2xl font-bold transition-all shadow-xl shadow-mdmc-100">Simpan</button>
        </div>
    </form>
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
