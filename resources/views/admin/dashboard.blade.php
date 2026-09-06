@extends('admin.layouts.master')

@section('title', 'Dashboard')

@push('style')
<link rel="stylesheet" href="{{ asset('css/admin/dashboard_style.css')}}">
@endpush

@section('content')

{{-- کارت بزرگ سود (Super Admin Balance) --}}
<div class="profit-big-card">
    <div class="card-container">
        <div>
            <h2 class="h2">Platform Accumulated Profit</h2>
            <p class="p">Admin Private Wallet ( Withdrawable ) </p>
        </div>
        <div class="superadmin-balance">
            {{ number_format($superAdminBalance ?? 0, 2) }} <small>USD</small>
        </div>
    </div>
</div>

{{-- ردیف سه‌گانه آمار --}}
<div class="card-grid">

    {{-- تعداد کاربران --}}
    <div class="stat-card">
        <div class="info">
            <h3>{{ $totalUsers ?? 0 }}</h3>
            <p>Registered Users</p>
        </div>
        <div class="icon-box" style="background-color: #3498db;">
            <i class="fas fa-users"></i>
        </div>
    </div>

    {{-- بدهی به کاربران (موجودی فعلی همه کیف‌پول‌ها) --}}
    <div class="stat-card">
        <div class="info">
            <h3>{{ number_format($treasuryBalance ?? 0, 2) }} <span style="font-size: 14px;">USD</span></h3>
            <p>Total User Balances</p>
        </div>
        <div class="icon-box" style="background-color: #e67e22;">
            <i class="fas fa-hand-holding-usd"></i>
        </div>
    </div>

    {{-- درآمد ناخالص از آفروال‌ها (اختیاری) --}}
    <div class="stat-card">
        <div class="info">
            <h3>{{ number_format($totalRevenue ?? 0, 2) }} <span style="font-size: 14px;">USD</span></h3>
            <p>Total Offerwall Earnings</p>
        </div>
        <div class="icon-box" style="background-color: #9b59b6;">
            <i class="fas fa-chart-line"></i>
        </div>
    </div>

</div>

@endsection