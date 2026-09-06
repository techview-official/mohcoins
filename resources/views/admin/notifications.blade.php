@extends('admin.layouts.master')

@section('title', 'Notifications & Suspicious Users')

@push('style')
<link rel="stylesheet" href="{{ asset('css/admin/notification-style.css')}}">
@endpush

@section('content')
<div class="user-management-card">
    <div class="card-header-flex">
        <h2 class="page-title"><i class="fas fa-bell"></i> Suspicious Users</h2>
        <span class="badge badge-inactive">{{ $suspiciousUsers->count() }} Users</span>
    </div>

    @if($suspiciousUsers->isEmpty())
        <div class="empty-state-box">
            <i class="fas fa-check-circle"></i>
            <p>No suspicious users found.</p>
        </div>
    @else
        <table class="users-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Balance ($)</th>
                    <th>Status</th>
                    <th>Join Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach($suspiciousUsers as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td class="user-name">{{ $user->name }}</td>
                    <td class="user-email">{{ $user->email ?? 'N/A' }}</td>
                    <td class="user-balance">{{ number_format($user->wallet->balance ?? 0, 2) }} $</td>
                    <td>
                        <span class="badge badge-banned">Suspicious</span>
                    </td>
                    <td>{{ $user->created_at->format('Y-m-d') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection