<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessSubtitleJob;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SubtitleController extends Controller
{
    public function index()
    {
        return view('subtitles.index');
    }

    public function uploadAndConvert(Request $request)
    {
        $validated = $request->validate([
            'media' => 'required|file|mimes:mp4,mp3,m4a,wav,webm,mov|max:102400',
            'subtitle_format' => 'nullable|in:srt,vtt',
        ]);

        $file = $request->file('media');
        $fileName = uniqid('video_') . '_' . $file->getClientOriginalName();
        $videoPath = $file->storeAs('videos', $fileName, 'public');

        $video = Video::create([
            'file_name' => $file->getClientOriginalName(),
            'video_path' => $videoPath,
            'video_file_path' => $videoPath,
            'subtitle_format' => $validated['subtitle_format'] ?? 'srt',
            'status' => 'pending',
            'judul' => $file->getClientOriginalName(),
            'video_embed_url' => '',
        ]);

        ProcessSubtitleJob::dispatch($video);

        return redirect()->route('subtitles.show', $video);
    }

    public function show(Video $video)
    {
        return view('subtitles.show', compact('video'));
    }

    public function status(Video $video)
    {
        return response()->json([
            'id' => $video->id,
            'status' => $video->status,
            'subtitle_path' => $video->subtitle_file_path,
            'download_url' => $video->download_url,
            'error_message' => $video->error_message,
        ]);
    }

    public function download(Video $video)
    {
        if ($video->status !== 'completed' || !$video->subtitle_file_path) {
            abort(404);
        }
        return Storage::disk('public')->download($video->subtitle_file_path, $video->file_name . '.' . $video->subtitle_format);
    }

    public function saveSubtitleToVideo(Request $request, Video $video)
    {
        $validated = $request->validate([
            'subtitle_path' => ['required', 'string'],
            'subtitle_format' => ['nullable', 'in:srt,vtt'],
        ]);

        $subtitlePath = $validated['subtitle_path'];
        if (!Storage::disk('public')->exists($subtitlePath)) {
            return back()->with('message', 'File subtitle tidak ditemukan.');
        }

        $video->update([
            'subtitle_file_path' => $subtitlePath,
            'subtitle_format' => $validated['subtitle_format'] ?? ($video->subtitle_format ?: 'vtt'),
            'status' => 'completed',
            'error_message' => null,
        ]);

        return redirect()
            ->route('admin.video.index')
            ->with('message', 'Subtitle berhasil disimpan ke video.');
    }
}
