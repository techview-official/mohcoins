@extends('admin.layouts.master')

@section('title', 'User Management')

@push('style')
<link rel="stylesheet" href="{{ asset('css/admin/users_style.css')}}">
@endpush

@section('content')
<div class="user-management-card">
    <div class="card-header-flex">
        <h2 class="page-title"><i class="fa fa-users"></i>Users List</h2>
        <input type="search" placeholder="Search..." class="search-input">
    </div>

    <table class="users-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Balance (USD)</th>
                <th>Status</th>
                <th>Referrals</th>
                <th>Referred By</th>
                <th>Join Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td class="user-name">{{ $user->name }}</td>
                    <td class="user-email">{{ $user->email ?? 'N/A' }}</td>
                    <td class="user-balance">{{ number_format($user->wallet->balance ?? 0, 2) }} $</td>
                    <td class="text-center">
                        @if($user->status == 'active')
                            <span class="badge badge-active">Active</span>
                        @elseif($user->status == 'banned')
                            <span class="badge badge-banned">Banned</span>
                        @else
                            <span class="badge badge-default">{{ $user->status }}</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="referral-count-badge">
                            {{ $user->referrals_count }} Users
                        </span>
                    </td>
                    <td class="text-center">
                        @if($user->referredBy)
                            <span class="referrer-badge">
                                <i class="fas fa-user" style="margin-left: 5px;"></i> {{ $user->referredBy->name }}
                            </span>
                        @else
                            <span class="direct-user-text">Direct</span>
                        @endif
                    </td>
                    <td>{{ $user->created_at->format('Y-m-d') }}</td>
                </tr> 
            @endforeach
        </tbody>
    </table>
</div>
@endsection