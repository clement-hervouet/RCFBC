<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    protected $fillable = [
        'engagement_id', 'club_id', 'competition_id', 'competition', 'poule_id',
        'team_number', 'category', 'category_rank', 'gender', 'level', 'active',
    ];

    protected $casts = ['active' => 'boolean'];
}
