<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = ['subject', 'body', 'read_at'];

    protected $casts = [
        'read_at' => 'datetime:Y-m-d H:i',
        'created_at' => 'datetime:Y-m-d H:i',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
