<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Support\Str;

class BeritaController extends Controller
{
    public function show(string $berita)
    {
        $isAdmin = auth()->check() && auth()->user()?->role === 'admin';

        $posts = json_decode(Setting::get('guest.news_posts', ''), true);
        if (!is_array($posts) || count($posts) === 0) {
            $posts = [
                ['title' => 'Update Posko Bantul: Kebutuhan Mendesak', 'date' => now()->subDays(1)->format('Y-m-d'), 'category' => 'Berita Terkini', 'img' => 'https://images.unsplash.com/photo-1520975916090-3105956dac38?w=1200&q=80', 'content' => ''],
                ['title' => 'Mitigasi Banjir: Panduan Singkat untuk Warga', 'date' => now()->subDays(2)->format('Y-m-d'), 'category' => 'Mitigasi', 'img' => 'https://images.unsplash.com/photo-1547683905-f686c993aae5?w=1200&q=80', 'content' => ''],
                ['title' => 'Relawan: Prosedur Penerimaan & Distribusi Barang', 'date' => now()->subDays(3)->format('Y-m-d'), 'category' => 'Info Logistik', 'img' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?w=1200&q=80', 'content' => ''],
            ];
        }

        $normalized = [];
        foreach ($posts as $index => $post) {
            if (!is_array($post)) {
                continue;
            }

            $title = trim((string) ($post['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $slug = trim((string) ($post['slug'] ?? ''));
            $slug = $slug !== '' ? $slug : Str::slug($title);
            $slug = $slug !== '' ? $slug : 'berita-' . $index;

            $normalized[] = array_merge(
                [
                    '__id' => $index,
                    '__slug' => $slug,
                    'content' => '',
                    'status' => 'published',
                ],
                $post
            );
        }

        $current = null;
        if (ctype_digit($berita)) {
            $id = (int) $berita;
            foreach ($normalized as $item) {
                if ((int) $item['__id'] === $id) {
                    $current = $item;
                    break;
                }
            }
        } else {
            foreach ($normalized as $item) {
                if (($item['__slug'] ?? null) === $berita) {
                    $current = $item;
                    break;
                }
            }
        }

        if (!$current) {
            abort(404);
        }

        if (($current['status'] ?? 'published') !== 'published' && !$isAdmin) {
            abort(404);
        }

        $currentId = (int) $current['__id'];
        $others = array_values(array_filter($normalized, function ($item) use ($currentId, $isAdmin) {
            if ((int) $item['__id'] === $currentId) {
                return false;
            }

            if ($isAdmin) {
                return true;
            }

            return ($item['status'] ?? 'published') === 'published';
        }));

        usort($others, function ($a, $b) {
            $aDate = trim((string) ($a['date'] ?? ''));
            $bDate = trim((string) ($b['date'] ?? ''));
            $aTs = $aDate !== '' ? strtotime($aDate) : 0;
            $bTs = $bDate !== '' ? strtotime($bDate) : 0;
            return $bTs <=> $aTs;
        });

        $beritaTerbaru = array_slice($others, 0, 5);

        return view('berita.show', [
            'berita' => $current,
            'beritaTerbaru' => $beritaTerbaru,
        ]);
    }
}
