<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;

use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminTaskController;
use App\Http\Controllers\Admin\SettingController;

use App\Http\Controllers\UserController;
use App\Http\Controllers\pageController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\GlobalTaskController;
use App\Http\Controllers\UserSettingsController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\WithdrawalController;
use App\Http\Controllers\AdminWithdrawalController;

use App\Http\Controllers\Api\PostbackController;
use App\Http\Controllers\Api\GameProductController;
use App\Http\Controllers\Api\MonlixPostbackController;
use App\Http\Controllers\Api\CPAleadPostbackController;
use App\Http\Controllers\Api\OfferwallGGPostbackController;


/*
|--------------------------------------------------------------------------
| 1. Public Routes and Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/register', [RegisterController::class, 'create'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'login'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'authenticate']);

    // Password Reset
    Route::get('/forgot-password', function () {
        return view('Auth.forgot-password');
    })->name('password.request');

    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('/reset-password/{token}', function (string $token) {
        return view('Auth.reset-password', ['token' => $token]);
    })->name('password.reset');

    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->name('password.update');
});


// Secure Logout
Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout');


/*
|--------------------------------------------------------------------------
| 2. Admin Panel Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminController::class, 'dashboard'])
            ->name('dashboard');

        // Users
        Route::get('/users', [AdminController::class, 'users'])
            ->name('users');

        // Withdrawals
        Route::get('/withdrawals', [AdminWithdrawalController::class, 'index'])
            ->name('withdrawals.index');

        Route::post('/withdrawals/{id}/approve', [AdminWithdrawalController::class, 'approve'])
            ->name('withdrawals.approve');

        Route::post('/withdrawals/{id}/reject', [AdminWithdrawalController::class, 'reject'])
            ->name('withdrawals.reject');

        Route::post('/withdrawals/{id}/paid', [AdminWithdrawalController::class, 'markPaid'])
            ->name('withdrawals.paid');

        // Tasks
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

        // Notifications
        Route::get('/notifications', [AdminController::class, 'notifications'])
            ->name('notifications');

        // Admin Profile
        Route::get('/profile', [AdminProfileController::class, 'edit'])
            ->name('profile');

        Route::put('/profile', [AdminProfileController::class, 'updateProfile'])
            ->name('profile.update');

        Route::put('/profile/email', [AdminProfileController::class, 'updateEmail'])
            ->name('profile.email.update');

        Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])
            ->name('profile.password.update');


        /*
        |--------------------------------------------------------------------------
        | Admin Settings
        |--------------------------------------------------------------------------
        */

        Route::get('/settings', [SettingController::class, 'index'])
            ->name('settings.index');

        Route::get('/settings/load/{tab}', [SettingController::class, 'loadTab'])
            ->name('settings.load');

        // Commissions
        Route::post('/settings/commissions', [SettingController::class, 'updateCommissions'])
            ->name('settings.commissions.update');

        // Payment Gateways
        Route::post('/settings/gateways', [SettingController::class, 'saveGateway'])
            ->name('settings.gateways.save');

        Route::delete('/settings/gateways/{code}', [SettingController::class, 'deleteGateway'])
            ->name('settings.gateways.delete');

        // Offerwalls
        Route::post('/settings/offerwalls', [SettingController::class, 'saveOfferwall'])
            ->name('settings.offerwalls.save');

        Route::delete('/settings/offerwalls/{code}', [SettingController::class, 'deleteOfferwall'])
            ->name('settings.offerwalls.delete');

        // Telegram
        Route::post('/settings/telegram', [SettingController::class, 'saveTelegramConfig'])
            ->name('settings.telegram.save');

        Route::delete('/settings/telegram', [SettingController::class, 'deleteTelegram'])
            ->name('settings.telegram.delete');

        // Resend Email Service
        Route::post('/settings/resend', [SettingController::class, 'saveResendConfig'])
            ->name('settings.resend.save');

        Route::delete('/settings/resend', [SettingController::class, 'deleteResend'])
            ->name('settings.resend.delete');

    });


/*
|--------------------------------------------------------------------------
| 3. Authenticated User Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'check.status'])->group(function () {

    // Main Pages
    Route::get('/', [pageController::class, 'index'])
        ->name('home');

    Route::get('/withdraw', [pageController::class, 'withdraw'])
        ->name('withdraw.index');

    Route::get('/history', [pageController::class, 'history'])
        ->name('history');

    Route::get('/setting', [pageController::class, 'setting'])
        ->name('setting');


    // User Settings
    Route::post('/setting/profile', [UserSettingsController::class, 'updateProfile'])
        ->name('setting.profile.update');

    Route::post('/setting/email', [UserSettingsController::class, 'updateEmail'])
        ->name('setting.email.update');

    Route::post('/setting/password', [UserSettingsController::class, 'updatePassword'])
        ->name('setting.password.update');

    Route::delete('/setting/account', [UserSettingsController::class, 'deleteAccount'])
        ->name('setting.account.delete');


    // Pages
    Route::get('/about', [pageController::class, 'about'])
        ->name('about');


    /*
    |--------------------------------------------------------------------------
    | User Tasks
    |--------------------------------------------------------------------------
    */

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


    // Offerwall Redirect
    Route::post('/tasks/{task}/offerwall-redirect', [GlobalTaskController::class, 'redirectToOfferwall'])
        ->name('tasks.offerwall.redirect');


    /*
    |--------------------------------------------------------------------------
    | Withdrawals
    |--------------------------------------------------------------------------
    */

    Route::post('/withdraw/store', [WithdrawalController::class, 'store'])
        ->middleware('throttle:2,1')
        ->name('withdraw.store');


    // Referrals
    Route::get('/referrals', [pageController::class, 'referrals'])
        ->name('referrals');

});


/*
|--------------------------------------------------------------------------
| 4. Email Verification Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/email/verify', function () {
        return view('Auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect('/')
            ->with('success', 'Email verified!');
    })->middleware('signed')
      ->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('message', 'Verification link sent!');
    })->middleware('throttle:6,1')
      ->name('verification.send');

});


/*
|--------------------------------------------------------------------------
| 5. Webhooks and API Routes
|--------------------------------------------------------------------------
*/

// AdGem - Legacy
Route::get('/api/v1/postback/adgem', [GlobalTaskController::class, 'postback'])
    ->name('api.postback.adgem');

Route::get('/v1/postback/{network}', [GlobalTaskController::class, 'postback']);


// Legacy General Postback
Route::post('/api/v1/postback/receive', [PostbackController::class, 'handle'])
    ->name('api.postback.receive');


// Monlix
Route::get('/api/v1/postback/monlix', [MonlixPostbackController::class, 'handle'])
    ->name('api.postback.monlix');


// CPAlead
Route::get('/api/v1/postback/cpalead', [CPAleadPostbackController::class, 'handle'])
    ->name('api.postback.cpalead');


// Game Products API
Route::get('/api/game-products', [GameProductController::class, 'index'])
    ->middleware('throttle:60,1');


// Referral Check
Route::get('/check-referral', [RegisterController::class, 'checkReferral'])
    ->middleware('throttle:10')
    ->name('check.referral');


// Telegram Webhook
Route::post('/telegram/webhook', [TelegramController::class, 'handleWebhook'])
    ->middleware('throttle:60,1')
    ->name('telegram.webhook');


// Telegram Mini App Authentication
Route::post('/telegram/auth', [TelegramController::class, 'authenticateMiniApp'])
    ->middleware('throttle:20,1')
    ->name('telegram.auth');


// Telegram Mini App
Route::get('/telegram/app', function () {
    return view('telegram.app');
})->name('telegram.app');


// Offerwall.GG
Route::post('/api/v1/postback/gg', [OfferwallGGPostbackController::class, 'handle'])
    ->name('api.postback.gg');
