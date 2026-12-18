<?php

namespace App\Jobs;

use App\Models\Video;
use App\Services\AssemblyAiSubtitleService;
use App\Services\YouTubeSubtitleService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProcessSubtitleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1200;

    public int $tries = 1;

    public function __construct(
        public Video $video
    ) {
    }

    public function handle(
        AssemblyAiSubtitleService $assemblyAiSubtitleService,
        YouTubeSubtitleService $youTubeSubtitleService
    ): void
    {
        try {
            $this->video->refresh();
            $this->video->update([
                'status' => 'processing',
                'error_message' => null,
            ]);

            $result = null;

            if ($this->hasUploadedVideoFile()) {
                $result = $assemblyAiSubtitleService->generate($this->video);
            } elseif ($this->hasYouTubeUrl()) {
                $result = $youTubeSubtitleService->generate($this->video);
            } else {
                throw new RuntimeException('Sumber video tidak ditemukan. File upload dan link YouTube sama-sama kosong.');
            }

            $this->video->update([
                'subtitle_file_path' => $result['subtitle_file_path'] ?? null,
                'subtitle_text' => $result['subtitle_text'] ?? null,
                'subtitle_format' => $result['subtitle_format'] ?? ($this->video->subtitle_format ?: 'vtt'),
                'status' => 'completed',
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error processing subtitle for video ' . $this->video->id . ': ' . $e->getMessage());
            $this->video->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }

    private function hasUploadedVideoFile(): bool
    {
        return (bool) ($this->video->video_file_path && Storage::disk('public')->exists($this->video->video_file_path));
    }

    private function hasYouTubeUrl(): bool
    {
        return (bool) $this->video->video_embed_url;
    }
}
