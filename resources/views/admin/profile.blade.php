@extends('admin.layouts.master')

@section('title', 'My Profile')

@push('style')
    <link rel="stylesheet" href="{{ asset('css/admin/profile_style.css') }}">
@endpush

@section('content')
<div class="admin-profile">
    <div class="profile-header">
        <h1>My Profile</h1>
        <p>View and manage your administrator account.</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="profile-card">
        <div class="profile-avatar">
            {{ strtoupper(substr($user->name ?? 'A', 0, 1)) }}
        </div>

        <div class="profile-info">
            <h2>{{ $user->name }}</h2>
            <p>{{ $user->email }}</p>
        </div>
    </div>

    <div class="profile-card profile-details">
        <h2>Account Information</h2>

        <div class="profile-field">
            <span>Name</span>
            <strong>{{ $user->name }}</strong>
        </div>

        <div class="profile-field">
            <span>Email Address</span>
            <strong>{{ $user->email ?: 'Not provided' }}</strong>
        </div>

        <div class="profile-field">
            <span>Email Verification</span>
            <strong>
                {{ $user->hasVerifiedEmail() ? 'Verified' : 'Not verified' }}
            </strong>
        </div>

        <div class="profile-field">
            <span>Role</span>
            <strong>{{ ucfirst($user->role ?? 'Admin') }}</strong>
        </div>
    </div>
</div>
@endsection