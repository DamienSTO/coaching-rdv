<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoachingSession extends Model
{
    protected $fillable = ['title', 'starts_at', 'duration_minutes', 'status', 'notes'];

    protected $casts = [
        'starts_at' => 'datetime:Y-m-d H:i',
        'created_at' => 'datetime:Y-m-d H:i',
        'updated_at' => 'datetime:Y-m-d H:i',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
