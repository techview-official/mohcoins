<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    @include('partials.global-assets')
    <title>پخش اعلان | نقدینو</title>
    <style>
        body {
            margin: 0;
            background: black;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            font-family: sans-serif;
            position: relative;
            overflow: hidden;
        }

        .video-wrapper {
            position: relative;
            width: 90%;
            max-width: 900px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        video {
            width: 100%;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        /* باکس ثانیه‌شمار شناور روی ویدیو */
        #timer-overlay {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(0, 0, 0, 0.75);
            color: #fff;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            backdrop-filter: blur(5px);
            z-index: 10;
            border: 1px solid rgba(255,255,255,0.1);
            pointer-events: none; /* تا مزاحم کلیک روی ویدیو نشود */
        }
    </style>
</head>
<body>

    <div class="video-wrapper">
        <div id="timer-overlay">در حال برقراری اتصال امن...</div>

        <video id="ad-video" controls autoplay playsinline>
            <source src="{{ asset($task->link) }}" type="video/mp4">
            مرورگر شما از پخش ویدیو پشتیبانی نمی‌کند.
        </video>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', async function() {
        const videoElement = document.getElementById('ad-video');
        const timerOverlay = document.getElementById('timer-overlay');
        const taskId = "{{ $task->id }}";

        // ۱. تولید اثرانگشت مخفی دستگاه (Device Fingerprint) برای مچ‌گیری از ربات‌ها
        const deviceFingerprint = btoa(navigator.userAgent + screen.width + 'x' + screen.height + navigator.language);

        try {
            // ۲. درخواست خودکار به کنترلر برای شروع تسک و ثبت زمان آغاز در دیتابیس
            const startResponse = await fetch(`/tasks/${taskId}/start`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ device_fingerprint: deviceFingerprint })
            });

            const startData = await startResponse.json();

            if (!startData.success) {
                timerOverlay.style.background = "rgba(231, 76, 60, 0.9)";
                timerOverlay.innerText = startData.message;
                videoElement.pause(); // متوقف کردن ویدیو در صورت لغو تسک از سمت سرور
                alert(startData.message);
                return;
            }

            // ۳. دریافت زمان واقعی اعلان از سرور و شروع شمارش معکوس
            let timeLeft = startData.min_watch_seconds;
            timerOverlay.innerText = `زمان باقی‌مانده: ${timeLeft} ثانیه`;

            const timerInterval = setInterval(async () => {
                timeLeft--;
                timerOverlay.innerText = `زمان باقی‌مانده: ${timeLeft} ثانیه`;

                // وقتی ثانیه‌شمار صفر شد
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    timerOverlay.style.background = "rgba(46, 204, 113, 0.9)";
                    timerOverlay.innerText = "در حال واریز پاداش...";

                    // ۴. ارسال توکن جلسه و اثرانگشت به کنترلر برای مچ‌گیری نهایی و شارژ کیف پول
                    const submitResponse = await fetch(`/tasks/session/${startData.session_token}/submit`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ 
                            device_fingerprint: deviceFingerprint,
                            proof_text: null 
                        })
                    });

                    const submitData = await submitResponse.json();

                    if (submitData.success) {
                        alert(submitData.message);
                        // هدایت کاربر به صفحه اصلی داشبورد نقدینو برای دیدن موجودی جدید
                        window.location.href = "/"; 
                    } else {
                        alert(submitData.message);
                        window.location.reload();
                    }
                }
            }, 1000);

        } catch (error) {
            timerOverlay.style.background = "rgba(231, 76, 60, 0.9)";
            timerOverlay.innerText = "خطا در شبکه. لطفا صفحه را رفرش کنید.";
        }
    });
    </script>

    @include('partials.notification-popup')
</body>
</html>
