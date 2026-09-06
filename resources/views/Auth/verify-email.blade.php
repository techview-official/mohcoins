<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Verify Email</title>
    @include('partials.global-assets')
    <link rel="stylesheet" href="{{ asset('css/Auth.css') }}">
</head>
<body>
    <div class="auth-card">
        <h2>Verify Your Email</h2>
        <p>We sent a verification link to your email. Please check your inbox.</p>
        @if(session('message'))
            <div class="success-message">{{ session('message') }}</div>
        @endif
        <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn-auth">Resend Verification Email</button>
        </form>
        <div class="auth-footer">
            <a href="{{ route('logout') }}" 
            onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                @csrf
            </form>
        </div>
    </div>
</body>
</html>