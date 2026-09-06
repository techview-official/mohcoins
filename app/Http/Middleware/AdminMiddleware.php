<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * مدیریت درخواست‌های ورودی به بخش مدیریت
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // ۱. اگر کاربر اصلاً لاگین نکرده باشد، به صفحه ورود هدایت شود
        if (!auth()->check()) {
            return redirect()->route('login');
        }
        $user = auth()->user();
        // ۲. هماهنگ‌سازی با فازهای قبل: بررسی همزمان نقش ادمین و فعال بودن وضعیت حساب
        if (! in_array($user->role, ['admin', 'superadmin'])) {
            return redirect()->route('home')->withErrors(['error' => 'شما دسترسی به این بخش ندارید.']);
        }

        if ($user->status !== 'active') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['login' => 'حساب کاربری شما مسدود شده است.']);
        }
        return $next($request);
    }
}
