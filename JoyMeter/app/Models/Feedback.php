<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    protected $table = 'feedback';

    protected $fillable = [
        'session_id','avg_scores','dominant_emotion','satisfaction','started_at','ended_at','notes'
    ];

    protected $casts = [
        'avg_scores' => 'array',
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];
}
