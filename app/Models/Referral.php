<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Referral extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'referrer_id',
        'referred_id',
        'status',
        'activated_at',
        'reward_amount',
        'rewarded_at',
        'device_fingerprint',
        'ip_address',
    ];

    protected $casts = [
        'activated_at' => 'datetime',
        'rewarded_at'  => 'datetime',
        'reward_amount'=> 'decimal:2',
    ];
    public function referrer() {
        return $this->belongsTo(User::class, 'referrer_id');
    }
    public function referred() {
        return $this->belongsTo(User::class, 'referred_id');
    }
}
