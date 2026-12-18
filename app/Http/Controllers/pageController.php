<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Task;
use App\Models\User;
use App\Models\Referral;
use App\Models\Transaction;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;


class pageController extends Controller
{
    protected function coinToUsdRate() {
        return config('app.coin_to_usd_rate', 100);
    }

    public function index(){
        $user =  Auth::user();
        $wallet = $user->wallet;
        
        $referralsCount = $user->referrals()->count();
        $referral_code = $user->referral_code;
        
        $referralCommission = Setting::get('referral_commission_percent', 10);

        $completedTasksCount = $user->tasks()->wherePivot('status', 'completed')->count();

        $balanceInUsd = $wallet ? $wallet->balance : 0;
        return view('index', compact(
            'user', 
            'referralsCount', 
            'referralCommission',
            'completedTasksCount', 
            'balanceInUsd', 
            'referral_code',
            ));
    }
    public function tasks(){
        $tasks = Task::where('status', 'active')->get();
        return view('task_list', compact('tasks'));
    }
    public function about(){
        return view('about');
    }
    public function withdraw(){
        $user = Auth::user();
        $wallet = $user->wallet;
        $balanceInUsd = $wallet ? $wallet->balance : 0;
        return view('withdraw', compact('balanceInUsd'));
    }
    public function history() {
        $user = Auth::user();
        $transactions = Transaction::where('user_id', $user->id)
            ->latest()
            ->take(50)
            ->get();

        $coinRate = config('app.coin_to_usd_rate', 100);
        return view('history', compact('transactions', 'coinRate'));
    }
    public function referrals()
{
    $user = Auth::user();

    $referrals = Referral::where('referrer_id', $user->id)
        ->with('referred')
        ->latest()
        ->get();

    $totalMembers = $referrals->count();

    $totalRewards = $referrals->sum('reward_amount');

    $referral_code = $user->referral_code;

    return view('referrals', compact(
        'referrals',
        'totalMembers',
        'totalRewards',
        'referral_code'
    ));
}
    public function setting() {
        $user = Auth::user();
        return view('setting', compact('user'));
    }
    
}
