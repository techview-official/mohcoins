<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>MOHCoins</title>

    <script src="https://telegram.org/js/telegram-web-app.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f5f5f5;
            font-family: Arial, sans-serif;
            color: #222;
        }

        .container {
            text-align: center;
            padding: 30px;
        }

        .loader {
            width: 40px;
            height: 40px;
            margin: 0 auto 20px;
            border: 4px solid #ddd;
            border-top-color: #0088cc;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        #message {
            font-size: 15px;
        }

        .error {
            color: #d32f2f;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>

<div class="container">
    <div class="loader" id="loader"></div>
    <div id="message">Connecting to Telegram...</div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', async function () {

        const message = document.getElementById('message');
        const loader = document.getElementById('loader');

        /*
         * Make sure Telegram WebApp SDK is available.
         */
        if (
            !window.Telegram ||
            !window.Telegram.WebApp
        ) {
            window.location.replace('{{ url('/login') }}');
            return;
        }

        const webApp = window.Telegram.WebApp;

        webApp.ready();
        webApp.expand();

        /*
         * initData is the signed Telegram data.
         *
         * IMPORTANT:
         * We send initData itself to Laravel.
         * We do NOT trust initDataUnsafe on the server.
         */
        const initData = webApp.initData;

        if (!initData) {
            loader.style.display = 'none';

            message.textContent = 'Please open MOHCoins from Telegram.';
            message.classList.add('error');

            return;
        }

        try {
            const response = await fetch('{{ route('telegram.auth') }}', {
                method: 'POST',

                credentials: 'same-origin',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document
                        .querySelector('meta[name="csrf-token"]')
                        .getAttribute('content')
                },

                body: JSON.stringify({
                    initData: initData
                })
            });

            const data = await response.json();

            if (!response.ok || data.status !== 'success') {
                throw new Error(
                    data.message || 'Telegram authentication failed.'
                );
            }

            message.textContent = 'Login successful...';

            /*
             * Laravel has now authenticated the Telegram user.
             * Go to the normal protected homepage.
             */
            window.location.replace(data.redirect || '{{ url('/') }}');

        } catch (error) {

            loader.style.display = 'none';

            message.textContent =
                error.message || 'Something went wrong. Please try again.';

            message.classList.add('error');

            console.error('Telegram authentication error:', error);
        }
    });
</script>

</body>
</html>