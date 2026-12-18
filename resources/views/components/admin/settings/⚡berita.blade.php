<?php
use Livewire\Component;
use App\Models\Setting;
use Livewire\Attributes\Validate;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

new class extends Component {
    #[Validate('required|string|min:3|max:80')]
    public $news_title;

    #[Validate('required|string|min:10|max:240')]
    public $news_excerpt;

    public $news_posts = [];

    public $mode = 'index';
    public $beritaIndex = null;

    public $search = '';
    public $status = '';

    public $form = [
        'title' => '',
        'category' => '',
        'date' => '',
        'img' => '',
        'status' => 'published',
        'content' => '',
    ];

    public function mount($berita = null)
    {
        $this->news_title = Setting::get('guest.news_title', 'Berita & Informasi');
        $this->news_excerpt = Setting::get('guest.news_excerpt', 'Update terkini seputar kebencanaan dan kegiatan lapangan.');

        $posts = json_decode(Setting::get('guest.news_posts', ''), true);
        $this->news_posts = is_array($posts) ? array_values($posts) : [];

        if (request()->routeIs('settings.berita.create')) {
            $this->mode = 'create';
            $this->resetForm();
            return;
        }

        if (request()->routeIs('settings.berita.edit')) {
            $this->mode = 'edit';
            if (!ctype_digit((string) $berita)) {
                abort(404);
            }

            $this->beritaIndex = (int) $berita;
            if (!array_key_exists($this->beritaIndex, $this->news_posts) || !is_array($this->news_posts[$this->beritaIndex])) {
                abort(404);
            }

            $post = $this->normalizePost($this->news_posts[$this->beritaIndex]);
            $this->form = [
                'title' => (string) ($post['title'] ?? ''),
                'category' => (string) ($post['category'] ?? ''),
                'date' => (string) ($post['date'] ?? ''),
                'img' => (string) ($post['img'] ?? ''),
                'status' => (string) ($post['status'] ?? 'published'),
                'content' => (string) ($post['content'] ?? ''),
            ];

            return;
        }

        $this->mode = 'index';
        $this->search = (string) request('search', '');
        $this->status = (string) request('status', '');
    }

    private function normalizePost(array $post): array
    {
        return array_merge([
            'title' => '',
            'date' => '',
            'category' => 'Berita',
            'img' => '',
            'content' => '',
            'status' => 'published',
        ], $post);
    }

    private function manageItems(): array
    {
        $items = [];

        foreach ($this->news_posts as $i => $p) {
            if (!is_array($p)) {
                continue;
            }

            $p = $this->normalizePost($p);
            $title = trim((string) ($p['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $p['title'] = $title;
            $p['__id'] = $i;
            $items[] = $p;
        }

        return $items;
    }

    private function filteredItems(): array
    {
        $items = $this->manageItems();
        $search = trim((string) $this->search);
        $status = trim((string) $this->status);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $items = array_values(array_filter($items, function ($p) use ($needle) {
                $title = mb_strtolower((string) ($p['title'] ?? ''));
                $category = mb_strtolower((string) ($p['category'] ?? ''));
                return str_contains($title, $needle) || str_contains($category, $needle);
            }));
        }

        if (in_array($status, ['published', 'draft'], true)) {
            $items = array_values(array_filter($items, fn ($p) => ($p['status'] ?? 'published') === $status));
        }

        usort($items, function ($a, $b) {
            $aDate = trim((string) ($a['date'] ?? ''));
            $bDate = trim((string) ($b['date'] ?? ''));
            $aTs = $aDate !== '' ? strtotime($aDate) : 0;
            $bTs = $bDate !== '' ? strtotime($bDate) : 0;
            return $bTs <=> $aTs;
        });

        return $items;
    }

    private function paginateArray(array $items, int $perPage = 10): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage('page');
        $total = count($items);
        $results = array_slice($items, ($page - 1) * $perPage, $perPage);

        return new LengthAwarePaginator(
            $results,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }

    public function with()
    {
        return [
            'beritas' => $this->mode === 'index' ? $this->paginateArray($this->filteredItems(), 10) : null,
        ];
    }

    public function resetForm(): void
    {
        $this->form = [
            'title' => '',
            'category' => 'Berita',
            'date' => now()->format('Y-m-d'),
            'img' => '',
            'status' => 'published',
            'content' => '',
        ];
    }

    public function saveBerita()
    {
        $this->validate([
            'form.title' => 'required|string|max:180',
            'form.category' => 'nullable|string|max:80',
            'form.date' => 'nullable|date',
            'form.img' => 'nullable|string',
            'form.status' => 'required|in:published,draft',
            'form.content' => 'required|string',
        ]);

        $posts = json_decode(Setting::get('guest.news_posts', ''), true);
        $posts = is_array($posts) ? array_values($posts) : [];

        $payload = [
            'title' => trim((string) ($this->form['title'] ?? '')),
            'date' => trim((string) ($this->form['date'] ?? '')),
            'category' => trim((string) ($this->form['category'] ?? 'Berita')) ?: 'Berita',
            'img' => trim((string) ($this->form['img'] ?? '')),
            'status' => (string) ($this->form['status'] ?? 'published'),
            'content' => (string) ($this->form['content'] ?? ''),
        ];

        if ($this->mode === 'edit') {
            if ($this->beritaIndex === null || !array_key_exists($this->beritaIndex, $posts)) {
                abort(404);
            }
            $posts[$this->beritaIndex] = array_merge(is_array($posts[$this->beritaIndex]) ? $posts[$this->beritaIndex] : [], $payload);
        } else {
            $posts[] = $payload;
        }

        $posts = array_values($posts);
        Setting::set('guest.news_posts', json_encode($posts, JSON_UNESCAPED_UNICODE), 'json');

        $this->dispatch('visual-feedback', message: $this->mode === 'edit' ? 'Berita berhasil diperbarui!' : 'Berita berhasil ditambahkan!');

        return $this->redirect('/settings/berita', navigate: true);
    }

    public function saveSettings()
    {
        $this->validate();

        Setting::set('guest.news_title', $this->news_title, 'string');
        Setting::set('guest.news_excerpt', $this->news_excerpt, 'text');

        $this->dispatch('visual-feedback', message: 'Pengaturan Berita berhasil disimpan!');
    }
};
?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <div class="text-sm font-semibold text-slate-500">
                Dashboard / Settings / Berita
            </div>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900">
                Kelola Berita
            </h1>
            <p class="mt-1 text-slate-500">
                Kelola artikel berita yang tampil pada halaman publik.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="/berita" target="_blank" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white hover:bg-slate-800">
                Preview Publik
            </a>
            <a href="{{ route('settings.berita.create') }}" class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-5 py-3 text-sm font-bold text-white hover:bg-blue-800">
                + Tambah Berita
            </a>
        </div>
    </div>

    @if(session('message'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-emerald-800 font-semibold">
            {{ session('message') }}
        </div>
    @endif

    @if($mode === 'index')
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <form method="GET" action="{{ route('settings.berita') }}" class="grid grid-cols-1 gap-3 md:grid-cols-4">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari judul atau kategori..."
                       class="md:col-span-2 rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-blue-500 focus:ring-blue-500">

                <select name="status"
                        class="rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <option value="published" @selected(request('status') === 'published')>Dipublikasikan</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit"
                            class="flex-1 rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white hover:bg-slate-800">
                        Cari
                    </button>

                    <a href="{{ route('settings.berita') }}"
                       class="rounded-xl bg-slate-100 px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-200">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">Gambar</th>
                            <th class="px-6 py-4 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">Judul</th>
                            <th class="px-6 py-4 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">Kategori</th>
                            <th class="px-6 py-4 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">Status</th>
                            <th class="px-6 py-4 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">Dipublikasikan</th>
                            <th class="px-6 py-4 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($beritas as $berita)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4">
                                    @php
                                        $img = trim((string) ($berita['img'] ?? ''));
                                    @endphp
                                    @if($img !== '')
                                        <img src="{{ $img }}"
                                             alt="{{ $berita['title'] ?? '' }}"
                                             class="h-[70px] w-[70px] rounded-xl object-cover border border-slate-200 bg-slate-100">
                                    @else
                                        <div class="flex h-[70px] w-[70px] items-center justify-center rounded-xl border border-slate-200 bg-slate-100 text-slate-400">
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11l2-2 4 4 2-2 4 4"/>
                                            </svg>
                                        </div>
                                    @endif
                                </td>

                                <td class="px-6 py-4">
                                    <div class="max-w-xl font-bold text-slate-900">
                                        {{ $berita['title'] ?? '-' }}
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700">
                                        {{ $berita['category'] ?? '-' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    @if(($berita['status'] ?? 'published') === 'published')
                                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-700">
                                            Dipublikasikan
                                        </span>
                                    @else
                                        <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-bold text-yellow-700">
                                            Draft
                                        </span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-600">
                                    @php
                                        $date = trim((string) ($berita['date'] ?? ''));
                                    @endphp
                                    {{ $date !== '' ? \Carbon\Carbon::parse($date)->format('d M Y') : '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="{{ route('berita.show', $berita['slug'] ?? (string) ($berita['__id'] ?? 0)) }}"
                                           target="_blank"
                                           class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white hover:bg-blue-700">
                                            Lihat
                                        </a>

                                        <a href="{{ route('settings.berita.edit', $berita['__id'] ?? 0) }}"
                                           class="rounded-lg bg-blue-500 px-3 py-2 text-xs font-bold text-white hover:bg-blue-600">
                                            Edit
                                        </a>

                                        <form action="{{ route('settings.berita.destroy', $berita['__id'] ?? 0) }}"
                                              method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus berita ini?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white hover:bg-red-700">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                    Belum ada berita.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-6 py-4">
                {{ $beritas?->links() }}
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8 space-y-8">
            <div class="space-y-1">
                <h2 class="text-xl font-extrabold text-slate-900">Pengaturan Halaman Berita</h2>
                <p class="text-slate-500 text-sm">Atur judul dan ringkasan untuk halaman publik /berita.</p>
            </div>

            <form wire:submit="saveSettings" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Judul Halaman</label>
                        <input wire:model="news_title" type="text" class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all">
                        @error('news_title') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Ringkasan</label>
                        <textarea wire:model="news_excerpt" rows="3" class="w-full px-5 py-4 rounded-2xl border border-slate-100 bg-slate-50 focus:bg-white focus:ring-4 focus:ring-red-500/10 focus:border-red-500 outline-none transition-all"></textarea>
                        @error('news_excerpt') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 p-6">
                    <p class="font-bold text-slate-900">Berita Terbaru</p>
                    <p class="mt-1 text-sm text-slate-600">
                        Sidebar publik sekarang menampilkan berita terbaru secara otomatis dari daftar berita yang dipublikasikan.
                    </p>
                </div>

                <button type="submit" class="w-full bg-mdmc-700 hover:bg-mdmc-800 text-white py-4 rounded-2xl font-bold transition-all shadow-xl shadow-mdmc-100 flex items-center justify-center gap-3">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan Pengaturan
                </button>
            </form>
        </div>
    @else
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <div class="text-sm font-semibold text-slate-500">
                    Dashboard / Settings / Berita
                </div>
                <h2 class="mt-2 text-2xl font-extrabold text-slate-900">
                    {{ $mode === 'edit' ? 'Edit Berita' : 'Tambah Berita' }}
                </h2>
            </div>

            <a href="{{ route('settings.berita') }}" class="inline-flex items-center justify-center rounded-xl bg-slate-100 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-200">
                Kembali
            </a>
        </div>

        <form wire:submit="saveBerita" class="bg-white rounded-3xl shadow-sm border border-slate-200 p-8 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Judul</label>
                    <input wire:model.defer="form.title" type="text" class="w-full px-5 py-4 rounded-2xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all">
                    @error('form.title') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Kategori</label>
                    <input wire:model.defer="form.category" type="text" class="w-full px-5 py-4 rounded-2xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all">
                    @error('form.category') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Tanggal</label>
                    <input wire:model.defer="form.date" type="date" class="w-full px-5 py-4 rounded-2xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all">
                    @error('form.date') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Status</label>
                    <select wire:model.defer="form.status" class="w-full px-5 py-4 rounded-2xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all">
                        <option value="published">Dipublikasikan</option>
                        <option value="draft">Draft</option>
                    </select>
                    @error('form.status') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">URL Gambar</label>
                <input wire:model.defer="form.img" type="text" placeholder="https://..." class="w-full px-5 py-4 rounded-2xl border border-slate-200 bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-600 outline-none transition-all">
                @error('form.img') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>

            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 uppercase tracking-widest ml-1">Isi Artikel</label>
                <div wire:key="berita-content" wire:ignore>
                    <textarea id="berita-content" data-ckeditor="form.content" class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-white min-h-[400px]">{{ $form['content'] ?? '' }}</textarea>
                </div>
                @error('form.content') <span class="text-red-500 text-[10px] font-bold uppercase tracking-wider ml-1">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-col sm:flex-row gap-3 sm:justify-end">
                <a href="{{ route('settings.berita') }}" class="inline-flex items-center justify-center rounded-2xl bg-slate-100 px-6 py-4 font-extrabold text-slate-700 hover:bg-slate-200">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center justify-center rounded-2xl bg-blue-700 px-6 py-4 font-extrabold text-white hover:bg-blue-800">
                    Simpan
                </button>
            </div>
        </form>
    @endif
</div>

@once
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
@endonce

@once
    <script>
        (function () {
            var instances = {};

            function destroyMissingEditors() {
                Object.keys(instances).forEach(function (id) {
                    if (!document.getElementById(id)) {
                        try {
                            instances[id].destroy();
                        } catch (e) {}
                        delete instances[id];
                    }
                });
            }

            function initNewsEditors() {
                if (!window.ClassicEditor) return;

                destroyMissingEditors();

                document.querySelectorAll('textarea[data-ckeditor]').forEach(function (textarea) {
                    if (!textarea.id) return;
                    if (instances[textarea.id]) return;

                    var path = textarea.getAttribute('data-ckeditor');
                    var componentEl = textarea.closest('[wire\\:id]');
                    var componentId = componentEl ? componentEl.getAttribute('wire:id') : null;

                    ClassicEditor.create(textarea, {
                        toolbar: {
                            items: [
                                'undo', 'redo',
                                '|',
                                'bold', 'italic', 'underline', 'strikethrough',
                                '|',
                                'fontColor', 'fontBackgroundColor',
                                '|',
                                'bulletedList', 'numberedList',
                                '|',
                                'alignment',
                                '|',
                                'link', 'insertImage', 'mediaEmbed', 'insertTable',
                                '|',
                                'horizontalLine', 'removeFormat',
                                '|',
                                'codeBlock'
                            ]
                        }
                    }).then(function (editor) {
                        instances[textarea.id] = editor;
                        editor.editing.view.change(function (writer) {
                            writer.setStyle('min-height', '450px', editor.editing.view.document.getRoot());
                        });

                        function sync() {
                            var html = editor.getData();
                            if (componentId && window.Livewire) {
                                var component = window.Livewire.find(componentId);
                                if (component) {
                                    component.set(path, html);
                                }
                            }
                        }

                        sync();
                        editor.model.document.on('change:data', function () {
                            sync();
                        });
                    }).catch(function () {});
                });
            }

            document.addEventListener('DOMContentLoaded', initNewsEditors);
            document.addEventListener('livewire:navigated', initNewsEditors);

            document.addEventListener('livewire:init', function () {
                initNewsEditors();
                if (!window.Livewire || !window.Livewire.hook) return;

                window.Livewire.hook('commit', function (payload) {
                    if (!payload || typeof payload.succeed !== 'function') return;
                    payload.succeed(function () {
                        queueMicrotask(initNewsEditors);
                    });
                });
            });
        })();
    </script>
@endonce
