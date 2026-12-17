@extends('layout.app')

@section('title', 'Home')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/index_style.css') }}">
<link rel="stylesheet" href="{{ asset('css/popup-style.css') }}">
@endpush

@section('content')
<div class="container">
    <header class="main-header">
            <div class="top-bar">
                <div class="top-icons">
                    <i class="fas fa-headset"></i>
                </div>
                <div class="logo">MOH<span>Coins</span></div>
                <div class="top-icons">
                    <i class="fas fa-bell"></i>
                </div>
            </div>
            <div class="user-card">
                <div class="user-info">
                    <div class="user-avatar">
                        <img src="" alt="avatar">
                        <div class="online-status"></div>
                    </div>
                    <div class="user-details">
                        <h3>Welcome, Dear User</h3>
                        <p class="user-id">ID: {{ $user->id ?? '---' }}</p>
                    </div>
                </div>
            
                <div class="balance-section">
                    <div class="balance-label">Balance</div>
                    <div class="balance-amount">
                        {{-- تغییر: استفاده از متغیر محاسبه‌شده به سکه --}}
                        <span class="coin-amount"><small class="hidden-small">$</small>{{ number_format($balanceInUsd ?? 0, 2) }} <small>$</small></span>
                    </div>
                </div>
            
            </div>
    </header>

    <div class="container-s">
        <div class="stats-grid">
            <div class="stat-item">
                <span class="stat-num">{{ $completedTasksCount }}</span>
                <span class="stat-desc">Successfull Tasks</span>
            </div>

            <div class="stat-item">
                <span class="stat-num">{{ $referralsCount }}</span>
                <span class="stat-desc">Referrals</span>
            </div>

            
        </div>

        <div class="invite">
            <div class="referral-box">
                <label class="referral-label">Your referral link</label>
                <div class="input-group">
                    <input
    type="text"
    id="refLink"
    data-referral-code="{{ $referral_code }}"
    readonly
>
                    <button type="button" onclick="copyLink()">
                        <i class="fas fa-copy"></i>Copy</button>
                    </div>
                    <button type="button" id="telegramReferralBtn" class="telegram-invite-button">
                        <i class="fab fa-telegram-plane"></i>
                        <span>Invite via Telegram</span>
                    </button>
                    <p class="referral-hint">Share this link with friends and earn rewards when they join and complete tasks.</p>

                    
                    <a href="/referrals" class="referral-details-link">
    View referrals
    <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

<!--
        <div class="tutorial-container">
            <a href="#" class="tutorial-card">
                <div class="play-icon"></div>
                <div class="tutorial-text">
                    <h4>How to use Naqdino</h4>
                    <p>How to complete tasks and withdraw money?</p>
                </div>
            </a>
            <a href="#" class="tutorial-card">
                <div class="play-icon"></div>
                <div class="tutorial-text">
                    <h4>How to use Naqdino</h4>
                    <p>How to complete tasks and withdraw money?</p>
                </div>
            </a>
        </div>
-->

    </div>
</div> 

{{-- @include('partials.notification-popup') --}}

    <script>
        // اصلاح نام تابع و بهبود کپی
        function copyLink(){
            var copyText = document.getElementById("refLink");
            if(copyText && copyText.value){
                copyText.select();
                copyText.setSelectionRange(0, 99999);
                navigator.clipboard.writeText(copyText.value).then(() => {
                    alert("Invitation link copied successfully!");
                }).catch(err => {
                    alert("Error copying the link.");
                });
            }
        }
  



function getReferralLink() {
    const input = document.getElementById('refLink');

    if (!input) {
        return '';
    }

    const code = input.dataset.referralCode;

    if (!code) {
        return '';
    }

    const isTelegram =
        window.Telegram &&
        window.Telegram.WebApp;

    if (isTelegram) {
        return `https://t.me/MOHCoins_bot?startapp=${encodeURIComponent(code)}`;
    }

    return `{{ url('/register') }}?ref=${encodeURIComponent(code)}`;
}

function setReferralLink() {
    const input = document.getElementById('refLink');

    if (!input) {
        return;
    }

    input.value = getReferralLink();
}

function copyLink() {
    const copyText = document.getElementById('refLink');

    if (!copyText || !copyText.value) {
        return;
    }

    navigator.clipboard.writeText(copyText.value)
        .then(function () {
            alert('Referral link copied!');
        })
        .catch(function () {
            copyText.select();
            copyText.setSelectionRange(0, 99999);

            document.execCommand('copy');

            alert('Referral link copied!');
        });
}

setReferralLink();

document.getElementById('telegramReferralBtn').addEventListener('click', async function () {
    const telegramLink = `https://t.me/MOHCoins_bot?startapp=${encodeURIComponent(code)}`;

    try {
        await navigator.clipboard.writeText(telegramLink);

        // از سیستم اعلان فعلی صفحه استفاده کن
        showNotification('Telegram referral link copied!');
    } catch (error) {
        console.error('Copy failed:', error);
    }
});


  </script>

    @include('partials.notification-popup')

@endsection