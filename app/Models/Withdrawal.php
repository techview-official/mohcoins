<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'currency',
        'network',
        'wallet_address',
        'crypto_amount',
        'usd_amount',
        'status',
        'admin_message',
        'rejection_reason',
        'approved_by',
        'processed_at',
        'transaction_id',
        'transaction_hash',
        'nowpayments_payout_id',
        'payout_error',
        'ip_address',
        'user_agent',
        'device_fingerprint',
        'is_suspicious',
    ];

    protected $casts = [
        'crypto_amount' => 'decimal:8',
        'usd_amount' => 'decimal:2',
        'processed_at' => 'datetime',
        'is_suspicious' => 'boolean',
    ];

    protected static function booted()
    {
        static::creating(function ($withdrawal) {
            if (!app()->runningInConsole()) {
                $withdrawal->ip_address = request()->ip();
                $withdrawal->user_agent = request()->userAgent();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class, 'reference_id')
            ->where('reference_type', self::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeSuspicious($query)
    {
        return $query->where('is_suspicious', true);
    }
}