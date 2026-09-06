<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;


class TaskSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'task_id',
        'status',
        'started_at',
        'completed_at',
        'watch_seconds',
        'session_token',
        'ip_address',
        'user_agent',
        'device_fingerprint',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'watch_seconds' => 'integer',
        ];

    //========================== Boot ======================

    protected static function booted(){
        static::creating(function ($session){
            if(empty($session->session_token)){
                $session->session_token = (string) Str::uuid();
            }
            if(!app()->runningInConsole()) {
                $session->ip_address = Request::ip();
                $session->user_agent = Request::userAgent();
            }
        });
    }

    // ======================= Relationships ===========================

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function task(){
        return $this->belongsTo(Task::class);
    }


    // ================ Scopes ==================

    public function scopeActive($query){
        return $query->where('status', 'active');
    }
    
}
