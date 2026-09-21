@extends('layout.app')

@section('title', 'Setting')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/setting.css') }}">
@endpush

@section('content')
<div class="container">
    <h2>Setting</h2>

    <div class="verify-email-box">
        @if(auth()->user()->hasVerifiedEmail())
        <p> Your email has been verified.</p>
        @else 
        <p>Your email is not verified. Please check your inbox or request a new verification link.</p>
        <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-primary">Resend Verification Email</button>
        </form>
        @if (session('message'))
        <p class="success">{{ session('message') }}</p>
        @endif
        @endif
    </div>
</div>
@include('partials.notification-popup')


@endsection