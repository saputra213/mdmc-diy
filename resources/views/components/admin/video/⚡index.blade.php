<?php
use Livewire\Component;
use App\Models\Video;
use Livewire\WithPagination;
use App\Jobs\ProcessSubtitleJob;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $subtitleFilter = '';
    public $bisindoFilter = '';
    public $statusFilter = '';
    public $bulkLimit = 20;

    public function resetFilters(): void
    {
        $this->search = '';
        $this->subtitleFilter = '';
        $this->bisindoFilter = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function showMissingSubtitles(): void
    {
        $this->subtitleFilter = 'no';
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedSubtitleFilter()
    {
        $this->resetPage();
    }

    public function updatedBisindoFilter()
    {
        $this->resetPage();
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    public function with()
    {
        $statsQuery = Video::query();

        $totalVideos = (clone $statsQuery)->count();
        $subtitleYes = (clone $statsQuery)
            ->where(function ($q) {
                $q->where(function ($x) {
                    $x->whereNotNull('subtitle_file_path')->where('subtitle_file_path', '!=', '');
                })->orWhere(function ($x) {
                    $x->whereNotNull('subtitle_text')->where('subtitle_text', '!=', '');
                });
            })
            ->count();

        $subtitleNo = max(0, $totalVideos - $subtitleYes);

        $bisindoYes = (clone $statsQuery)
            ->whereNotNull('bisindo_embed_url')
            ->where('bisindo_embed_url', '!=', '')
            ->count();

        $subtitleNoReady = (clone $statsQuery)
            ->where(function ($q) {
                $q->whereNull('subtitle_file_path')->orWhere('subtitle_file_path', '');
            })
            ->where(function ($q) {
                $q->whereNull('subtitle_text')->orWhere('subtitle_text', '');
            })
            ->where(function ($q) {
                $q->where(function ($x) {
                    $x->whereNotNull('video_embed_url')->where('video_embed_url', '!=', '');
                })->orWhere(function ($x) {
                    $x->whereNotNull('video_file_path')->where('video_file_path', '!=', '');
                });
            })
            ->count();

        $query = Video::query();

        $search = trim((string) $this->search);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%');
            });
        }

        if ($this->subtitleFilter === 'yes') {
            $query->where(function ($q) {
                $q->where(function ($x) {
                    $x->whereNotNull('subtitle_file_path')->where('subtitle_file_path', '!=', '');
                })->orWhere(function ($x) {
                    $x->whereNotNull('subtitle_text')->where('subtitle_text', '!=', '');
                });
            });
        } elseif ($this->subtitleFilter === 'no') {
            $query->where(function ($q) {
                $q->whereNull('subtitle_file_path')->orWhere('subtitle_file_path', '');
            })->where(function ($q) {
                $q->whereNull('subtitle_text')->orWhere('subtitle_text', '');
            });
        }

        if ($this->bisindoFilter === 'yes') {
            $query->whereNotNull('bisindo_embed_url')->where('bisindo_embed_url', '!=', '');
        } elseif ($this->bisindoFilter === 'no') {
            $query->where(function ($q) {
                $q->whereNull('bisindo_embed_url')->orWhere('bisindo_embed_url', '');
            });
        }

        if (in_array($this->statusFilter, ['pending', 'processing', 'completed', 'failed'], true)) {
            $query->where('status', $this->statusFilter);
        }

        return [
            'videos' => $query->latest()->paginate(10),
            'stats' => [
                'total' => $totalVideos,
                'subtitle_yes' => $subtitleYes,
                'subtitle_no' => $subtitleNo,
                'subtitle_no_ready' => $subtitleNoReady,
                'bisindo_yes' => $bisindoYes,
            ],
        ];
    }

    public function delete($id)
    {
        Video::query()->whereKey($id)->delete();
        session()->flash('message', 'Video berhasil dihapus.');
    }

    public function generateSubtitle($id): void
    {
        $video = Video::query()->findOrFail($id);

        $alreadyHasSubtitle = (bool) ($video->subtitle_file_path || $video->subtitle_text);
        if ($alreadyHasSubtitle) {
            $this->dispatch('visual-feedback', message: 'Subtitle sudah tersedia untuk video ini.');
            return;
        }

        $hasVideoFile = $video->video_file_path && Storage::disk('public')->exists($video->video_file_path);
        $hasYoutubeUrl = (bool) $video->video_embed_url;

        if (!$hasVideoFile && !$hasYoutubeUrl) {
            $this->dispatch('visual-feedback', message: 'Sumber video tidak ditemukan. Silakan lengkapi file video atau link YouTube.');
            return;
        }

        if (!$video->subtitle_format) {
            $video->subtitle_format = 'vtt';
        }

        $video->status = 'pending';
        $video->error_message = null;
        $video->save();

        ProcessSubtitleJob::dispatch($video);

        $this->dispatch('visual-feedback', message: 'Generate subtitle dimulai. File upload diproses via AssemblyAI, sedangkan link YouTube memakai subtitle otomatis YouTube.');
    }

    public function generateSubtitleBulk(): void
    {
        $limit = (int) $this->bulkLimit;
        if ($limit <= 0) {
            $limit = 20;
        }
        if ($limit > 50) {
            $limit = 50;
        }

        $candidates = Video::query()
            ->where(function ($q) {
                $q->whereNull('subtitle_file_path')->orWhere('subtitle_file_path', '');
            })
            ->where(function ($q) {
                $q->whereNull('subtitle_text')->orWhere('subtitle_text', '');
            })
            ->where(function ($q) {
                $q->where(function ($x) {
                    $x->whereNotNull('video_embed_url')->where('video_embed_url', '!=', '');
                })->orWhere(function ($x) {
                    $x->whereNotNull('video_file_path')->where('video_file_path', '!=', '');
                });
            })
            ->latest()
            ->take($limit)
            ->get();

        if ($candidates->isEmpty()) {
            $this->dispatch('visual-feedback', message: 'Tidak ada video yang siap diproses untuk generate subtitle.');
            return;
        }

        $dispatched = 0;
        $skipped = 0;

        foreach ($candidates as $video) {
            $hasVideoFile = $video->video_file_path && Storage::disk('public')->exists($video->video_file_path);
            $hasYoutubeUrl = (bool) $video->video_embed_url;

            if (!$hasVideoFile && !$hasYoutubeUrl) {
                $skipped++;
                continue;
            }

            if (!$video->subtitle_format) {
                $video->subtitle_format = 'vtt';
            }

            $video->status = 'pending';
            $video->error_message = null;
            $video->save();

            ProcessSubtitleJob::dispatch($video);
            $dispatched++;
        }

        $message = 'Bulk generate subtitle: ' . $dispatched . ' video diproses.';
        if ($skipped > 0) {
            $message .= ' ' . $skipped . ' video dilewati (sumber file/link tidak valid).';
        }

        $this->dispatch('visual-feedback', message: $message);
    }
};
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Konten Video</h1>
            <p class="text-slate-500 text-sm">Kelola video edukasi/mitigasi dan embed BISINDO.</p>
        </div>
        <a href="/admin/video/create" wire:navigate class="bg-mdmc-700 hover:bg-mdmc-800 text-white px-4 py-2 rounded-xl font-bold transition-all shadow-lg shadow-mdmc-100 flex items-center gap-2 text-sm">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Video
        </a>
    </div>

    @if (session()->has('message'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('message') }}
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Total Video</p>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $stats['total'] ?? 0 }}</p>
            <p class="mt-1 text-sm font-semibold text-slate-500">Semua data video.</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Subtitle Ada</p>
            <p class="mt-2 text-3xl font-extrabold text-emerald-700">{{ $stats['subtitle_yes'] ?? 0 }}</p>
            <p class="mt-1 text-sm font-semibold text-slate-500">Siap untuk akses tunarungu.</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Subtitle Tidak Ada</p>
                    <p class="mt-2 text-3xl font-extrabold text-red-700">{{ $stats['subtitle_no'] ?? 0 }}</p>
                    <p class="mt-1 text-sm font-semibold text-slate-500">Perlu ditambahkan untuk WCAG.</p>
                </div>
                <button type="button" wire:click="showMissingSubtitles" class="mt-1 rounded-xl bg-red-50 px-4 py-2 text-xs font-extrabold text-red-700 hover:bg-red-100">
                    Lihat
                </button>
            </div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <div class="text-xs font-semibold text-slate-500">
                    Siap diproses: <span class="font-extrabold text-slate-700">{{ $stats['subtitle_no_ready'] ?? 0 }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <input wire:model.live="bulkLimit" type="number" min="1" max="50" class="w-20 px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-bold text-slate-700">
                    <button type="button" wire:click="generateSubtitleBulk" wire:confirm="Generate subtitle untuk video tanpa subtitle? Maks {{ (int) ($bulkLimit ?: 20) }} video akan diproses." class="rounded-xl bg-amber-50 px-4 py-2 text-xs font-extrabold text-amber-800 hover:bg-amber-100">
                        Bulk Proses
                    </button>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">BISINDO Ada</p>
            <p class="mt-2 text-3xl font-extrabold text-blue-700">{{ $stats['bisindo_yes'] ?? 0 }}</p>
            <p class="mt-1 text-sm font-semibold text-slate-500">Video punya inset BISINDO.</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-5">
                <input wire:model.live.debounce.400ms="search" type="text" placeholder="Cari judul atau deskripsi..." class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all text-sm">
            </div>

            <div class="md:col-span-2">
                <select wire:model.live="subtitleFilter" class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all text-sm">
                    <option value="">Subtitle (Semua)</option>
                    <option value="yes">Subtitle: Ada</option>
                    <option value="no">Subtitle: Tidak</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <select wire:model.live="bisindoFilter" class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all text-sm">
                    <option value="">BISINDO (Semua)</option>
                    <option value="yes">BISINDO: Ada</option>
                    <option value="no">BISINDO: Tidak</option>
                </select>
            </div>

            <div class="md:col-span-3">
                <select wire:model.live="statusFilter" class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all text-sm">
                    <option value="">Status Subtitle (Semua)</option>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="completed">Completed</option>
                    <option value="failed">Failed</option>
                </select>
            </div>
        </div>

        <div class="mt-3 flex justify-end">
            <button type="button" wire:click="resetFilters" class="rounded-xl bg-slate-100 px-4 py-2 text-xs font-extrabold text-slate-700 hover:bg-slate-200">
                Reset Filter
            </button>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-400 uppercase font-bold text-[10px] tracking-wider border-b border-slate-100">
                <tr>
                    <th class="px-6 py-4">Judul</th>
                    <th class="px-6 py-4">Tipe</th>
                    <th class="px-6 py-4">Subtitle</th>
                    <th class="px-6 py-4">BISINDO</th>
                    <th class="px-6 py-4">Status Subtitle</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Views</th>
                    <th class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach($videos as $v)
                    <tr @class([
                        'hover:bg-slate-50/50 transition-colors',
                        'bg-red-50/40' => !($v->subtitle_file_path || $v->subtitle_text),
                    ])>
                        <td class="px-6 py-4">
                            <p class="font-bold text-slate-700">{{ $v->judul }}</p>
                        </td>
                        <td class="px-6 py-4">
                            @if($v->video_file_path)
                                <span class="inline-flex bg-blue-50 text-blue-700 px-2.5 py-1 rounded-full font-bold text-xs">File</span>
                            @elseif($v->video_embed_url)
                                <span class="inline-flex bg-red-50 text-red-700 px-2.5 py-1 rounded-full font-bold text-xs">YouTube</span>
                            @else
                                <span class="inline-flex bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full font-bold text-xs">None</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($v->subtitle_file_path || $v->subtitle_text)
                                <span class="inline-flex bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full font-bold text-xs">Ada</span>
                            @else
                                <span class="inline-flex bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full font-bold text-xs">Tidak</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($v->bisindo_embed_url)
                                <span class="inline-flex bg-blue-50 text-blue-700 px-2.5 py-1 rounded-full font-bold text-xs">Ada</span>
                            @else
                                <span class="inline-flex bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full font-bold text-xs">Tidak</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($v->status === 'pending')
                                <span class="inline-flex bg-yellow-50 text-yellow-700 px-2.5 py-1 rounded-full font-bold text-xs">Pending</span>
                            @elseif($v->status === 'processing')
                                <span class="inline-flex bg-blue-50 text-blue-700 px-2.5 py-1 rounded-full font-bold text-xs">Processing</span>
                            @elseif($v->status === 'completed')
                                <span class="inline-flex bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full font-bold text-xs">Completed</span>
                            @elseif($v->status === 'failed')
                                <span class="inline-flex bg-red-50 text-red-700 px-2.5 py-1 rounded-full font-bold text-xs">Failed</span>
                            @else
                                <span class="inline-flex bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full font-bold text-xs">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($v->is_active)
                                <span class="inline-flex bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full font-bold text-xs">Aktif</span>
                            @else
                                <span class="inline-flex bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full font-bold text-xs">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 font-mono text-slate-500">{{ number_format($v->views_count) }}</td>
                        <td class="px-6 py-4 text-right">
                            <a href="/video/{{ $v->id }}" target="_blank" class="text-slate-600 hover:text-slate-700 font-bold text-xs uppercase mr-3">Lihat</a>
                            <a href="/admin/video/edit/{{ $v->id }}" wire:navigate class="text-blue-600 hover:text-blue-700 font-bold text-xs uppercase mr-3">Edit</a>
                            @if(!($v->subtitle_file_path || $v->subtitle_text) && ($v->video_file_path || $v->video_embed_url))
                                <button type="button" wire:click="generateSubtitle({{ $v->id }})" wire:confirm="Generate subtitle untuk video ini? Proses akan berjalan di background." class="text-amber-700 hover:text-amber-800 font-bold text-xs uppercase mr-3">
                                    Generate Subtitle
                                </button>
                            @endif
                            @if(!($v->subtitle_file_path || $v->subtitle_text))
                                <a href="/admin/video/edit/{{ $v->id }}#subtitle-section" wire:navigate class="text-amber-700 hover:text-amber-800 font-bold text-xs uppercase mr-3">Lengkapi Subtitle</a>
                            @endif
                            @if($v->status && $v->status !== '-')
                                <a href="/subtitles/{{ $v->id }}" target="_blank" class="text-purple-600 hover:text-purple-700 font-bold text-xs uppercase mr-3">Status Subtitle</a>
                            @endif
                            <button wire:click="delete({{ $v->id }})" wire:confirm="Yakin ingin menghapus video ini?" class="text-red-600 hover:text-red-700 font-bold text-xs uppercase">Hapus</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-6 border-t border-slate-50">
            {{ $videos->links() }}
        </div>
    </div>
</div>
