<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\VerifyEmailNotification;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'telegram_id',
        'status',
        'password',
        'password_set_at',
        'avatar',
        'referral_code',
        'referred_by',
        'trust_score',
        'device_fingerprint',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::created(function ($user) {
            $user->wallet()->create([
                'balance' => 0.00,
                'total_earned' => 0.00,
                'currency' => 'USD',
            ]);
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_set_at' => 'datetime',
            'trust_score' => 'integer',
        ];
    }

    public function sendEmailVerificationNotification(): void
    {
        (new VerifyEmailNotification())->send($this);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_user')
            ->withPivot([
                'status',
                'reward_earned',
                'proof_data',
                'submitted_at',
                'approved_at',
                'is_suspicious',
            ])
            ->withTimestamps();
    }

    public function taskSessions(): HasMany
    {
        return $this->hasMany(TaskSession::class);
    }

    public function taskSubmissions(): HasMany
    {
        return $this->hasMany(TaskUser::class);
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    public function hasCompletedTask(int $taskId): bool
    {
        return $this->taskSubmissions()
            ->where('task_id', $taskId)
            ->where('status', 'completed')
            ->exists();
    }

    public function hasActiveTaskSession(int $taskId): bool
    {
        return $this->taskSessions()
            ->where('task_id', $taskId)
            ->where('status', 'active')
            ->exists();
    }
}