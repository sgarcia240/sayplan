<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Comment extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['entry_id', 'user_id', 'body', 'is_system_log'];

    protected $casts = [
        'is_system_log' => 'boolean',
    ];

    public function entry()
    {
        return $this->belongsTo(Entry::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}