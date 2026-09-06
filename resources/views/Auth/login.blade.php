<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title></title>
    <link rel="stylesheet" href="{{ asset('css/Auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/popup-style.css') }}">
</head>
<body>
    <div class="auth-card">
        <h2>Login</h2>
        <form action="{{ route('login') }}" method="POST">
            @csrf 
            <div class="form-group">
                <input type="text" name="login" value="{{ old('login') }}" required placeholder=" ">
                <label>Email or Phonenumber</label>
            </div>

            <div class="form-group">
                <input type="password" name="password" required placeholder=" ">
                <label>Password</label>
            </div>

            <button type="submit" class="btn-auth">Login</button>
        </form>

        <div class="auth-footer">
            <a href="{{ route('register') }}">Don't have an account? <br>Sign Up</a>
        </div>

    </div>

    
    @include('partials.notification-popup')
</body>
</html>