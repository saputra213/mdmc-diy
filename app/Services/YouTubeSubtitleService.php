<?php

namespace App\Services;

use App\Models\Video;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class YouTubeSubtitleService
{
    public function generate(Video $video): array
    {
        $videoId = $this->extractVideoId((string) $video->video_embed_url);

        if ($videoId === null) {
            throw new RuntimeException('Link YouTube tidak valid untuk mengambil subtitle otomatis.');
        }

        $playerResponse = $this->fetchPlayerResponse($videoId);
        $captionTracks = data_get($playerResponse, 'captions.playerCaptionsTracklistRenderer.captionTracks', []);

        if (!is_array($captionTracks) || $captionTracks === []) {
            throw new RuntimeException('Video YouTube ini tidak memiliki subtitle otomatis yang bisa diambil.');
        }

        return [
            'subtitle_file_path' => null,
            'subtitle_text' => Video::YOUTUBE_AUTO_SUBTITLE_TOKEN,
            'subtitle_format' => $this->normalizeFormat($video->subtitle_format),
        ];
    }

    private function normalizeFormat(?string $format): string
    {
        $format = strtolower((string) $format);

        return in_array($format, ['srt', 'vtt'], true) ? $format : 'vtt';
    }

    private function extractVideoId(string $url): ?string
    {
        $url = trim($url);

        if ($url === '') {
            return null;
        }

        if (preg_match('#/embed/([^/?&]+)#', $url, $matches)) {
            return $matches[1];
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        $query = (string) ($parts['query'] ?? '');

        if ($host === 'youtu.be') {
            return trim($path, '/');
        }

        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com'], true)) {
            if (str_starts_with($path, '/watch')) {
                parse_str($query, $queryParams);

                return $queryParams['v'] ?? null;
            }

            if (preg_match('#^/shorts/([^/?&]+)#', $path, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    private function fetchPlayerResponse(string $videoId): array
    {
        $response = Http::withHeaders([
            'Accept-Language' => 'id-ID,id;q=0.9,en;q=0.8',
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36',
        ])->timeout(30)->get('https://www.youtube.com/watch', [
            'v' => $videoId,
            'hl' => 'id',
            'persist_hl' => '1',
        ]);

        if (!$response->successful()) {
            throw new RuntimeException('Gagal membuka halaman YouTube untuk mengambil caption.');
        }

        $playerResponse = $this->extractJsonObject($response->body(), 'ytInitialPlayerResponse = ');

        if (!is_array($playerResponse)) {
            throw new RuntimeException('Data caption YouTube tidak dapat dibaca dari halaman video.');
        }

        return $playerResponse;
    }

    private function extractJsonObject(string $html, string $needle): ?array
    {
        $startPosition = strpos($html, $needle);

        if ($startPosition === false) {
            return null;
        }

        $jsonStart = strpos($html, '{', $startPosition);

        if ($jsonStart === false) {
            return null;
        }

        $length = strlen($html);
        $depth = 0;
        $inString = false;
        $escapeNext = false;

        for ($i = $jsonStart; $i < $length; $i++) {
            $char = $html[$i];

            if ($escapeNext) {
                $escapeNext = false;
                continue;
            }

            if ($char === '\\') {
                $escapeNext = true;
                continue;
            }

            if ($char === '"') {
                $inString = !$inString;
                continue;
            }

            if ($inString) {
                continue;
            }

            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;

                if ($depth === 0) {
                    $json = substr($html, $jsonStart, $i - $jsonStart + 1);
                    $decoded = json_decode($json, true);

                    return is_array($decoded) ? $decoded : null;
                }
            }
        }

        return null;
    }

}
