@extends('layout.app')

@section('title', 'Settings')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/setting.css') }}">
@endpush

@section('content')

<div class="container">

    <div class="settings-page">

        {{-- Settings Header --}}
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

                    {{-- Display Name --}}
                    <div class="setting-item">

                        <div class="setting-item-content">

                            <div class="setting-item-header">

                                <h3>Display name</h3>

                                <div class="setting-item-action">

                                    <span class="setting-value">
                                        {{ $user->name ?: 'Not set' }}
                                    </span>

                                    <button
                                        type="button"
                                        class="setting-button"
                                        onclick="openSettingsDialog('profile-dialog')"
                                    >
                                        Change
                                    </button>

                                </div>

                            </div>

                            <p>
                                Your name shown across MOHCoins.
                            </p>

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

                    {{-- Email Address --}}
                    <div class="setting-item setting-item-email">

                        <div class="setting-item-content">

                            <div class="setting-item-header">

                                <h3>Email address</h3>

                                <div class="setting-item-action">

                                    @if($user->email)

                                        <span
                                            class="setting-value"
                                            title="{{ $user->email }}"
                                        >
                                            {{ $user->email }}
                                        </span>

                                        @if($user->hasVerifiedEmail())

                                            <span class="status-badge status-success">
                                                Verified
                                            </span>

                                        @else

                                            <span class="status-badge status-warning">
                                                Not verified
                                            </span>

                                        @endif

                                        <button
                                            type="button"
                                            class="setting-button"
                                            onclick="openSettingsDialog('email-dialog')"
                                        >
                                            Change email
                                        </button>

                                    @else

                                        <span class="setting-value">
                                            No email added
                                        </span>

                                        <button
                                            type="button"
                                            class="setting-button setting-button-primary"
                                            onclick="openSettingsDialog('email-dialog')"
                                        >
                                            Add email
                                        </button>

                                    @endif

                                </div>

                            </div>

                            @if($user->email)

                                @if($user->hasVerifiedEmail())

                                    <p>
                                        Your email is verified and can be used
                                        to help secure and recover your account.
                                    </p>

                                @else

                                    <p>
                                        Your email address has not been verified yet.
                                        Please verify it to secure your account.
                                    </p>

                                @endif

                            @else

                                <p>
                                    Add an email address to secure your account
                                    and recover access when needed.
                                </p>

                            @endif

                        </div>

                    </div>


                    {{-- Email Verification --}}
                    @if($user->email && !$user->hasVerifiedEmail())

                        <div class="setting-item setting-item-secondary">

                            <div class="setting-item-content">

                                <div class="setting-item-header">

                                    <h3>Verify your email</h3>

                                    <div class="setting-item-action">

                                        <form
                                            method="POST"
                                            action="{{ route('verification.send') }}"
                                        >
                                            @csrf

                                            <button
                                                type="submit"
                                                class="setting-button"
                                            >
                                                Resend verification
                                            </button>
                                        </form>

                                    </div>

                                </div>

                                <p>
                                    A verification link has been sent to
                                    <strong>{{ $user->email }}</strong>.
                                    Check your inbox or request a new link.
                                </p>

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

                        <div class="setting-item-content">

                            <div class="setting-item-header">

                                <h3>Password</h3>

                                <div class="setting-item-action">

                                    @if($user->password_set_at)

                                        <span class="setting-value">
                                            Configured
                                        </span>

                                        <button
                                            type="button"
                                            class="setting-button"
                                            onclick="openSettingsDialog('password-dialog')"
                                        >
                                            Change password
                                        </button>

                                    @else

                                        <span class="setting-value">
                                            Not configured
                                        </span>

                                        <button
                                            type="button"
                                            class="setting-button"
                                            onclick="openSettingsDialog('password-dialog')"
                                        >
                                            Set password
                                        </button>

                                    @endif

                                </div>

                            </div>

                            <p>
                                Use a password to secure access to your account.
                            </p>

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

                        <div class="setting-item-content">

                            <div class="setting-item-header">

                                <h3>Notifications</h3>

                                <div class="setting-item-action">

                                    <button
                                        type="button"
                                        class="setting-button"
                                    >
                                        Manage
                                    </button>

                                </div>

                            </div>

                            <p>
                                Manage Telegram and email notifications.
                            </p>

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

                        <div class="setting-item-content">

                            <div class="setting-item-header">

                                <h3>Language</h3>

                                <div class="setting-item-action">

                                    <span class="setting-value">
                                        English
                                    </span>

                                    <button
                                        type="button"
                                        class="setting-button"
                                    >
                                        Change
                                    </button>

                                </div>

                            </div>

                            <p>
                                Choose your preferred language.
                            </p>

                        </div>

                    </div>


                    <div class="setting-item">

                        <div class="setting-item-content">

                            <div class="setting-item-header">

                                <h3>Theme</h3>

                                <div class="setting-item-action">

                                    <span class="setting-value">
                                        System
                                    </span>

                                    <button
                                        type="button"
                                        class="setting-button"
                                    >
                                        Change
                                    </button>

                                </div>

                            </div>

                            <p>
                                Choose how MOHCoins looks on your device.
                            </p>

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

                    {{-- Sign Out --}}
                    <div class="setting-item">

                        <div class="setting-item-content">

                            <div class="setting-item-header">

                                <h3>Sign out</h3>

                                <div class="setting-item-action">

                                    <form
                                        method="POST"
                                        action="{{ route('logout') }}"
                                    >
                                        @csrf

                                        <button
                                            type="submit"
                                            class="setting-button"
                                        >
                                            Sign out
                                        </button>
                                    </form>

                                </div>

                            </div>

                            <p>
                                Sign out of your current MOHCoins session.
                            </p>

                        </div>

                    </div>


                    {{-- Delete Account --}}
                    <div class="setting-item">

                        <div class="setting-item-content">

                            <div class="setting-item-header">

                                <h3>Delete account</h3>

                                <div class="setting-item-action">

                                    <button
                                        type="button"
                                        class="setting-button setting-button-danger"
                                        onclick="openSettingsDialog('delete-account-dialog')"
                                    >
                                        Delete account
                                    </button>

                                </div>

                            </div>

                            <p>
                                Permanently delete your MOHCoins account
                                and associated data.
                            </p>

                        </div>

                    </div>

                </div>

            </section>

        </div>

    </div>

</div>


{{-- =========================================================
    Profile Dialog
========================================================= --}}

<dialog id="profile-dialog" class="settings-dialog">

    <div class="settings-dialog-content">

        <div class="settings-dialog-header">
            <h2>Change display name</h2>

            <button
                type="button"
                class="settings-dialog-close"
                onclick="closeSettingsDialog('profile-dialog')"
            >
                ×
            </button>
        </div>

        <form
            method="POST"
            action="{{ route('setting.profile.update') }}"
        >
            @csrf

            <div class="settings-form-group">

                <label for="profile-name">
                    Display name
                </label>

                <input
                    type="text"
                    id="profile-name"
                    name="name"
                    value="{{ old('name', $user->name) }}"
                    maxlength="255"
                    required
                >

            </div>

            <div class="settings-dialog-actions">

                <button
                    type="button"
                    class="setting-button"
                    onclick="closeSettingsDialog('profile-dialog')"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="setting-button setting-button-primary"
                >
                    Save changes
                </button>

            </div>

        </form>

    </div>

</dialog>


{{-- =========================================================
    Email Dialog
========================================================= --}}

<dialog id="email-dialog" class="settings-dialog">

    <div class="settings-dialog-content">

        <div class="settings-dialog-header">

            <h2>
                {{ $user->email ? 'Change email address' : 'Add email address' }}
            </h2>

            <button
                type="button"
                class="settings-dialog-close"
                onclick="closeSettingsDialog('email-dialog')"
            >
                ×
            </button>

        </div>

        @if(!$user->password_set_at)

            <p class="settings-dialog-danger-text">
                For your account security, you must create a password
                before you can add or change your email address.
            </p>

            <div class="settings-dialog-actions">

                <button
                    type="button"
                    class="setting-button"
                    onclick="closeSettingsDialog('email-dialog')"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="setting-button setting-button-primary"
                    onclick="closeSettingsDialog('email-dialog'); openSettingsDialog('password-dialog')"
                >
                    Set password
                </button>

            </div>

        @else

            <form
                method="POST"
                action="{{ route('setting.email.update') }}"
            >
                @csrf

                <div class="settings-form-group">

                    <label for="settings-email">
                        Email address
                    </label>

                    <input
                        type="email"
                        id="settings-email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        maxlength="255"
                        autocomplete="email"
                        required
                    >

                </div>


                <div class="settings-form-group">

                    <label for="email-current-password">
                        Current password
                    </label>

                    <input
                        type="password"
                        id="email-current-password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                    >

                </div>


                @if($user->email)

                    <p class="settings-dialog-note">
                        Changing your email address will remove the current
                        verification. A new verification link will be sent
                        to the new address.
                    </p>

                @else

                    <p class="settings-dialog-note">
                        A verification link will be sent to this address
                        after you save it.
                    </p>

                @endif


                <div class="settings-dialog-actions">

                    <button
                        type="button"
                        class="setting-button"
                        onclick="closeSettingsDialog('email-dialog')"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="setting-button setting-button-primary"
                    >
                        {{ $user->email ? 'Change email' : 'Add email' }}
                    </button>

                </div>

            </form>

        @endif

    </div>

</dialog>


{{-- =========================================================
    Password Dialog
========================================================= --}}

<dialog id="password-dialog" class="settings-dialog">

    <div class="settings-dialog-content">

        <div class="settings-dialog-header">

            <h2>
                {{ $user->password_set_at ? 'Change password' : 'Set password' }}
            </h2>

            <button
                type="button"
                class="settings-dialog-close"
                onclick="closeSettingsDialog('password-dialog')"
            >
                ×
            </button>

        </div>

        <form
            method="POST"
            action="{{ route('setting.password.update') }}"
        >
            @csrf

            @if($user->password_set_at)

                <div class="settings-form-group">

                    <label for="current-password">
                        Current password
                    </label>

                    <input
                        type="password"
                        id="current-password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                    >

                </div>

            @endif


            <div class="settings-form-group">

                <label for="new-password">
                    New password
                </label>

                <input
                    type="password"
                    id="new-password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

            </div>


            <div class="settings-form-group">

                <label for="password-confirmation">
                    Confirm new password
                </label>

                <input
                    type="password"
                    id="password-confirmation"
                    name="password_confirmation"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

            </div>


            <p class="settings-dialog-note">
                Your password must contain at least 8 characters.
            </p>


            <div class="settings-dialog-actions">

                <button
                    type="button"
                    class="setting-button"
                    onclick="closeSettingsDialog('password-dialog')"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="setting-button setting-button-primary"
                >
                    Save password
                </button>

            </div>

        </form>

    </div>

</dialog>


{{-- =========================================================
    Delete Account Dialog
========================================================= --}}

<dialog id="delete-account-dialog" class="settings-dialog">

    <div class="settings-dialog-content">

        <div class="settings-dialog-header">

            <h2>Delete account</h2>

            <button
                type="button"
                class="settings-dialog-close"
                onclick="closeSettingsDialog('delete-account-dialog')"
            >
                ×
            </button>

        </div>

        <p class="settings-dialog-danger-text">
            This action is permanent. Your account and associated data
            will be deleted and cannot be recovered.
        </p>

        <form
            method="POST"
            action="{{ route('setting.account.delete') }}"
        >
            @csrf
            @method('DELETE')

            <div class="settings-form-group">

                <label for="delete-confirmation">
                    Type <strong>DELETE</strong> to confirm
                </label>

                <input
                    type="text"
                    id="delete-confirmation"
                    name="confirmation"
                    autocomplete="off"
                    required
                >

            </div>

            <div class="settings-dialog-actions">

                <button
                    type="button"
                    class="setting-button"
                    onclick="closeSettingsDialog('delete-account-dialog')"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="setting-button setting-button-danger"
                >
                    Permanently delete
                </button>

            </div>

        </form>

    </div>

</dialog>


@include('partials.notification-popup')

@endsection


@push('scripts')
<script>
    function openSettingsDialog(dialogId) {
        const dialog = document.getElementById(dialogId);

        if (dialog) {
            dialog.showModal();
        }
    }

    function closeSettingsDialog(dialogId) {
        const dialog = document.getElementById(dialogId);

        if (dialog) {
            dialog.close();
        }
    }

    document.querySelectorAll('.settings-dialog').forEach(function (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });
</script>
@endpush

<!-- empty paragraph -->