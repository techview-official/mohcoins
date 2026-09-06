<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>
    <link rel="stylesheet" href="{{ asset('css/Auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/popup-style.css') }}">
</head>
<body>
    <div class="auth-card">
        <h2>Sign Up</h2>
        {{-- اضافه شدن id برای مدیریت ارسال فرم --}}
        <form action="{{ route('register') }}" method="POST" id="register-form">
            @csrf 
            <div class="form-group">
                <input type="text" id="fullname" name="name" required placeholder=" ">
                <label for="fullname">Full Name</label>
            </div>

            <div class="form-group">
                <input type="email" id="email" name="email" required placeholder=" ">
                <label for="email">Email</label>
            </div>

            <div class="form-group">
                <input type="password" id="password" name="password" required placeholder=" ">
                <label for="password">Password</label>
            </div>
            <div class="form-group">
                <input type="password" id="re-password" name="password_confirmation" required placeholder=" ">
                <label for="re-password">Confirm Password</label>
            </div>
            
            <div class="form-group">
                <input type="text" id="referral" name="referrer_code" value="{{ request('ref') }}" placeholder="">
                <label for="referral">Referral Code (Optional)</label>
                <small id="referral-message"></small>
            </div>
            <input type="hidden" name="device_fingerprint" id="device_fingerprint">

            <button type="submit" class="btn-auth">Create Account</button>
        </form>

        <div class="auth-footer">
            <a href="{{ route('login') }}">Login</a>
        </div>
    </div>
    
    @include('partials.notification-popup')
    
    <script src="{{ asset('js/thumbmark.js') }}"></script>
    <script>
        // ====================== بررسی کد معرف ======================
        document.getElementById('referral').addEventListener('input', function() {
            let code = this.value.trim();
            let messageBox = document.getElementById('referral-message');
            if (code.length === 0) {
                messageBox.textContent = '';
                return;
            }
            fetch(`/check-referral?code=${code}`)
                .then(response => response.json())
                .then(data => {
                    if (data.valid) {
                        messageBox.textContent = `Referral code verified: ${data.name}`;
                        messageBox.style.color = '#28a745';
                    } else {
                        messageBox.textContent = 'Invalid referral code.';
                        messageBox.style.color = '#dc3545';
                    }
                })
                .catch(error => {
                    console.error('Error verifying referral code:', error);
                    messageBox.textContent = 'Verification failed. Try again.';
                    messageBox.style.color = '#ffc107';
                });
        });

        // ====================== تولید اثر انگشت دستگاه ======================
        let fingerprint = null;

        async function generateFingerprint() {
            try {
                if (typeof ThumbmarkJS !== 'undefined') {
                    fingerprint = await ThumbmarkJS.getFingerprint();
                    if (!fingerprint) throw new Error('Empty fingerprint');
                } else {
                    throw new Error('ThumbmarkJS not available');
                }
            } catch (error) {
                // Fallback در صورت نبود کتابخانه یا خطای آن
                fingerprint = [
                    navigator.userAgent.replace(/\s+/g, ''),
                    screen.width + 'x' + screen.height,
                    new Date().getTimezoneOffset()
                ].join('_');
            }
            const el = document.getElementById('device_fingerprint');
            if (el) {
                el.value = fingerprint;
            }
        }

        // شروع تولید اثر انگشت
        generateFingerprint();

        // جلوگیری از ارسال تا وقتی fingerprint آماده نشده باشد
        document.getElementById('register-form').addEventListener('submit', function(e) {
            if (!fingerprint) {
                e.preventDefault();
                generateFingerprint().then(() => {
                    this.submit();
                });
            }
        });
    </script>
</body>
</html>