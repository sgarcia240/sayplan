<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Calendar extends Model
{
    protected $fillable = ['owner_id', 'name', 'color', 'invite_code', 'ical_token', 'ics_token'];

    protected static function booted(): void
    {
        static::creating(function (Calendar $calendar) {
            $calendar->invite_code = $calendar->invite_code ?? strtoupper(Str::random(8));
            $calendar->ical_token = $calendar->ical_token ?? Str::random(64);
        });
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role', 'member_color')
            ->withTimestamps();
    }

    public function entries()
    {
        return $this->hasMany(Entry::class);
    }
    public function ensureIcsToken(): string
    {
        if (!$this->ics_token) {
            $this->ics_token = \Illuminate\Support\Str::random(40);
            $this->save();
        }

        return $this->ics_token;
    }
}