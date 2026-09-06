<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Forgot Password</title>
    @include('partials.global-assets')
    <link rel="stylesheet" href="{{ asset('css/Auth.css') }}">
</head>
<body>
    <div class="auth-card">
        <h2>Forgot Password</h2>
        <p>Enter your email and we'll send you a reset link.</p>
        @if(session('status'))
            <div class="success-message">{{ session('status') }}</div>
        @endif
        <form method="POST" action="{{ route('password.email') }}">
        @csrf
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required placeholder=" ">
                @error('email')
                <div class="error">{{ $message }}</div>
                @enderror
            </div>
            <button type="submit" class="btn-auth">Send Reset Link</button>
        </form>
        <div class="auth-footer">
            <a href="{{ route('login') }}">Back to Login</a>
        </div>
    </div>
</body>
</html>