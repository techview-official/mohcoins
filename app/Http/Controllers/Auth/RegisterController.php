<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Referral;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegisterController extends Controller
{
    /**
     * نمایش صفحه ثبت نام
     * همراه با دریافت کد معرف از لینک
     */
    public function create(Request $request)
    {
        // اگر کاربر از طریق لینک رفرال آمده باشد
        // مثلاً site.com/register?ref=ABCDEF
        if ($request->has('ref')) {
            session(['referrer' => $request->query('ref')]);
        }

        $referrer = session()->get('referrer');

        return view('Auth.register', compact('referrer'));
    }

    /**
     * پردازش و ذخیره اطلاعات ثبت نام کاربر جدید
     */
    public function store(Request $request)
    {
        // ۱. سیستم ضد اسپم
        // حداکثر ۳ تلاش ثبت‌نام در یک ساعت از یک IP
        $throttleKey = 'register|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $minutes = ceil($seconds / 60);

            throw ValidationException::withMessages([
                'email' => [
                    "Too many registration attempts. Please try again in {$minutes} minutes."
                ],
            ]);
        }

        // ۲. اعتبارسنجی اطلاعات ثبت‌نام
        $request->validate([
            'name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'email' => [
                'required_without:phone',
                'nullable',
                'string',
                'email',
                'max:255',
                'unique:users',
            ],

            'phone' => [
                'required_without:email',
                'nullable',
                'string',
                'max:20',
                'unique:users',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],

            'referrer_code' => [
                'nullable',
                'string',
                'exists:users,referral_code',
            ],

            'device_fingerprint' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Device Fingerprint Protection
        |--------------------------------------------------------------------------
        |
        | این بخش فعلاً غیرفعال است.
        |
        |--------------------------------------------------------------------------
        */

        // ۳. تولید کد معرف ۶ رقمی کاملاً یکتا
        do {
            $referralCode = Str::upper(Str::random(6));
        } while (
            User::where('referral_code', $referralCode)->exists()
        );

        // ۴. پیدا کردن کاربر دعوت‌کننده
        // ابتدا از فرم و در صورت نبودن، از Session
        $inputRef = $request->input('referrer_code')
            ?: session('referrer');

        $referrer = $inputRef
            ? User::where('referral_code', $inputRef)->first()
            : null;

        // ۵. ساخت کاربر
        // کیف پول به صورت خودکار در مدل User ساخته می‌شود
        $user = User::create([
            'name' => $request->name
                ?: 'User_' . Str::random(5),

            'email' => $request->email,

            'phone' => $request->phone,

            'password' => Hash::make(
                $request->password
            ),

            'password_set_at' => now(),

            'referral_code' => $referralCode,

            'referred_by' => $referrer
                ? $referrer->id
                : null,

            'status' => 'active',

            'trust_score' => 50,

            'device_fingerprint' => $request->input(
                'device_fingerprint'
            ),
        ]);

        // ۶. ثبت Referral
        if ($referrer) {
            Referral::create([
                'referrer_id' => $referrer->id,

                'referred_id' => $user->id,

                'status' => 'pending',

                'ip_address' => $request->ip(),

                'device_fingerprint' =>
                    $request->input('device_fingerprint')
                    ?: 'not detected',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | ورود خودکار کاربر
        |--------------------------------------------------------------------------
        |
        | ابتدا کاربر را وارد سیستم می‌کنیم تا اگر ارسال ایمیل
        | با مشکل مواجه شد، ثبت‌نام و Login کاربر از بین نرود.
        |
        |--------------------------------------------------------------------------
        */

        Auth::login($user);

        // ثبت تلاش موفق برای Rate Limiter
        RateLimiter::hit(
            $throttleKey,
            3600
        );

        // پاک کردن Session معرف
        session()->forget('referrer');

        /*
        |--------------------------------------------------------------------------
        | Email Verification
        |--------------------------------------------------------------------------
        |
        | ارسال ایمیل بعد از تکمیل ثبت‌نام و Login انجام می‌شود.
        |
        | اگر Resend به هر دلیلی خطا بدهد، حساب کاربر همچنان ساخته
        | و Login باقی می‌ماند. خطا فقط در Log ثبت می‌شود.
        |
        |--------------------------------------------------------------------------
        */

        $emailVerificationSent = false;

        if ($user->email) {
            try {
                $user->sendEmailVerificationNotification();

                $emailVerificationSent = true;
            } catch (Throwable $e) {
                Log::error(
                    'Failed to send registration email verification.',
                    [
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'error' => $e->getMessage(),
                    ]
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | پیام نهایی
        |--------------------------------------------------------------------------
        */

        if (!$user->email) {
            return redirect('/')
                ->with(
                    'success',
                    'You are registered successfully.'
                );
        }

        if ($emailVerificationSent) {
            return redirect('/')
                ->with(
                    'success',
                    'You are registered successfully. Please verify your email address.'
                );
        }

        return redirect('/')
            ->with(
                'success',
                'You are registered successfully, but we could not send the verification email. You can request a new verification link from your account settings.'
            );
    }

    /**
     * بررسی کد معرف
     */
    public function checkReferral(Request $request)
    {
        $code = $request->query('code');

        if (!$code) {
            return response()->json([
                'valid' => false,
            ]);
        }

        $user = User::where(
            'referral_code',
            $code
        )->first();

        if ($user) {
            return response()->json([
                'valid' => true,
                'name' => $user->name,
            ]);
        }

        return response()->json([
            'valid' => false,
        ]);
    }
}