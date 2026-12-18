<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Video extends Model
{
    public const YOUTUBE_AUTO_SUBTITLE_TOKEN = '__YOUTUBE_AUTO_SUBTITLE__';

    protected $fillable = [
        'judul',
        'deskripsi',
        'video_embed_url',
        'video_file_path',
        'bisindo_embed_url',
        'subtitle_file_path',
        'subtitle_text',
        'subtitle_format',
        'views_count',
        'is_active',
        'file_name',
        'status',
        'error_message',
    ];

    public function comments(): HasMany
    {
        return $this->hasMany(VideoComment::class);
    }

    public function getDownloadUrlAttribute()
    {
        if (!$this->subtitle_file_path) {
            return null;
        }
        return asset('storage/subtitles/' . basename($this->subtitle_file_path));
    }

    public function getUsesYoutubeAutoSubtitleAttribute(): bool
    {
        return !$this->subtitle_file_path
            && $this->video_embed_url
            && $this->subtitle_text === self::YOUTUBE_AUTO_SUBTITLE_TOKEN;
    }

    public function getHasLocalSubtitleContentAttribute(): bool
    {
        return (bool) $this->subtitle_file_path
            || ((string) $this->subtitle_text !== '' && $this->subtitle_text !== self::YOUTUBE_AUTO_SUBTITLE_TOKEN);
    }

    public function getHasAccessibleSubtitleAttribute(): bool
    {
        return $this->has_local_subtitle_content || $this->uses_youtube_auto_subtitle;
    }

    public function getVideoUrlAttribute()
    {
        if (!$this->video_file_path) {
            return null;
        }
        return asset('storage/videos/' . basename($this->video_file_path));
    }
}
