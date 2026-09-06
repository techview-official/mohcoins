<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'currency',
        'type',
        'status',
        'description',
        'task_user_id',
        'reference_type',
        'reference_id',
        'external_transaction_id',
        'payment_method',
        'wallet_address',
        'transaction_hash',
        'payment_details',
        'ip_address',
        'device_fingerprint',
        'approved_by',
        'processed_at',
        'is_suspicious',
    ];

    protected $casts = [
        'amount'          => 'decimal:2',
        'payment_details' => 'array',
        'processed_at'    => 'datetime',
        'is_suspicious'   => 'boolean',
    ];

    // ====================== Relationships ======================

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function taskSubmission()
    {
        return $this->belongsTo(TaskUser::class, 'task_user_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // ====================== Scopes ======================

    public function scopeDeposit($query)
    {
        return $query->where('type', 'deposit');
    }

    public function scopeWithdraw($query)
    {
        return $query->where('type', 'withdraw');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
    public function scopeFailed($query){
        return $query->where('status', 'failed');
    }
    public function scopeSuspicious($query){
        return $query->where('is_suspicious', true);
    }
}