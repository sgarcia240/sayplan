<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarConnection extends Model
{
    protected $fillable = [
        'user_id', 'calendar_id', 'provider', 'external_calendar_id',
        'access_token', 'refresh_token', 'expires_at',
        'webhook_channel_id', 'webhook_expires_at','sync_token',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'webhook_expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function calendar()
    {
        return $this->belongsTo(Calendar::class);
    }
}