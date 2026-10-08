@extends('layout.app')

@section('title', 'Settings')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/setting.css') }}">
@endpush

@section('content')

<div class="settings-page">

    {{-- =========================
    Header
    ========================= --}}
    <header class="settings-header">
        <div class="settings-header-content">
            <span class="settings-eyebrow">ACCOUNT</span>

            <h1>Settings</h1>

            <p>
                Manage your account, security and preferences.
            </p>
        </div>
    </header>


    {{-- =========================
    Account
    ========================= --}}
    <section class="settings-section">

        <div class="section-heading">
            <h2>Account</h2>
            <p>Manage your personal account information.</p>
        </div>

        <div class="settings-card">

            {{-- Profile --}}
            <div class="setting-item">

                <div class="setting-item-content">

                    <div class="setting-item-header">
                        <h3>Profile</h3>

                        <div class="setting-item-action">
                            <button
                                type="button"
                                class="setting-button"
                                onclick="document.getElementById('profileDialog').showModal()"
                            >
                                Edit
                            </button>
                        </div>
                    </div>

                    <p>
                        Update your name and profile information.
                    </p>

                </div>

            </div>


            {{-- Email --}}
            <div class="setting-item setting-item-email">

                <div class="setting-item-content">

                    <div class="setting-item-header">

                        <h3>Email address</h3>

                        <div class="setting-item-action">

                            @if($user->email)

                                @if($user->email_verified_at)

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
                                    onclick="document.getElementById('emailDialog').showModal()"
                                >
                                    Change
                                </button>

                            @else

                                <button
                                    type="button"
                                    class="setting-button setting-button-primary"
                                    onclick="document.getElementById('emailDialog').showModal()"
                                >
                                    Add email
                                </button>

                            @endif

                        </div>

                    </div>

                    {{-- Email on its own row --}}
                    <div class="setting-value">
                        {{ $user->email ?? 'Not set' }}
                    </div>

                    <p>
                        Your email address is used for account security and verification.
                    </p>

                </div>

            </div>


            {{-- Password --}}
            <div class="setting-item">

                <div class="setting-item-content">

                    <div class="setting-item-header">
                        <h3>Password</h3>

                        <div class="setting-item-action">

                            @if($user->password_set_at)

                                <span class="status-badge status-success">
                                    Set
                                </span>

                                <button
                                    type="button"
                                    class="setting-button"
                                    onclick="document.getElementById('passwordDialog').showModal()"
                                >
                                    Change
                                </button>

                            @else

                                <span class="status-badge status-warning">
                                    Not set
                                </span>

                                <button
                                    type="button"
                                    class="setting-button setting-button-primary"
                                    onclick="document.getElementById('passwordDialog').showModal()"
                                >
                                    Set password
                                </button>

                            @endif

                        </div>
                    </div>

                    <p>
                        Use a strong password to keep your account secure.
                    </p>

                </div>

            </div>

        </div>

    </section>


    {{-- =========================
    Verification
    ========================= --}}
    <section class="settings-section">

        <div class="section-heading">
            <h2>Verification</h2>
            <p>Manage your account verification status.</p>
        </div>

        <div class="settings-card">

            <div class="setting-item setting-item-secondary">

                <div class="setting-item-content">

                    <div class="setting-item-header">

                        <h3>Email verification</h3>

                        <div class="setting-item-action">

                            @if($user->email && $user->email_verified_at)

                                <span class="status-badge status-success">
                                    Verified
                                </span>

                            @elseif($user->email)

                                <form
                                    method="POST"
                                    action="{{ route('verification.send') }}"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="setting-button"
                                    >
                                        Send verification
                                    </button>
                                </form>

                            @else

                                <span class="status-badge status-warning">
                                    Email required
                                </span>

                            @endif

                        </div>

                    </div>

                    <p>
                        Verify your email address to protect your account and access all features.
                    </p>

                </div>

            </div>

        </div>

    </section>


    {{-- =========================
    Danger Zone
    ========================= --}}
    <section class="settings-section settings-section-danger">

        <div class="section-heading">
            <h2>Danger Zone</h2>
            <p>These actions can permanently affect your account.</p>
        </div>

        <div class="settings-card">

            <div class="setting-item">

                <div class="setting-item-content">

                    <div class="setting-item-header">

                        <h3>Delete account</h3>

                        <div class="setting-item-action">

                            <button
                                type="button"
                                class="setting-button setting-button-danger"
                                onclick="document.getElementById('deleteAccountDialog').showModal()"
                            >
                                Delete account
                            </button>

                        </div>

                    </div>

                    <p>
                        Permanently delete your account and all associated data.
                    </p>

                </div>

            </div>

        </div>

    </section>

</div>


{{-- =========================
Profile Dialog
========================= --}}
<dialog id="profileDialog" class="settings-dialog">

    <div class="settings-dialog-content">

        <div class="settings-dialog-header">

            <h2>Edit profile</h2>

            <button
                type="button"
                class="settings-dialog-close"
                onclick="document.getElementById('profileDialog').close()"
            >
                &times;
            </button>

        </div>

        <form
            method="POST"
            action="{{ route('setting.profile.update') }}"
        >

            @csrf

            <div class="settings-form-group">

                <label for="profile_name">
                    Name
                </label>

                <input
                    type="text"
                    id="profile_name"
                    name="name"
                    value="{{ old('name', $user->name) }}"
                    maxlength="255"
                >

            </div>

            <div class="settings-dialog-actions">

                <button
                    type="button"
                    class="setting-button"
                    onclick="document.getElementById('profileDialog').close()"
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


{{-- =========================
Email Dialog
========================= --}}
<dialog id="emailDialog" class="settings-dialog">

    <div class="settings-dialog-content">

        <div class="settings-dialog-header">

            <h2>Change email</h2>

            <button
                type="button"
                class="settings-dialog-close"
                onclick="document.getElementById('emailDialog').close()"
            >
                &times;
            </button>

        </div>

        @if(!$user->password_set_at)

            <p class="settings-dialog-note">
                You need to set a password before you can add or change your email address.
            </p>

            <div class="settings-dialog-actions">

                <button
                    type="button"
                    class="setting-button"
                    onclick="document.getElementById('emailDialog').close()"
                >
                    Close
                </button>

                <button
                    type="button"
                    class="setting-button setting-button-primary"
                    onclick="
                        document.getElementById('emailDialog').close();
                        document.getElementById('passwordDialog').showModal();
                    "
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

                    <label for="email">
                        New email address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        autocomplete="email"
                    >

                </div>

                <div class="settings-form-group">

                    <label for="email_current_password">
                        Current password
                    </label>

                    <input
                        type="password"
                        id="email_current_password"
                        name="current_password"
                        required
                        autocomplete="current-password"
                    >

                </div>

                <div class="settings-dialog-actions">

                    <button
                        type="button"
                        class="setting-button"
                        onclick="document.getElementById('emailDialog').close()"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="setting-button setting-button-primary"
                    >
                        Save email
                    </button>

                </div>

            </form>

        @endif

    </div>

</dialog>


{{-- =========================
Password Dialog
========================= --}}
<dialog id="passwordDialog" class="settings-dialog">

    <div class="settings-dialog-content">

        <div class="settings-dialog-header">

            <h2>
                {{ $user->password_set_at ? 'Change password' : 'Set password' }}
            </h2>

            <button
                type="button"
                class="settings-dialog-close"
                onclick="document.getElementById('passwordDialog').close()"
            >
                &times;
            </button>

        </div>

        <form
            method="POST"
            action="{{ route('setting.password.update') }}"
        >

            @csrf

            @if($user->password_set_at)

                <div class="settings-form-group">

                    <label for="current_password">
                        Current password
                    </label>

                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        required
                        autocomplete="current-password"
                    >

                </div>

            @endif

            <div class="settings-form-group">

                <label for="password">
                    New password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >

            </div>

            <div class="settings-form-group">

                <label for="password_confirmation">
                    Confirm new password
                </label>

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >

            </div>

            <div class="settings-dialog-actions">

                <button
                    type="button"
                    class="setting-button"
                    onclick="document.getElementById('passwordDialog').close()"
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


{{-- =========================
Delete Account Dialog
========================= --}}
<dialog id="deleteAccountDialog" class="settings-dialog">

    <div class="settings-dialog-content">

        <div class="settings-dialog-header">

            <h2>Delete account</h2>

            <button
                type="button"
                class="settings-dialog-close"
                onclick="document.getElementById('deleteAccountDialog').close()"
            >
                &times;
            </button>

        </div>

        <p class="settings-dialog-danger-text">
            This action is permanent. Your account and associated data will be deleted and cannot be recovered.
        </p>

        <form
            method="POST"
            action="{{ route('setting.account.delete') }}"
        >

            @csrf
            @method('DELETE')

            <div class="settings-form-group">

                <label for="delete_current_password">
                    Current password
                </label>

                <input
                    type="password"
                    id="delete_current_password"
                    name="current_password"
                    required
                    autocomplete="current-password"
                >

            </div>

            <div class="settings-dialog-actions">

                <button
                    type="button"
                    class="setting-button"
                    onclick="document.getElementById('deleteAccountDialog').close()"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="setting-button setting-button-danger"
                >
                    Delete account
                </button>

            </div>

        </form>

    </div>

</dialog>


@include('partials.notification-popup')

@endsection