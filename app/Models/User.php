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

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;
    
    /**
     * فیلدهای مجاز برای ثبت و ویرایش دسته‌جمعی (Mass Assignment)
     */
    protected $fillable = [
        'name', 
        'email', 
        'phone',
        'telegram_id',
        'status', 
        'password',
        'avatar',
        'referral_code', 
        'referred_by', 
        'trust_score', // اضافه شد تا سیستم ضد تقلب بتواند آن را بروزرسانی کند
        'device_fingerprint',
    ];
        
    /**
     * فیلدهایی که در پاسخ‌های API یا خروجی‌ها مخفی می‌مانند
     */
    protected $hidden = [
        'password', 
        'remember_token',
    ];
    
    /**
     * رویدادهای خودکار مدل (Boot Method)
     */
    protected static function booted(): void
    {
        // ساخت خودکار کیف پول به محض ثبت‌نام موفق کاربر
        static::created(function ($user) {
            $user->wallet()->create([
                'balance' => 0.00,
                'total_earned' => 0.00,
                'currency' => 'USD' // مقدار پیش‌فرض هماهنگ با مایگریشن ولت
            ]);
        });
    }

    /**
     * کست کردن داده‌ها برای حفظ ساختار و امنیت دیتای خروجی
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password'          => 'hashed',
            'trust_score'       => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | روابط مالی و کیف پول (Wallet & Financial Relations)
    |--------------------------------------------------------------------------
    */

    /**
     * رابطه یک‌به‌یک با کیف پول کاربر
     */
    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    /**
     * رابطه یک‌به‌چند با تاریخچه تراکنش‌های کاربر
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * رابطه یک‌به‌چند با درخواست‌های برداشت یوسی و جم کاربر
     */
    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    /*
    |--------------------------------------------------------------------------
    | روابط تسک‌ها و آفروال (Task & Offerwall Relations)
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | سیستم زیرمجموعه‌گیری (Referral System)
    |--------------------------------------------------------------------------
    */

    /**
     * کاربری که این شخص را دعوت کرده است
     */
    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    /**
     * کاربرانی که توسط این شخص دعوت شده‌اند
     */
    public function referrals(): HasMany 
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    /*
    |--------------------------------------------------------------------------
    | متدهای کمکی و شرطی (Helper Methods)
    |--------------------------------------------------------------------------
    */

    /**
     * بررسی اینکه آیا کاربر این تسک را قبلاً با موفقیت انجام داده است یا خیر
     */
    public function hasCompletedTask(int $taskId): bool 
    {
        return $this->taskSubmissions()
            ->where('task_id', $taskId)
            ->where('status', 'completed') // به جای ثابتِ مفقود شده، از رشته مستقیم استفاده شد تا خطا ندهد
            ->exists();
    }

    /**
     * بررسی اینکه آیا کاربر در حال حاضر این تسک را باز نگه داشته است یا خیر
     */
    public function hasActiveTaskSession(int $taskId): bool 
    {
        return $this->taskSessions()
            ->where('task_id', $taskId)
            ->where('status', 'active') // اصلاح برای جلوگیری از خطای نبود ثابت کلاس
            ->exists();
    }
}
