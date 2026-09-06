<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityLog extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'severity',
        'message',
        'data',
    ];
    
    protected $casts = [
        'data'  => 'array',
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }
}
