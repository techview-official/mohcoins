<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    /**
     * مدیریت درخواست‌های ورودی برای بررسی وضعیت مسدودیت کاربر
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // اگر کاربر لاگین بود و وضعیت حسابش فعال (active) نبود
        if (auth()->check() && auth()->user()->status !== 'active') {
            
            // حل باگ لوپ: اگر کاربر در حال تلاش برای لاگین مجدد یا لاگ‌اوت کردن است، اجازه بده درخواستش رد شود
            if ($request->routeIs('login', 'logout') || $request->Is('login', 'logout')) {
                return $next($request);
            }

            // اخراج کاربر متقلب یا مسدود شده از سایت
            auth()->logout();
            
            // پاکسازی کامل و امن سشن و توکن CSRF برای جلوگیری از حملات سشن
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            if($request->expectsJson()){
                return response()->json([
                    'status'    => 'error',
                    'message'   => 'حساب کاربری شما مسدود شده است.'
                ], 401);
            }

            // هدایت به صفحه لاگین همراه با پیام خطا (هماهنگ با متد LoginController)
            return redirect()->route('login')->withErrors([
                'login' => 'حساب کاربری شما به دلیل فعالیت مشکوک یا تقلب مسدود شده است.'
            ]);
        }

        return $next($request);
    }
}
