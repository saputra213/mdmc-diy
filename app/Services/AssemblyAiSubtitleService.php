<?php

namespace App\Services;

use App\Models\Video;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AssemblyAiSubtitleService
{
    private const BASE_URL = 'https://api.assemblyai.com/v2';

    public function generate(Video $video): array
    {
        $apiKey = (string) config('services.assemblyai.api_key');

        if ($apiKey === '') {
            throw new RuntimeException('ASSEMBLYAI_API_KEY belum diatur pada server.');
        }

        if (!$video->video_file_path || !Storage::disk('public')->exists($video->video_file_path)) {
            throw new RuntimeException('File video upload tidak ditemukan untuk diproses oleh AssemblyAI.');
        }

        $subtitleFormat = $this->normalizeFormat($video->subtitle_format);
        $audioUrl = $this->resolveAudioUrl($video, $apiKey);
        $transcriptId = $this->createTranscript($audioUrl, $apiKey);
        $subtitleContent = $this->waitAndFetchSubtitle($transcriptId, $subtitleFormat, $apiKey);

        $storagePath = 'subtitles/' . uniqid('assemblyai_subtitle_') . '.' . $subtitleFormat;
        Storage::disk('public')->put($storagePath, $subtitleContent);

        return [
            'subtitle_file_path' => $storagePath,
            'subtitle_text' => $subtitleContent,
            'subtitle_format' => $subtitleFormat,
        ];
    }

    private function normalizeFormat(?string $format): string
    {
        $format = strtolower((string) $format);

        return in_array($format, ['srt', 'vtt'], true) ? $format : 'vtt';
    }

    private function resolveAudioUrl(Video $video, string $apiKey): string
    {
        $publicUrl = url(Storage::disk('public')->url($video->video_file_path));

        if ($this->isPublicUrlReachableByAssemblyAi($publicUrl) && $this->isPublicUrlActuallyAccessible($publicUrl)) {
            return $publicUrl;
        }

        return $this->uploadFileToAssemblyAi(Storage::disk('public')->path($video->video_file_path), $apiKey);
    }

    private function isPublicUrlReachableByAssemblyAi(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return false;
        }

        return !str_ends_with($host, '.local');
    }

    private function isPublicUrlActuallyAccessible(string $url): bool
    {
        try {
            $headResponse = Http::timeout(20)
                ->withHeaders([
                    'User-Agent' => 'MDMC-DIY-AssemblyAI-Probe/1.0',
                ])
                ->head($url);

            if ($headResponse->successful()) {
                return true;
            }

            if ($headResponse->status() !== 405) {
                return false;
            }

            $getResponse = Http::timeout(20)
                ->withHeaders([
                    'User-Agent' => 'MDMC-DIY-AssemblyAI-Probe/1.0',
                    'Range' => 'bytes=0-1023',
                ])
                ->get($url);

            return $getResponse->successful() || $getResponse->status() === 206;
        } catch (\Throwable) {
            return false;
        }
    }

    private function uploadFileToAssemblyAi(string $filePath, string $apiKey): string
    {
        $response = Http::withHeaders([
                'Authorization' => $apiKey,
            ])
            ->withHeaders([
                'Content-Type' => 'application/octet-stream',
            ])
            ->timeout(300)
            ->withBody(file_get_contents($filePath), 'application/octet-stream')
            ->post(self::BASE_URL . '/upload');

        if (!$response->successful()) {
            throw new RuntimeException('Upload file ke AssemblyAI gagal: ' . $response->body());
        }

        $uploadUrl = (string) data_get($response->json(), 'upload_url');

        if ($uploadUrl === '') {
            throw new RuntimeException('AssemblyAI tidak mengembalikan upload_url.');
        }

        return $uploadUrl;
    }

    private function createTranscript(string $audioUrl, string $apiKey): string
    {
        $response = Http::withHeaders([
                'Authorization' => $apiKey,
            ])
            ->acceptJson()
            ->timeout(120)
            ->post(self::BASE_URL . '/transcript', [
                'audio_url' => $audioUrl,
                'language_code' => 'id',
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Gagal membuat transcript di AssemblyAI: ' . $response->body());
        }

        $transcriptId = (string) data_get($response->json(), 'id');

        if ($transcriptId === '') {
            throw new RuntimeException('AssemblyAI tidak mengembalikan transcript id.');
        }

        return $transcriptId;
    }

    private function waitAndFetchSubtitle(string $transcriptId, string $subtitleFormat, string $apiKey): string
    {
        $attempts = 0;
        $maxAttempts = 60;

        while ($attempts < $maxAttempts) {
            $attempts++;

            $response = Http::withHeaders([
                    'Authorization' => $apiKey,
                ])
                ->acceptJson()
                ->timeout(60)
                ->get(self::BASE_URL . '/transcript/' . $transcriptId);

            if (!$response->successful()) {
                throw new RuntimeException('Gagal memeriksa status transcript AssemblyAI: ' . $response->body());
            }

            $status = (string) data_get($response->json(), 'status');

            if ($status === 'completed') {
                return $this->fetchSubtitleFile($transcriptId, $subtitleFormat, $apiKey);
            }

            if ($status === 'error') {
                $errorMessage = (string) data_get($response->json(), 'error');
                throw new RuntimeException('AssemblyAI gagal memproses subtitle: ' . ($errorMessage !== '' ? $errorMessage : 'Unknown error'));
            }

            sleep(5);
        }

        throw new RuntimeException('Waktu tunggu AssemblyAI habis sebelum subtitle selesai dibuat.');
    }

    private function fetchSubtitleFile(string $transcriptId, string $subtitleFormat, string $apiKey): string
    {
        $response = Http::withHeaders([
                'Authorization' => $apiKey,
            ])
            ->timeout(120)
            ->get(self::BASE_URL . '/transcript/' . $transcriptId . '/' . $subtitleFormat);

        if (!$response->successful()) {
            throw new RuntimeException('Gagal mengambil file subtitle dari AssemblyAI: ' . $response->body());
        }

        $subtitleContent = trim($response->body());

        if ($subtitleContent === '') {
            throw new RuntimeException('File subtitle dari AssemblyAI kosong.');
        }

        return $subtitleContent;
    }
}
