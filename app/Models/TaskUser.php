<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Request;

class TaskUser extends Model
{
    use HasFactory;

    protected $table = 'task_user';

    protected $fillable = [
        'user_id',
        'task_id',
        'task_session_id',
        
        'status',
        'reward_earned',
        'proof_data',
        'external_transaction_id',
        'submitted_at',
        'approved_at',

        'is_suspicious',
        'ip_address',
        'user_agent',
        'device_fingerprint',
    ];

    protected $casts = [
        'reward_earned'     => 'decimal:2',
        
        'proof_data'        => 'array',
        
        'submitted_at'      => 'datetime',
        'approved_at'       => 'datetime',
        // 'rejected_at'       => 'datetime',
        
        'is_suspicious'     => 'boolean',
        ];

    // ====================== Boot ==============================

    protected static function booted(){
        static::creating(function ($taskUser){
            if(!app()->runningInConsole()){
                $taskUser->ip_address = Request::ip();
                $taskUser->user_agent = Request::userAgent();
            }
        });
    }
    // ====================== Relationships ======================

    public function user(){
        return $this->belongsTo(User::class);
    }
    public function task(){
        return $this->belongsTo(Task::class);
    }
    public function session(){
        return $this->belongsTo(TaskSession::class, 'task_session_id');
    }

    // ==================== Scopes ================================

    public function scopeCompleted($query){
        return $query->where('status', 'completed');
    }

    public function scopePending($query){
        return $query->where('status', 'submitted');
    }
    



}
