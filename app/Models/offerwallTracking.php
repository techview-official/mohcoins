<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class offerwallTracking extends Model
{
    use HasFactory;

    protected $fillable = [
        'tracking_id',
        'user_id',
        'task_id',
        'network',
        'status',
        'expected_reward',
    ];

    protected $casts = [
        'expected_reward' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}