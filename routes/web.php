<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\pageController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserSettingsController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\GlobalTaskController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AdminWithdrawalController;
use App\Http\Controllers\Api\PostbackController;
use App\Http\Controllers\WithdrawalController;
use App\Http\Controllers\Api\GameProductController;
use App\Http\Controllers\Admin\AdminTaskController;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Api\MonlixPostbackController;
use App\Http\Controllers\Api\CPAleadPostbackController;
use App\Http\Controllers\Api\OfferwallGGPostbackController;


/*
|--------------------------------------------------------------------------
| ۱. روت‌های عمومی و احراز هویت (مهمان)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'login'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate']);

    // بازیابی رمز عبور
    Route::get('/forgot-password', function () {
        return view('auth.forgot-password');
    })->name('password.request');

    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('/reset-password/{token}', function (string $token) {
        return view('auth.reset-password', ['token' => $token]);
    })->name('password.reset');

    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->name('password.update');
});

// خروج امن
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');


/*
|--------------------------------------------------------------------------
| ۲. روت‌های پنل مدیریت (Admin)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'users'])->name('users');

    // مدیریت برداشت‌ها
    Route::get('/withdrawals', [AdminWithdrawalController::class, 'index'])
        ->name('withdrawals.index');

    Route::post('/withdrawals/{id}/approve', [AdminWithdrawalController::class, 'approve'])
        ->name('withdrawals.approve');

    Route::post('/withdrawals/{id}/reject', [AdminWithdrawalController::class, 'reject'])
        ->name('withdrawals.reject');

    // مدیریت تسک‌ها
    Route::get('/tasks', [AdminTaskController::class, 'index'])
        ->name('tasks.index');

    Route::get('/tasks/create', [TaskController::class, 'create'])
        ->name('tasks.create');

    Route::post('/tasks', [TaskController::class, 'store'])
        ->name('tasks.store');

    Route::get('/tasks/{task}', [AdminTaskController::class, 'show'])
        ->name('tasks.show');

    Route::get('/tasks/{task}/edit', [AdminTaskController::class, 'edit'])
        ->name('tasks.edit');

    Route::put('/tasks/{task}', [AdminTaskController::class, 'update'])
        ->name('tasks.update');

    Route::delete('/tasks/{task}', [AdminTaskController::class, 'destroy'])
        ->name('tasks.destroy');

    Route::get('/notifications', [AdminController::class, 'notifications'])
        ->name('notifications');

    // ====================== setting group ===================

    Route::get('/settings', [SettingController::class, 'index'])
        ->name('settings.index');

    Route::get('/settings/load/{tab}', [SettingController::class, 'loadTab'])
        ->name('settings.load');

    Route::post('/settings/commissions', [SettingController::class, 'updateCommissions'])
        ->name('settings.commissions.update');

    Route::post('/settings/gateways', [SettingController::class, 'saveGateway'])
        ->name('settings.gateways.save');

    Route::delete('/settings/gateways/{code}', [SettingController::class, 'deleteGateway'])
        ->name('settings.gateways.delete');

    Route::post('/settings/offerwalls', [SettingController::class, 'saveOfferwall'])
        ->name('settings.offerwalls.save');

    Route::delete('/settings/offerwalls/{code}', [SettingController::class, 'deleteOfferwall'])
        ->name('settings.offerwalls.delete');

    Route::post('/settings/telegram', [SettingController::class, 'saveTelegramConfig'])
        ->name('settings.telegram.save');

    Route::delete('/settings/telegram', [SettingController::class, 'deleteTelegram'])
        ->name('settings.telegram.delete');

    // Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    // Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    // Route::get('/offerwalls', [AdminController::class, 'offerwalls'])->name('offerwalls');
    // Route::post('/offerwalls', [AdminController::class, 'saveOfferwall'])->name('offerwalls.save');
    // Route::delete('/offerwalls/{code}', [AdminController::class, 'deleteOfferwall'])->name('offerwalls.delete');
});


/*
|--------------------------------------------------------------------------
| ۳. روت‌های پنل کاربری (نیازمند احراز هویت، تأیید ایمیل و وضعیت فعال)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'check.status'])->group(function () {
    Route::get('/', [pageController::class, 'index'])->name('home');

    Route::get('/withdraw', [pageController::class, 'withdraw'])
        ->name('withdraw.index');

    Route::get('/history', [pageController::class, 'history'])
        ->name('history');

    Route::get('/setting', [pageController::class, 'setting'])
        ->name('setting');

    /*
    |--------------------------------------------------------------------------
    | User Settings
    |--------------------------------------------------------------------------
    */

    Route::post('/setting/profile', [UserSettingsController::class, 'updateProfile'])
        ->name('setting.profile.update');

    Route::post('/setting/email', [UserSettingsController::class, 'updateEmail'])
        ->name('setting.email.update');

    Route::post('/setting/password', [UserSettingsController::class, 'updatePassword'])
        ->name('setting.password.update');

    Route::delete('/setting/account', [UserSettingsController::class, 'deleteAccount'])
        ->name('setting.account.delete');

    Route::get('/about', [pageController::class, 'about'])
        ->name('about');

    // تسک‌ها
    Route::get('/tasks', [TaskController::class, 'index'])
        ->name('task.list');

    Route::get('/tasks/history', [TaskController::class, 'history'])
        ->name('tasks.history');

    Route::get('/tasks/{task}', [TaskController::class, 'show'])
        ->name('tasks.show');

    Route::post('/tasks/{task}/start', [TaskController::class, 'start'])
        ->name('tasks.start');

    Route::post('/task-sessions/{session}/submit', [TaskController::class, 'submit'])
        ->name('tasks.submit');

    // آفروال
    Route::post('/tasks/{task}/offerwall-redirect', [GlobalTaskController::class, 'redirectToOfferwall'])
        ->name('tasks.offerwall.redirect');

    // برداشت
    Route::post('/withdraw/store', [WithdrawalController::class, 'store'])
        ->middleware('throttle:2,1')
        ->name('withdraw.store');

    // زیرمجموعه‌ها
    Route::get('/referrals', [pageController::class, 'referrals'])
        ->name('referrals');
});


/*
|--------------------------------------------------------------------------
| ۴. روت‌های تأیید ایمیل (باید لاگین باشد)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', function () {
        return view('auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect('/')->with('success', 'Email verified!');
    })->middleware('signed')->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('message', 'Verification link sent!');
    })->middleware('throttle:6,1')->name('verification.send');
});


/*
|--------------------------------------------------------------------------
| ۵. وب‌هوک‌ها (بدون CSRF، بدون auth)
|--------------------------------------------------------------------------
*/

// AdGem - قدیمی
Route::get('/api/v1/postback/adgem', [GlobalTaskController::class, 'postback'])
    ->name('api.postback.adgem');

Route::get('/v1/postback/{network}', [GlobalTaskController::class, 'postback']);

// Postback عمومی قدیمی
Route::post('/api/v1/postback/receive', [PostbackController::class, 'handle'])
    ->name('api.postback.receive');

// Monlix - برای استفاده فعلی/آینده
Route::get('/api/v1/postback/monlix', [MonlixPostbackController::class, 'handle'])
    ->name('api.postback.monlix');

// CPAlead - postback
Route::get('/api/v1/postback/cpalead', [CPAleadPostbackController::class, 'handle'])
    ->name('api.postback.cpalead');


Route::get('/api/game-products', [GameProductController::class, 'index'])
    ->middleware('throttle:60,1');

Route::get('/check-referral', [RegisterController::class, 'checkReferral'])
    ->middleware('throttle:10')
    ->name('check.referral');

Route::post('/telegram/webhook', [TelegramController::class, 'handleWebhook'])
    ->middleware('throttle:60,1')
    ->name('telegram.webhook');

Route::post('/telegram/auth', [TelegramController::class, 'authenticateMiniApp'])
    ->middleware('throttle:20,1')
    ->name('telegram.auth');

Route::get('/telegram/app', function () {
    return view('telegram.app');
})->name('telegram.app');


// Offerwall.GG - postback
Route::post('/api/v1/postback/gg', [OfferwallGGPostbackController::class, 'handle'])
    ->name('api.postback.gg');