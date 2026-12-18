<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;

class BeritaAdminController extends Controller
{
    public function destroy(string $berita): RedirectResponse
    {
        if (!ctype_digit($berita)) {
            abort(404);
        }

        $index = (int) $berita;

        $posts = json_decode(Setting::get('guest.news_posts', ''), true);
        if (!is_array($posts) || !array_key_exists($index, $posts)) {
            abort(404);
        }

        unset($posts[$index]);
        $posts = array_values($posts);

        Setting::set('guest.news_posts', json_encode($posts, JSON_UNESCAPED_UNICODE), 'json');

        return redirect()
            ->route('settings.berita')
            ->with('message', 'Berita berhasil dihapus.');
    }
}

