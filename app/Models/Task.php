<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\Relations\BelongsTo;
// use Illuminate\Database\Eloquent\Relations\HasMany;
// use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description', 
        'type',
        
        'link',
        'reward_amount',
        'max_per_user',
        'daily_limit',
        'total_limit',
        
        'completed_count',
        'min_watch_seconds',
        'requires_proof',
        'proof_guide',
        'status'
    ];

    protected $casts = [
            'reward_amount' => 'decimal:2',
            
            'max_per_user'      => 'integer',
            'daily_limit'       => 'integer',
            'total_limit'       => 'integer',
            'completed_count'   => 'integer',

            'min_watch_seconds' => 'integer',

            'requires_proof'    => 'boolean',
        ];
    
    // ====================== Relationships ======================

    public function users()
    {
        return $this->belongsToMany(User::class, 'task_user')
            ->withPivot([
                'status',
                'reward_earned',
                'proof_data',
                'submitted_at',
                'approved_at', 
                'is_suspicious'
                ])
            ->withTimestamps();
    }

    public function taskUsers(){
        return $this->hasMany(TaskUser::class);
    }
    public function sessions(){
        return $this->hasMany(TaskSession::class);
    }

    // ==================== Scope =========================

    public function scopeActive($query){
        return $query->where('status', 'active');
    }


}
