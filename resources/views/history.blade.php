@extends('layout.app')

@section('title', 'Transaction History')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/history.css') }}">
@endpush

@section('content')
<div class="container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>📊 Transaction History</h2>
            <p>Your recent deposits, withdrawals & rewards.</p>
        </div>
        <a href="{{ route('home') }}" class="back-link">
            <i class="fas fa-arrow-left"></i> Dashboard
        </a>
    </div>

    @if($transactions->isEmpty())
        <div class="empty-state">No transactions yet.</div>
    @else
        <div class="transaction-list">
            @foreach($transactions as $tx)
                @php
                    // تعیین آیکن و کلاس رنگ بر اساس نوع تراکنش
                    if ($tx->type === 'deposit') {
                        $icon = '↓';
                        $colorClass = 'tx-deposit';
                        $prefix = '+';
                        $label = 'Deposit';
                    } else {
                        $icon = '↑';
                        $colorClass = 'tx-withdraw';
                        $prefix = '-';
                        $label = 'Withdraw';
                    }
                    // مبلغ به سکه
                    $coinAmount = number_format($tx->amount * $coinRate);
                @endphp

                <div class="transaction-card {{ $colorClass }}">
                    <div class="tx-icon">
                        {{ $icon }}
                    </div>
                    <div class="tx-details">
                        <div class="tx-description">
                            {{ $tx->description ?? $label }}
                            @if($tx->reference_type)
                                <small class="tx-ref">{{ class_basename($tx->reference_type) }} #{{ $tx->reference_id }}</small>
                            @endif
                        </div>
                        <div class="tx-date">{{ $tx->created_at->format('M d, Y - H:i') }}</div>
                    </div>
                    <div class="tx-amount">
                        {{ $prefix }}{{ $coinAmount }} <small>Coins</small>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@include('partials.notification-popup')
@endsection