@extends('layout.app')

@section('title', 'My Referrals')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/referral.css') }}">
@endpush

@section('content')
<div class="container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>👥 My Referrals</h2>
            <p>Invite friends and earn rewards when they complete their first task.</p>
        </div>
        <div class="total-rewards-box">
            <span>Total Earned</span>
            <strong>{{ number_format($totalRewards * config('app.coin_to_usd_rate', 100), 0) }} Coins</strong>
        </div>
    </div>

    <div class="referral-link-box">
        <label>Your Referral Link</label>
        <div class="input-group">
            <input type="text" value="{{ route('register', ['ref' => auth()->user()->referral_code]) }}" id="refLink" readonly>
            <button onclick="copyLink()">Copy</button>
        </div>
    </div>

    @if($referrals->isEmpty())
        <div class="empty-state">You haven't invited anyone yet.</div>
    @else
        <div class="referral-list">
            @foreach($referrals as $referral)
                @php $sub = $referral->referred; @endphp
                <div class="referral-card">
                    <div class="ref-info">
                        <span class="ref-avatar">👤</span>
                        <div>
                            <h4>{{ $sub->name ?? 'User' }}</h4>
                            <span class="ref-status {{ $referral->status }}">
                                @if($referral->status == 'pending') ⏳ Pending
                                @elseif($referral->status == 'active') ✅ Active
                                @elseif($referral->status == 'rewarded') 🎁 Rewarded
                                @else ❌ Rejected
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="ref-reward">
                        @if($referral->reward_amount)
                            +{{ number_format($referral->reward_amount * config('app.coin_to_usd_rate', 100), 0) }} Coins
                        @else
                            —
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<script>
    function copyLink() {
        var copyText = document.getElementById("refLink");
        copyText.select();
        document.execCommand("copy");
        alert("Referral link copied!");
    }
</script>

@include('partials.notification-popup')

@endsection