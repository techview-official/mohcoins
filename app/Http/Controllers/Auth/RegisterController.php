<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Referral;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    /**
     * نمایش صفحه ثبت نام (همراه با دریافت کد معرف از لینک)
     */
    public function create(Request $request)
    {
        // اگر کاربر از طریق لینک رفرال آمده باشد (مثلاً site.com/register?ref=ABCDEF)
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
        // ۱. سیستم ضد اسپم (Rate Limiting) - حداکثر ۳ ثبت‌نام در ساعت از یک آی‌پ‌ی
        $throttleKey = 'register|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $minutes = ceil($seconds / 60);
            
            throw ValidationException::withMessages([
                'email' => ["Too many registration attempts. Please try again in {$minutes} minutes."],
            ]);
        }

        // ۲. ولیدیشن دقیق و یکپارچه با مایگریشن فاز اول
        $request->validate([
            'name'          => ['nullable', 'string', 'max:255'], // نال‌ابل شد تا با مایگریشن هماهنگ باشد
            'email'         => ['required_without:phone', 'nullable', 'string', 'email', 'max:255', 'unique:users'],
            'phone'         => ['required_without:email', 'nullable', 'string', 'max:20', 'unique:users'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
            'referrer_code' => ['nullable', 'string', 'exists:users,referral_code'], // ولیدیشن وجود داشتن کد معرف در دیتابیس
            'device_fingerprint' => ['nullable', 'string', 'max:255'],
            ]);
            
            // if($request->filled('device_fingerprint')) {
            //     $existingUser = User::where('device_fingerprint', $request->device_fingerprint)
            //     ->orderBy('created_at', 'desc')
            //     ->first();
            // if($existingUser) {
            //     $inactiveDays = 5;
            //     $isInactive = $existingUser->updated_at->diffInDays(now()) > $inactiveDays;
            //     if(!$isInactive) {
            //         throw ValidationException::withMessages([
            //             'email' => ['An account already exists on this device, if you cannot access it, please wait ' . $inactiveDays .
            //             ' days without activity or contact support.'],
            //             ]);
            //     }
            // }
        // }
        // ۳. تولید کد معرف ۶ رقمی کاملاً یکتا برای کاربر جدید
        do {
            $referralCode = Str::upper(Str::random(6));
        } while (User::where('referral_code', $referralCode)->exists());

        // ۴. پیدا کردن کاربر دعوت‌کننده (اول از فرم، اگر نبود از سشن لینک ارجاع)
        $inputRef = $request->input('referrer_code') ?: session('referrer');
        $referrer = $inputRef ? User::where('referral_code', $inputRef)->first() : null;
        
        // ۵. ساخت کاربر (کیف پول به صورت خودکار در مدل User از طریق رویداد booted ساخته می‌شود)
        $user = User::create([
            'name'          => $request->name ?: 'User_' . Str::random(5), // اگر نام وارد نشد یک نام پیش‌فرض بساز
            'email'         => $request->email,
            'phone'         => $request->phone,
            'password'      => Hash::make($request->password),
            'password_set_at' => now(),
            'referral_code' => $referralCode,
            'referred_by'   => $referrer ? $referrer->id : null,
            'status'        => 'active', // وضعیت پیش‌فرض
            'trust_score'   => 50,       // امتیاز اعتماد اولیه
            'device_fingerprint'=> $request->input('device_fingerprint'),
        ]);

        if($referrer) {
            Referral::create([
                'referrer_id'           => $referrer->id,
                'referred_id'           => $user->id,
                'status'                => 'pending',
                'ip_address'            => $request->ip(),
                'device_fingerprint'    => $request->input('device_fingerprint') ?: 'not detected',
            ]);
        }

        Auth::login($user);
        // $user->sendEmailVerificationNotification();
                
        // ثبت تراک تروتل (اسپم مانیتورینگ)
        RateLimiter::hit($throttleKey, 3600); // قفل موقت در صورت تکرار رفتار رباتیک

        // پاک کردن سشن معرف بعد از اتمام موفقیت‌آمیز کار
        session()->forget('referrer');

        // ورود خودکار کاربر به سایت
        
        
        return redirect('/')->with('success', 'You are registered successfully');
    }
    public function checkReferral(Request $request) {
        $code = $request->query('code');
        if(!$code) {
            return response()->json(['valid' => false]);
        }
        $user = User::where('referral_code', $code)->first();
        if($user) {
            return response()->json([
                'valid' => true,
                'name'  => $user->name,
            ]);
        }
        return response()->json([
            'valid' => false
        ]);
    }
}
