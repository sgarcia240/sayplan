<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Entry extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'calendar_id', 'user_id', 'type', 'title', 'content',
        'raw_transcription', 'source', 'starts_at', 'ends_at',
        'is_all_day', 'location', 'is_pinned', 'is_completed',
        'remind_at', 'external_event_id', 'external_provider',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'remind_at' => 'datetime',
        'is_all_day' => 'boolean',
        'is_pinned' => 'boolean',
        'is_completed' => 'boolean',
    ];

    public function calendar()
    {
        return $this->belongsTo(Calendar::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(EntryItem::class)->orderBy('position');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class)->oldest();
    }
}