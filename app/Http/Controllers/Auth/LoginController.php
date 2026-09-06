<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function login()
    {
        return view('Auth.login');
    }

    public function authenticate(Request $request)
    {
        $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = strtolower($request->input('login')) . '|' . $request->ip();
        
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => ["تعداد تلاش‌های شما بیش از حد مجاز است. لطفاً {$seconds} ثانیه دیگر دوباره تلاش کنید."],
            ]);
        }

        $fieldType = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $user = User::where($fieldType, $request->login)->first();
        if($user && $user->status !== 'active'){
            throw validationException::withMessage([
                'login' => ['حساب کاربری شما مسدود شده است. لطفا با پشتیبانی تماس بگیرید.'],
            ]);
        }

        // شرط status کاملاً حذف شد تا تداخل با میدلور ایجاد نشود
        $credentials = [
            $fieldType  => $request->login,
            'password'  => $request->password,
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            if(Auth::user()->role === 'admin' || Auth::user()->role === 'superadmin'){
                return redirect()->route('admin.dashboard');
            }

            return redirect()->intended('/');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'login' => 'اطلاعات ورود اشتباه است.',
        ])->withInput($request->only('login'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
