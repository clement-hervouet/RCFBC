<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A match involving the configured club, stored locally so the whole
 * season stays available after the API's short window has moved on.
 */
class Game extends Model
{
    protected $fillable = [
        'ffbb_id', 'club_id', 'starts_at', 'competition', 'poule', 'poule_id', 'round', 'location',
        'club_team', 'club_is_home', 'category', 'category_rank', 'gender', 'level',
        'home_name', 'away_name', 'home_logo_id', 'away_logo_id', 'home_score', 'away_score',
        'is_played', 'synced_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'synced_at' => 'datetime',
        'club_is_home' => 'boolean',
        'is_played' => 'boolean',
        'home_score' => 'integer',
        'away_score' => 'integer',
    ];

    /** "CHOLET BASKET - 2" → 2; a team without a number counts as team 1. */
    public function teamNumber(): int
    {
        return preg_match('/-\s*(\d+)\s*$/', (string) $this->club_team, $m) ? (int) $m[1] : 1;
    }

    /** Youngest category first, then by kick-off. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('category_rank')->orderBy('gender')->orderBy('club_team')->orderBy('starts_at');
    }
}
