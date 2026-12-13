<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EntryItem extends Model
{
    protected $fillable = ['entry_id', 'text', 'is_done', 'position'];

    protected $casts = [
        'is_done' => 'boolean',
    ];

    public function entry()
    {
        return $this->belongsTo(Entry::class);
    }
}