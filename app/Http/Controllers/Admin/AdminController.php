<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
// use App\Models\Transaction;
// use Illuminate\Support\Carbon; // اضافه شدن کلاس کاربون برای ثبت زمان
use App\Models\Withdrawal; // اصلاح حروف بزرگ نام مدل برای لینوکس
use Illuminate\Support\Facades\DB; // اضافه شدن برای مدیریت امن تراکنش‌های مالی

class AdminController extends Controller
{
    /**
     * داشبورد مدیریت و آمار مالی نقدینو
     */
    public function dashboard()
    {
        $superAdmin = User::where('role', 'superadmin')->first();
        $totalUsers = User::where('role', '!=', 'superadmin')->count();
        
        $walletBalance = User::where('role', '!=', 'superadmin')
            ->join('wallets', 'users.id', '=', 'wallets.user_id')
            ->sum('wallets.balance');
        $pendingWithdrawals = Withdrawal::where('status', 'pending')
            ->sum('usd_amount');
        
        $treasuryBalance = $walletBalance + $pendingWithdrawals;
        
        $superAdminBalance = ($superAdmin && $superAdmin->wallet) ? $superAdmin->wallet->balance : 0;
        $totalRevenue = DB::table('transactions')
            ->where('type',  'deposit')
            ->sum('amount');
        return view('admin.dashboard', compact('totalUsers', 
            'treasuryBalance',
            'superAdminBalance', 
            'superAdmin',
            'totalRevenue'
            ));
    }

    /**
     * لیست کاربران به همراه سیستم رفرال
     */
    public function users()
    {
        $users = User::where('role', '!=', 'superadmin')
            ->with('referredBy')
            ->withCount('referrals')
            ->latest()
            ->get();
        return view('admin.users', compact('users'));
    }

    public function notifications() {
        $suspiciousUsers = User::where('status', 'suspicious')
            ->with('wallet')
            ->latest()
            ->get();
        return view('admin.notifications', compact('suspiciousUsers'));
    }
    
    
}
