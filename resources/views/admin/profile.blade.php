@extends('admin.layouts.master')

@section('title', 'My Profile')

@push('style')
    <link rel="stylesheet" href="{{ asset('css/admin/profile_style.css') }}">
@endpush

@section('content')
<div class="admin-profile">

    <div class="profile-header">
        <div>
            <h1>My Profile</h1>
            <p>Manage your administrator account.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="profile-alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="profile-alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Profile Summary --}}
    <div class="profile-card profile-summary">
        <div class="profile-avatar">
            {{ strtoupper(substr($user->name ?? 'A', 0, 1)) }}
        </div>

        <div class="profile-info">
            <h2>{{ $user->name }}</h2>
            <p>{{ $user->email ?: 'No email address' }}</p>
            <span class="profile-role">
                {{ ucfirst($user->role ?? 'Admin') }}
            </span>
        </div>

        <button
            type="button"
            class="profile-button"
            data-modal-open="nameModal">
            Edit Name
        </button>
    </div>

    {{-- Account Information --}}
    <div class="profile-card profile-details">
        <h2>Account Information</h2>

        <div class="profile-field">
            <div>
                <span>Name</span>
                <strong>{{ $user->name }}</strong>
            </div>

            <button
                type="button"
                class="profile-button profile-button-small"
                data-modal-open="nameModal">
                Edit
            </button>
        </div>

        <div class="profile-field">
            <div>
                <span>Email Address</span>
                <strong>{{ $user->email ?: 'Not provided' }}</strong>
                <small class="{{ $user->hasVerifiedEmail() ? 'status-verified' : 'status-unverified' }}">
                    {{ $user->hasVerifiedEmail() ? 'Verified' : 'Not verified' }}
                </small>
            </div>

            <button
                type="button"
                class="profile-button profile-button-small"
                data-modal-open="emailModal">
                Change
            </button>
        </div>

        <div class="profile-field">
            <div>
                <span>Password</span>
                <strong>••••••••••</strong>
            </div>

            <button
                type="button"
                class="profile-button profile-button-small"
                data-modal-open="passwordModal">
                Change
            </button>
        </div>

        <div class="profile-field">
            <div>
                <span>Role</span>
                <strong>{{ ucfirst($user->role ?? 'Admin') }}</strong>
            </div>
            <span class="readonly-label">Read only</span>
        </div>
    </div>
</div>

{{-- Edit Name Modal --}}
<div class="profile-modal" id="nameModal" aria-hidden="true">
    <div class="profile-modal-backdrop" data-modal-close></div>

    <div class="profile-modal-card" role="dialog" aria-modal="true"
         aria-labelledby="nameModalTitle">

        <div class="modal-header">
            <div>
                <h2 id="nameModalTitle">Edit Name</h2>
                <p>Update your administrator display name.</p>
            </div>

            <button type="button" class="modal-close" data-modal-close
                    aria-label="Close">&times;</button>
        </div>

        <form action="{{ route('admin.profile.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="profile-form-group">
                <label for="profile_name">Full Name</label>
                <input
                    type="text"
                    id="profile_name"
                    name="name"
                    value="{{ old('name', $user->name) }}"
                    maxlength="255"
                    required>
            </div>

            <div class="modal-actions">
                <button type="button" class="modal-cancel" data-modal-close>
                    Cancel
                </button>
                <button type="submit" class="modal-submit">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Change Email Modal --}}
<div class="profile-modal" id="emailModal" aria-hidden="true">
    <div class="profile-modal-backdrop" data-modal-close></div>

    <div class="profile-modal-card" role="dialog" aria-modal="true"
         aria-labelledby="emailModalTitle">

        <div class="modal-header">
            <div>
                <h2 id="emailModalTitle">Change Email</h2>
                <p>You may need to verify your new email address.</p>
            </div>

            <button type="button" class="modal-close" data-modal-close
                    aria-label="Close">&times;</button>
        </div>

        <form action="{{ route('admin.profile.email.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="profile-form-group">
                <label for="profile_email">New Email Address</label>
                <input
                    type="email"
                    id="profile_email"
                    name="email"
                    value="{{ old('email', $user->email) }}"
                    maxlength="255"
                    autocomplete="email"
                    required>
            </div>

            <div class="profile-form-group">
                <label for="email_current_password">Current Password</label>
                <input
                    type="password"
                    id="email_current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required>
            </div>

            <div class="modal-actions">
                <button type="button" class="modal-cancel" data-modal-close>
                    Cancel
                </button>
                <button type="submit" class="modal-submit">
                    Update Email
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Change Password Modal --}}
<div class="profile-modal" id="passwordModal" aria-hidden="true">
    <div class="profile-modal-backdrop" data-modal-close></div>

    <div class="profile-modal-card" role="dialog" aria-modal="true"
         aria-labelledby="passwordModalTitle">

        <div class="modal-header">
            <div>
                <h2 id="passwordModalTitle">Change Password</h2>
                <p>Choose a strong password for your account.</p>
            </div>

            <button type="button" class="modal-close" data-modal-close
                    aria-label="Close">&times;</button>
        </div>

        <form action="{{ route('admin.profile.password.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="profile-form-group">
                <label for="password_current_password">Current Password</label>
                <input
                    type="password"
                    id="password_current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required>
            </div>

            <div class="profile-form-group">
                <label for="new_password">New Password</label>
                <input
                    type="password"
                    id="new_password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    required>
            </div>

            <div class="profile-form-group">
                <label for="password_confirmation">Confirm New Password</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    minlength="8"
                    autocomplete="new-password"
                    required>
            </div>

            <div class="modal-actions">
                <button type="button" class="modal-cancel" data-modal-close>
                    Cancel
                </button>
                <button type="submit" class="modal-submit">
                    Update Password
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modals = document.querySelectorAll('.profile-modal');
    let lastFocusedElement = null;

    function openModal(modal) {
        if (!modal) return;

        modals.forEach(function (item) {
            item.classList.remove('is-open');
            item.setAttribute('aria-hidden', 'true');
        });

        lastFocusedElement = document.activeElement;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');

        const firstInput = modal.querySelector('input');
        if (firstInput) firstInput.focus();
    }

    function closeModal(modal) {
        if (!modal) return;

        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');

        const anotherModalIsOpen = document.querySelector('.profile-modal.is-open');

        if (!anotherModalIsOpen) {
            document.body.classList.remove('modal-open');

            if (lastFocusedElement) {
                lastFocusedElement.focus();
            }
        }
    }

    document.querySelectorAll('[data-modal-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            const modal = document.getElementById(
                button.getAttribute('data-modal-open')
            );

            openModal(modal);
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach(function (button) {
        button.addEventListener('click', function () {
            closeModal(button.closest('.profile-modal'));
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            const activeModal = document.querySelector('.profile-modal.is-open');
            if (activeModal) closeModal(activeModal);
        }
    });

    @if ($errors->has('name'))
        openModal(document.getElementById('nameModal'));
    @elseif ($errors->has('email'))
        openModal(document.getElementById('emailModal'));
    @elseif ($errors->has('password') || $errors->has('password_confirmation'))
        openModal(document.getElementById('passwordModal'));
    @endif
});
</script>
@endsection