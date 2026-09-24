@extends('layout.app')

@section('title', 'Settings')

@push('styles')

<link rel="stylesheet" href="{{ asset('css/setting.css') }}">
@endpush
@section('content')

<div class="container">

<div class="settings-page">{{-- Settings Header --}}
<div class="settings-header">
    <div class="settings-header-content">
        <span class="settings-eyebrow">ACCOUNT</span>
        <h1>Settings</h1>
        <p>Manage your profile, security and account preferences.</p>
    </div>
</div>

{{-- Settings Content --}}
<div class="settings-content">

    {{-- Profile --}}
    <section class="settings-section">
        <div class="section-heading">
            <div>
                <h2>Profile</h2>
                <p>Manage your personal account information.</p>
            </div>
        </div>

        <div class="settings-card">

            <div class="setting-item">
                <div class="setting-item-info">
                    <h3>Display name</h3>
                    <p>Your name shown across MOHCoins.</p>
                </div>

                <div class="setting-item-action">
                    <span class="setting-value">Not set</span>
                    <button type="button" class="setting-button">
                        Set name
                    </button>
                </div>
            </div>

            <div class="setting-item">
                <div class="setting-item-info">
                    <h3>Username</h3>
                    <p>Your public MOHCoins username.</p>
                </div>

                <div class="setting-item-action">
                    <span class="setting-value">
                        {{ '@' . (auth()->user()->username ?? 'Not set') }}
                    </span>
                    <button type="button" class="setting-button">
                        Change
                    </button>
                </div>
            </div>

        </div>
    </section>


    {{-- Email --}}
    <section class="settings-section">
        <div class="section-heading">
            <div>
                <h2>Email</h2>
                <p>Manage your email address and verification.</p>
            </div>
        </div>

        <div class="settings-card">

            <div class="setting-item">
                <div class="setting-item-info">
                    <h3>Email address</h3>
                    <p>
                        Use a verified email to secure your account
                        and recover access.
                    </p>
                </div>

                <div class="setting-item-action">

                    @if(auth()->user()->email)

                        <span class="setting-value">
                            {{ auth()->user()->email }}
                        </span>

                        @if(auth()->user()->hasVerifiedEmail())
                            <span class="status-badge status-success">
                                Verified
                            </span>
                        @else
                            <span class="status-badge status-warning">
                                Not verified
                            </span>
                        @endif

                        <button type="button" class="setting-button">
                            Change email
                        </button>

                    @else

                        <span class="setting-value">
                            No email added
                        </span>

                        <button type="button" class="setting-button setting-button-primary">
                            Add email
                        </button>

                    @endif

                </div>
            </div>

            {{-- Resend verification only when email exists but is not verified --}}
            @if(auth()->user()->email && !auth()->user()->hasVerifiedEmail())

                <div class="setting-item setting-item-secondary">

                    <div class="setting-item-info">
                        <h3>Email verification</h3>
                        <p>
                            Didn't receive the verification email?
                            You can request another one.
                        </p>
                    </div>

                    <div class="setting-item-action">

                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf

                            <button type="submit" class="setting-button">
                                Resend verification
                            </button>
                        </form>

                    </div>

                </div>

            @endif

        </div>
    </section>


    {{-- Security --}}
    <section class="settings-section">
        <div class="section-heading">
            <div>
                <h2>Security</h2>
                <p>Protect your MOHCoins account.</p>
            </div>
        </div>

        <div class="settings-card">

            <div class="setting-item">
                <div class="setting-item-info">
                    <h3>Password</h3>
                    <p>
                        Use a password to secure access to your account.
                    </p>
                </div>

                <div class="setting-item-action">
                    <span class="setting-value">
                        Not configured
                    </span>

                    <button type="button" class="setting-button">
                        Set password
                    </button>
                </div>
            </div>

        </div>
    </section>


    {{-- Notifications --}}
    <section class="settings-section">
        <div class="section-heading">
            <div>
                <h2>Notifications</h2>
                <p>Choose how MOHCoins should notify you.</p>
            </div>
        </div>

        <div class="settings-card">

            <div class="setting-item">
                <div class="setting-item-info">
                    <h3>Notifications</h3>
                    <p>
                        Manage Telegram and email notifications.
                    </p>
                </div>

                <div class="setting-item-action">
                    <button type="button" class="setting-button">
                        Manage
                    </button>
                </div>
            </div>

        </div>
    </section>


    {{-- Preferences --}}
    <section class="settings-section">
        <div class="section-heading">
            <div>
                <h2>Preferences</h2>
                <p>Customize your MOHCoins experience.</p>
            </div>
        </div>

        <div class="settings-card">

            <div class="setting-item">
                <div class="setting-item-info">
                    <h3>Language</h3>
                    <p>Choose your preferred language.</p>
                </div>

                <div class="setting-item-action">
                    <span class="setting-value">English</span>

                    <button type="button" class="setting-button">
                        Change
                    </button>
                </div>
            </div>

            <div class="setting-item">
                <div class="setting-item-info">
                    <h3>Theme</h3>
                    <p>Choose how MOHCoins looks on your device.</p>
                </div>

                <div class="setting-item-action">
                    <span class="setting-value">System</span>

                    <button type="button" class="setting-button">
                        Change
                    </button>
                </div>
            </div>

        </div>
    </section>


    {{-- Account --}}
    <section class="settings-section settings-section-danger">
        <div class="section-heading">
            <div>
                <h2>Account</h2>
                <p>Manage your account status.</p>
            </div>
        </div>

        <div class="settings-card">

            <div class="setting-item">
                <div class="setting-item-info">
                    <h3>Delete account</h3>
                    <p>
                        Permanently delete your MOHCoins account
                        and associated data.
                    </p>
                </div>

                <div class="setting-item-action">
                    <button type="button" class="setting-button setting-button-danger">
                        Delete account
                    </button>
                </div>
            </div>

        </div>
    </section>

</div>

</div>

</div>

@include('partials.notification-popup')

@endsection