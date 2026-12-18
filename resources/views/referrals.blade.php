@extends('layout.app')

@section('title', 'My Referrals')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/referral.css') }}">
@endpush

@section('content')

@php
    $totalMembers = $referrals->count();

    $pendingCount = $referrals->where('status', 'pending')->count();
    $activeCount = $referrals->where('status', 'active')->count();
    $rewardedCount = $referrals->where('status', 'rewarded')->count();
    $rejectedCount = $referrals->where('status', 'rejected')->count();

    $earningCount = $referrals->filter(function ($referral) {
        return (float) $referral->reward_amount > 0;
    })->count();

    $noEarningCount = $totalMembers - $earningCount;

    $totalEarningAmount = (float) $referrals->sum('reward_amount');

    if($totalMembers > 0) {
        $earningPercent = ($earningCount / $totalMembers) * 100;
        $noEarningPercent = ($noEarningCount / $totalMembers) * 100;
    } else {
        $earningPercent = 0;
        $noEarningPercent = 0;
    }
        

    if ($totalMembers > 0) {
        $pendingPercent = ($pendingCount / $totalMembers) * 100;
        $activePercent = ($activeCount / $totalMembers) * 100;
        $rewardedPercent = ($rewardedCount / $totalMembers) * 100;
        $rejectedPercent = ($rejectedCount / $totalMembers) * 100;
    } else {
        $pendingPercent = 0;
        $activePercent = 0;
        $rewardedPercent = 0;
        $rejectedPercent = 0;
    }

    /*
     * Build the donut chart from the actual referral statuses.
     */
    $chartStart = 0;

    $pendingStart = $chartStart;
    $pendingEnd = $chartStart + $pendingPercent;
    $chartStart = $pendingEnd;

    $activeStart = $chartStart;
    $activeEnd = $chartStart + $activePercent;
    $chartStart = $activeEnd;

    $rewardedStart = $chartStart;
    $rewardedEnd = $chartStart + $rewardedPercent;
    $chartStart = $rewardedEnd;

    $rejectedStart = $chartStart;
    $rejectedEnd = $chartStart + $rejectedPercent;

    if ($totalMembers > 0) {
        $donutBackground = "conic-gradient(
            #f59e0b {$pendingStart}% {$pendingEnd}%,
            #3b82f6 {$activeStart}% {$activeEnd}%,
            #16a34a {$rewardedStart}% {$rewardedEnd}%,
            #ef4444 {$rejectedStart}% {$rejectedEnd}%
        )";
    } else {
        $donutBackground = '#e2e8f0';
    }
@endphp


<div class="referrals-page">

    {{-- Header --}}
    <header class="referrals-header">
        <div>
            <span class="referrals-eyebrow">REFERRAL PROGRAM</span>

            <h1>My Referrals</h1>

            <p>
                Build your referral group and earn USDT commission from completed tasks.
            </p>
        </div>
    </header>


    {{-- Summary --}}
    <section class="referral-summary">

        <div class="summary-card summary-card-primary">
            <span class="summary-label">Referral Earnings</span>

            <strong class="summary-value">
                {{ number_format($totalRewards, 2) }}
                <small>USDT</small>
            </strong>
            <span class="summary-label">Earned from members' task activity</span>
        </div>

        <div class="summary-card">
            <span class="summary-label">Group Members</span>

            <strong class="summary-value">
                {{ $totalMembers }}
            </strong>
        </div>

    </section>


    {{-- Referral Link --}}
    <section class="referral-link-card">

        <div class="card-heading">
            <div>
                <h2>Your Referral Link</h2>
                <p>Invite new members and earn commission from their completed tasks.</p>
            </div>
        </div>

        <div class="referral-input-group">

            <input
       type="text"
       id="refLink"
       data-referral-code="{{ $referral_code }}"
       readonly
    >

            <button
                type="button"
                onclick="copyLink()"
            >
                <i class="fas fa-copy"></i>
                Copy
            </button>

        </div>

    </section>


    {{-- Group Overview --}}
    <section class="group-card">

        <div class="card-heading">
            <div>
                <h2>Group Overview</h2>
                <p>Track your invited members and their activity.</p>
            </div>
        </div>


        
<div class="group-overview">

    {{-- Referral Status --}}
    <div class="chart-panel">

        <span class="chart-title">Referral Status</span>

        <div class="chart-content">

            <div
                class="referral-donut"
                style="--donut-background: {{ $donutBackground }};"
            >
                <div class="donut-center">
                    <strong>{{ $totalMembers }}</strong>
                    <span>Members</span>
                </div>
            </div>

            <div class="referral-legend">

                <div class="legend-item">
                    <span class="legend-left">
                        <span class="legend-dot legend-pending"></span>
                        Pending
                    </span>
                    <strong>{{ $pendingCount }}</strong>
                </div>

                <div class="legend-item">
                    <span class="legend-left">
                        <span class="legend-dot legend-active"></span>
                        Active
                    </span>
                    <strong>{{ $activeCount }}</strong>
                </div>

                <div class="legend-item">
                    <span class="legend-left">
                        <span class="legend-dot legend-rewarded"></span>
                        Rewarded
                    </span>
                    <strong>{{ $rewardedCount }}</strong>
                </div>

                <div class="legend-item">
                    <span class="legend-left">
                        <span class="legend-dot legend-rejected"></span>
                        Rejected
                    </span>
                    <strong>{{ $rejectedCount }}</strong>
                </div>

            </div>

        </div>
    </div>


    {{-- Earning Overview --}}
    <div class="chart-panel">

        <span class="chart-title">Earning Overview</span>

        <div class="chart-content">

            <div
                class="referral-donut earning-donut"
                style="--donut-background: conic-gradient(
                    #10b981 0% {{ $earningPercent }}%,
                    #cbd5e1 {{ $earningPercent }}% 100%
                );"
            >
                <div class="donut-center">
                    <strong>{{ number_format($earningPercent, 0) }}%</strong>
                    <span>Earning</span>
                </div>
            </div>

            <div class="referral-legend">

                <div class="legend-item">
                    <span class="legend-left">
                        <span class="legend-dot legend-earning"></span>
                        Earning Members
                    </span>
                    <strong>{{ $earningCount }}</strong>
                </div>

                <div class="legend-item">
                    <span class="legend-left">
                        <span class="legend-dot legend-no-earning"></span>
                        No Earnings
                    </span>
                    <strong>{{ $noEarningCount }}</strong>
                </div>

                <div class="legend-item earning-total">
                    <span class="legend-left">
                        <span class="legend-dot legend-no-earning"></span>
                        Total Commission
                    </span>
                    <strong>
                        {{ number_format($totalEarningAmount, 2) }} USDT
                    </strong>
                </div>

            </div>

        </div>
    </div>

</div>


    </section>


    {{-- Referrals List --}}
    <section class="members-section">

        <div class="card-heading members-heading">
            <div>
                <h2>Your Group</h2>
                <p>
                    {{ $totalMembers }}
                    {{ $totalMembers === 1 ? 'member' : 'members' }}
                    in your referral group.
                </p>
            </div>
        </div>


        @if($referrals->isEmpty())

            <div class="empty-referrals">

                <div class="empty-icon">
                    <i class="fas fa-user-group"></i>
                </div>

                <h3>No referrals yet</h3>

                <p>
                    Share your referral link to invite members and start earning USDT commission from their completed tasks.
                </p>

            </div>

        @else

            <div class="referral-list">

                @foreach($referrals as $referral)

                    @php
                        $sub = $referral->referred;

                        $statusClass = match ($referral->status) {
                            'pending'   => 'status-pending',
                            'active'    => 'status-active',
                            'rewarded'  => 'status-rewarded',
                            'rejected'  => 'status-rejected',
                            default     => 'status-default',
                        };

                        $statusLabel = match ($referral->status) {
                            'pending'   => 'Pending',
                            'active'    => 'Active',
                            'rewarded'  => 'Rewarded',
                            'rejected'  => 'Rejected',
                            default     => ucfirst($referral->status),
                        };
                    @endphp


                    <div class="member-card">

                        <div class="member-info">

                            <div class="member-avatar">
                                <i class="fas fa-user"></i>
                            </div>

                            <div class="member-details">

                                <h3>
                                    {{ $sub->name ?? 'User' }}
                                </h3>

                                <div class="member-meta">

                                    <span>
                                        <i class="far fa-calendar"></i>

                                        {{ $referral->created_at?->format('M d, Y') }}
                                    </span>

                                </div>

                            </div>

                        </div>


                        <div class="member-result">

                            <span class="member-status {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>

                            @if((float) $referral->reward_amount > 0)

                                <strong class="member-reward">
                                    +{{ number_format($referral->reward_amount, 2) }}
                                    <small>USDT</small>
                                </strong>

                            @else

                                <span class="member-no-reward">
                                    No earning yet
                                </span>

                            @endif

                        </div>

                    </div>

                @endforeach

            </div>

        @endif

    </section>

</div>


<script>      
(function () {
    const input = document.getElementById('refLink');

    if (!input) {
        return;
    }

    const code = input.dataset.referralCode;

    if (!code) {
        return;
    }

    function getReferralLink() {
        const webApp = window.Telegram?.WebApp;

        // Telegram Mini App
        if (webApp && webApp.initData) {
            return `https://t.me/MOHCoins_bot?startapp=${encodeURIComponent(code)}`;
        }

        // Normal browser
        return @json(url('/register')) + '?ref=' + encodeURIComponent(code);
    }

    function setReferralLink() {
        input.value = getReferralLink();
    }

    window.copyLink = async function () {
        const link = input.value;

        if (!link) {
            return;
        }

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(link);
            } else {
                input.focus();
                input.select();
                input.setSelectionRange(0, input.value.length);

                if (!document.execCommand('copy')) {
                    throw new Error('Copy failed');
                }
            }

            showNotification('Referral link copied!', 'success');
        } catch (error) {
            input.focus();
            input.select();

            showNotification('Unable to copy automatically. Please copy the selected link.', 'error');
        }
    };

    // Set the initial link.
    setReferralLink();

    // Update the link if Telegram becomes available shortly afterward.
    let attempts = 0;

    const telegramCheck = setInterval(function () {
        attempts++;

        if (window.Telegram?.WebApp?.initData || attempts >= 20) {
            setReferralLink();
            clearInterval(telegramCheck);
        }
    }, 250);
})();
</script>



@endsection