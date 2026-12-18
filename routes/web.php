<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\Admin\BeritaAdminController;
use App\Http\Controllers\SubtitleController;

// Public Routes (Masyarakat) - Tanpa Login
Route::livewire('/', 'public.landing')->name('landing');
Route::livewire('/profil', 'public.profil')->name('profil');
Route::livewire('/layanan', 'public.layanan')->name('layanan');
Route::livewire('/berita', 'public.berita')->name('berita');
Route::get('/berita/{berita}', [BeritaController::class, 'show'])->name('berita.show');
Route::livewire('/galeri', 'public.galeri')->name('galeri');
Route::livewire('/galeri/{eventId}', 'public.galeri')->name('galeri.event');
Route::livewire('/donasi', 'public.donasi')->name('donasi');
Route::livewire('/history-bencana', 'public.disaster-history')->name('public.disaster-history');
Route::livewire('/history-bencana/{id}', 'public.disaster-history-show')->name('public.disaster-history-show');
Route::livewire('/video', 'public.video.index')->name('video.index');
Route::livewire('/video/{id}', 'public.video.show')->name('video.show');
Route::livewire('/login', 'public.login')->name('login');
Route::get('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');
Route::livewire('/request-bantuan', 'public.public-request')->name('public-request');

Route::get('/youtube-subtitle-demo', function () {
    return view('youtube-subtitles.show');
})->name('youtube-subtitles.demo');

// Admin Routes (Internal) - Harus Login & Role Admin
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::livewire('/dashboard', 'admin.dashboard')->name('dashboard');

    Route::livewire('/disaster-events', 'admin.disaster-event.index')->name('admin.disaster-events.index');
    Route::livewire('/disaster-events/history', 'admin.disaster-event.history')->name('admin.disaster-events.history');
    
    // Donatur
    Route::livewire('/donatur', 'admin.donatur.index')->name('donatur.index');
    Route::livewire('/donatur/create', 'admin.donatur.create')->name('donatur.create');
    Route::livewire('/donatur/edit/{id}', 'admin.donatur.edit')->name('donatur.edit');

    // Logistik (Master)
    Route::livewire('/barang', 'admin.logistik.index')->name('barang.index');
    Route::livewire('/barang/create', 'admin.logistik.create')->name('barang.create');
    Route::livewire('/barang/edit/{id}', 'admin.logistik.edit')->name('barang.edit');

    // Lokasi
    Route::livewire('/lokasi', 'admin.lokasi.index')->name('lokasi.index');
    Route::livewire('/lokasi/create', 'admin.lokasi.create')->name('lokasi.create');
    Route::livewire('/lokasi/edit/{id}', 'admin.lokasi.edit')->name('lokasi.edit');

    // Manajemen Logistik
    Route::livewire('/barang-masuk', 'admin.logistik-masuk.index')->name('barang-masuk.index');
    Route::livewire('/barang-masuk/create', 'admin.logistik-masuk.create')->name('barang-masuk.create');
    
    Route::livewire('/barang-keluar', 'admin.logistik-keluar.index')->name('barang-keluar.index');
    Route::livewire('/barang-keluar/create', 'admin.logistik-keluar.create')->name('barang-keluar.create');

    Route::livewire('/kebutuhan', 'admin.kebutuhan.index')->name('kebutuhan.index');
    Route::livewire('/kebutuhan/create', 'admin.kebutuhan.create')->name('kebutuhan.create');
    Route::livewire('/kebutuhan/edit/{id}', 'admin.kebutuhan.edit')->name('kebutuhan.edit');

    Route::livewire('/laporan', 'admin.laporan.index')->name('laporan.index');
    Route::get('/laporan/print', function() {
        return view('admin.laporan.print');
    })->name('admin.laporan.print');

    Route::get('/admin/user', fn () => redirect()->route('user.index'));
    Route::get('/admin/user/create', fn () => redirect()->route('user.create'));
    Route::get('/admin/user/edit/{id}', fn ($id) => redirect()->route('user.edit', ['id' => $id]));

    Route::livewire('/user', 'admin.user.index')->name('user.index');
    Route::livewire('/user/create', 'admin.user.create')->name('user.create');
    Route::livewire('/user/edit/{id}', 'admin.user.edit')->name('user.edit');

    Route::livewire('/settings', 'admin.settings.index')->name('settings.index');
    Route::livewire('/settings/profil', 'admin.settings.profil')->name('settings.profil');
    Route::livewire('/settings/layanan', 'admin.settings.layanan')->name('settings.layanan');
    Route::livewire('/settings/berita', 'admin.settings.berita')->name('settings.berita');
    Route::livewire('/settings/berita/create', 'admin.settings.berita')->name('settings.berita.create');
    Route::livewire('/settings/berita/{berita}/edit', 'admin.settings.berita')->name('settings.berita.edit');
    Route::delete('/settings/berita/{berita}', [BeritaAdminController::class, 'destroy'])->name('settings.berita.destroy');
    Route::livewire('/settings/galeri', 'admin.settings.galeri')->name('settings.galeri');
    Route::livewire('/settings/donasi', 'admin.settings.donasi')->name('settings.donasi');

    Route::livewire('/admin/video', 'admin.video.index')->name('admin.video.index');
    Route::livewire('/admin/video/create', 'admin.video.create')->name('admin.video.create');
    Route::livewire('/admin/video/edit/{id}', 'admin.video.edit')->name('admin.video.edit');
    Route::post('/admin/video/{video}/save-subtitle', [SubtitleController::class, 'saveSubtitleToVideo'])->name('admin.video.save-subtitle');

    Route::livewire('/admin/bantuan-request', 'admin.bantuan-request.index')->name('bantuan-request.index');

    Route::livewire('/barang-rusak', 'admin.barang-rusak.index')->name('barang-rusak.index');
    Route::livewire('/barang-rusak/create', 'admin.barang-rusak.create')->name('barang-rusak.create');
});

// Subtitle Routes (Public for now - can be moved inside auth/admin middleware if needed)
Route::get('/subtitles', [SubtitleController::class, 'index'])->name('subtitles.index');
Route::post('/subtitles/convert', [SubtitleController::class, 'uploadAndConvert'])->name('subtitles.convert');
Route::get('/subtitles/{video}', [SubtitleController::class, 'show'])->name('subtitles.show');
Route::get('/subtitles/{video}/status', [SubtitleController::class, 'status'])->name('subtitles.status');
Route::get('/subtitles/{video}/download', [SubtitleController::class, 'download'])->name('subtitles.download');
